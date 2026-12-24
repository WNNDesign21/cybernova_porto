package middleware

import (
	"sync"
	"time"

	"github.com/gofiber/fiber/v3"
)

type clientBucket struct {
	tokens     float64
	lastRefill time.Time
}

// MemoryRateLimiter implements an ultra-low overhead Leaky-Bucket limiter
type MemoryRateLimiter struct {
	mu         sync.Mutex
	clients    map[string]*clientBucket
	maxTokens  float64
	refillRate float64 // tokens per second
}

// NewRateLimiter creates limiter instance (e.g., 30 req/min => max 30, 0.5 refill/sec)
func NewRateLimiter(maxRequests float64, perDuration time.Duration) *MemoryRateLimiter {
	limiter := &MemoryRateLimiter{
		clients:    make(map[string]*clientBucket),
		maxTokens:  maxRequests,
		refillRate: maxRequests / perDuration.Seconds(),
	}

	// Purge stale IP buckets periodically to protect memory
	go func() {
		for {
			time.Sleep(5 * time.Minute)
			limiter.mu.Lock()
			cutoff := time.Now().Add(-10 * time.Minute)
			for ip, bucket := range limiter.clients {
				if bucket.lastRefill.Before(cutoff) {
					delete(limiter.clients, ip)
				}
			}
			limiter.mu.Unlock()
		}
	}()

	return limiter
}

// Guard returns a Fiber middleware enforcing rate limits
func (l *MemoryRateLimiter) Guard() fiber.Handler {
	return func(c fiber.Ctx) error {
		ip := c.IP()
		now := time.Now()

		l.mu.Lock()
		bucket, exists := l.clients[ip]
		if !exists {
			bucket = &clientBucket{
				tokens:     l.maxTokens - 1,
				lastRefill: now,
			}
			l.clients[ip] = bucket
			l.mu.Unlock()
			return c.Next()
		}

		// Calculate tokens replenished
		elapsed := now.Sub(bucket.lastRefill).Seconds()
		bucket.tokens += elapsed * l.refillRate
		if bucket.tokens > l.maxTokens {
			bucket.tokens = l.maxTokens
		}
		bucket.lastRefill = now

		if bucket.tokens < 1.0 {
			l.mu.Unlock()
			return c.Status(fiber.StatusTooManyRequests).JSON(fiber.Map{
				"success": false,
				"error":   "Rate limit exceeded (30 req/min). Connection throttled.",
			})
		}

		bucket.tokens -= 1.0
		l.mu.Unlock()
		return c.Next()
	}
}
