package main

import (
	"log"
	"os"

	"cybernova-portfolio/internal/database"
	"cybernova-portfolio/internal/middleware"
	"cybernova-portfolio/internal/routes"

	"github.com/gofiber/fiber/v2"
	"github.com/gofiber/fiber/v2/middleware/cors"
	"github.com/gofiber/fiber/v2/middleware/logger"
	"github.com/gofiber/fiber/v2/middleware/recover"
	"github.com/joho/godotenv"
)

func main() {
	// Load .env if exists
	_ = godotenv.Load()

	// Initialize Database
	database.InitDB()

	// Initialize Fiber App
	app := fiber.New(fiber.Config{
		AppName:       "CyberNova Overpowered Go Backend v1.0",
		ServerHeader:  "CyberNova-GoEngine",
		StrictRouting: false,
		CaseSensitive: false,
	})

	// Middlewares
	app.Use(recover.New())
	app.Use(logger.New(logger.Config{
		Format: "[${time}] ${status} - ${latency} ${method} ${path}\n",
	}))
	app.Use(cors.New(cors.Config{
		AllowOrigins: "*",
		AllowHeaders: "Origin, Content-Type, Accept, Authorization",
		AllowMethods: "GET, POST, HEAD, PUT, DELETE, PATCH, OPTIONS",
	}))
	app.Use(middleware.SentinelTracker())

	// Setup Routes
	routes.SetupRoutes(app)

	// Start Server
	port := os.Getenv("PORT")
	if port == "" {
		port = "8080"
	}

	log.Printf("🚀 CyberNova Go Server is overpowered & running on port :%s", port)
	if err := app.Listen(":" + port); err != nil {
		log.Fatalf("Server failed to start: %v", err)
	}
}
