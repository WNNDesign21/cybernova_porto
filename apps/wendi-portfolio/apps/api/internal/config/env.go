package config

import (
	"os"

	"github.com/joho/godotenv"
)

// Config defines validated application parameters
type Config struct {
	Port           string
	DBHost         string
	DBPort         string
	DBName         string
	DBUser         string
	DBPassword     string
	JWTSecret      string
	Environment    string
	PublicAPIURL   string
	InternalAPIURL string
}

// Load pulls configuration from .env and environment variables
func Load() *Config {
	_ = godotenv.Load() // Mengabaikan error jika .env sudah di-inject lewat container

	return &Config{
		Port:           getEnv("PORT", "8080"),
		DBHost:         getEnv("DB_HOST", "mysql-db"),
		DBPort:         getEnv("DB_PORT", "3306"),
		DBName:         getEnv("DB_NAME", "monolith_db"),
		DBUser:         getEnv("DB_USER", "monolith_user"),
		DBPassword:     getEnv("DB_PASSWORD", "MonolithSuperSecurePass2026!"),
		JWTSecret:      getEnv("JWT_SECRET", "f43b7d1c684079819ee1878b277b0d2d3a778e5f6a9e1d82f3479b1d556e8a0c"),
		Environment:    getEnv("ENVIRONMENT", "production"),
		PublicAPIURL:   getEnv("PUBLIC_API_URL", "http://localhost:8080"),
		InternalAPIURL: getEnv("INTERNAL_API_URL", "http://go-api:8080"),
	}
}

func getEnv(key, fallback string) string {
	if val, ok := os.LookupEnv(key); ok {
		return val
	}
	return fallback
}
