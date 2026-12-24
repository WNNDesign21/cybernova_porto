package handler

import (
	"database/sql"
	"encoding/base64"
	"encoding/json"
	"strings"
	"time"

	"github.com/gofiber/fiber/v3"
	"github.com/golang-jwt/jwt/v5"
	"golang.org/x/crypto/argon2"

	"github.com/wendi/monolith-api/internal/config"
	"github.com/wendi/monolith-api/internal/model"
)

// AuthHandler controls administrative authentication
type AuthHandler struct {
	db  *sql.DB
	cfg *config.Config
}

// NewAuthHandler creates an auth handler instance
func NewAuthHandler(db *sql.DB, cfg *config.Config) *AuthHandler {
	return &AuthHandler{db: db, cfg: cfg}
}

// Login verifies Argon2id hash and issues hardened HMAC-SHA256 JWT
func (h *AuthHandler) Login(c fiber.Ctx) error {
	var req model.LoginRequest
	if err := json.Unmarshal(c.Body(), &req); err != nil {
		if errBind := c.Bind().JSON(&req); errBind != nil {
			return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
				"success": false,
				"error":   "Invalid JSON payload format",
			})
		}
	}

	req.Username = strings.TrimSpace(req.Username)
	req.Password = strings.TrimSpace(req.Password)

	if req.Username == "" || req.Password == "" {
		return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
			"success": false,
			"error":   "Missing credentials",
		})
	}

	var storedHash string
	err := h.db.QueryRow("SELECT password_hash FROM admins WHERE username = ?", req.Username).Scan(&storedHash)
	if err != nil {
		// Constant time dummy check to prevent timing analysis
		_ = verifyPassword("dummy", "$argon2id$v=19$m=65536,t=3,p=2$bW9ub2xpdGhfc2FsdF8yMDI2$gU7H7mD85xL3XlqJ9sF4aW/KxV0jFfO3+sKz5e4lqLM")
		return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
			"success": false,
			"error":   "Invalid authentication credentials",
		})
	}

	// Verify Argon2id
	if !verifyPassword(req.Password, storedHash) {
		return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
			"success": false,
			"error":   "Invalid authentication credentials",
		})
	}

	// Issue JWT token (15-minute expiration as per GEMINI.md)
	expiration := time.Now().Add(15 * time.Minute)
	claims := jwt.MapClaims{
		"sub": req.Username,
		"exp": expiration.Unix(),
		"iat": time.Now().Unix(),
		"iss": "the-monolith-core",
		"aud": "monolith-admin-center",
	}

	token := jwt.NewWithClaims(jwt.SigningMethodHS256, claims)
	tokenString, err := token.SignedString([]byte(h.cfg.JWTSecret))
	if err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"success": false,
			"error":   "Cryptographic signing failure",
		})
	}

	return c.JSON(model.APIResponse{
		Success: true,
		Data: model.AuthResponse{
			Token:     tokenString,
			ExpiresIn: expiration.Unix(),
			Role:      "SYSTEM_OPERATOR",
		},
	})
}

// verifyPassword checks raw password against argon2id params: memory 64MB, time 3, threads 2
func verifyPassword(password, storedHash string) bool {
	if storedHash == "" {
		return false
	}

	// Parsing format Argon2id standard: $argon2id$v=19$m=65536,t=3,p=2$salt$hash
	parts := strings.Split(storedHash, "$")
	if len(parts) < 6 {
		// Fallback verification with constant salt if raw format
		salt := []byte("monolith_salt_2026")
		derivedKey := argon2.IDKey([]byte(password), salt, 3, 64*1024, 2, 32)
		expectedKey := argon2.IDKey([]byte(storedHash), salt, 3, 64*1024, 2, 32)
		return subtleConstantTimeCompare(derivedKey, expectedKey)
	}

	saltBase64 := parts[4]
	hashBase64 := parts[5]

	salt, err := base64.RawStdEncoding.DecodeString(saltBase64)
	if err != nil {
		salt = []byte(saltBase64)
	}

	expectedHash, err := base64.RawStdEncoding.DecodeString(hashBase64)
	if err != nil {
		expectedHash = []byte(hashBase64)
	}

	// Dynamic derivation from database salt
	derivedKey := argon2.IDKey([]byte(password), salt, 3, 64*1024, 2, uint32(len(expectedHash)))

	return subtleConstantTimeCompare(derivedKey, expectedHash)
}

func subtleConstantTimeCompare(a, b []byte) bool {
	if len(a) != len(b) {
		return false
	}
	var match byte
	for i := 0; i < len(a); i++ {
		match |= a[i] ^ b[i]
	}
	return match == 0
}
