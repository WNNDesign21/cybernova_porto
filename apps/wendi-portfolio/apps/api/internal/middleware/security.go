package middleware

import (
	"github.com/gofiber/fiber/v3"
)

// SecurityHeaders enforces rigid security and privacy boundaries
func SecurityHeaders() fiber.Handler {
	return func(c fiber.Ctx) error {
		// Content Security Policy
		c.Set("Content-Security-Policy", "default-src 'self'; script-src 'self' 'unsafe-eval' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; connect-src 'self' *; font-src 'self' data:;")
		c.Set("X-Frame-Options", "DENY")
		c.Set("X-Content-Type-Options", "nosniff")
		c.Set("Referrer-Policy", "strict-origin-when-cross-origin")
		c.Set("Permissions-Policy", "camera=(), microphone=(), geolocation=()")
		c.Set("X-XSS-Protection", "1; mode=block")

		// High-efficiency Edge / In-Memory Cache Headers
		if c.Method() == fiber.MethodGet {
			c.Set("Cache-Control", "public, max-age=60, stale-while-revalidate=300")
		} else {
			c.Set("Cache-Control", "no-store, no-cache, must-revalidate, proxy-revalidate")
		}

		// Micro-latency response indicator
		c.Set("X-Powered-By", "The-Monolith-Go-Core")

		// Strict body limit drop (16 KB max for standard requests)
		if c.Method() == fiber.MethodPost || c.Method() == fiber.MethodPatch || c.Method() == fiber.MethodPut {
			if len(c.Body()) > 16*1024 {
				return c.Status(fiber.StatusRequestEntityTooLarge).JSON(fiber.Map{
					"success": false,
					"error":   "Payload exceeds 16KB perimeter limit",
				})
			}
		}

		return c.Next()
	}
}
