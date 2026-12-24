package database

import (
	"database/sql"
	"fmt"
	"log"
	"time"

	_ "github.com/go-sql-driver/mysql"
	"github.com/wendi/monolith-api/internal/config"
)

// ConnectMySQL initializes hardened connection pool with strict SLA limits
func ConnectMySQL(cfg *config.Config) (*sql.DB, error) {
	var dsn string
	if cfg.DBPassword != "" {
		dsn = fmt.Sprintf("%s:%s@tcp(%s:%s)/%s?parseTime=true&loc=Local&interpolateParams=true&timeout=5s&readTimeout=2s&writeTimeout=2s",
			cfg.DBUser,
			cfg.DBPassword,
			cfg.DBHost,
			cfg.DBPort,
			cfg.DBName,
		)
	} else {
		dsn = fmt.Sprintf("%s@tcp(%s:%s)/%s?parseTime=true&loc=Local&interpolateParams=true&timeout=5s&readTimeout=2s&writeTimeout=2s",
			cfg.DBUser,
			cfg.DBHost,
			cfg.DBPort,
			cfg.DBName,
		)
	}

	db, err := sql.Open("mysql", dsn)
	if err != nil {
		return nil, fmt.Errorf("failed to open mysql pool: %w", err)
	}

	// High-efficiency connection pooling
	db.SetMaxOpenConns(50)
	db.SetMaxIdleConns(25)
	db.SetConnMaxLifetime(5 * time.Minute)
	db.SetConnMaxIdleTime(2 * time.Minute)

	// Exponential backoff ping to handle database boot sequence
	var pingErr error
	for attempts := 1; attempts <= 15; attempts++ {
		pingErr = db.Ping()
		if pingErr == nil {
			log.Printf("[DATABASE] MySQL Pool established successfully on %s:%s", cfg.DBHost, cfg.DBPort)
			return db, nil
		}
		log.Printf("[DATABASE] Waiting for MySQL readiness (attempt %d/15)...: %v", attempts, pingErr)
		time.Sleep(1 * time.Second)
	}

	return nil, fmt.Errorf("mysql connection timed out after multiple retries: %w", pingErr)
}
