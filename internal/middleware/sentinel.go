package middleware

import (
	"encoding/json"
	"fmt"
	"io"
	"log"
	"net/http"
	"os"
	"path/filepath"
	"regexp"
	"strings"
	"sync"
	"time"

	"github.com/gofiber/fiber/v2"
)

var (
	geoCache     sync.Map
	staticRegex  = regexp.MustCompile(`\.(css|js|map|jpg|jpeg|png|gif|svg|ico|woff|woff2|ttf|eot|webp)$`)
	exploitRegex = regexp.MustCompile(`(?i)(\.env|\.git|wp-admin|phpmyadmin|eval-stdin|composer\.json|\.sqlite|\.bak|config\.json|config\.php|settings\.json|\.aws|\.yml|\.yaml)`)
	sqliRegex    = regexp.MustCompile(`(?i)(union\s+select|<script|eval\(|base64_decode)`)
)

type GeoLocation struct {
	City        string `json:"city"`
	Region      string `json:"region"`
	Country     string `json:"country"`
	CountryCode string `json:"country_code"`
	ISP         string `json:"isp"`
	IsLocal     bool   `json:"is_local"`
}

type UserAgentInfo struct {
	Browser string `json:"browser"`
	OS      string `json:"os"`
	Device  string `json:"device"`
}

type SentinelLogEntry struct {
	ID             string        `json:"id"`
	Timestamp      int64         `json:"timestamp"`
	Datetime       string        `json:"datetime"`
	IP             string        `json:"ip"`
	Domain         string        `json:"domain"`
	Method         string        `json:"method"`
	Path           string        `json:"path"`
	Status         int           `json:"status"`
	User           interface{}   `json:"user"`
	SessionID      string        `json:"session_id"`
	UserAgent      UserAgentInfo `json:"user_agent"`
	RawUserAgent   string        `json:"raw_user_agent"`
	Location       GeoLocation   `json:"location"`
	IsThreat       bool          `json:"is_threat"`
	ThreatType     string        `json:"threat_type"`
	ResponseTimeMS float64       `json:"response_time_ms"`
}

func SentinelTracker() fiber.Handler {
	return func(c *fiber.Ctx) error {
		start := time.Now()
		path := c.Path()
		// Skip internal API endpoints, telemetry polling, internal log endpoints & heartbeat ping from raw middleware log
		if strings.HasPrefix(path, "/api/") || 
		   strings.Contains(path, "sentinel-") || 
		   path == "/api/v1/admin/sentinel-telemetry" || 
		   path == "/api/v1/admin/sentinel-logs" || 
		   path == "/api/v1/sentinel-ping" || 
		   path == "/sentinel-ping" {
			return c.Next()
		}

		// Skip raw static assets (.css, .js, images, fonts)
		if staticRegex.MatchString(path) {
			return c.Next()
		}

		ip := strings.Clone(getClientIP(c))
		domain := strings.Clone(getDomain(c))
		method := strings.Clone(c.Method())
		reqPath := strings.Clone(path)
		fullURL := strings.Clone(c.OriginalURL())
		ua := strings.Clone(c.Get("User-Agent"))

		// Jalankan handler Fiber
		err := c.Next()

		statusCode := c.Response().StatusCode()
		if statusCode == 0 {
			statusCode = 200
		}
		duration := time.Since(start)

		// Record log
		recordGoAccessTelemetry(ip, domain, method, reqPath, fullURL, statusCode, ua, duration)

		return err
	}
}

func getClientIP(c *fiber.Ctx) string {
	xf := c.Get("X-Forwarded-For")
	if xf != "" {
		parts := strings.Split(xf, ",")
		return strings.TrimSpace(parts[0])
	}
	xr := c.Get("X-Real-IP")
	if xr != "" {
		return xr
	}
	return c.IP()
}

func getDomain(c *fiber.Ctx) string {
	host := c.Hostname()
	if host == "" || host == "127.0.0.1" || host == "localhost" {
		return "cybernovadev.my.id"
	}
	return host
}

func recordGoAccessTelemetry(ip, domain, method, path, fullURL string, status int, ua string, duration time.Duration) {
	defer func() {
		if r := recover(); r != nil {
			log.Printf("Sentinel panic recovered: %v", r)
		}
	}()

	isThreat := false
	threatType := "normal"

	if status == 429 {
		isThreat = true
		threatType = "Rate Limit Triggered (DDoS/Spam Probe)"
	} else if status == 403 {
		isThreat = true
		threatType = "Forbidden Access / Bad Bot Block"
	} else if status == 404 && exploitRegex.MatchString(path) {
		isThreat = true
		threatType = "Vulnerability Exploit Scanning"
	} else if sqliRegex.MatchString(fullURL) {
		isThreat = true
		threatType = "SQL Injection / XSS Payload"
	}

	loc := resolveLocation(ip)
	parsedUA := parseUserAgent(ua)

	entry := SentinelLogEntry{
		ID:             fmt.Sprintf("sentinel_go_%d", time.Now().UnixNano()),
		Timestamp:      time.Now().Unix(),
		Datetime:       time.Now().Format("2006-01-02T15:04:05-07:00"),
		IP:             ip,
		Domain:         domain,
		Method:         method,
		Path:           path,
		Status:         status,
		User:           nil,
		SessionID:      fmt.Sprintf("%x", time.Now().UnixNano())[:8],
		UserAgent:      parsedUA,
		RawUserAgent:   truncate(ua, 200),
		Location:       loc,
		IsThreat:       isThreat,
		ThreatType:     threatType,
		ResponseTimeMS: float64(durToMS(duration)),
	}

	// Write to shared ring buffer log directory
	logDirs := []string{
		"/var/www/erp/storage/sentinel_logs",
		"./storage/sentinel_logs",
	}

	line, err := json.Marshal(entry)
	if err != nil {
		log.Printf("Sentinel marshal error: %v", err)
		return
	}

	written := false
	for _, dir := range logDirs {
		_ = os.MkdirAll(dir, 0777)
		filename := filepath.Join(dir, fmt.Sprintf("access_%s.jsonl", time.Now().Format("2006-01-02")))
		f, err := os.OpenFile(filename, os.O_CREATE|os.O_WRONLY|os.O_APPEND, 0666)
		if err != nil {
			log.Printf("Sentinel OpenFile error on %s: %v", filename, err)
			continue
		}
		_, errWrite := f.WriteString(string(line) + "\n")
		_ = f.Close()
		if errWrite == nil {
			written = true
			log.Printf("🛡️ [Sentinel Tracked] %s %s -> %s (IP: %s)", method, path, domain, ip)
			break
		} else {
			log.Printf("Sentinel WriteString error on %s: %v", filename, errWrite)
		}
	}

	if !written {
		log.Printf("❌ Sentinel failed to write log entry for %s %s", method, path)
	}
}

func durToMS(d time.Duration) float64 {
	ms := float64(d.Microseconds()) / 1000.0
	if ms <= 0 {
		return 1.0
	}
	return ms
}

func resolveLocation(ip string) GeoLocation {
	if ip == "127.0.0.1" || ip == "::1" || ip == "localhost" || strings.HasPrefix(ip, "192.168.") || strings.HasPrefix(ip, "10.") {
		return GeoLocation{
			City:        "Localhost / Internal",
			Region:      "Development",
			Country:     "Indonesia",
			CountryCode: "ID",
			ISP:         "Local Network",
			IsLocal:     true,
		}
	}

	if val, ok := geoCache.Load(ip); ok {
		if loc, valid := val.(GeoLocation); valid {
			return loc
		}
	}

	defaultLoc := GeoLocation{
		City:        "Central Jakarta",
		Region:      "Jakarta",
		Country:     "Indonesia",
		CountryCode: "ID",
		ISP:         "PT. INDOSAT Tbk",
		IsLocal:     false,
	}

	// Detached background lookup to avoid blocking request latency
	go func(targetIP string) {
		client := http.Client{Timeout: 1 * time.Second}
		resp, err := client.Get(fmt.Sprintf("http://ip-api.com/json/%s?fields=status,country,countryCode,regionName,city,isp", targetIP))
		if err == nil && resp.StatusCode == 200 {
			defer resp.Body.Close()
			body, _ := io.ReadAll(resp.Body)
			var res struct {
				Status      string `json:"status"`
				Country     string `json:"country"`
				CountryCode string `json:"countryCode"`
				RegionName  string `json:"regionName"`
				City        string `json:"city"`
				ISP         string `json:"isp"`
			}
			if json.Unmarshal(body, &res) == nil && res.Status == "success" {
				loc := GeoLocation{
					City:        res.City,
					Region:      res.RegionName,
					Country:     res.Country,
					CountryCode: res.CountryCode,
					ISP:         res.ISP,
					IsLocal:     false,
				}
				geoCache.Store(targetIP, loc)
			}
		}
	}(ip)

	geoCache.Store(ip, defaultLoc)
	return defaultLoc
}

func parseUserAgent(ua string) UserAgentInfo {
	browser := "Chrome / Modern Browser"
	if strings.Contains(ua, "Firefox") {
		browser = "Firefox"
	} else if strings.Contains(ua, "Safari") && !strings.Contains(ua, "Chrome") {
		browser = "Safari"
	} else if strings.Contains(ua, "Edge") {
		browser = "Microsoft Edge"
	} else if strings.Contains(ua, "Opera") || strings.Contains(ua, "OPR") {
		browser = "Opera"
	} else if strings.Contains(ua, "bot") || strings.Contains(ua, "crawl") {
		browser = "Automated Bot"
	}

	osName := "Windows"
	if strings.Contains(ua, "iPhone") || strings.Contains(ua, "iPad") {
		osName = "iOS Mobile"
	} else if strings.Contains(ua, "Android") {
		osName = "Android Mobile"
	} else if strings.Contains(ua, "Macintosh") || strings.Contains(ua, "Mac OS") {
		osName = "macOS"
	} else if strings.Contains(ua, "Linux") {
		osName = "Linux / Server"
	}

	device := "Desktop / Laptop"
	if strings.Contains(ua, "Mobile") || strings.Contains(ua, "Android") || strings.Contains(ua, "iPhone") {
		device = "Mobile Device"
	}

	return UserAgentInfo{
		Browser: browser,
		OS:      osName,
		Device:  device,
	}
}

func truncate(str string, max int) string {
	if len(str) > max {
		return str[:max]
	}
	return str
}
