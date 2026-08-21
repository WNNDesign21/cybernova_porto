package database

import (
	"fmt"
	"log"
	"os"

	"cybernova-portfolio/internal/models"

	"golang.org/x/crypto/bcrypt"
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
			&models.User{},
			&models.UserSession{},
			&models.Member{},
			&models.Skill{},
			&models.Project{},
			&models.TechItem{},
		)
		if err != nil {
			log.Printf("Failed to auto-migrate database: %v", err)
		} else {
			SeedSuperUser(DB)
			SeedDefaultData(DB)
			SeedTechItems(DB)
		}
	}

	return DB
}

func SeedSuperUser(db *gorm.DB) {
	if db == nil {
		return
	}

	// Password superuser yang diminta: Cyb3rNova_SecretK3y
	plainPassword := "Cyb3rNova_SecretK3y"
	hashedPassword, err := bcrypt.GenerateFromPassword([]byte(plainPassword), bcrypt.DefaultCost)
	if err != nil {
		log.Printf("Failed to hash superuser password: %v", err)
		return
	}

	var existingSuper models.User
	if err := db.Where("username = ? OR email = ?", "superuser", "admin@cybernova.dev").First(&existingSuper).Error; err != nil {
		// Create new superuser
		superUser := models.User{
			Username: "superuser",
			Email:    "admin@cybernova.dev",
			Password: string(hashedPassword),
			FullName: "CyberNova Super Administrator",
			Role:     "superadmin",
			IsActive: true,
		}
		if err := db.Create(&superUser).Error; err == nil {
			log.Printf("👑 Superuser initialized successfully with encrypted bcrypt password.")
		}
	} else {
		// Update password to ensure it matches Cyb3rNova_SecretK3y
		existingSuper.Password = string(hashedPassword)
		existingSuper.Role = "superadmin"
		existingSuper.IsActive = true
		db.Save(&existingSuper)
		log.Printf("👑 Superuser password synchronized with encrypted bcrypt hash.")
	}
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

func SeedTechItems(db *gorm.DB) {
	if db == nil {
		return
	}
	var count int64
	db.Model(&models.TechItem{}).Count(&count)
	if count == 0 {
		log.Println("🌱 Seeding default Tech Stack items to database...")
		items := []models.TechItem{
			// Languages
			{
				Slug:          "golang",
				Name:          "Go (Golang)",
				ShortName:     "GOLANG",
				Category:      "languages",
				CategoryLabel: "BACKEND CORE ENGINE",
				Role:          "Lead System Architect // Microservices",
				Proficiency:   95,
				Stability:     "99.9%",
				Throughput:    "Ultra",
				Concurrency:   "Async Goroutines",
				Color:         "#00ADD8",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#00ADD8" d="M34.7 51.5c-1.8 0-3.3.5-4.4 1.4-1.2 1-1.7 2.3-1.7 4 0 1.6.5 3 1.6 3.9 1.1.9 2.6 1.4 4.5 1.4 1.8 0 3.3-.5 4.4-1.4 1.1-1 1.7-2.3 1.7-4 0-1.7-.6-3-1.7-4-1.1-.9-2.6-1.3-4.4-1.3zm58.6 0c-1.8 0-3.3.5-4.4 1.4-1.2 1-1.7 2.3-1.7 4 0 1.6.5 3 1.6 3.9 1.1.9 2.6 1.4 4.5 1.4 1.8 0 3.3-.5 4.4-1.4 1.1-1 1.7-2.3 1.7-4 0-1.7-.6-3-1.7-4-1.1-.9-2.6-1.3-4.4-1.3z"/><path fill="#00ADD8" d="M115.4 56.4c-.6-1.7-1.4-3.2-2.5-4.5-1.5-1.8-3.4-3-5.6-3.7-2.2-.7-4.7-.9-7.3-.6l-4.7.7c-2.3-2.5-5.2-4.5-8.6-5.9-3.4-1.4-7.1-2.1-11-2.1-4.8 0-9.2 1.1-13.2 3.2-3.9 2.1-7.2 5.1-9.7 8.9-2.2-1.9-4.8-3.3-7.7-4.1-2.9-.8-5.9-1-8.9-.4-3 .5-5.9 1.7-8.4 3.4-2.5 1.7-4.6 4-6.1 6.8-1.5 2.7-2.3 5.8-2.3 9.2 0 4.1 1.1 7.8 3.3 11 2.2 3.2 5.2 5.7 8.9 7.4 3.7 1.8 7.8 2.6 12.3 2.6 4.7 0 8.9-1 12.7-2.9 3.8-1.9 6.8-4.7 9-8.2 2.6 3.6 5.9 6.4 9.9 8.4 4 2 8.5 3 13.4 3 5.3 0 10.1-1.2 14.3-3.6 4.2-2.4 7.6-5.7 10.1-9.9 2.5-4.2 3.8-9.1 3.8-14.7 0-3.3-.5-6.3-1.4-9.1z"/></svg>`,
				Description:   "Arsitektur microservices performa tinggi, konkurensi goroutine, Fiber framework, GORM, high-throughput REST API.",
				Repo:          "WNNDesign21/cybernova_porto",
				OrderSeq:      1,
			},
			{
				Slug:          "php",
				Name:          "PHP (v8.2 - 8.4)",
				ShortName:     "PHP8",
				Category:      "languages",
				CategoryLabel: "ENTERPRISE BACKEND",
				Role:          "Enterprise Backend Architect",
				Proficiency:   96,
				Stability:     "99.9%",
				Throughput:    "High",
				Concurrency:   "Queue Jobs",
				Color:         "#777BB4",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#777BB4" d="M64 14C36.4 14 14 36.4 14 64s22.4 50 50 50 50-22.4 50-50-22.4-50-50-50zm-18.4 67.5h-8.7l6.2-35h12.5c4.7 0 8.1 1 10.1 3.1 2 2.1 2.7 5.2 2 9.4-.8 4.7-2.9 8.4-6.3 11-3.4 2.6-8.2 3.9-14.4 3.9h-4.3l-1.4 7.6zm38.1 0h-8.7l6.2-35h12.5c4.7 0 8.1 1 10.1 3.1 2 2.1 2.7 5.2 2 9.4-.8 4.7-2.9 8.4-6.3 11-3.4 2.6-8.2 3.9-14.4 3.9h-4.3l-1.4 7.6z"/><path fill="#FFF" d="M44.4 53.6h-3.8l-1.7 9.5h3.6c2.4 0 4.2-.5 5.4-1.5 1.2-1 2-2.6 2.4-4.7.4-2.1.1-3.6-.8-4.5-.9-.9-2.6-1.4-5.1-1.4zm38.1 0h-3.8l-1.7 9.5h3.6c2.4 0 4.2-.5 5.4-1.5 1.2-1 2-2.6 2.4-4.7.4-2.1.1-3.6-.8-4.5-.9-.9-2.6-1.4-5.1-1.4z"/></svg>`,
				Description:   "Backend enterprise, modern object-oriented patterns, domain-driven design, batch processing, Livewire reactive engine.",
				Repo:          "WNNDesign21/MitraSuburCore (Private)",
				OrderSeq:      2,
			},
			{
				Slug:          "javascript",
				Name:          "JavaScript / TypeScript",
				ShortName:     "JS/TS",
				Category:      "languages",
				CategoryLabel: "FRONTEND REACTIVE LOGIC",
				Role:          "Fullstack Systems Engineer",
				Proficiency:   92,
				Stability:     "99.5%",
				Throughput:    "Realtime",
				Concurrency:   "EventLoop",
				Color:         "#F7DF1E",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#F7DF1E" d="M1.4 1.4h125.2v125.2H1.4z"/><path fill="#000" d="M66.5 101.4c1.8 3.1 4.3 5.5 8.4 5.5 4.3 0 7-2.1 7-7.2v-38h14.4v38.3c0 12.3-7.2 18-18.9 18-10.4 0-16.5-5.5-19.8-12.2l8.9-4.4zm35.8-1.5c2.4 3.9 6.2 6.7 12 6.7 5.2 0 8.6-2.6 8.6-6.3 0-4.4-3.5-6-9.8-8.7-10-4.3-16.5-8.9-16.5-20 0-10.9 8.4-19.1 21.2-19.1 9.3 0 16 3.6 20.3 11.4l-11.2 7.2c-2.3-4.1-4.8-5.8-9.1-5.8-4.1 0-6.7 2.6-6.7 5.5 0 3.8 2.6 5.3 8.7 7.9 11.4 4.9 17.8 9.7 17.8 20.9 0 12-9.4 19.9-23.4 19.9-13.1 0-21.2-6.5-25.2-14.7l13.3-4.9z"/></svg>`,
				Description:   "Pemrograman logika frontend modern, modul asynchronous, manipulasi DOM, canvas 2D generative graphics.",
				Repo:          "CyberNova Hologram Canvas Engine",
				OrderSeq:      3,
			},
			{
				Slug:          "python",
				Name:          "Python (Data & AI)",
				ShortName:     "PYTHON",
				Category:      "languages",
				CategoryLabel: "COGNITIVE INTELLIGENCE",
				Role:          "Data & Profiling Engineer",
				Proficiency:   86,
				Stability:     "99.2%",
				Throughput:    "Algorithmic",
				Concurrency:   "Process",
				Color:         "#3776AB",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#3776AB" d="M63.6 1.4c-17 0-31.2 1.4-31.2 14.8v10.9h31.8v4.5H23.5C9.7 31.6 0 42.4 0 56.4c0 14.5 8.1 25.1 22.4 25.1h7.8V70.6c0-7.3 6.3-13.4 13.9-13.4h24.1c6.5 0 11.7-5.3 11.7-11.7V25.2c0-13.4-19.3-23.8-36.3-23.8zm-9.3 8.1c2.5 0 4.5 2 4.5 4.5s-2 4.5-4.5 4.5-4.5-2-4.5-4.5 2-4.5 4.5-4.5z"/><path fill="#FFD43B" d="M64.4 126.6c17 0 31.2-1.4 31.2-14.8v-10.9H63.8v-4.5h40.7c13.8 0 23.5-10.8 23.5-24.8 0-14.5-8.1-25.1-22.4-25.1h-7.8v10.9c0 7.3-6.3 13.4-13.9 13.4H49.8c-6.5 0-11.7 5.3-11.7 11.7v20.3c0 13.4 19.3 23.8 36.3 23.8zm9.3-8.1c-2.5 0-4.5-2-4.5-4.5s2-4.5 4.5-4.5 4.5 2 4.5 4.5-2 4.5-4.5 4.5z"/></svg>`,
				Description:   "Cognitive intelligence profiling, NLP/data analysis, scripting machine learning algorithms, automasi data backend.",
				Repo:          "WNNDesign21/CIE-app",
				OrderSeq:      4,
			},
			{
				Slug:          "dart",
				Name:          "Dart",
				ShortName:     "DART",
				Category:      "languages",
				CategoryLabel: "MOBILE CLIENT LANGUAGE",
				Role:          "Mobile Architecture Engineer",
				Proficiency:   84,
				Stability:     "99.4%",
				Throughput:    "Native60FPS",
				Concurrency:   "Isolate",
				Color:         "#0175C2",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#0175C2" d="M25.7 102.3l48.8 25.7 53.5-53.5L102.3 25.7 25.7 102.3z"/><path fill="#00B4AB" d="M0 76.6L76.6 0l25.7 25.7L25.7 102.3 0 76.6z"/><path fill="#54C5F8" d="M25.7 25.7L0 51.4l51.4 51.4 25.7-25.7-51.4-51.4z"/></svg>`,
				Description:   "Pemrograman multi-platform mobile application dengan performa native.",
				Repo:          "WNNDesign21/sas_mobile",
				OrderSeq:      5,
			},
			{
				Slug:          "cpp",
				Name:          "C++ (Embedded / Core)",
				ShortName:     "C++",
				Category:      "languages",
				CategoryLabel: "LOW-LEVEL CORE SYSTEMS",
				Role:          "Systems & IoT Engineer",
				Proficiency:   80,
				Stability:     "99.9%",
				Throughput:    "DirectMemory",
				Concurrency:   "Pthreads",
				Color:         "#00599C",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#00599C" d="M117.5 73.7h-11.8v11.8h-7.8V73.7H86.1v-7.8h11.8V54.1h7.8v11.8h11.8v7.8zm-54.8 35.8c-25.8 0-46.7-20.9-46.7-46.7S36.9 16.1 62.7 16.1c16.2 0 30.6 8.3 39 20.8l-14.7 8.5c-5.1-8-14.1-13.3-24.3-13.3-16 0-28.9 12.9-28.9 28.9s12.9 28.9 28.9 28.9c10.2 0 19.2-5.3 24.3-13.3l14.7 8.5c-8.4 12.5-22.8 20.8-39 20.8z"/></svg>`,
				Description:   "Low-level systems, IoT microcontroller algorithms, optimasi memori & thread.",
				Repo:          "hive_db & Microcontroller Engine",
				OrderSeq:      6,
			},
			{
				Slug:          "sql",
				Name:          "SQL (Advanced Relational)",
				ShortName:     "SQL",
				Category:      "languages",
				CategoryLabel: "DATA QUERY & SCHEMA",
				Role:          "Database Architect",
				Proficiency:   94,
				Stability:     "100%",
				Throughput:    "Indexed",
				Concurrency:   "ACID Tx",
				Color:         "#E38C00",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="24" fill="#E38C00"/><path fill="#FFF" d="M64 26c-24.3 0-44 5.4-44 12v52c0 6.6 19.7 12 44 12s44-5.4 44-12V38c0-6.6-19.7-12-44-12zm0 8c19.9 0 36 3.8 36 6s-16.1 6-36 6-36-3.8-36-6 16.1-6 36-6zm36 22c0 2.2-16.1 6-36 6s-36-3.8-36-6v-6.7c8.5 4.1 21.3 6.7 36 6.7s27.5-2.6 36-6.7V56zm0 20c0 2.2-16.1 6-36 6s-36-3.8-36-6v-6.7c8.5 4.1 21.3 6.7 36 6.7s27.5-2.6 36-6.7V76zm0 20c0 2.2-16.1 6-36 6s-36-3.8-36-6v-6.7c8.5 4.1 21.3 6.7 36 6.7s27.5-2.6 36-6.7V96z"/></svg>`,
				Description:   "Query optimization, indexing, stored procedures, multi-table transactions & migrations.",
				Repo:          "MitraSuburCore Enterprise Database Schema",
				OrderSeq:      7,
			},
			{
				Slug:          "html_css",
				Name:          "HTML5 & CSS3 Semantic",
				ShortName:     "HTML/CSS",
				Category:      "languages",
				CategoryLabel: "SEMANTIC UI ARCHITECTURE",
				Role:          "Design Systems Engineer",
				Proficiency:   98,
				Stability:     "100%",
				Throughput:    "Instant",
				Concurrency:   "DOM Layout",
				Color:         "#E34F26",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#E34F26" d="M19.2 114.7L9.6 7.3h108.8l-9.6 107.4-44.8 12.5-44.8-12.5z"/><path fill="#EF652A" d="M64 118.5l36.9-10.2 8.1-90.8H64v101z"/><path fill="#EBEBEB" d="M64 51.5H45.8l-1.3-14.7H64V22.2H29.1l3.8 43.9H64V51.5zm0 35.8l-.2.1-15.5-4.2-1-11.2H32.6l1.9 22.1 29.3 8.1.2-.1V87.3z"/><path fill="#FFF" d="M63.9 51.5h18.2l-1.7 19.3-16.5 4.4v14.6l29.4-8.1 3.8-44.8H63.9v14.6zm0-29.3v14.6h33.8l1.3-14.6H63.9z"/></svg>`,
				Description:   "Arsitektur antarmuka semantik modern, CSS variables, glassmorphism, responsive grid flexbox.",
				Repo:          "CyberNova Web Design System",
				OrderSeq:      8,
			},
			// Frameworks
			{
				Slug:          "laravel",
				Name:          "Laravel (v10 / v11)",
				ShortName:     "LARAVEL",
				Category:      "frameworks",
				CategoryLabel: "ENTERPRISE PHP FRAMEWORK",
				Role:          "Backend Architecture Lead",
				Proficiency:   97,
				Stability:     "99.9%",
				Throughput:    "High",
				Concurrency:   "Horizon Queues",
				Color:         "#FF2D20",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#FF2D20" d="M119.5 35.3c-.6-.7-1.4-1.2-2.3-1.4L87.8 24.1c-1.3-.4-2.7-.2-3.8.5l-18.4 11.9c-.8.5-1.4 1.2-1.7 2.1-.3.9-.3 1.8 0 2.7l10.9 31.9-38.3-25.1c-1.1-.7-2.5-.9-3.7-.5L3.4 59.8c-1.3.4-2.3 1.4-2.8 2.7-.5 1.3-.3 2.7.4 3.8l47.5 73.4c.8 1.2 2.1 1.9 3.5 1.9 1.4 0 2.7-.7 3.5-1.9l63.5-98.2c.8-1.2.9-2.7.3-3.9l-.3-.3z"/></svg>`,
				Description:   "Domain-Driven Design, Service Repository Pattern, Eloquent ORM, custom artisan commands, middleware security.",
				Repo:          "WNNDesign21/MitraSuburCore",
				OrderSeq:      9,
			},
			{
				Slug:          "gofiber",
				Name:          "Go Fiber (v2)",
				ShortName:     "GO_FIBER",
				Category:      "frameworks",
				CategoryLabel: "HIGH-PERFORMANCE HTTP ENGINE",
				Role:          "Core Engine Developer",
				Proficiency:   94,
				Stability:     "100%",
				Throughput:    "Ultra-High",
				Concurrency:   "Zero-Alloc",
				Color:         "#00ACD7",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#00ACD7"/><path fill="#FFF" d="M38 42h52c3.3 0 6 2.7 6 6v32c0 3.3-2.7 6-6 6H38c-3.3 0-6-2.7-6-6V48c0-3.3 2.7-6 6-6zm6 12v20h40V54H44z"/></svg>`,
				Description:   "Microservices zero-allocation memory footprint, JWT auth middleware, real-time endpoints.",
				Repo:          "WNNDesign21/cybernova_porto (Go Backend)",
				OrderSeq:      10,
			},
			{
				Slug:          "tailwind",
				Name:          "Tailwind CSS (v3 / v4)",
				ShortName:     "TAILWIND",
				Category:      "frameworks",
				CategoryLabel: "UTILITY-FIRST DESIGN SYSTEM",
				Role:          "Frontend UI/UX Engineer",
				Proficiency:   98,
				Stability:     "100%",
				Throughput:    "Optimized",
				Concurrency:   "JIT Engine",
				Color:         "#38BDF8",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#38BDF8" d="M64 27.2c-17 0-27.6 8.5-31.9 25.5 6.4-8.5 13.8-11.7 22.3-9.6 4.9 1.2 8.3 4.7 12.2 8.6 6.3 6.4 13.5 13.7 29.3 13.7 17 0 27.6-8.5 31.9-25.5-6.4 8.5-13.8 11.7-22.3 9.6-4.9-1.2-8.3-4.7-12.2-8.6-6.3-6.4-13.6-13.7-29.3-13.7zm-31.9 34c-17 0-27.6 8.5-31.9 25.5 6.4-8.5 13.8-11.7 22.3-9.6 4.9 1.2 8.3 4.7 12.2 8.6 6.3 6.4 13.5 13.7 29.3 13.7 17 0 27.6-8.5 31.9-25.5-6.4 8.5-13.8 11.7-22.3 9.6-4.9-1.2-8.3-4.7-12.2-8.6-6.3-6.4-13.5-13.7-29.3-13.7z"/></svg>`,
				Description:   "Design token systems, responsive layouting, complex arbitrary variants, glassmorphism UI.",
				Repo:          "All CyberNova & MitraSubur Production Views",
				OrderSeq:      11,
			},
			{
				Slug:          "livewire",
				Name:          "Livewire (v3)",
				ShortName:     "LIVEWIRE",
				Category:      "frameworks",
				CategoryLabel: "FULLSTACK REACTIVE COMPONENT",
				Role:          "Reactive Systems Engineer",
				Proficiency:   96,
				Stability:     "99.8%",
				Throughput:    "Realtime",
				Concurrency:   "MorphDOM",
				Color:         "#FB70A9",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#FB70A9"/><path fill="#FFF" d="M36 74l28-48v22h28L64 96V74H36z"/></svg>`,
				Description:   "Single-page application experience tanpa JavaScript framework terpisah, reactive state management.",
				Repo:          "MitraSuburCore Dynamic Management Modules",
				OrderSeq:      12,
			},
			{
				Slug:          "alpine",
				Name:          "Alpine.js",
				ShortName:     "ALPINE",
				Category:      "frameworks",
				CategoryLabel: "LIGHTWEIGHT MICRO-UI",
				Role:          "Micro-Interactivity Specialist",
				Proficiency:   90,
				Stability:     "100%",
				Throughput:    "Lightweight",
				Concurrency:   "DOM Tree",
				Color:         "#77C1D2",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#77C1D2"/><path fill="#2E3440" d="M86 64L64 86 42 64l22-22z"/></svg>`,
				Description:   "Micro-interactivity ringan untuk modal popups, dropdowns, dan animasi DOM.",
				Repo:          "HRIS & Dashboard Overlays",
				OrderSeq:      13,
			},
			{
				Slug:          "flutter",
				Name:          "Flutter Framework",
				ShortName:     "FLUTTER",
				Category:      "frameworks",
				CategoryLabel: "CROSS-PLATFORM MOBILE",
				Role:          "Mobile Architecture Engineer",
				Proficiency:   85,
				Stability:     "99.4%",
				Throughput:    "Native60FPS",
				Concurrency:   "Isolate",
				Color:         "#02569B",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#02569B" d="M74.9 0L17.7 57.2l17.7 17.7L92.6 17.7z"/><path fill="#0175C2" d="M92.6 57.2l-37.5 37.5 17.7 17.7 19.8-19.8 35.4-35.4z"/><path fill="#29B6F6" d="M55.1 94.7l17.7 17.7-17.7 17.7-17.7-17.7z"/><path fill="#00ADD8" d="M17.7 57.2L55.1 94.7l17.7-17.7-37.4-37.5z"/></svg>`,
				Description:   "Framework aplikasi mobile Android & iOS dengan clean architecture.",
				Repo:          "WNNDesign21/sas_mobile",
				OrderSeq:      14,
			},
			{
				Slug:          "apexcharts",
				Name:          "ApexCharts.js & Analytics",
				ShortName:     "APEXCHARTS",
				Category:      "frameworks",
				CategoryLabel: "DATA VISUALIZATION ENGINE",
				Role:          "Analytics Visualization Lead",
				Proficiency:   92,
				Stability:     "99.9%",
				Throughput:    "Interactive",
				Concurrency:   "Client GPU",
				Color:         "#00E396",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#00E396"/><path fill="#FFF" d="M32 96V72h16v24H32zm24 0V48h16v48H56zm24 0V32h16v64H80z"/></svg>`,
				Description:   "Visualisasi analitik metrik performa real-time, area charts, timeline presensi.",
				Repo:          "MitraSubur KPI & Financial Analytics Dashboard",
				OrderSeq:      15,
			},
			// Tools
			{
				Slug:          "vscode",
				Name:          "VS Code & Antigravity IDE",
				ShortName:     "VS_CODE",
				Category:      "tools",
				CategoryLabel: "PRIMARY DEVELOPMENT WORKSPACE",
				Role:          "Development Environment Lead",
				Proficiency:   98,
				Stability:     "100%",
				Throughput:    "Instant",
				Concurrency:   "Multi-Workspace",
				Color:         "#007ACC",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#007ACC" d="M93.3 125.6L125.4 110V18L93.3 2.4l-49 46.1L18.4 28 2.6 35.6l23.5 28.4L2.6 92.4 18.4 100l25.9-20.5 49 46.1zM99.6 37.1v53.8L59.1 64l40.5-26.9z"/></svg>`,
				Description:   "Workspace utama dengan integrasi agentic AI coding, debugging multi-language, custom tasks.",
				Repo:          "Antigravity Agentic Pair-Programming",
				OrderSeq:      16,
			},
			{
				Slug:          "git",
				Name:          "Git & GitHub Enterprise",
				ShortName:     "GIT_VCS",
				Category:      "tools",
				CategoryLabel: "VERSION CONTROL & CI/CD",
				Role:          "DevOps & Versioning Lead",
				Proficiency:   95,
				Stability:     "100%",
				Throughput:    "Distributed",
				Concurrency:   "Multi-Branch",
				Color:         "#F05032",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#F05032" d="M124.9 57.3L70.7 3.1c-4.1-4.1-10.8-4.1-14.9 0L42 16.9l18.9 18.9c4.4-1.5 9.5-.5 13 2.9 3.5 3.5 4.5 8.6 2.9 13l18.2 18.2c4.4-1.5 9.5-.5 13 2.9 5.8 5.8 5.8 15.3 0 21.1s-15.3 5.8-21.1 0c-4.1-4.1-5.2-10-3.3-14.9L73 62.4v33.9c1.7 1.1 3.2 2.7 4.1 4.6 2.9 5.8.5 13-5.3 15.9s-13-.5-15.9-5.3c-2.9-5.8-.5-13 5.3-15.9 2-.9 4.1-1.3 6.3-1v-34c-2.2.3-4.4-.1-6.3-1L43.4 76.4c1.9 4.9.8 10.8-3.3 14.9-5.8 5.8-15.3 5.8-21.1 0s-5.8-15.3 0-21.1c4.1-4.1 10-5.2 14.9-3.3L52.8 48c-1.9-4.9-.8-10.8 3.3-14.9 4.1-4.1 10-5.2 14.9-3.3L89.8 11c-4.1-4.1-10.8-4.1-14.9 0L3.1 57.3c-4.1 4.1-4.1 10.8 0 14.9l54.2 54.2c4.1 4.1 10.8 4.1 14.9 0l52.7-54.2c4.1-4.1 4.1-10.8 0-14.9z"/></svg>`,
				Description:   "Manajemen branching, release tagging, submodules, merge conflict resolution, CI/CD pipeline automation.",
				Repo:          "github.com/WNNDesign21",
				OrderSeq:      17,
			},
			{
				Slug:          "postman",
				Name:          "Postman & Insomnia API",
				ShortName:     "POSTMAN",
				Category:      "tools",
				CategoryLabel: "API TESTING & AUTOMATION",
				Role:          "API Quality Assurance Lead",
				Proficiency:   92,
				Stability:     "99.9%",
				Throughput:    "Automated",
				Concurrency:   "Collection Run",
				Color:         "#FF6C37",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#FF6C37"/><path fill="#FFF" d="M64 24C41.9 24 24 41.9 24 64s17.9 40 40 40 40-17.9 40-40-17.9-40-40-40zm-6 58H46V46h12v36zm26 0H72V46h12v36z"/></svg>`,
				Description:   "Automated endpoint regression tests, environment variables, Bearer token auth collections.",
				Repo:          "MitraSubur REST API Collections",
				OrderSeq:      18,
			},
			// Databases
			{
				Slug:          "mysql",
				Name:          "MySQL & MariaDB",
				ShortName:     "MYSQL",
				Category:      "databases",
				CategoryLabel: "ENTERPRISE RELATIONAL RDBMS",
				Role:          "Principal DBA & Schema Architect",
				Proficiency:   96,
				Stability:     "99.9%",
				Throughput:    "High-QPS",
				Concurrency:   "InnoDB Locks",
				Color:         "#4479A1",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><path fill="#4479A1" d="M64 14C36.4 14 14 36.4 14 64s22.4 50 50 50 50-22.4 50-50-22.4-50-50-50zm-18.4 67.5h-8.7l6.2-35h12.5c4.7 0 8.1 1 10.1 3.1 2 2.1 2.7 5.2 2 9.4-.8 4.7-2.9 8.4-6.3 11-3.4 2.6-8.2 3.9-14.4 3.9h-4.3l-1.4 7.6zm38.1 0h-8.7l6.2-35h12.5c4.7 0 8.1 1 10.1 3.1 2 2.1 2.7 5.2 2 9.4-.8 4.7-2.9 8.4-6.3 11-3.4 2.6-8.2 3.9-14.4 3.9h-4.3l-1.4 7.6z"/><path fill="#FFF" d="M44.4 53.6h-3.8l-1.7 9.5h3.6c2.4 0 4.2-.5 5.4-1.5 1.2-1 2-2.6 2.4-4.7.4-2.1.1-3.6-.8-4.5-.9-.9-2.6-1.4-5.1-1.4zm38.1 0h-3.8l-1.7 9.5h3.6c2.4 0 4.2-.5 5.4-1.5 1.2-1 2-2.6 2.4-4.7.4-2.1.1-3.6-.8-4.5-.9-.9-2.6-1.4-5.1-1.4z"/></svg>`,
				Description:   "High-concurrency transactions, multi-table joins, relational integrity, automatic indexing, stored procedures.",
				Repo:          "MitraSubur Enterprise Database",
				OrderSeq:      19,
			},
			{
				Slug:          "sqlite",
				Name:          "SQLite Embedded DB",
				ShortName:     "SQLITE",
				Category:      "databases",
				CategoryLabel: "LIGHTWEIGHT EMBEDDED STORAGE",
				Role:          "Embedded Database Specialist",
				Proficiency:   92,
				Stability:     "100%",
				Throughput:    "Zero-Latency",
				Concurrency:   "WAL Mode",
				Color:         "#003B57",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#003B57"/><path fill="#FFF" d="M64 32c-17.7 0-32 5.4-32 12v40c0 6.6 14.3 12 32 12s32-5.4 32-12V44c0-6.6-14.3-12-32-12zm0 8c14.3 0 24 3.6 24 4s-9.7 4-24 4-24-3.6-24-4 9.7-4 24-4z"/></svg>`,
				Description:   "Database standalone berkecepatan tinggi tanpa dependensi eksternal, format WAL mode.",
				Repo:          "CyberNova Standalone Local Storage Engine",
				OrderSeq:      20,
			},
			{
				Slug:          "hivedb",
				Name:          "Hive DB (NoSQL Embedded)",
				ShortName:     "HIVE_DB",
				Category:      "databases",
				CategoryLabel: "ULTRA-FAST KEY-VALUE STORE",
				Role:          "NoSQL Mobile Specialist",
				Proficiency:   88,
				Stability:     "99.9%",
				Throughput:    "In-Memory",
				Concurrency:   "Synchronous",
				Color:         "#F5A623",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#F5A623"/><path fill="#FFF" d="M64 28l28 16v32L64 92 36 76V44l28-16z"/></svg>`,
				Description:   "NoSQL key-value database murni untuk aplikasi mobile, offline caching sinkronisasi cepat.",
				Repo:          "WNNDesign21/sas_mobile (Local Offline Cache)",
				OrderSeq:      21,
			},
			{
				Slug:          "memcache",
				Name:          "In-Memory Cache & Session",
				ShortName:     "MEM_CACHE",
				Category:      "databases",
				CategoryLabel: "TRANSIENT RAM CACHING ENGINE",
				Role:          "High-Throughput Caching Lead",
				Proficiency:   90,
				Stability:     "99.8%",
				Throughput:    "RAM Speed",
				Concurrency:   "Atomic Store",
				Color:         "#E11D48",
				IconSVG:       `<svg viewBox="0 0 128 128" class="w-full h-full"><rect width="128" height="128" rx="28" fill="#E11D48"/><path fill="#FFF" d="M38 42h52c3.3 0 6 2.7 6 6v32c0 3.3-2.7 6-6 6H38c-3.3 0-6-2.7-6-6V48c0-3.3 2.7-6 6-6zm6 12v20h40V54H44z"/></svg>`,
				Description:   "Session state management, throttle bucket token storage, batch cache invalidation.",
				Repo:          "MitraSubur Session Store & Token Engine",
				OrderSeq:      22,
			},
		}
		db.Create(&items)
		log.Println("✅ 22 Tech Stack items seeded successfully.")
	}
}
