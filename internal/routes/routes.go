package routes

import (
	"cybernova-portfolio/internal/handlers"
	"cybernova-portfolio/internal/middleware"

	"github.com/gofiber/fiber/v2"
)

func SetupRoutes(app *fiber.App) {
	// Serve static files & uploaded media
	app.Static("/static", "./public/static")
	app.Static("/uploads", "./public/uploads")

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
	app.Get("/", sendLivePage("./public/pages/index.html"))
	app.Get("/about", sendLivePage("./public/pages/about.html"))
	app.Get("/team", sendLivePage("./public/pages/team.html"))
	app.Get("/project", sendLivePage("./public/pages/project.html"))
	app.Get("/activity", sendLivePage("./public/pages/activity.html"))
	app.Get("/skills", sendLivePage("./public/pages/skills.html"))
	app.Get("/tech-stack", sendLivePage("./public/pages/skills.html"))
	app.Get("/status", sendLivePage("./public/pages/status.html"))

	// Admin Panel HTML Web Page Routes (Protected by Server-Side Guards)
	app.Get("/admin/login", middleware.GuestOnlyGuard(), sendLivePage("./public/pages/admin/login.html"))
	app.Get("/admin", middleware.AdminPageGuard(), sendLivePage("./public/pages/admin/dashboard.html"))
	app.Get("/admin/dashboard", middleware.AdminPageGuard(), sendLivePage("./public/pages/admin/dashboard.html"))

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
	api.Get("/github-activity", handlers.GetGithubActivity)

	// Protected Admin Routes (Requires Bearer Token)
	protected := api.Group("/admin", middleware.Protected())

	protected.Get("/stats", handlers.GetStats)
	protected.Get("/sentinel-telemetry", handlers.GetSentinelTelemetry)
	protected.Get("/sentinel-logs", handlers.GetSentinelFilteredLogs)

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
