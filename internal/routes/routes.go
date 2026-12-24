package routes

import (
	"os"

	"cybernova-portfolio/internal/handlers"
	"cybernova-portfolio/internal/middleware"

	"github.com/gofiber/fiber/v2"
)

func SetupRoutes(app *fiber.App) {
	// Detect public base dir
	baseDir := "./public"
	if _, err := os.Stat(baseDir); os.IsNotExist(err) {
		if _, err := os.Stat("/var/www/cybernova/public"); err == nil {
			baseDir = "/var/www/cybernova/public"
		}
	}

	// Serve static files & uploaded media
	app.Static("/static", baseDir+"/static")
	app.Static("/uploads", baseDir+"/uploads")
	app.Static("/images", baseDir+"/images")
	app.Static("/iconcbrn.png", baseDir+"/iconcbrn.png")
	app.Static("/favicon.ico", baseDir+"/favicon.ico")
	app.Static("/cybernova-icon.png", baseDir+"/cybernova-icon.png")

	// Helper to send HTML with strict real-time no-cache headers
	sendLivePage := func(filePath string) fiber.Handler {
		return func(c *fiber.Ctx) error {
			c.Set("Cache-Control", "no-cache, no-store, must-revalidate, max-age=0")
			c.Set("Pragma", "no-cache")
			c.Set("Expires", "0")
			return c.SendFile(filePath)
		}
	}

	// HTML Web Page Routes (Multi-Page Server Side Routing with Realtime No-Cache)
	app.Get("/", sendLivePage(baseDir+"/pages/index.html"))
	app.Get("/about", sendLivePage(baseDir+"/pages/about.html"))
	app.Get("/team", sendLivePage(baseDir+"/pages/team.html"))
	app.Get("/project", sendLivePage(baseDir+"/pages/project.html"))
	app.Get("/skills", sendLivePage(baseDir+"/pages/skills.html"))
	app.Get("/tech-stack", sendLivePage(baseDir+"/pages/skills.html"))
	app.Get("/status", sendLivePage(baseDir+"/pages/status.html"))

	// Admin Panel HTML Web Page Routes (Protected by Server-Side Guards)
	app.Get("/admin/login", middleware.GuestOnlyGuard(), sendLivePage(baseDir+"/pages/admin/login.html"))
	app.Get("/admin", middleware.AdminPageGuard(), sendLivePage(baseDir+"/pages/admin/dashboard.html"))
	app.Get("/admin/dashboard", middleware.AdminPageGuard(), sendLivePage(baseDir+"/pages/admin/dashboard.html"))

	// Public Sentinel Real-time Visitor Telemetry Beacon
	app.Post("/api/v1/sentinel-ping", handlers.SentinelPing)
	app.Get("/api/v1/sentinel-ping", handlers.SentinelPing)
	app.Post("/sentinel-ping", handlers.SentinelPing)
	app.Get("/sentinel-ping", handlers.SentinelPing)

	// API Group
	api := app.Group("/api/v1")

	// Health Check
	api.Get("/health", handlers.HealthCheck)

	// Auth
	api.Post("/auth/login", handlers.Login)
	api.Post("/auth/logout", handlers.Logout)

	// Public Resources & GitHub Developer Telemetry
	api.Get("/team", handlers.GetTeam)
	api.Get("/projects", handlers.GetProjects)
	api.Get("/projects/:slug", handlers.GetProjectBySlug)
	api.Get("/skills", handlers.GetTechItems)

	// Protected Admin Routes (Requires Bearer Token)
	protected := api.Group("/admin", middleware.Protected())

	protected.Get("/stats", handlers.GetStats)
	protected.Get("/sentinel-telemetry", handlers.GetSentinelTelemetry)
	protected.Get("/sentinel-logs", handlers.GetSentinelFilteredLogs)
	protected.Get("/subdomains", handlers.GetSubdomainStatuses)
	protected.Post("/subdomains/toggle", handlers.ToggleSubdomainLockdown)

	// Upload Endpoint
	protected.Post("/upload", handlers.UploadFile)

	// User Management (Kelola Pengguna Sistem)
	protected.Get("/users", handlers.GetUsers)
	protected.Post("/users", handlers.CreateUser)
	protected.Put("/users/:id", handlers.UpdateUser)
	protected.Delete("/users/:id", handlers.DeleteUser)

	// Member Management
	protected.Post("/members", handlers.CreateMember)
	protected.Put("/members/:id", handlers.UpdateMember)
	protected.Delete("/members/:id", handlers.DeleteMember)

	// Project Management
	protected.Post("/projects", handlers.CreateProject)
	protected.Put("/projects/:id", handlers.UpdateProject)
	protected.Delete("/projects/:id", handlers.DeleteProject)

	// Tech Stack / Skills Management
	protected.Post("/skills", handlers.CreateTechItem)
	protected.Put("/skills/:id", handlers.UpdateTechItem)
	protected.Delete("/skills/:id", handlers.DeleteTechItem)
}
