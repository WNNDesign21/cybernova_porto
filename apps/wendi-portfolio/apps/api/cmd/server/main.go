package main

import (
	"context"
	"fmt"
	"log"
	"os"
	"os/signal"
	"syscall"
	"time"

	"github.com/gofiber/fiber/v3"
	"github.com/gofiber/fiber/v3/middleware/cors"

	"github.com/wendi/monolith-api/internal/cache"
	"github.com/wendi/monolith-api/internal/config"
	"github.com/wendi/monolith-api/internal/database"
	"github.com/wendi/monolith-api/internal/handler"
	"github.com/wendi/monolith-api/internal/middleware"
)

func main() {
	log.Println("[BOOT] Initializing The Living Digital Monolith API Engine...")
	cfg := config.Load()

	// 1. Connect MySQL Pool with resilience
	db, err := database.ConnectMySQL(cfg)
	if err != nil {
		log.Fatalf("[FATAL] Could not initialize database: %v", err)
	}
	defer db.Close()

	// 2. Initialize in-memory zero-allocation cache store
	store := cache.NewStore(db)
	if err := store.Warmup(); err != nil {
		log.Fatalf("[FATAL] In-memory cache warmup failed: %v", err)
	}

	// 3. Initialize Fiber v3 engine with strict socket timeouts
	app := fiber.New(fiber.Config{
		ReadTimeout:  1 * time.Second,
		WriteTimeout: 1 * time.Second,
		IdleTimeout:  5 * time.Second,
		BodyLimit:    16 * 1024, // 16KB perimeter limit
		AppName:      "The Living Digital Monolith Engine",
	})

	// 4. Attach Security, CORS, and Rate Limiting Middlewares
	app.Use(cors.New(cors.Config{
		AllowOrigins: []string{"*"},
		AllowHeaders: []string{"Origin, Content-Type, Accept, Authorization"},
		AllowMethods: []string{"GET, POST, PATCH, OPTIONS"},
	}))
	app.Use(middleware.SecurityHeaders())

	limiter := middleware.NewRateLimiter(30, 1*time.Minute)
	app.Use(limiter.Guard())

	// 5. Initialize Handlers
	authH := handler.NewAuthHandler(db, cfg)
	profileH := handler.NewProfileHandler(db, store)
	configH := handler.NewConfigHandler(db, store)
	transH := handler.NewTransmissionHandler(db)

	// 6. Routes
	api := app.Group("/api/v1")

	// Public Endpoints (< 0.1ms In-Memory SLA)
	api.Get("/manifest", profileH.GetManifest)
	api.Get("/engine-config", configH.GetEngineConfig)
	api.Post("/transmission", transH.Submit)

	// Admin Auth
	api.Post("/admin/login", authH.Login)

	// Protected Admin Routes
	admin := api.Group("/admin", middleware.AuthGuard(cfg.JWTSecret))
	admin.Patch("/engine-config", configH.UpdateEngineConfig)
	admin.Get("/transmissions", transH.ListTransmissions)

	// Healthcheck
	app.Get("/healthz", func(c fiber.Ctx) error {
		return c.SendString("STATUS // OPTIMAL")
	})

	// 7. Start server in goroutine for graceful shutdown
	go func() {
		addr := fmt.Sprintf(":%s", cfg.Port)
		log.Printf("[ONLINE] Monolith Core listening at %s", addr)
		if err := app.Listen(addr); err != nil {
			log.Printf("[SHUTDOWN] Fiber engine stopped: %v", err)
		}
	}()

	// Graceful shutdown listener
	quit := make(chan os.Signal, 1)
	signal.Notify(quit, os.Interrupt, syscall.SIGTERM)
	<-quit

	log.Println("[SHUTDOWN] Terminating Monolith Engine gracefully...")
	ctx, cancel := context.WithTimeout(context.Background(), 3*time.Second)
	defer cancel()
	_ = app.ShutdownWithContext(ctx)
	log.Println("[SHUTDOWN] Monolith Core offline cleanly.")
}
