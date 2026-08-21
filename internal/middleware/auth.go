package middleware

import (
	"os"
	"strings"
	"time"

	"cybernova-portfolio/internal/database"
	"cybernova-portfolio/internal/models"

	"github.com/gofiber/fiber/v2"
	"github.com/golang-jwt/jwt/v5"
)

func Protected() fiber.Handler {
	return func(c *fiber.Ctx) error {
		authHeader := c.Get("Authorization")
		if authHeader == "" {
			return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
				"error": "Missing or invalid authorization header",
			})
		}

		parts := strings.Split(authHeader, " ")
		if len(parts) != 2 || parts[0] != "Bearer" {
			return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
				"error": "Invalid token format, expected 'Bearer <token>'",
			})
		}

		tokenString := parts[1]
		secret := os.Getenv("JWT_SECRET")
		if secret == "" {
			secret = "cybernova-super-secret-key-2026"
		}

		token, err := jwt.Parse(tokenString, func(token *jwt.Token) (interface{}, error) {
			if _, ok := token.Method.(*jwt.SigningMethodHMAC); !ok {
				return nil, fiber.ErrUnauthorized
			}
			return []byte(secret), nil
		})

		if err != nil || !token.Valid {
			return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
				"error": "Unauthorized or expired token",
			})
		}

		claims, ok := token.Claims.(jwt.MapClaims)
		if !ok {
			return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
				"error": "Invalid token claims",
			})
		}

		// Validasi Server-Side Session Token di Database
		sessionToken, hasSession := claims["session_token"].(string)
		if hasSession && sessionToken != "" && database.DB != nil {
			var session models.UserSession
			if err := database.DB.Where("session_token = ? AND is_revoked = ? AND expires_at > ?", sessionToken, false, time.Now()).First(&session).Error; err != nil {
				return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
					"error": "Sesi telah berakhir atau dicabut (Revoked). Silakan login ulang.",
				})
			}
		}

		c.Locals("user_id", claims["id"])
		c.Locals("username", claims["username"])
		c.Locals("role", claims["role"])
		c.Locals("is_admin", claims["is_admin"])
		c.Locals("session_token", sessionToken)

		return c.Next()
	}
}

// IsSessionValid mengecek apakah session token di cookie/database masih aktif dan valid
func isSessionActive(c *fiber.Ctx) bool {
	cookieToken := c.Cookies("cybernova_session")
	if cookieToken == "" || database.DB == nil {
		return false
	}
	var session models.UserSession
	err := database.DB.Where("session_token = ? AND is_revoked = ? AND expires_at > ?", cookieToken, false, time.Now()).First(&session).Error
	return err == nil
}

// AdminPageGuard melindungi rute HTML (/admin/dashboard) di level server
// Jika user belum login / session tidak valid, SERVER LANGSUNG REDIRECT ke /admin/login tanpa mengirimkan HTML dashboard sama sekali.
func AdminPageGuard() fiber.Handler {
	return func(c *fiber.Ctx) error {
		if !isSessionActive(c) {
			// Cegah caching pada halaman terproteksi
			c.Set("Cache-Control", "no-store, no-cache, must-revalidate, proxy-revalidate")
			c.Set("Pragma", "no-cache")
			c.Set("Expires", "0")
			return c.Redirect("/admin/login", fiber.StatusSeeOther)
		}

		c.Set("Cache-Control", "no-store, no-cache, must-revalidate, proxy-revalidate")
		c.Set("Pragma", "no-cache")
		c.Set("Expires", "0")
		return c.Next()
	}
}

// GuestOnlyGuard melindungi rute login (/admin/login) di level server
// Jika user SUDAH login dan memiliki session aktif, SERVER LANGSUNG REDIRECT ke /admin/dashboard
func GuestOnlyGuard() fiber.Handler {
	return func(c *fiber.Ctx) error {
		if isSessionActive(c) {
			c.Set("Cache-Control", "no-store, no-cache, must-revalidate, proxy-revalidate")
			return c.Redirect("/admin/dashboard", fiber.StatusSeeOther)
		}
		c.Set("Cache-Control", "no-store, no-cache, must-revalidate, proxy-revalidate")
		return c.Next()
	}
}
