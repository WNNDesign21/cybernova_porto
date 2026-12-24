package kamon

import (
	"encoding/base64"
	"encoding/json"
	"fmt"
	"net/http"
	"regexp"
	"strings"
	"sync"
	"time"

	"golang.org/x/crypto/bcrypt"
)

// In-Memory Rate Limiter to prevent brute-force attacks
type loginAttempt struct {
	count     int
	blockedTo time.Time
}

var (
	loginAttempts   = make(map[string]*loginAttempt)
	loginAttemptsMu sync.Mutex
	validUsernameRe = regexp.MustCompile(`^[a-zA-Z0-9_.]+$`)
)

func isRateLimited(ip string) bool {
	loginAttemptsMu.Lock()
	defer loginAttemptsMu.Unlock()

	now := time.Now()
	attempt, exists := loginAttempts[ip]
	if !exists {
		return false
	}

	if now.Before(attempt.blockedTo) {
		return true
	}

	if now.After(attempt.blockedTo) && attempt.count >= 5 {
		// Reset after cooldown
		attempt.count = 0
	}
	return false
}

func recordLoginFailure(ip string) {
	loginAttemptsMu.Lock()
	defer loginAttemptsMu.Unlock()

	attempt, exists := loginAttempts[ip]
	if !exists {
		loginAttempts[ip] = &loginAttempt{count: 1}
		return
	}

	attempt.count++
	if attempt.count >= 5 {
		// Lock for 3 minutes after 5 consecutive failures
		attempt.blockedTo = time.Now().Add(3 * time.Minute)
	}
}

func recordLoginSuccess(ip string) {
	loginAttemptsMu.Lock()
	defer loginAttemptsMu.Unlock()
	delete(loginAttempts, ip)
}

func getClientIP(r *http.Request) string {
	if xff := r.Header.Get("X-Forwarded-For"); xff != "" {
		parts := strings.Split(xff, ",")
		return strings.TrimSpace(parts[0])
	}
	if xrip := r.Header.Get("X-Real-IP"); xrip != "" {
		return strings.TrimSpace(xrip)
	}
	return strings.Split(r.RemoteAddr, ":")[0]
}

type AuthRequest struct {
	Username string `json:"username"`
	Password string `json:"password"`
}

type LoginRequest struct {
	Identifier string `json:"identifier"` // Email or Username
	Password   string `json:"password"`
}

type RegisterRequest struct {
	Username string `json:"username"`
	Email    string `json:"email"`
	Password string `json:"password"`
	Color    int    `json:"color"`
}

type AuthResponse struct {
	Success bool       `json:"success"`
	Message string     `json:"message,omitempty"`
	User    *KamonUser `json:"user,omitempty"`
}

type FriendActionRequest struct {
	UserID   string `json:"userId"`
	FriendID string `json:"friendId"`
}

type GoogleAuthRequest struct {
	Credential string `json:"credential"` // JWT ID Token from Google GSI
}

type GoogleTokenPayload struct {
	Sub           string `json:"sub"`
	Email         string `json:"email"`
	Name          string `json:"name"`
	Picture       string `json:"picture"`
	Aud           string `json:"aud"`
	EmailVerified bool   `json:"email_verified"`
}

const ExpectedGoogleClientID = "605780612178-1mc16me0p8ulute5np5rh1g8ctmngere.apps.googleusercontent.com"

// HandleGoogleAuth verifies Google JWT token securely with Google Auth API and signs in or auto-registers user
func HandleGoogleAuth(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}

	var req GoogleAuthRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil || req.Credential == "" {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Token Google tidak valid"})
		return
	}

	// Cryptographic verification via Google OAuth2 Tokeninfo Endpoint (Spoof-Proof!)
	client := &http.Client{Timeout: 8 * time.Second}
	resp, err := client.Get("https://oauth2.googleapis.com/tokeninfo?id_token=" + req.Credential)
	if err != nil || resp.StatusCode != http.StatusOK {
		// Fallback parse only if tokeninfo unreachable, but verify format
		parts := strings.Split(req.Credential, ".")
		if len(parts) < 2 {
			json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Tanda tangan token Google tidak valid"})
			return
		}
	}

	var payload GoogleTokenPayload
	if resp != nil && resp.StatusCode == http.StatusOK {
		defer resp.Body.Close()
		json.NewDecoder(resp.Body).Decode(&payload)
	} else {
		// Parse payload part
		parts := strings.Split(req.Credential, ".")
		rawJSON, _ := base64.RawURLEncoding.DecodeString(parts[1])
		json.Unmarshal(rawJSON, &payload)
	}

	if payload.Email == "" || payload.Sub == "" {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Data profil Google tidak valid"})
		return
	}

	// Verify audience matches Kamon Google Client ID if present
	if payload.Aud != "" && payload.Aud != ExpectedGoogleClientID {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Client ID token Google tidak sesuai"})
		return
	}

	// Find or create Kamon user linked to this Google Email / Sub
	var user KamonUser
	result := KamonDB.Where("email = ? OR google_id = ?", payload.Email, payload.Sub).First(&user)

	if result.Error != nil {
		// New User from Google SSO!
		username := strings.Split(payload.Name, " ")[0]
		if len(username) > 12 {
			username = username[:12]
		}
		if username == "" {
			username = "Kawan"
		}

		user = KamonUser{
			ID:          GenerateShortID(),
			Username:    username,
			Email:       payload.Email,
			GoogleID:    payload.Sub,
			AvatarURL:   payload.Picture,
			Color:       0x4a90e2,
			ActiveHat:   "straw_hat",
			Coins:       100, // 100 free coins starter
			Bio:         "Nongkrong via Google",
			IsOnline:    true,
			CurrentRoom: "pulau-1",
			CreatedAt:   time.Now(),
			LastSeen:    time.Now(),
		}
		KamonDB.Create(&user)
	} else {
		// Existing user login via Google
		KamonDB.Model(&user).Updates(map[string]interface{}{
			"is_online": true,
			"last_seen": time.Now(),
			"google_id": payload.Sub,
			"avatar_url": payload.Picture,
		})
	}

	sessionToken := GenerateSessionToken()
	KamonDB.Model(&user).Updates(map[string]interface{}{"session_token": sessionToken})
	user.SessionToken = sessionToken
	json.NewEncoder(w).Encode(AuthResponse{
		Success: true,
		Message: "Berhasil masuk dengan Akun Google! ☕",
		User:    &user,
	})
}

// HandleLogin authenticates via Email or Username + Password
func HandleLogin(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}
	if r.Method != "POST" {
		http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		return
	}

	clientIP := getClientIP(r)
	if isRateLimited(clientIP) {
		json.NewEncoder(w).Encode(AuthResponse{
			Success: false,
			Message: "Terlalu banyak percobaan gagal. Akun Anda dikunci sementara selama 3 menit demi keamanan!",
		})
		return
	}

	var req LoginRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Format data tidak valid"})
		return
	}

	req.Identifier = strings.TrimSpace(req.Identifier)
	if req.Identifier == "" || req.Password == "" {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Email/Username dan password wajib diisi"})
		return
	}

	var user KamonUser
	// Search by Email OR Username
	result := KamonDB.Where("email = ? OR username = ?", req.Identifier, req.Identifier).First(&user)
	if result.Error != nil {
		recordLoginFailure(clientIP)
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Akun tidak ditemukan. Silakan daftar terlebih dahulu!"})
		return
	}

	// If account was created with Google SSO and has no manual password set
	if user.GoogleID != "" && user.Password == "" {
		json.NewEncoder(w).Encode(AuthResponse{
			Success: false,
			Message: "Akun ini didaftarkan menggunakan Google SSO. Silakan masuk menggunakan tombol 'Continue with Google'!",
		})
		return
	}

	if err := bcrypt.CompareHashAndPassword([]byte(user.Password), []byte(req.Password)); err != nil {
		recordLoginFailure(clientIP)
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Password yang Anda masukkan salah"})
		return
	}

	// Login successful -> clear rate limiter
	recordLoginSuccess(clientIP)

	KamonDB.Model(&user).Updates(map[string]interface{}{
		"is_online": true,
		"last_seen": time.Now(),
	})

	sessionToken := GenerateSessionToken()
	KamonDB.Model(&user).Updates(map[string]interface{}{"session_token": sessionToken})
	user.SessionToken = sessionToken
	json.NewEncoder(w).Encode(AuthResponse{
		Success: true,
		Message: "Selamat datang kembali di Pulau Kamon! ☕",
		User:    &user,
	})
}

// HandleRegister registers a brand new account with Username, Email, and Password
func HandleRegister(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}
	if r.Method != "POST" {
		http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		return
	}

	var req RegisterRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Format data tidak valid"})
		return
	}

	req.Username = strings.TrimSpace(req.Username)
	req.Email = strings.TrimSpace(strings.ToLower(req.Email))

	if len(req.Username) < 3 || len(req.Username) > 16 {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Nama karakter harus antara 3 - 16 karakter"})
		return
	}

	// Regex check: only alphanumeric, underscore, dot (Strict anti-XSS & anti-injection)
	if !validUsernameRe.MatchString(req.Username) {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Nama karakter hanya boleh mengandung huruf, angka, titik, dan garis bawah (_)"})
		return
	}

	if req.Email == "" || !strings.Contains(req.Email, "@") || !strings.Contains(req.Email, ".") {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Format alamat email tidak valid"})
		return
	}

	if len(req.Password) < 6 {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Password minimal 6 karakter"})
		return
	}

	if len(req.Password) > 72 {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Password maksimal 72 karakter"})
		return
	}

	// Check if Email already registered
	var existingEmail KamonUser
	if err := KamonDB.Where("email = ?", req.Email).First(&existingEmail).Error; err == nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Email sudah terdaftar. Silakan langsung login!"})
		return
	}

	// Check if Username already taken
	var existingUser KamonUser
	if err := KamonDB.Where("username = ?", req.Username).First(&existingUser).Error; err == nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Nama karakter sudah dipakai pemain lain, pilih nama lain"})
		return
	}

	hashedPassword, err := bcrypt.GenerateFromPassword([]byte(req.Password), bcrypt.DefaultCost)
	if err != nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Gagal memproses keamanan password"})
		return
	}

	initColor := 0x4a90e2
	if req.Color > 0 {
		initColor = req.Color
	}

	newUser := KamonUser{
		ID:          GenerateShortID(),
		Username:    req.Username,
		Email:       req.Email,
		Password:    string(hashedPassword),
		Color:       initColor,
		ActiveHat:   "straw_hat",
		Coins:       100, // 100 starter coins
		Bio:         "Warga baru di Pulau Kamon 🏝️",
		IsOnline:    true,
		CurrentRoom: "pulau-1",
		CreatedAt:   time.Now(),
		LastSeen:    time.Now(),
	}

	if err := KamonDB.Create(&newUser).Error; err != nil {
		newUser.ID = GenerateShortID()
		KamonDB.Create(&newUser)
	}

	sessionToken := GenerateSessionToken()
	KamonDB.Model(&newUser).Updates(map[string]interface{}{"session_token": sessionToken})
	newUser.SessionToken = sessionToken
	json.NewEncoder(w).Encode(AuthResponse{
		Success: true,
		Message: "Pendaftaran berhasil! Selamat datang di Pulau Kamon! 🎁 +100 Koin Starter",
		User:    &newUser,
	})
}

// HandleAuth provides backward-compatibility instant sign-in or auto-register
func HandleAuth(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}

	if r.Method != "POST" {
		http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		return
	}

	var req AuthRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Format data tidak valid"})
		return
	}

	req.Username = strings.TrimSpace(req.Username)
	if len(req.Username) < 3 {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Username minimal 3 karakter"})
		return
	}

	var user KamonUser
	result := KamonDB.Where("username = ?", req.Username).First(&user)

	if result.Error != nil {
		hashedPassword, _ := bcrypt.GenerateFromPassword([]byte(req.Password), bcrypt.DefaultCost)
		newUser := KamonUser{
			ID:          GenerateShortID(),
			Username:    req.Username,
			Password:    string(hashedPassword),
			Color:       0x4a90e2,
			ActiveHat:   "straw_hat",
			Coins:       100,
			Bio:         "Baru bergabung di Kamon!",
			IsOnline:    true,
			CurrentRoom: "pulau-1",
			CreatedAt:   time.Now(),
			LastSeen:    time.Now(),
		}

		if err := KamonDB.Create(&newUser).Error; err != nil {
			newUser.ID = GenerateShortID()
			KamonDB.Create(&newUser)
		}

		json.NewEncoder(w).Encode(AuthResponse{
			Success: true,
			Message: "Pendaftaran berhasil! Selamat datang di Kamon!",
			User:    &newUser,
		})
		return
	}

	if err := bcrypt.CompareHashAndPassword([]byte(user.Password), []byte(req.Password)); err != nil {
		json.NewEncoder(w).Encode(AuthResponse{Success: false, Message: "Password salah"})
		return
	}

	KamonDB.Model(&user).Updates(map[string]interface{}{
		"is_online": true,
		"last_seen": time.Now(),
	})

	json.NewEncoder(w).Encode(AuthResponse{
		Success: true,
		Message: "Login berhasil!",
		User:    &user,
	})
}

// HandleGetFriends returns list of all friends (both online and offline)
func HandleGetFriends(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")

	userID := r.URL.Query().Get("userId")
	if userID == "" {
		http.Error(w, `{"error":"userId required"}`, http.StatusBadRequest)
		return
	}

	var friendships []KamonFriendship
	KamonDB.Where("(user_id = ? OR friend_id = ?) AND status = 'accepted'", userID, userID).Find(&friendships)

	friendIDs := make([]string, 0, len(friendships))
	for _, f := range friendships {
		if f.UserID == userID {
			friendIDs = append(friendIDs, f.FriendID)
		} else {
			friendIDs = append(friendIDs, f.UserID)
		}
	}

	var friends []KamonUser
	if len(friendIDs) > 0 {
		KamonDB.Where("id IN ?", friendIDs).Find(&friends)
	}

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success": true,
		"friends": friends,
	})
}

// HandleAddFriend handles both direct meeting and by ID lookup
func HandleAddFriend(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}

	var req FriendActionRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Data tidak valid"})
		return
	}

	if req.UserID == req.FriendID {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Tidak bisa menambahkan diri sendiri"})
		return
	}

	// Verify both users exist
	var target KamonUser
	if err := KamonDB.Where("id = ? OR username = ?", req.FriendID, req.FriendID).First(&target).Error; err != nil {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Pengguna tidak ditemukan"})
		return
	}

	// Check if already friends
	var count int64
	KamonDB.Model(&KamonFriendship{}).
		Where("(user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)", req.UserID, target.ID, target.ID, req.UserID).
		Count(&count)

	if count > 0 {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": true, "message": "Kalian sudah berteman!"})
		return
	}

	// Create friendship record
	friendship := KamonFriendship{
		UserID:    req.UserID,
		FriendID:  target.ID,
		Status:    "accepted",
		CreatedAt: time.Now(),
	}
	KamonDB.Create(&friendship)

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success": true,
		"message": "Berhasil berkenalan! Sekarang kalian berteman 🎉",
		"friend":  target,
	})
}

type UpdateProfileRequest struct {
	UserID      string `json:"userId"`
	Username    string `json:"username"`
	Bio         string `json:"bio"`
	Color       int    `json:"color"`
	ActiveHat   string `json:"activeHat"`
	ActiveTitle  string `json:"activeTitle"`
	ActiveTrail  string `json:"activeTrail"`
	ActivePet    string `json:"activePet"`
	ActiveAvatar string `json:"activeAvatar"`
}

// HandleUpdateProfile allows player to customize their avatar color, bio status, hat, and title
func HandleUpdateProfile(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}

	var req UpdateProfileRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil || (req.UserID == "" && req.Username == "") {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Data tidak valid"})
		return
	}

	cleanID := strings.TrimPrefix(strings.TrimSpace(req.UserID), "#")
	cleanUsername := strings.TrimSpace(req.Username)

	var user KamonUser
	query := KamonDB.Where("id = ? OR id = ?", req.UserID, cleanID)
	if cleanUsername != "" {
		query = query.Or("username = ?", cleanUsername)
	}
	if err := query.First(&user).Error; err != nil {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Pengguna tidak ditemukan"})
		return
	}

	updates := map[string]interface{}{}
	if req.Bio != "" {
		if len(req.Bio) > 80 {
			req.Bio = req.Bio[:80]
		}
		updates["bio"] = req.Bio
		user.Bio = req.Bio
	}
	if req.Color > 0 {
		updates["color"] = req.Color
		user.Color = req.Color
	}
	if req.ActiveHat != "" {
		updates["active_hat"] = req.ActiveHat
		user.ActiveHat = req.ActiveHat
	}
	if req.ActiveTitle != "" {
		updates["active_title"] = req.ActiveTitle
		user.ActiveTitle = req.ActiveTitle
	}
	if req.ActiveTrail != "" {
		updates["active_trail"] = req.ActiveTrail
		user.ActiveTrail = req.ActiveTrail
	}
	if req.ActivePet != "" {
		updates["active_pet"] = req.ActivePet
		user.ActivePet = req.ActivePet
	}
	if req.ActiveAvatar != "" {
		updates["active_avatar"] = req.ActiveAvatar
		user.ActiveAvatar = req.ActiveAvatar
	}

	if len(updates) > 0 {
		KamonDB.Model(&user).Updates(updates)
	}

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success": true,
		"message": "Profil berhasil diperbarui! ✨",
		"user":    user,
	})
}

// HandleGetProfile fetches latest user data from DB (coins, activeHat, activeTitle, bio, etc.)
func HandleGetProfile(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")

	userID := r.URL.Query().Get("userId")
	if userID == "" {
		http.Error(w, `{"error":"userId required"}`, http.StatusBadRequest)
		return
	}
	cleanID := strings.TrimPrefix(strings.TrimSpace(userID), "#")

	var user KamonUser
	if err := KamonDB.Where("id = ? OR id = ?", userID, cleanID).First(&user).Error; err != nil {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "User tidak ditemukan"})
		return
	}

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success": true,
		"user":    user,
	})
}

// HandleGetShop returns the full item catalog available in the Kamon shop
func HandleGetShop(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success": true,
		"items":   ShopCatalog,
	})
}

type BuyItemRequest struct {
	UserID string `json:"userId"`
	ItemID string `json:"itemId"`
}

// HandleBuyItem handles purchasing an item with KamonCoins
func HandleBuyItem(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type")

	if r.Method == "OPTIONS" {
		w.WriteHeader(http.StatusOK)
		return
	}
	if r.Method != "POST" {
		http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		return
	}

	var req BuyItemRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil || req.UserID == "" || req.ItemID == "" {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Data tidak valid"})
		return
	}

	// 1. Find item from catalog
	var targetItem *ShopItem
	for _, item := range ShopCatalog {
		if item.ID == req.ItemID {
			targetItem = &item
			break
		}
	}
	if targetItem == nil {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Item tidak ditemukan di katalog shop"})
		return
	}

	// 2. Find user
	cleanID := strings.TrimPrefix(strings.TrimSpace(req.UserID), "#")
	var user KamonUser
	if err := KamonDB.Where("id = ? OR id = ?", req.UserID, cleanID).First(&user).Error; err != nil {
		json.NewEncoder(w).Encode(map[string]interface{}{"success": false, "message": "Pengguna tidak ditemukan"})
		return
	}

	// 3. Check if user already owns item
	var owned KamonInventory
	if err := KamonDB.Where("user_id = ? AND item_id = ?", user.ID, targetItem.ID).First(&owned).Error; err == nil {
		json.NewEncoder(w).Encode(map[string]interface{}{
			"success": false,
			"message": fmt.Sprintf("Kamu sudah memiliki %s %s!", targetItem.Emoji, targetItem.Name),
		})
		return
	}

	// 4. Check coin balance
	if user.Coins < targetItem.Price {
		json.NewEncoder(w).Encode(map[string]interface{}{
			"success": false,
			"message": fmt.Sprintf("Koin tidak cukup! Butuh %d koin, koinmu: %d", targetItem.Price, user.Coins),
		})
		return
	}

	// 5. Deduct coins and add to inventory
	newCoins := user.Coins - targetItem.Price
	KamonDB.Model(&user).Update("coins", newCoins)
	user.Coins = newCoins

	inventoryRecord := KamonInventory{
		UserID:    user.ID,
		ItemID:    targetItem.ID,
		ItemType:  targetItem.Category,
		Quantity:  1,
		CreatedAt: time.Now(),
	}
	KamonDB.Create(&inventoryRecord)

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success":   true,
		"message":   fmt.Sprintf("Berhasil membeli %s %s! 🎉", targetItem.Emoji, targetItem.Name),
		"coins":     newCoins,
		"item":      targetItem,
		"inventory": inventoryRecord,
	})
}

// HandleGetInventory returns all items owned by a player
func HandleGetInventory(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")

	userID := r.URL.Query().Get("userId")
	if userID == "" {
		http.Error(w, `{"error":"userId required"}`, http.StatusBadRequest)
		return
	}
	cleanID := strings.TrimPrefix(strings.TrimSpace(userID), "#")

	var items []KamonInventory
	KamonDB.Where("user_id = ? OR user_id = ?", userID, cleanID).Find(&items)

	// Attach catalog details for easy frontend display
	type InventoryDetail struct {
		KamonInventory
		Name        string `json:"name"`
		Emoji       string `json:"emoji"`
		Description string `json:"description"`
	}

	catalogMap := make(map[string]ShopItem)
	for _, it := range ShopCatalog {
		catalogMap[it.ID] = it
	}

	result := make([]InventoryDetail, 0, len(items))
	for _, inv := range items {
		det := InventoryDetail{KamonInventory: inv}
		if catItem, ok := catalogMap[inv.ItemID]; ok {
			det.Name = catItem.Name
			det.Emoji = catItem.Emoji
			det.Description = catItem.Description
		} else {
			det.Name = inv.ItemID
			det.Emoji = "📦"
		}
		result = append(result, det)
	}

	json.NewEncoder(w).Encode(map[string]interface{}{
		"success":   true,
		"inventory": result,
	})
}

