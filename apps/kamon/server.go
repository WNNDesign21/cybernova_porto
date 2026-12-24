package main

import (
	"log"
	"net/http"
	"os"
	"strconv"

	"cybernova-portfolio/internal/kamon"
)

func main() {
	// Initialize SQLite database
	dbPath := os.Getenv("KAMON_DB_PATH")
	if dbPath == "" {
		if _, err := os.Stat("g:\\cybernova-portfolio\\kamon.db"); err == nil {
			dbPath = "g:\\cybernova-portfolio\\kamon.db"
		} else {
			dbPath = "./kamon.db"
		}
	}
	_, err := kamon.InitKamonDB(dbPath)
	if err != nil {
		log.Fatalf("Kamon DB Init error: %v", err)
	}
	log.Printf("✅ Kamon SQLite Database Connected (%s) & Migrated Successfully.\n", dbPath)

	hub := kamon.NewHub()
	go hub.Run()

	// WebSocket Multiplayer endpoint
	http.HandleFunc("/ws", func(w http.ResponseWriter, r *http.Request) {
		kamon.ServeWs(hub, w, r)
	})

	// Auth & Friendship REST API endpoints
	http.HandleFunc("/api/auth", kamon.HandleAuth)
	http.HandleFunc("/api/auth/login", kamon.HandleLogin)
	http.HandleFunc("/api/auth/register", kamon.HandleRegister)
	http.HandleFunc("/api/auth/google", kamon.HandleGoogleAuth)
	http.HandleFunc("/api/friends", kamon.HandleGetFriends)
	http.HandleFunc("/api/friends/add", kamon.HandleAddFriend)
	http.HandleFunc("/api/profile", kamon.HandleGetProfile)
	http.HandleFunc("/api/profile/update", kamon.HandleUpdateProfile)
	http.HandleFunc("/api/shop/items", kamon.HandleGetShop)
	http.HandleFunc("/api/shop/buy", kamon.HandleBuyItem)
	http.HandleFunc("/api/inventory", kamon.HandleGetInventory)

	http.HandleFunc("/health", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		w.Write([]byte(`{"status":"ok","app":"kamon-server","db":"sqlite"}`))
	})

	port := 3006
	log.Printf(">>> KAMON MULTIPLAYER & DATABASE SERVER STARTED ON :%d <<<\n", port)
	if err := http.ListenAndServe(":"+strconv.Itoa(port), nil); err != nil {
		log.Fatalf("Server Listen error: %v", err)
	}
}
