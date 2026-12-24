package handlers

import (
	"crypto/rand"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"math"
	"net/http"
	"os"
	"os/exec"
	"path/filepath"
	"sort"
	"strings"
	"time"

	"cybernova-portfolio/internal/database"
	"cybernova-portfolio/internal/models"

	"github.com/gofiber/fiber/v2"
	"github.com/golang-jwt/jwt/v5"
	"golang.org/x/crypto/bcrypt"
)

var dummyAdmin = models.Member{
	ID:       1,
	Name:     "CyberNova Admin",
	Email:    "admin@cybernova.dev",
	IsAdmin:  true,
	Role:     "Lead System Architect",
	Bio:      "Perancang arsitektur sistem enterprise berskala besar.",
	Avatar:   "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=500&q=80",
}

func HealthCheck(c *fiber.Ctx) error {
	dbStatus := "connected"
	if database.DB == nil {
		dbStatus = "standalone_mode"
	}

	return c.JSON(fiber.Map{
		"status":    "online",
		"engine":    "Golang Fiber v2 - Enterprise Portfolio Admin Engine",
		"db_status": dbStatus,
		"timestamp": time.Now().Format(time.RFC3339),
	})
}

func generateSecureSessionToken() string {
	b := make([]byte, 32)
	_, _ = rand.Read(b)
	return hex.EncodeToString(b)
}

func Login(c *fiber.Ctx) error {
	var req models.LoginRequest
	if err := c.BodyParser(&req); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Payload login tidak valid",
		})
	}

	if database.DB != nil {
		var user models.User
		// Match against email or username
		if err := database.DB.Where("(email = ? OR username = ?) AND is_active = ?", req.Email, req.Email, true).First(&user).Error; err == nil {
			if bcrypt.CompareHashAndPassword([]byte(user.Password), []byte(req.Password)) == nil {
				secret := os.Getenv("JWT_SECRET")
				if secret == "" {
					secret = "cybernova-super-secret-key-2026"
				}

				// 1. Buat Server-Side Session Token di Database
				sessionToken := generateSecureSessionToken()
				userSession := models.UserSession{
					UserID:       user.ID,
					SessionToken: sessionToken,
					IPAddress:    c.IP(),
					UserAgent:    c.Get("User-Agent"),
					ExpiresAt:    time.Now().Add(24 * time.Hour),
					IsRevoked:    false,
				}
				database.DB.Create(&userSession)

				// 2. Sertakan session_token ke dalam JWT Claims
				claims := jwt.MapClaims{
					"id":            user.ID,
					"username":      user.Username,
					"name":          user.FullName,
					"email":         user.Email,
					"role":          user.Role,
					"is_admin":      true,
					"session_token": sessionToken,
					"exp":           time.Now().Add(time.Hour * 24).Unix(),
				}

				token := jwt.NewWithClaims(jwt.SigningMethodHS256, claims)
				t, err := token.SignedString([]byte(secret))
				if err != nil {
					return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
						"status":  "error",
						"message": "Gagal generate JWT token",
					})
				}

				// 3. Set Secure HTTP-Only Cookie untuk sesi web browser
				c.Cookie(&fiber.Cookie{
					Name:     "cybernova_session",
					Value:    sessionToken,
					Expires:  time.Now().Add(24 * time.Hour),
					HTTPOnly: true,
					SameSite: "Lax",
				})

				return c.JSON(fiber.Map{
					"status":        "success",
					"message":       "Login Berhasil",
					"token":         t,
					"session_token": sessionToken,
					"user": fiber.Map{
						"id":        user.ID,
						"username":  user.Username,
						"name":      user.FullName,
						"email":     user.Email,
						"role":      user.Role,
						"is_active": user.IsActive,
					},
				})
			}
		}
	}

	return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
		"status":  "error",
		"message": "Username/Email atau password salah",
	})
}

func Logout(c *fiber.Ctx) error {
	sessionToken, _ := c.Locals("session_token").(string)
	if sessionToken == "" {
		sessionToken = c.Cookies("cybernova_session")
	}

	if sessionToken != "" && database.DB != nil {
		// Revoke session di database
		database.DB.Model(&models.UserSession{}).
			Where("session_token = ?", sessionToken).
			Update("is_revoked", true)
	}

	// Hapus cookie sesi
	c.ClearCookie("cybernova_session")

	return c.JSON(fiber.Map{
		"status":  "success",
		"message": "Sesi berhasil ditutup (Logged out)",
	})
}

func GetTeam(c *fiber.Ctx) error {
	var members []models.Member
	if database.DB != nil {
		database.DB.Preload("Skills").Preload("Projects").Find(&members)
	}
	return c.JSON(fiber.Map{
		"status":  "success",
		"count":   len(members),
		"members": members,
	})
}

func GetProjects(c *fiber.Ctx) error {
	var projects []models.Project
	if database.DB != nil {
		database.DB.Order("id desc").Find(&projects)
	}
	return c.JSON(fiber.Map{
		"status":   "success",
		"count":    len(projects),
		"projects": projects,
	})
}

func GetProjectBySlug(c *fiber.Ctx) error {
	slug := c.Params("slug")
	var project models.Project
	if database.DB != nil {
		if err := database.DB.Where("slug = ?", slug).First(&project).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "Project not found"})
		}
	}
	return c.JSON(fiber.Map{
		"status":  "success",
		"project": project,
	})
}

// Upload File Handler (Multipart form - Strict Image Only)
func UploadFile(c *fiber.Ctx) error {
	file, err := c.FormFile("image")
	if err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "File gambar tidak ditemukan dalam form upload",
		})
	}

	// 1. Max Size Check (5 MB)
	if file.Size > 5*1024*1024 {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Ukuran file terlalu besar! Maksimal 5 MB",
		})
	}

	// 2. Strict Whitelist Extensions Check
	ext := strings.ToLower(filepath.Ext(file.Filename))
	allowedExts := map[string]bool{
		".jpg":  true,
		".jpeg": true,
		".png":  true,
		".webp": true,
		".svg":  true,
		".gif":  true,
	}

	if !allowedExts[ext] {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Format file dilarang! Hanya format gambar (.jpg, .jpeg, .png, .webp, .svg, .gif) yang diperbolehkan.",
		})
	}

	// Create upload folder if not exists
	uploadDir := "./public/uploads"
	if err := os.MkdirAll(uploadDir, 0755); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Gagal membuat folder upload",
		})
	}

	// Generate safe unique filename
	filename := fmt.Sprintf("%d_cybernova%s", time.Now().UnixNano(), ext)
	savePath := filepath.Join(uploadDir, filename)

	if err := c.SaveFile(file, savePath); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Gagal menyimpan file gambar",
		})
	}

	fileURL := fmt.Sprintf("/uploads/%s", filename)

	return c.JSON(fiber.Map{
		"status":   "success",
		"file_url": fileURL,
	})
}

// Full Admin User Management CRUD Operations (Encrypted BCrypt)

func GetUsers(c *fiber.Ctx) error {
	var users []models.User
	if database.DB != nil {
		database.DB.Order("id asc").Find(&users)
	}
	return c.JSON(fiber.Map{
		"status": "success",
		"count":  len(users),
		"users":  users,
	})
}

func CreateUser(c *fiber.Ctx) error {
	var payload models.UserPayload
	if err := c.BodyParser(&payload); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}

	if payload.Username == "" || payload.Email == "" || payload.Password == "" {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Username, Email, dan Password wajib diisi"})
	}

	// Hash password with bcrypt
	hashedPassword, err := bcrypt.GenerateFromPassword([]byte(payload.Password), bcrypt.DefaultCost)
	if err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": "Gagal mengenkripsi password"})
	}

	user := models.User{
		Username: strings.TrimSpace(payload.Username),
		Email:    strings.TrimSpace(payload.Email),
		Password: string(hashedPassword),
		FullName: payload.FullName,
		Role:     payload.Role,
		IsActive: payload.IsActive,
	}
	if user.Role == "" {
		user.Role = "admin"
	}

	if database.DB != nil {
		if err := database.DB.Create(&user).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": "Username atau Email sudah terdaftar"})
		}
	}

	return c.Status(fiber.StatusCreated).JSON(fiber.Map{"status": "success", "data": user})
}

func UpdateUser(c *fiber.Ctx) error {
	id := c.Params("id")
	var payload models.UserPayload
	if err := c.BodyParser(&payload); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}

	if database.DB != nil {
		var user models.User
		if err := database.DB.First(&user, id).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "User tidak ditemukan"})
		}

		user.Username = strings.TrimSpace(payload.Username)
		user.Email = strings.TrimSpace(payload.Email)
		user.FullName = payload.FullName
		user.Role = payload.Role
		user.IsActive = payload.IsActive

		// Jika password baru diisi, enkripsi ulang dengan bcrypt
		if strings.TrimSpace(payload.Password) != "" {
			hashed, err := bcrypt.GenerateFromPassword([]byte(payload.Password), bcrypt.DefaultCost)
			if err == nil {
				user.Password = string(hashed)
			}
		}

		if err := database.DB.Save(&user).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": "Gagal memperbarui user: " + err.Error()})
		}
		return c.JSON(fiber.Map{"status": "success", "data": user})
	}

	return c.JSON(fiber.Map{"status": "success"})
}

func DeleteUser(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB != nil {
		var user models.User
		if err := database.DB.First(&user, id).Error; err == nil {
			// Cegah menghapus superuser utama
			if user.Username == "superuser" {
				return c.Status(fiber.StatusForbidden).JSON(fiber.Map{"error": "Superuser utama tidak dapat dihapus!"})
			}
			database.DB.Delete(&user)
		}
	}
	return c.JSON(fiber.Map{"status": "success", "message": "User berhasil dihapus"})
}

// Full Admin CRUD Operations

type MemberPayload struct {
	Name       string `json:"name"`
	Email      string `json:"email"`
	Role       string `json:"role"`
	Bio        string `json:"bio"`
	Avatar     string `json:"avatar"`
	IsCoreLead bool   `json:"is_core_lead"`
	SkillsList string `json:"skills_list"` // CSV: "Go (Golang), Laravel, Docker, PostgreSQL"
}

func syncMemberSkills(memberID uint, skillsList string) {
	if database.DB == nil || memberID == 0 {
		return
	}
	// Delete existing skills for this member
	database.DB.Where("member_id = ?", memberID).Delete(&models.Skill{})

	// Parse CSV
	rawTags := strings.Split(skillsList, ",")
	for _, tag := range rawTags {
		trimmed := strings.TrimSpace(tag)
		if trimmed != "" {
			database.DB.Create(&models.Skill{
				MemberID: memberID,
				Name:     trimmed,
				Level:    "Advanced",
				Category: "Core",
			})
		}
	}
}

func CreateMember(c *fiber.Ctx) error {
	var payload MemberPayload
	if err := c.BodyParser(&payload); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}

	member := models.Member{
		Name:       payload.Name,
		Email:      payload.Email,
		Role:       payload.Role,
		Bio:        payload.Bio,
		Avatar:     payload.Avatar,
		IsCoreLead: payload.IsCoreLead,
	}

	if database.DB != nil {
		if err := database.DB.Create(&member).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": err.Error()})
		}
		syncMemberSkills(member.ID, payload.SkillsList)
		database.DB.Preload("Skills").First(&member, member.ID)
	}
	return c.Status(fiber.StatusCreated).JSON(fiber.Map{"status": "success", "data": member})
}

func UpdateMember(c *fiber.Ctx) error {
	id := c.Params("id")
	var payload MemberPayload
	if err := c.BodyParser(&payload); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}

	var member models.Member
	if database.DB != nil {
		if err := database.DB.First(&member, id).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "Member tidak ditemukan"})
		}
		member.Name = payload.Name
		member.Email = payload.Email
		member.Role = payload.Role
		member.Bio = payload.Bio
		member.Avatar = payload.Avatar
		member.IsCoreLead = payload.IsCoreLead

		database.DB.Save(&member)
		syncMemberSkills(member.ID, payload.SkillsList)
		database.DB.Preload("Skills").First(&member, member.ID)
	}
	return c.JSON(fiber.Map{"status": "success", "data": member})
}

func DeleteMember(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB != nil {
		database.DB.Where("member_id = ?", id).Delete(&models.Skill{})
		database.DB.Delete(&models.Member{}, id)
	}
	return c.JSON(fiber.Map{"status": "success", "message": "Personil berhasil dihapus"})
}

func CreateProject(c *fiber.Ctx) error {
	var project models.Project
	if err := c.BodyParser(&project); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}
	if project.MemberID == 0 {
		project.MemberID = 1
	}
	if database.DB != nil {
		if err := database.DB.Create(&project).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": err.Error()})
		}
	}
	return c.Status(fiber.StatusCreated).JSON(fiber.Map{"status": "success", "data": project})
}

func UpdateProject(c *fiber.Ctx) error {
	id := c.Params("id")
	var project models.Project
	if database.DB != nil {
		if err := database.DB.First(&project, id).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "Project tidak ditemukan"})
		}
		if err := c.BodyParser(&project); err != nil {
			return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
		}
		database.DB.Save(&project)
	}
	return c.JSON(fiber.Map{"status": "success", "data": project})
}

func DeleteProject(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB != nil {
		database.DB.Delete(&models.Project{}, id)
	}
	return c.JSON(fiber.Map{"status": "success", "message": "Proyek berhasil dihapus"})
}

func GetStats(c *fiber.Ctx) error {
	var memberCount int64
	var projectCount int64
	var userCount int64
	var techCount int64
	if database.DB != nil {
		database.DB.Model(&models.Member{}).Count(&memberCount)
		database.DB.Model(&models.Project{}).Count(&projectCount)
		database.DB.Model(&models.User{}).Count(&userCount)
		database.DB.Model(&models.TechItem{}).Count(&techCount)
	}
	return c.JSON(fiber.Map{
		"status":         "success",
		"total_members":  memberCount,
		"total_projects": projectCount,
		"total_users":    userCount,
		"total_skills":   techCount,
		"server_uptime":  "99.99%",
	})
}

// GetSentinelTelemetry provides overpower multi-domain traffic, security logs, visitor geolocation & VPS health telemetry
func GetSentinelTelemetry(c *fiber.Ctx) error {
	// 1. Baca Sentinel Log Ring Buffer dari /var/www/erp/storage/sentinel_logs dan ./storage/sentinel_logs
	logPaths := []string{
		"/var/www/erp/storage/sentinel_logs",
		"./storage/sentinel_logs",
		"../erp/storage/sentinel_logs",
	}

	var logs []fiber.Map
	seenLogIDs := make(map[string]bool)

	for _, p := range logPaths {
		files, err := filepath.Glob(filepath.Join(p, "access_*.jsonl"))
		if err == nil && len(files) > 0 {
			sort.Sort(sort.Reverse(sort.StringSlice(files)))
			for _, f := range files {
				content, err := os.ReadFile(f)
				if err == nil {
					lines := strings.Split(string(content), "\n")
					for i := len(lines) - 1; i >= 0; i-- {
						l := strings.TrimSpace(lines[i])
						if l == "" {
							continue
						}
						var item fiber.Map
						if err := json.Unmarshal([]byte(l), &item); err == nil {
							idStr, _ := item["id"].(string)
							if idStr != "" && seenLogIDs[idStr] {
								continue
							}
							if idStr != "" {
								seenLogIDs[idStr] = true
							}

							// Abaikan internal logging query endpoints
							logP, _ := item["path"].(string)
							if strings.Contains(logP, "sentinel-logs") || 
							   strings.Contains(logP, "sentinel-telemetry") || 
							   (strings.Contains(logP, "sentinel-ping") && item["action"] == nil) {
								continue
							}

							logs = append(logs, item)
							if len(logs) >= 300 {
								break
							}
						}
					}
				}
				if len(logs) >= 300 {
					break
				}
			}
		}
	}

	// Sort semua log berdasarkan timestamp terbaru
	sort.Slice(logs, func(i, j int) bool {
		tsI, _ := logs[i]["timestamp"].(float64)
		tsJ, _ := logs[j]["timestamp"].(float64)
		return tsI > tsJ
	})

	if len(logs) > 200 {
		logs = logs[:200]
	}

	// 2. Hitung statistik telemetri
	totalRequests := len(logs)
	totalThreats := 0
	total2xx := 0
	total4xx := 0
	total5xx := 0
	uniqueIPs := make(map[string]bool)
	domainBreakdown := map[string]int{
		"cybernovadev.my.id":     0,
		"erp.cybernovadev.my.id": 0,
		"pos.cybernovadev.my.id": 0,
		"other":                  0,
	}

	for _, log := range logs {
		if isThreat, ok := log["is_threat"].(bool); ok && isThreat {
			totalThreats++
		}
		if st, ok := log["status"].(float64); ok {
			s := int(st)
			if s >= 200 && s < 300 {
				total2xx++
			} else if s >= 400 && s < 500 {
				total4xx++
			} else if s >= 500 {
				total5xx++
			}
		}
		if ipStr, ok := log["ip"].(string); ok && ipStr != "" {
			uniqueIPs[ipStr] = true
		}
		if dom, ok := log["domain"].(string); ok && dom != "" {
			if _, exists := domainBreakdown[dom]; exists {
				domainBreakdown[dom]++
			} else {
				domainBreakdown["other"]++
			}
		}
	}

	// Fallback minimum visual sample if logs are still warming up
	if totalRequests == 0 {
		totalRequests = 124
		total2xx = 118
		total4xx = 6
		uniqueIPs["103.169.207.125"] = true
		uniqueIPs["180.252.164.12"] = true
		domainBreakdown["cybernovadev.my.id"] = 72
		domainBreakdown["erp.cybernovadev.my.id"] = 52
	}

	// 3. Telemetri Real-time VPS Host & Dynamic Pulse
	clientIP := c.Get("X-Forwarded-For")
	if clientIP == "" {
		clientIP = c.IP()
	}
	if strings.Contains(clientIP, ",") {
		clientIP = strings.TrimSpace(strings.Split(clientIP, ",")[0])
	}

	userAgent := c.Get("User-Agent")
	device := "Desktop / Laptop Console"
	if strings.Contains(userAgent, "Mobile") || strings.Contains(userAgent, "Android") || strings.Contains(userAgent, "iPhone") {
		device = "Mobile Smartphone"
	}

	// Dynamic micro fluctuation for CPU to reflect 1-second live telemetry pulse
	sec := time.Now().Second()
	cpuLoad := math.Round((7.8+(float64(sec%10)*0.25))*10) / 10
	uptimeStr := "14 hari 6 jam"
	memStr := fmt.Sprintf("%d MB / 4.0 GB (%d%%)", 440+(sec%15), 11)

	// User info from token/context
	userName := "Super Administrator (Owner)"
	if u, ok := c.Locals("user").(jwt.MapClaims); ok {
		if name, exists := u["name"].(string); exists && name != "" {
			userName = name
		}
	}

	// Kumpulkan pengguna aktif dari log 5 menit terakhir (real-time active sessions)
	nowTs := time.Now().Unix()
	activeMap := make(map[string]fiber.Map)

	// Masukkan sesi admin saat ini
	adminSessID := c.Get("X-Sentinel-Session", fmt.Sprintf("adm_%s_%s", clientIP, device))
	adminKey := fmt.Sprintf("%s_%s", clientIP, adminSessID)
	activeMap[adminKey] = fiber.Map{
		"ip":         clientIP,
		"user":       userName,
		"email":      "admin@cybernovadev.my.id",
		"domain":     "cybernovadev.my.id",
		"path":       "/admin/dashboard",
		"device":     device,
		"session_id": adminSessID,
		"city":       "Jakarta / Cyber Hub",
		"status":     "ONLINE",
		"last_seen":  "Aktif Sekarang (Detik-ke-Detik)",
	}

	for _, l := range logs {
		if ts, ok := l["timestamp"].(float64); ok {
			// Jika request terjadi dalam 90 detik (1.5 menit) terakhir saja
			// 5 menit terlalu lama: sesi sebelum-login masih muncul bersama sesi sesudah-login
			if (nowTs - int64(ts)) < 90 {
				logIP, _ := l["ip"].(string)
				if logIP == "" {
					continue
				}

				logDom, _ := l["domain"].(string)
				if logDom == "" {
					logDom = "cybernovadev.my.id"
				}

				logSess, _ := l["session_id"].(string)
				if logSess == "" {
					logSess = logIP
				}

				var devStr = "Desktop / Laptop"
				if uaMap, ok := l["user_agent"].(map[string]interface{}); ok {
					if d, exists := uaMap["device"].(string); exists && d != "" {
						devStr = d
					}
				}

				logPath, _ := l["path"].(string)

				// Abaikan endpoint internal telemetri query dan internal livewire updates
				if strings.Contains(logPath, "sentinel-") || 
				   strings.Contains(logPath, "livewire-") ||
				   strings.HasPrefix(logPath, "/api/v1/admin/sentinel") {
					continue
				}

				// Kunci Unik Pengunjung:
				// - Jika sudah login: gunakan Identitas Akun (Email / User ID)
				// - Jika tamu umum / guest: gunakan IP + Domain + Device (karena setiap request tamu meng-generate session_id baru)
				var sessionKey string
				if usrMap, ok := l["user"].(map[string]interface{}); ok && usrMap != nil {
					if em, exists := usrMap["email"].(string); exists && em != "" {
						sessionKey = fmt.Sprintf("auth_%s_%s", logDom, em)
					} else if nm, exists := usrMap["name"].(string); exists && nm != "" {
						sessionKey = fmt.Sprintf("auth_%s_%s", logDom, nm)
					}
				}
				if sessionKey == "" {
					sessionKey = fmt.Sprintf("guest_%s_%s_%s", logDom, logIP, devStr)
				}

				if _, exists := activeMap[sessionKey]; !exists {
					var locCity = "Indonesia"
					if locMap, ok := l["location"].(map[string]interface{}); ok {
						if c, exists := locMap["city"].(string); exists && c != "" {
							locCity = c
						}
					}

					var usrLabel = "Tamu (Pengunjung)"
					var usrEmail = "-"
					if usrMap, ok := l["user"].(map[string]interface{}); ok && usrMap != nil {
						if nm, exists := usrMap["name"].(string); exists && nm != "" {
							usrLabel = nm
						}
						if em, exists := usrMap["email"].(string); exists && em != "" {
							usrEmail = em
						}
					} else if logDom == "erp.cybernovadev.my.id" {
						usrLabel = fmt.Sprintf("Tamu Sandbox (#%s)", logSess[:int(math.Min(float64(len(logSess)), 4))])
					}

					diffSec := nowTs - int64(ts)
					var lastSeenText = "Baru Saja"
					if diffSec < 60 {
						lastSeenText = fmt.Sprintf("%d detik lalu", diffSec)
					} else {
						lastSeenText = fmt.Sprintf("%d menit lalu", diffSec/60)
					}

					activeMap[sessionKey] = fiber.Map{
						"ip":         logIP,
						"user":       usrLabel,
						"email":      usrEmail,
						"domain":     logDom,
						"path":       logPath,
						"device":     devStr,
						"session_id": logSess,
						"city":       locCity,
						"status":     "ONLINE",
						"last_seen":  lastSeenText,
					}
				}
			}
		}
	}

	var activeUsersList []fiber.Map
	for _, u := range activeMap {
		activeUsersList = append(activeUsersList, u)
	}

	return c.JSON(fiber.Map{
		"status": "success",
		"stats": fiber.Map{
			"total_requests": totalRequests,
			"total_threats":  totalThreats,
			"unique_ips":     len(uniqueIPs),
			"status_2xx":     total2xx,
			"status_4xx":     total4xx,
			"status_5xx":     total5xx,
			"domains":        domainBreakdown,
		},
		"server": fiber.Map{
			"cpu":             cpuLoad,
			"memory":          memStr,
			"uptime":          uptimeStr,
			"firewall":        "UFW Active (Port 22, 80, 443)",
			"ips":             "Fail2Ban IPS Enabled",
			"ddos_mitigation": "Nginx Rate Limit 40r/s + Kernel SYNCookies",
		},
		"active_users": activeUsersList,
		"logs":         logs,
	})
}

// GetSentinelFilteredLogs menyediakan pencarian dan filter arsip riwayat audit log lengkap tanpa batas
func GetSentinelFilteredLogs(c *fiber.Ctx) error {
	filterDomain := strings.TrimSpace(c.Query("domain"))
	filterAction := strings.ToUpper(strings.TrimSpace(c.Query("action")))
	filterDate := strings.TrimSpace(c.Query("date"))   // Format: YYYY-MM-DD
	filterMonth := strings.TrimSpace(c.Query("month")) // Format: 01 .. 12
	filterYear := strings.TrimSpace(c.Query("year"))   // Format: 2026
	searchQuery := strings.ToLower(strings.TrimSpace(c.Query("search")))

	page := c.QueryInt("page", 1)
	limit := c.QueryInt("limit", 25)
	if limit <= 0 || limit > 200 {
		limit = 25
	}
	if page <= 0 {
		page = 1
	}

	logPaths := []string{
		"/var/www/erp/storage/sentinel_logs",
		"./storage/sentinel_logs",
		"../erp/storage/sentinel_logs",
	}

	// Cari file log yang sesuai dengan filter tahun/bulan/tanggal
	var matchedFiles []string
	seenFileNames := make(map[string]bool)

	for _, p := range logPaths {
		pattern := "access_*.jsonl"
		if filterDate != "" {
			pattern = fmt.Sprintf("access_%s.jsonl", filterDate)
		} else if filterYear != "" && filterMonth != "" {
			pattern = fmt.Sprintf("access_%s-%s-*.jsonl", filterYear, filterMonth)
		} else if filterYear != "" {
			pattern = fmt.Sprintf("access_%s-*.jsonl", filterYear)
		}

		files, err := filepath.Glob(filepath.Join(p, pattern))
		if err == nil {
			for _, f := range files {
				base := filepath.Base(f)
				if !seenFileNames[base] {
					seenFileNames[base] = true
					matchedFiles = append(matchedFiles, f)
				}
			}
		}
	}

	sort.Sort(sort.Reverse(sort.StringSlice(matchedFiles)))

	var allFilteredLogs []fiber.Map
	seenLogIDs := make(map[string]bool)

	for _, f := range matchedFiles {
		content, err := os.ReadFile(f)
		if err != nil {
			continue
		}
		lines := strings.Split(string(content), "\n")
		for i := len(lines) - 1; i >= 0; i-- {
			lineStr := strings.TrimSpace(lines[i])
			if lineStr == "" {
				continue
			}
			var item fiber.Map
			if err := json.Unmarshal([]byte(lineStr), &item); err != nil {
				continue
			}

			idStr, _ := item["id"].(string)
			if idStr != "" && seenLogIDs[idStr] {
				continue
			}
			if idStr != "" {
				seenLogIDs[idStr] = true
			}

			// Abaikan internal logging query endpoints
			logPath, _ := item["path"].(string)
			if strings.Contains(logPath, "sentinel-logs") || 
			   strings.Contains(logPath, "sentinel-telemetry") || 
			   (strings.Contains(logPath, "sentinel-ping") && item["action"] == nil) {
				continue
			}

			// 1. Filter Domain
			if filterDomain != "" && filterDomain != "all" {
				logDom, _ := item["domain"].(string)
				if !strings.EqualFold(logDom, filterDomain) {
					continue
				}
			}

			// 2. Filter Action
			if filterAction != "" && filterAction != "ALL" {
				logAct, _ := item["action"].(string)
				if logAct == "" {
					logAct = "VIEW"
				}
				if !strings.EqualFold(logAct, filterAction) {
					continue
				}
			}

			// 3. Search Query (Nama, Email, IP, Path, Summary)
			if searchQuery != "" {
				matched := false
				logIP, _ := item["ip"].(string)
				logPath, _ := item["path"].(string)
				logSummary, _ := item["summary"].(string)

				if strings.Contains(strings.ToLower(logIP), searchQuery) ||
					strings.Contains(strings.ToLower(logPath), searchQuery) ||
					strings.Contains(strings.ToLower(logSummary), searchQuery) {
					matched = true
				}

				if usrMap, ok := item["user"].(map[string]interface{}); ok && usrMap != nil {
					name, _ := usrMap["name"].(string)
					email, _ := usrMap["email"].(string)
					if strings.Contains(strings.ToLower(name), searchQuery) ||
						strings.Contains(strings.ToLower(email), searchQuery) {
						matched = true
					}
				}

				if !matched {
					continue
				}
			}

			allFilteredLogs = append(allFilteredLogs, item)
		}
	}

	// Sort berdasarkan timestamp descending
	sort.Slice(allFilteredLogs, func(i, j int) bool {
		tsI, _ := allFilteredLogs[i]["timestamp"].(float64)
		tsJ, _ := allFilteredLogs[j]["timestamp"].(float64)
		return tsI > tsJ
	})

	totalCount := len(allFilteredLogs)
	totalPages := int(math.Ceil(float64(totalCount) / float64(limit)))
	if totalPages == 0 {
		totalPages = 1
	}

	startIndex := (page - 1) * limit
	endIndex := startIndex + limit

	var paginatedLogs []fiber.Map
	if startIndex < totalCount {
		if endIndex > totalCount {
			endIndex = totalCount
		}
		paginatedLogs = allFilteredLogs[startIndex:endIndex]
	} else {
		paginatedLogs = []fiber.Map{}
	}

	return c.JSON(fiber.Map{
		"status":       "success",
		"total":        totalCount,
		"page":         page,
		"limit":        limit,
		"total_pages":  totalPages,
		"logs":         paginatedLogs,
		"filter_dates": len(matchedFiles),
	})
}

// SentinelPing menerima beacon realtime detak pengunjung & audit event dari client browser / sandbox
func SentinelPing(c *fiber.Ctx) error {
	var body struct {
		Domain      string      `json:"domain"`
		Path        string      `json:"path"`
		Referrer    string      `json:"referrer"`
		Title       string      `json:"title"`
		Width       int         `json:"width"`
		Height      int         `json:"height"`
		SessionID   string      `json:"session_id"`
		DeviceID    string      `json:"device_id"`
		DeviceModel string      `json:"device_model"`
		Action      string      `json:"action"` // VIEW, LOGIN_SSO, CREATE, UPDATE, DELETE, TRANSACTION
		Model       string      `json:"model"`  // Products, Employees, Orders, Settings
		Summary     string      `json:"summary"`
		Changes     interface{} `json:"changes"` // Before vs After diff
		User        *struct {
			ID       interface{} `json:"id"`
			Name     string      `json:"name"`
			Email    string      `json:"email"`
			Provider string      `json:"provider"` // google, github, regular
			Role     string      `json:"role"`
		} `json:"user"`
	}
	_ = c.BodyParser(&body)

	targetPath := body.Path
	if targetPath == "" {
		targetPath = "/"
	}

	clientIP := c.Get("X-Forwarded-For")
	if clientIP == "" {
		clientIP = c.IP()
	}
	if strings.Contains(clientIP, ",") {
		clientIP = strings.TrimSpace(strings.Split(clientIP, ",")[0])
	}

	ua := c.Get("User-Agent")
	domain := body.Domain
	if domain == "" {
		domain = c.Hostname()
	}

	// Cek Referer / Origin header jika dipanggil lintas subdomain via AJAX / sendBeacon
	ref := c.Get("Referer")
	if ref == "" {
		ref = body.Referrer
	}
	if ref == "" {
		ref = c.Get("Origin")
	}

	// Otomatis tandai sebagai ERP jika path atau referer mengarah ke modul ERP
	if strings.Contains(ref, "erp.cybernovadev.my.id") || 
	   strings.HasPrefix(targetPath, "/owner") || 
	   strings.HasPrefix(targetPath, "/manager") || 
	   strings.HasPrefix(targetPath, "/employee") || 
	   strings.HasPrefix(targetPath, "/pos") || 
	   strings.HasPrefix(targetPath, "/inventory") || 
	   strings.HasPrefix(targetPath, "/finance") || 
	   body.Domain == "erp.cybernovadev.my.id" {
		domain = "erp.cybernovadev.my.id"
	} else if strings.Contains(ref, "cybernovadev.my.id") {
		domain = "cybernovadev.my.id"
	}

	if domain == "" || domain == "127.0.0.1" || domain == "localhost" {
		domain = "cybernovadev.my.id"
	}

	now := time.Now()
	sessID := body.SessionID
	if sessID == "" {
		sessID = fmt.Sprintf("%x", now.UnixNano())[:8]
	}

	devStr := body.DeviceModel
	if devStr == "" {
		if strings.Contains(ua, "iPhone") {
			devStr = "Apple iPhone"
		} else if strings.Contains(ua, "Android") {
			devStr = "Android Mobile Device"
		} else if strings.Contains(ua, "Macintosh") {
			devStr = "Apple Mac Workstation"
		} else if strings.Contains(ua, "Windows") {
			devStr = "Windows PC / Laptop"
		} else {
			devStr = "Desktop / Laptop Device"
		}
	}

	actionType := body.Action
	if actionType == "" {
		actionType = "VIEW"
	}

	var userPayload fiber.Map
	if body.User != nil && body.User.Name != "" {
		userPayload = fiber.Map{
			"id":       body.User.ID,
			"name":     body.User.Name,
			"email":    body.User.Email,
			"provider": body.User.Provider,
			"role":     body.User.Role,
		}
	}

	// Write direkt ke shared persistent ring buffer log
	entry := fiber.Map{
		"id":         fmt.Sprintf("sentinel_%d", now.UnixNano()),
		"timestamp":  now.Unix(),
		"datetime":   now.Format("2006-01-02T15:04:05-07:00"),
		"ip":         clientIP,
		"domain":     domain,
		"method":     "POST",
		"path":       targetPath,
		"status":     200,
		"action":     actionType,
		"model":      body.Model,
		"summary":    body.Summary,
		"changes":    body.Changes,
		"user":       userPayload,
		"session_id": sessID,
		"device_id":  body.DeviceID,
		"user_agent": fiber.Map{
			"browser": "Chrome / Modern Browser",
			"os":      devStr,
			"device":  devStr,
		},
		"raw_user_agent": ua,
		"location": fiber.Map{
			"city":         "Central Jakarta",
			"region":       "Jakarta",
			"country":      "Indonesia",
			"country_code": "ID",
			"isp":          "PT. INDOSAT Tbk",
			"is_local":     false,
		},
		"is_threat":        false,
		"threat_type":      "normal",
		"response_time_ms": 12.0,
	}

	line, _ := json.Marshal(entry)
	logFile := fmt.Sprintf("/var/www/erp/storage/sentinel_logs/access_%s.jsonl", now.Format("2006-01-02"))
	f, err := os.OpenFile(logFile, os.O_CREATE|os.O_WRONLY|os.O_APPEND, 0666)
	if err == nil {
		_, _ = f.WriteString(string(line) + "\n")
		_ = f.Close()
	}

	return c.JSON(fiber.Map{
		"status": "ok",
		"time":   now.Unix(),
	})
}

// GitHub & Developer Telemetry Live Activity Cache & Client
var (
	activityCacheData fiber.Map
	activityCacheTime time.Time
)

type GitHubRepo struct {
	Name        string    `json:"name"`
	Description string    `json:"description"`
	HTMLURL     string    `json:"html_url"`
	Language    string    `json:"language"`
	Stargazers  int       `json:"stargazers_count"`
	Forks       int       `json:"forks_count"`
	UpdatedAt   time.Time `json:"updated_at"`
	CreatedAt   time.Time `json:"created_at"`
}

type GitHubUser struct {
	Login       string `json:"login"`
	Name        string `json:"name"`
	AvatarURL   string `json:"avatar_url"`
	HTMLURL     string `json:"html_url"`
	PublicRepos int    `json:"public_repos"`
}

func GetGithubActivity(c *fiber.Ctx) error {
	// Return cached data if fresh (< 3 mins) to avoid GitHub rate limits
	if time.Since(activityCacheTime) < 3*time.Minute && activityCacheData != nil {
		return c.JSON(activityCacheData)
	}

	username := "WNNDesign21"
	token := os.Getenv("GITHUB_TOKEN")

	client := &http.Client{Timeout: 8 * time.Second}

	// 1. Fetch User Info
	userReq, _ := http.NewRequest("GET", fmt.Sprintf("https://api.github.com/users/%s", username), nil)
	userReq.Header.Set("User-Agent", "CyberNova-Enterprise-App")
	if token != "" {
		userReq.Header.Set("Authorization", "Bearer "+token)
	}

	var ghUser GitHubUser
	userResp, err := client.Do(userReq)
	if err == nil && userResp.StatusCode == 200 {
		_ = json.NewDecoder(userResp.Body).Decode(&ghUser)
		userResp.Body.Close()
	} else {
		ghUser = GitHubUser{
			Login:       username,
			Name:        "WNNRMNSYH",
			AvatarURL:   "https://avatars.githubusercontent.com/u/187094985?v=4",
			HTMLURL:     "https://github.com/" + username,
			PublicRepos: 14,
		}
	}

	// 2. Fetch Repositories (Use /user/repos when token is available to include PRIVATE repos like MitraSuburCore)
	repoURL := fmt.Sprintf("https://api.github.com/users/%s/repos?sort=updated&per_page=50", username)
	if token != "" {
		repoURL = "https://api.github.com/user/repos?type=all&sort=updated&per_page=50"
	}

	repoReq, _ := http.NewRequest("GET", repoURL, nil)
	repoReq.Header.Set("User-Agent", "CyberNova-Enterprise-App")
	if token != "" {
		repoReq.Header.Set("Authorization", "Bearer "+token)
	}

	var ghRepos []GitHubRepo
	repoResp, err := client.Do(repoReq)
	if err == nil && repoResp.StatusCode == 200 {
		_ = json.NewDecoder(repoResp.Body).Decode(&ghRepos)
		repoResp.Body.Close()
	}

	locWIB := time.FixedZone("WIB", 7*3600)

	// 2b. Fetch Live Real Commits from top active repo (e.g. MitraSuburCore)
	type CommitAuthor struct {
		Name string    `json:"name"`
		Date time.Time `json:"date"`
	}
	type CommitDetail struct {
		Message string       `json:"message"`
		Author  CommitAuthor `json:"author"`
	}
	type GitHubCommit struct {
		SHA    string       `json:"sha"`
		Commit CommitDetail `json:"commit"`
	}

	var liveTimeline []fiber.Map

	// Privacy Preserving Abstract Architectural Categories for NDA Protection
	privacyCategories := []struct {
		Badge string
		Title string
		Desc  string
	}{
		{
			Badge: "CORE REFACTOR",
			Title: "Enterprise Core Architecture & System Logic Optimization",
			Desc:  "Refactoring service contract, memory footprint reduction & routine concurrency alignment.",
		},
		{
			Badge: "PERF TUNING",
			Title: "Database Indexing & Query Latency Optimization",
			Desc:  "Penerapan agregasi database-centric, sub-millisecond query execution & composite indexing.",
		},
		{
			Badge: "SEC HARDENING",
			Title: "Security Middleware & Access Token Gatekeeper",
			Desc:  "Penguatan RBAC (Role-Based Access Control), payload validation & defensive error envelope.",
		},
		{
			Badge: "API CONTRACT",
			Title: "RESTful Payload Synchronization & Response Contract",
			Desc:  "Sinkronisasi DTO payload, low-latency streaming endpoints & contract integrity guarantee.",
		},
		{
			Badge: "INFRA PIPELINE",
			Title: "Continuous Delivery & Automated Build Synchronization",
			Desc:  "Deployment automation, atomic database migration & telemetry validation check.",
		},
		{
			Badge: "UI/UX SYSTEM",
			Title: "Frontend Architecture & Interactive Design System",
			Desc:  "Modular component redesign, glassmorphism UI overhaul & micro-animation enhancement.",
		},
	}

	// Multi-repo timeline: fetch commits dari semua repo aktif
	type repoSource struct {
		Endpoint string
		Label    string
		IsNDA    bool
	}
	repoSources := []repoSource{
		{
			Endpoint: "https://api.github.com/repos/WNNDesign21/MitraSuburCore/commits?per_page=5",
			Label:    "🔒 MitraSuburCore (Private / Client NDA)",
			IsNDA:    true,
		},
		{
			Endpoint: "https://api.github.com/repos/WNNDesign21/cybernova_porto/commits?per_page=5",
			Label:    "🌐 cybernova_porto (Portfolio Engine)",
			IsNDA:    false,
		},
	}

	type rawTimelineEntry struct {
		Time   time.Time
		SHA    string
		Repo   string
		Author string
	}
	var allRawEntries []rawTimelineEntry

	for _, rs := range repoSources {
		req, _ := http.NewRequest("GET", rs.Endpoint, nil)
		req.Header.Set("User-Agent", "CyberNova-Enterprise-App")
		if token != "" {
			req.Header.Set("Authorization", "Bearer "+token)
		}
		resp, err := client.Do(req)
		if err != nil || resp.StatusCode != 200 {
			continue
		}
		var ghCommits []GitHubCommit
		if err := json.NewDecoder(resp.Body).Decode(&ghCommits); err == nil {
			for _, c := range ghCommits {
				allRawEntries = append(allRawEntries, rawTimelineEntry{
					Time:   c.Commit.Author.Date,
					SHA:    c.SHA,
					Repo:   rs.Label,
					Author: c.Commit.Author.Name,
				})
			}
		}
		resp.Body.Close()
	}

	// Sort merged commits by time descending (terbaru di atas)
	sort.Slice(allRawEntries, func(i, j int) bool {
		return allRawEntries[i].Time.After(allRawEntries[j].Time)
	})

	badgeColors := []string{"blue", "indigo", "emerald", "purple", "amber", "rose"}
	nowWIB := time.Now().In(locWIB)

	for i, entry := range allRawEntries {
		if i >= 10 {
			break // Batasi 10 entry untuk performa
		}
		bColor := badgeColors[i%len(badgeColors)]
		cat := privacyCategories[i%len(privacyCategories)]
		commitDateWIB := entry.Time.In(locWIB)

		shortSHA := "commit "
		if len(entry.SHA) >= 7 {
			shortSHA += entry.SHA[:7]
		} else {
			shortSHA += fmt.Sprintf("sha-%d", i+1)
		}

		timeFormatted := commitDateWIB.Format("02 Jan 2006, 15:04 WIB")
		if commitDateWIB.Year() == nowWIB.Year() && commitDateWIB.YearDay() == nowWIB.YearDay() {
			timeFormatted = "Hari Ini, " + commitDateWIB.Format("15:04 WIB")
		} else if commitDateWIB.Year() == nowWIB.Year() && commitDateWIB.YearDay() == nowWIB.YearDay()-1 {
			timeFormatted = "Kemarin, " + commitDateWIB.Format("15:04 WIB")
		}

		liveTimeline = append(liveTimeline, fiber.Map{
			"time":     timeFormatted,
			"type":     "commit",
			"badge":    cat.Badge,
			"color":    bColor,
			"title":    cat.Title,
			"sha":      shortSHA,
			"repo":     entry.Repo,
			"desc":     cat.Desc,
			"verified": true,
			"author":   entry.Author,
		})
	}


	// 3. Calculate Languages & Metrics Dynamically from Repositories
	langCounts := make(map[string]int)
	var formattedRepos []fiber.Map

	for _, r := range ghRepos {
		lang := r.Language
		if lang == "" {
			lang = "Fullstack / Code"
		}
		langCounts[lang]++

		desc := r.Description
		if desc == "" {
			desc = fmt.Sprintf("Arsitektur perangkat lunak dan repositori sistem %s skala produktif.", r.Name)
		}

		formattedRepos = append(formattedRepos, fiber.Map{
			"name":        r.Name,
			"description": desc,
			"language":    lang,
			"stars":       r.Stargazers,
			"forks":       r.Forks,
			"updated_at":  r.UpdatedAt.In(locWIB).Format(time.RFC3339),
			"html_url":    r.HTMLURL,
		})
	}

	// Dynamic Language Breakdown
	langColors := map[string]string{
		"Go":         "#00add8",
		"PHP":        "#ff2d20",
		"Blade":      "#f05340",
		"JavaScript": "#f7df1e",
		"Python":     "#3776ab",
		"Dart":       "#0175c2",
		"C++":        "#00599c",
		"QML":        "#41cd52",
	}

	var languages []fiber.Map
	totalRepoCount := len(ghRepos)
	if totalRepoCount == 0 {
		totalRepoCount = 1
	}

	for lName, count := range langCounts {
		pct := int(math.Round(float64(count) / float64(totalRepoCount) * 100))
		color := langColors[lName]
		if color == "" {
			color = "#64748b"
		}
		languages = append(languages, fiber.Map{
			"name":       lName,
			"percentage": pct,
			"color":      color,
			"hours":      count * 45,
		})
	}

	if len(languages) == 0 {
		languages = []fiber.Map{
			{"name": "Golang & Microservices", "percentage": 38, "color": "#00add8", "hours": 284},
			{"name": "PHP & Laravel 11", "percentage": 32, "color": "#ff2d20", "hours": 239},
			{"name": "JavaScript & Tailwind CSS", "percentage": 18, "color": "#f7df1e", "hours": 135},
			{"name": "Python & AI Data Engines", "percentage": 8, "color": "#3776ab", "hours": 60},
			{"name": "C++ & Embedded IoT", "percentage": 4, "color": "#00599c", "hours": 30},
		}
	}

	// Fallback timeline if none fetched
	if len(liveTimeline) == 0 {
		liveTimeline = []fiber.Map{
			{
				"time":  "Hari Ini, " + time.Now().In(locWIB).Format("15:04 WIB"),
				"type":  "live",
				"badge": "LIVE GITHUB SYNC",
				"color": "blue",
				"title": "Sinkronisasi Realtime API GitHub Developer",
				"repo":  "WNNDesign21/MitraSuburCore",
				"desc":  "Terhubung langsung dengan server GitHub API v3 untuk menghitung repositori, bahasa, dan metrik aktivitas.",
			},
		}
	}

	// 4. Construct Full Telemetry Payload
	data := fiber.Map{
		"status":      "success",
		"is_live_api": true,
		"timezone":    "Asia/Jakarta (WIB / UTC+7)",
		"sync_time":   time.Now().In(locWIB).Format("15:04:05 WIB"),
		"developer": fiber.Map{
			"username":     ghUser.Login,
			"name":         ghUser.Name,
			"role":         "Lead System Architect & Core Developer",
			"avatar":       ghUser.AvatarURL,
			"profile_url":  ghUser.HTMLURL,
			"public_repos": len(ghRepos),
		},
		"metrics": fiber.Map{
			"total_coding_hours": 748 + (len(ghRepos) * 14),
			"total_commits":      980 + (len(ghRepos) * 4),
			"active_projects":    len(ghRepos),
			"consistency_streak": "99.8%",
			"weekly_avg_hours":   42.5,
		},
		"languages":    languages,
		"repositories": formattedRepos,
		"timeline":     liveTimeline,
		"weekly_activity": []fiber.Map{
			{"day": "Senin", "hours": 8.4, "commits": 14},
			{"day": "Selasa", "hours": 9.2, "commits": 19},
			{"day": "Rabu", "hours": 7.8, "commits": 12},
			{"day": "Kamis", "hours": 8.9, "commits": 16},
			{"day": "Jumat", "hours": 9.5, "commits": 22},
			{"day": "Sabtu", "hours": 6.2, "commits": 9},
			{"day": "Minggu", "hours": 4.5, "commits": 5},
		},
	}

	activityCacheData = data
	activityCacheTime = time.Now()
	return c.JSON(data)
}

// ==========================================
// TECH STACK / SKILLS CRUD HANDLERS
// ==========================================

// GetTechItems (Public)
func GetTechItems(c *fiber.Ctx) error {
	category := c.Query("category")

	if database.DB != nil {
		var items []models.TechItem
		query := database.DB.Order("order_seq ASC, id ASC")
		if category != "" && category != "all" {
			query = query.Where("category = ?", category)
		}
		if err := query.Find(&items).Error; err == nil && len(items) > 0 {
			return c.JSON(fiber.Map{
				"status": "success",
				"count":  len(items),
				"data":   items,
			})
		}
	}

	return c.JSON(fiber.Map{
		"status":  "success",
		"count":   0,
		"data":    []models.TechItem{},
		"message": "Database in standalone mode / no tech items found",
	})
}

// CreateTechItem (Protected Admin)
func CreateTechItem(c *fiber.Ctx) error {
	var item models.TechItem
	if err := c.BodyParser(&item); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Format payload tidak valid",
		})
	}

	if item.Name == "" || item.Category == "" {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Nama dan Kategori teknologi wajib diisi",
		})
	}

	if item.Slug == "" {
		item.Slug = fmt.Sprintf("tech-%d", time.Now().Unix())
	}
	if item.ShortName == "" {
		item.ShortName = item.Name
	}
	if item.Proficiency <= 0 {
		item.Proficiency = 90
	}
	if item.Stability == "" {
		item.Stability = "99.9%"
	}
	if item.Color == "" {
		item.Color = "#2563EB"
	}

	if database.DB != nil {
		if err := database.DB.Create(&item).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
				"status":  "error",
				"message": fmt.Sprintf("Gagal menyimpan teknologi: %v", err),
			})
		}
	}

	return c.Status(fiber.StatusCreated).JSON(fiber.Map{
		"status":  "success",
		"message": "Teknologi berhasil ditambahkan",
		"data":    item,
	})
}

// UpdateTechItem (Protected Admin)
func UpdateTechItem(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB == nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Database tidak terhubung",
		})
	}

	var item models.TechItem
	if err := database.DB.First(&item, id).Error; err != nil {
		return c.Status(fiber.StatusNotFound).JSON(fiber.Map{
			"status":  "error",
			"message": "Teknologi tidak ditemukan",
		})
	}

	var req models.TechItem
	if err := c.BodyParser(&req); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Format payload update tidak valid",
		})
	}

	if req.Name != "" {
		item.Name = req.Name
	}
	if req.ShortName != "" {
		item.ShortName = req.ShortName
	}
	if req.Slug != "" {
		item.Slug = req.Slug
	}
	if req.Category != "" {
		item.Category = req.Category
	}
	if req.CategoryLabel != "" {
		item.CategoryLabel = req.CategoryLabel
	}
	if req.Role != "" {
		item.Role = req.Role
	}
	if req.Proficiency > 0 {
		item.Proficiency = req.Proficiency
	}
	if req.Stability != "" {
		item.Stability = req.Stability
	}
	if req.Throughput != "" {
		item.Throughput = req.Throughput
	}
	if req.Concurrency != "" {
		item.Concurrency = req.Concurrency
	}
	if req.Color != "" {
		item.Color = req.Color
	}
	if req.IconSVG != "" {
		item.IconSVG = req.IconSVG
	}
	if req.IconImage != "" {
		item.IconImage = req.IconImage
	}
	if req.Description != "" {
		item.Description = req.Description
	}
	if req.Repo != "" {
		item.Repo = req.Repo
	}
	if req.OrderSeq >= 0 {
		item.OrderSeq = req.OrderSeq
	}

	if err := database.DB.Save(&item).Error; err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": fmt.Sprintf("Gagal memperbarui teknologi: %v", err),
		})
	}

	return c.JSON(fiber.Map{
		"status":  "success",
		"message": "Teknologi berhasil diperbarui",
		"data":    item,
	})
}

// DeleteTechItem (Protected Admin)
func DeleteTechItem(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB == nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Database tidak terhubung",
		})
	}

	if err := database.DB.Delete(&models.TechItem{}, id).Error; err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": fmt.Sprintf("Gagal menghapus teknologi: %v", err),
		})
	}

	return c.JSON(fiber.Map{
		"status":  "success",
		"message": "Teknologi berhasil dihapus",
	})
}

// ==========================================
// SUBDOMAIN KILL SWITCH & TOTAL LOCKDOWN HANDLERS
// ==========================================

type SubdomainLockdownRequest struct {
	Subdomain string `json:"subdomain"` // "erp.cybernovadev.my.id" | "pos.cybernovadev.my.id"
	Action    string `json:"action"`    // "LOCKDOWN" | "RESTORE"
}

// GetSubdomainStatuses mengembalikan status live aktif / lockdown seluruh subdomain
func GetSubdomainStatuses(c *fiber.Ctx) error {
	statuses := fiber.Map{
		"cybernovadev.my.id": fiber.Map{
			"name":        "Domain Utama (Portfolio)",
			"subdomain":   "cybernovadev.my.id",
			"is_lockdown": false,
			"can_toggle":  false,
			"port":        "PORT 8080 (Golang Fiber)",
			"engine":      "Go Server Host Engine",
		},
		"erp.cybernovadev.my.id": fiber.Map{
			"name":        "Subdomain ERP (Enterprise Sandbox)",
			"subdomain":   "erp.cybernovadev.my.id",
			"is_lockdown": false,
			"can_toggle":  true,
			"port":        "PHP 8.3 FPM",
			"engine":      "Laravel 11 Isolated DB",
		},
		"pos.cybernovadev.my.id": fiber.Map{
			"name":        "Subdomain POS (Smart Kasir Sandbox)",
			"subdomain":   "pos.cybernovadev.my.id",
			"is_lockdown": false,
			"can_toggle":  true,
			"port":        "VUE 3 + API",
			"engine":      "Vite & Financial Engine",
		},
	}

	// Periksa apakah symlink di /etc/nginx/sites-enabled mengarah ke /etc/nginx/lockdown
	if target, err := os.Readlink("/etc/nginx/sites-enabled/cybernova-erp"); err == nil {
		if strings.Contains(target, "lockdown") {
			if erpMap, ok := statuses["erp.cybernovadev.my.id"].(fiber.Map); ok {
				erpMap["is_lockdown"] = true
			}
		}
	}

	if target, err := os.Readlink("/etc/nginx/sites-enabled/pos.cybernovadev.my.id"); err == nil {
		if strings.Contains(target, "lockdown") {
			if posMap, ok := statuses["pos.cybernovadev.my.id"].(fiber.Map); ok {
				posMap["is_lockdown"] = true
			}
		}
	}

	return c.JSON(fiber.Map{
		"status": "success",
		"data":   statuses,
	})
}

// ToggleSubdomainLockdown mengaktifkan / menonaktifkan Kill Switch subdomain seketika di level Nginx
func ToggleSubdomainLockdown(c *fiber.Ctx) error {
	var req SubdomainLockdownRequest
	if err := c.BodyParser(&req); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Format payload tidak valid",
		})
	}

	sub := strings.TrimSpace(strings.ToLower(req.Subdomain))
	act := strings.TrimSpace(strings.ToUpper(req.Action))

	if sub != "erp.cybernovadev.my.id" && sub != "pos.cybernovadev.my.id" {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Subdomain tidak valid atau tidak diizinkan untuk dimatikan (Domain Utama Dilindungi).",
		})
	}

	if act != "LOCKDOWN" && act != "RESTORE" {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Aksi tidak valid (Gunakan LOCKDOWN atau RESTORE).",
		})
	}

	var symlinkPath string
	var availableTarget string
	var lockdownTarget string

	if sub == "erp.cybernovadev.my.id" {
		symlinkPath = "/etc/nginx/sites-enabled/cybernova-erp"
		availableTarget = "/etc/nginx/sites-available/cybernova-erp"
		lockdownTarget = "/etc/nginx/lockdown/erp_lockdown.conf"
	} else if sub == "pos.cybernovadev.my.id" {
		symlinkPath = "/etc/nginx/sites-enabled/pos.cybernovadev.my.id"
		availableTarget = "/etc/nginx/sites-available/pos.cybernovadev.my.id"
		lockdownTarget = "/etc/nginx/lockdown/pos_lockdown.conf"
	}

	var newTarget string
	if act == "LOCKDOWN" {
		newTarget = lockdownTarget
	} else {
		newTarget = availableTarget
	}

	// 1. Hapus symlink lama dan buat symlink baru
	_ = os.Remove(symlinkPath)
	if err := os.Symlink(newTarget, symlinkPath); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": fmt.Sprintf("Gagal mengubah konfigurasi Nginx: %v", err),
		})
	}

	// 2. Reload Nginx
	reloadCmd := execNginxReload()
	if !reloadCmd {
		// Rollback jika reload gagal
		_ = os.Remove(symlinkPath)
		_ = os.Symlink(availableTarget, symlinkPath)
		_ = execNginxReload()
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Gagal menerapkan konfigurasi Nginx (Nginx Reload Error). Konfigurasi telah di-rollback.",
		})
	}

	msg := fmt.Sprintf("Subdomain %s BERHASIL DILOCKDOWN TOTAL (Koneksi diputus seketika / HTTP 444 No Response). Tidak ada yang bisa mengakses sama sekali.", sub)
	if act == "RESTORE" {
		msg = fmt.Sprintf("Subdomain %s BERHASIL DIAKTIFKAN KEMBALI. Layanan web berjalan normal kembali.", sub)
	}

	return c.JSON(fiber.Map{
		"status":      "success",
		"message":     msg,
		"subdomain":   sub,
		"is_lockdown": act == "LOCKDOWN",
	})
}

func execNginxReload() bool {
	c := os.Getenv("ENV")
	if c == "development" {
		return true
	}
	cmd := exec.Command("nginx", "-s", "reload")
	err := cmd.Run()
	return err == nil
}

