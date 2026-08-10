package database

import (
	"fmt"
	"log"
	"os"

	"cybernova-portfolio/internal/models"

	"gorm.io/driver/mysql"
	"gorm.io/gorm"
	"gorm.io/gorm/logger"
)

var DB *gorm.DB

func InitDB() *gorm.DB {
	host := os.Getenv("DB_HOST")
	if host == "" {
		host = "127.0.0.1"
	}
	port := os.Getenv("DB_PORT")
	if port == "" {
		port = "3306"
	}
	user := os.Getenv("DB_USERNAME")
	if user == "" {
		user = "root"
	}
	password := os.Getenv("DB_PASSWORD")
	dbname := os.Getenv("DB_DATABASE")
	if dbname == "" {
		dbname = "cybernova_db"
	}

	dsn := fmt.Sprintf("%s:%s@tcp(%s:%s)/%s?charset=utf8mb4&parseTime=True&loc=Local",
		user, password, host, port, dbname)

	var err error
	DB, err = gorm.Open(mysql.Open(dsn), &gorm.Config{
		Logger: logger.Default.LogMode(logger.Info),
	})

	if err != nil {
		log.Printf("⚠️ MySQL connection failed: %v", err)
		log.Println("💡 Running in In-Memory / Standalone Fallback mode for high-availability testing...")
	} else {
		log.Println("✅ MySQL database connected successfully via GORM.")
		err = DB.AutoMigrate(
			&models.Member{},
			&models.Skill{},
			&models.Project{},
		)
		if err != nil {
			log.Printf("Failed to auto-migrate database: %v", err)
		} else {
			SeedDefaultData(DB)
		}
	}

	return DB
}

func SeedDefaultData(db *gorm.DB) {
	if db == nil {
		return
	}
	var count int64
	db.Model(&models.Member{}).Count(&count)
	if count == 0 {
		log.Println("🌱 Seeding default initial data to MySQL...")

		admin := models.Member{
			Name:     "CyberNova Admin",
			Email:    "admin@cybernova.dev",
			Password: "admin123_hashed_pass",
			IsAdmin:  true,
			Role:     "Lead Architect & Core Developer",
			Bio:      "Overpowered Go & Cloud Engineer building high-performance web systems.",
			Avatar:   "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=500&q=80",
		}
		db.Create(&admin)

		// Seed Skills
		skills := []models.Skill{
			{MemberID: admin.ID, Name: "Golang (Go Fiber)", Level: "Expert", Category: "Backend"},
			{MemberID: admin.ID, Name: "PHP & Laravel Core", Level: "Expert", Category: "Backend"},
			{MemberID: admin.ID, Name: "MySQL & GORM", Level: "Expert", Category: "Database"},
			{MemberID: admin.ID, Name: "Docker & Kubernetes", Level: "Advanced", Category: "DevOps"},
			{MemberID: admin.ID, Name: "Tailwind CSS & Livewire", Level: "Advanced", Category: "Frontend"},
		}
		db.Create(&skills)

		// Seed Projects (Termasuk MitraSubur Core ERP)
		projects := []models.Project{
			{
				MemberID:    admin.ID,
				Title:       "MitraSubur Core ERP (Enterprise Resource Planning)",
				Slug:        "mitrasubur-core-erp",
				Description: "Sistem Manajemen Enterprise Multi-Outlet Skala Besar. Fitur mencakup Matrix KPI Realtime, Manajemen Presensi GPS & Dynamic Shift Rules, Penggajian Payroll Otomatis, Approval Pengajuan Beban, dan Analisis Keuangan Multi-Role (Owner/Direktur, Manager, Karyawan).",
				TechStack:   "PHP 8.2, Laravel 10, Livewire 3, MySQL, TailwindCSS, ApexCharts",
				DemoURL:     "http://localhost:8000",
				RepoURL:     "https://github.com/cybernova/portfolio",
				Image:       "https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=1200&q=80",
				Featured:    true,
			},
			{
				MemberID:    admin.ID,
				Title:       "CyberNova Overpowered Engine",
				Slug:        "cybernova-overpowered-engine",
				Description: "High-throughput REST API microservice built with Go Fiber, zero-allocation HTTP engine, and MySQL/GORM storage.",
				TechStack:   "Golang, Fiber, GORM, MySQL, TailwindCSS",
				DemoURL:     "https://cybernova.dev",
				RepoURL:     "https://github.com/cybernova/portfolio",
				Image:       "https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=1200&q=80",
				Featured:    true,
			},
		}
		db.Create(&projects)
		log.Println("✅ MySQL seeding completed successfully.")
	}
}
