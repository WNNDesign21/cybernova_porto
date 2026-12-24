package kamon

import (
	"encoding/binary"
	"encoding/json"
	"log"
	"math"
	"net"
	"net/http"
	"strconv"
	"sync"
	"time"

	"github.com/gorilla/websocket"
)

var upgrader = websocket.Upgrader{
	CheckOrigin: func(r *http.Request) bool {
		return true // Allow all origins for easy mobile/local testing
	},
	ReadBufferSize:  1024,
	WriteBufferSize: 1024,
}

// PlayerState represents a player's spatial transform and state
type PlayerState struct {
	ID       string  `json:"id"`
	Name     string  `json:"name"`
	Color    int     `json:"color"`
	X        float64 `json:"x"`
	Y        float64 `json:"y"`
	Z        float64 `json:"z"`
	Vx       float64 `json:"vx,omitempty"`
	Vy       float64 `json:"vy,omitempty"`
	Vz       float64 `json:"vz,omitempty"`
	Rot      float64 `json:"rot"`
	IsMoving bool    `json:"isMoving"`
	Action   string  `json:"action"` // "idle", "sit", "dance", "wave", "sleep"
	Time     int64   `json:"time,omitempty"`
}

// Message types
type Packet struct {
	Type    string         `json:"type"` // "init", "join", "leave", "sync", "chat", "emote", "ping"
	Player  *PlayerState   `json:"player,omitempty"`
	Players []*PlayerState `json:"players,omitempty"`
	Chat    *ChatMsg       `json:"chat,omitempty"`
	Emote   *EmoteMsg      `json:"emote,omitempty"`
	Time    float64        `json:"time,omitempty"`
}

type EmoteMsg struct {
	PlayerID string `json:"playerId"`
	Action   string `json:"action"` // "dance", "wave", "sleep", "sit", "stand"
}

type ChatMsg struct {
	PlayerID string `json:"playerId"`
	Message  string `json:"message"`
}

type WSMessage struct {
	Type int
	Data []byte
}

type Client struct {
	hub         *Hub
	conn        *websocket.Conn
	send        chan WSMessage
	player      PlayerState
	forceKicked bool // set true when kicked by a newer login so readPump skips offline update
}

type Hub struct {
	clients    map[*Client]bool
	players    map[string]*PlayerState
	broadcast  chan WSMessage
	register   chan *Client
	unregister chan *Client
	mu         sync.RWMutex
}

func NewHub() *Hub {
	return &Hub{
		clients:    make(map[*Client]bool),
		players:    make(map[string]*PlayerState),
		broadcast:  make(chan WSMessage, 2048),
		register:   make(chan *Client),
		unregister: make(chan *Client),
	}
}

func (h *Hub) Run() {
	for {
		select {
		case client := <-h.register:
			h.mu.Lock()
			for existingClient := range h.clients {
				if existingClient.player.ID == client.player.ID {
					// Send force-logout notification BEFORE closing
					existingClient.forceKicked = true
					logoutPkt, _ := json.Marshal(map[string]string{"type": "forceLogout", "message": "Sesi Anda dibuka di perangkat lain. Anda telah dikeluarkan."})
					select {
					case existingClient.send <- WSMessage{Type: websocket.TextMessage, Data: logoutPkt}:
					default:
					}
					delete(h.clients, existingClient)
					delete(h.players, existingClient.player.ID)
					close(existingClient.send)
				}
			}
			h.clients[client] = true
			h.players[client.player.ID] = &client.player
			
			// Send current active player list to newly joined client
			activePlayers := make([]*PlayerState, 0, len(h.players))
			for _, p := range h.players {
				activePlayers = append(activePlayers, p)
			}
			initPacket, _ := json.Marshal(Packet{
				Type:    "init",
				Player:  &client.player,
				Players: activePlayers,
			})
			client.send <- WSMessage{Type: websocket.TextMessage, Data: initPacket}

			// Notify others that this player joined
			joinPacket, _ := json.Marshal(Packet{
				Type:   "join",
				Player: &client.player,
			})
			h.mu.Unlock()
			h.broadcastRawWS(websocket.TextMessage, joinPacket, client)

		case client := <-h.unregister:
			h.mu.Lock()
			if _, ok := h.clients[client]; ok {
				delete(h.clients, client)
				delete(h.players, client.player.ID)
				close(client.send)

				// Notify all clients this player left
				leavePacket, _ := json.Marshal(Packet{
					Type:   "leave",
					Player: &client.player,
				})
				h.mu.Unlock()
				h.broadcastRawWS(websocket.TextMessage, leavePacket, nil)
			} else {
				h.mu.Unlock()
			}

		case message := <-h.broadcast:
			h.mu.RLock()
			recipients := make([]chan WSMessage, 0, len(h.clients))
			for client := range h.clients {
				if client.send != nil {
					recipients = append(recipients, client.send)
				}
			}
			h.mu.RUnlock()

			for _, sendChan := range recipients {
				select {
				case sendChan <- message:
				default:
					// Drop packet instead of disconnecting client if channel is momentarily busy
				}
			}
		}
	}
}

func (h *Hub) broadcastPacket(data []byte, except *Client) {
	h.broadcastRawWS(websocket.TextMessage, data, except)
}

func (h *Hub) broadcastRawWS(msgType int, data []byte, except *Client) {
	msg := WSMessage{Type: msgType, Data: data}

	// 1. Snapshot recipients under short RLock so we never block other goroutines
	h.mu.RLock()
	recipients := make([]chan WSMessage, 0, len(h.clients))
	for client := range h.clients {
		if client != except && client.send != nil {
			recipients = append(recipients, client.send)
		}
	}
	h.mu.RUnlock()

	// 2. Dispatch non-blocking send to per-client buffered channels outside the global lock
	// This guarantees a slow/laggy connection NEVER bottlenecks or creates ping spikes for other clients!
	for _, sendChan := range recipients {
		select {
		case sendChan <- msg:
		default:
			// Non-blocking drop for high-frequency packets to avoid backpressure disconnects
		}
	}
}

func ServeWs(hub *Hub, w http.ResponseWriter, r *http.Request) {
	conn, err := upgrader.Upgrade(w, r, nil)
	if err != nil {
		log.Println("Upgrade websocket err:", err)
		return
	}

	// Disable Nagle's Algorithm and delayed ACK at OS level so 38-byte packets are dispatched immediately
	if tcpConn, ok := conn.UnderlyingConn().(*net.TCPConn); ok {
		tcpConn.SetNoDelay(true)
		EnableTcpQuickAck(tcpConn)
	}

	token := r.URL.Query().Get("token")
	playerID := r.URL.Query().Get("id")
	playerName := r.URL.Query().Get("name")

	if token != "" && KamonDB != nil {
		var user KamonUser
		if err := KamonDB.Where("token = ?", token).First(&user).Error; err == nil {
			playerID = user.ID
			playerName = user.Username
		}
	}

	if playerID == "" {
		playerID = GenerateShortID()
	}
	if playerName == "" {
		playerName = "Kawan"
	}

	// Auto-create / update player in KamonDB so they can be friended immediately
	if KamonDB != nil {
		var existing KamonUser
		if err := KamonDB.Where("id = ?", playerID).First(&existing).Error; err != nil {
			newUser := KamonUser{
				ID:          playerID,
				Username:    playerName,
				Password:    "-",
				Color:       0x4a90e2,
				ActiveHat:   "straw_hat",
				Coins:       100,
				Bio:         "Nongkrong santai di Kamon",
				IsOnline:    true,
				CurrentRoom: "pulau-1",
				CreatedAt:   time.Now(),
				LastSeen:    time.Now(),
			}
			KamonDB.Create(&newUser)
		} else {
			KamonDB.Model(&existing).Updates(map[string]interface{}{
				"is_online": true,
				"last_seen": time.Now(),
			})
		}
	}

	// Read spawn position if provided by client
	var spawnX, spawnY, spawnZ, spawnRot float64
	if xStr := r.URL.Query().Get("x"); xStr != "" {
		spawnX, _ = strconv.ParseFloat(xStr, 64)
	}
	if yStr := r.URL.Query().Get("y"); yStr != "" {
		spawnY, _ = strconv.ParseFloat(yStr, 64)
	}
	if zStr := r.URL.Query().Get("z"); zStr != "" {
		spawnZ, _ = strconv.ParseFloat(zStr, 64)
	}
	if rotStr := r.URL.Query().Get("rot"); rotStr != "" {
		spawnRot, _ = strconv.ParseFloat(rotStr, 64)
	}

	client := &Client{
		hub:  hub,
		conn: conn,
		send: make(chan WSMessage, 1024),
		player: PlayerState{
			ID:   playerID,
			Name: playerName,
			X:    spawnX,
			Y:    spawnY,
			Z:    spawnZ,
			Rot:  spawnRot,
		},
	}

	client.hub.register <- client

	go client.writePump()
	go client.readPump()
}

func actionCodeToString(code byte) string {
	switch code {
	case 1:
		return "sit"
	case 2:
		return "dance"
	case 3:
		return "wave"
	case 4:
		return "clap"
	case 5:
		return "sleep"
	default:
		return "idle"
	}
}

func (c *Client) readPump() {
	defer func() {
		if !c.forceKicked {
			// Only send unregister if not already removed by force-logout
			c.hub.unregister <- c
		}
		c.conn.Close()

		// Only mark offline if NOT force-kicked (new session handles online status)
		if KamonDB != nil && c.player.ID != "" && !c.forceKicked {
			KamonDB.Model(&KamonUser{}).Where("id = ?", c.player.ID).Updates(map[string]interface{}{
				"is_online": false,
				"last_seen": time.Now(),
			})
		}
	}()

	c.conn.SetReadLimit(4096)
	c.conn.SetReadDeadline(time.Now().Add(60 * time.Second))
	c.conn.SetPongHandler(func(string) error {
		c.conn.SetReadDeadline(time.Now().Add(60 * time.Second))
		return nil
	})

	for {
		msgType, message, err := c.conn.ReadMessage()
		if err != nil {
			break
		}

		// 1. High-Frequency Binary Movement Packet (38 Bytes Dead-Reckoning: 0x01 + 8B ID + X + Y + Z + Rot + Vx + Vy + Vz + Flags)
		if msgType == websocket.BinaryMessage || len(message) == 38 || len(message) == 26 {
			if len(message) >= 26 && message[0] == 0x01 {
				// Parse floats (little endian)
				xBits := binary.LittleEndian.Uint32(message[9:13])
				yBits := binary.LittleEndian.Uint32(message[13:17])
				zBits := binary.LittleEndian.Uint32(message[17:21])
				rotBits := binary.LittleEndian.Uint32(message[21:25])

				var vx, vy, vz float64
				var flags byte
				if len(message) >= 38 {
					vxBits := binary.LittleEndian.Uint32(message[25:29])
					vyBits := binary.LittleEndian.Uint32(message[29:33])
					vzBits := binary.LittleEndian.Uint32(message[33:37])
					flags = message[37]
					vx = float64(math.Float32frombits(vxBits))
					vy = float64(math.Float32frombits(vyBits))
					vz = float64(math.Float32frombits(vzBits))
				} else {
					flags = message[25]
				}

				posX := float64(math.Float32frombits(xBits))
				posY := float64(math.Float32frombits(yBits))
				posZ := float64(math.Float32frombits(zBits))
				rot := float64(math.Float32frombits(rotBits))
				isMoving := (flags & 0x01) != 0
				actionCode := (flags >> 1) & 0x07

				c.hub.mu.Lock()
				if player, ok := c.hub.players[c.player.ID]; ok {
					player.X = posX
					player.Y = posY
					player.Z = posZ
					player.Vx = vx
					player.Vy = vy
					player.Vz = vz
					player.Rot = rot
					player.IsMoving = isMoving
					player.Action = actionCodeToString(actionCode)
					player.Time = time.Now().UnixMilli()
				}
				c.hub.mu.Unlock()

				// Overwrite client ID in bytes 1..8 with verified server-side player ID
				idBytes := []byte(c.player.ID)
				for i := 0; i < 8; i++ {
					if i < len(idBytes) {
						message[1+i] = idBytes[i]
					} else {
						message[1+i] = 0
					}
				}

				// Instant relay binary packet (websocket.BinaryMessage) to all other clients
				c.hub.broadcastRawWS(websocket.BinaryMessage, message, c)
				continue
			}
		}

		// 2. Text / JSON Packets (Join, Leave, Chat, Emote, Ping)
		var p Packet
		if err := json.Unmarshal(message, &p); err == nil {
			if p.Type == "move" && p.Player != nil {
				c.hub.mu.Lock()
				if player, ok := c.hub.players[c.player.ID]; ok {
					player.X = p.Player.X
					player.Y = p.Player.Y
					player.Z = p.Player.Z
					player.Vx = p.Player.Vx
					player.Vy = p.Player.Vy
					player.Vz = p.Player.Vz
					player.Rot = p.Player.Rot
					player.IsMoving = p.Player.IsMoving
					player.Action = p.Player.Action
					player.Time = p.Player.Time
				}
				c.hub.mu.Unlock()

				// Instant relay to other peers
				c.hub.broadcastPacket(message, c)
			} else if p.Type == "emote" && p.Emote != nil {
				c.hub.mu.Lock()
				if player, ok := c.hub.players[c.player.ID]; ok {
					player.Action = p.Emote.Action
				}
				c.hub.mu.Unlock()
				// Broadcast emote to all players
				emotePacket, _ := json.Marshal(Packet{
					Type:  "emote",
					Emote: p.Emote,
				})
				c.hub.broadcastPacket(emotePacket, nil)
			} else if p.Type == "chat" && p.Chat != nil {
				// Broadcast chat immediately to all players
				chatPacket, _ := json.Marshal(Packet{
					Type: "chat",
					Chat: p.Chat,
				})
				c.hub.broadcastPacket(chatPacket, nil)
			} else if p.Type == "ping" {
				// Echo pong with client timestamp back to sender only
				pongPacket, _ := json.Marshal(map[string]interface{}{
					"type": "pong",
					"time": p.Time,
				})
				select {
				case c.send <- WSMessage{Type: websocket.TextMessage, Data: pongPacket}:
				default:
				}
			}
		}
	}
}

func (c *Client) writePump() {
	ticker := time.NewTicker(20 * time.Second)
	defer func() {
		ticker.Stop()
		c.conn.Close()
	}()

	for {
		select {
		case msg, ok := <-c.send:
			c.conn.SetWriteDeadline(time.Now().Add(10 * time.Second))
			if !ok {
				c.conn.WriteMessage(websocket.CloseMessage, []byte{})
				return
			}
			w, err := c.conn.NextWriter(msg.Type)
			if err != nil {
				return
			}
			w.Write(msg.Data)
			if err := w.Close(); err != nil {
				return
			}
		case <-ticker.C:
			c.conn.SetWriteDeadline(time.Now().Add(10 * time.Second))
			if err := c.conn.WriteMessage(websocket.PingMessage, nil); err != nil {
				return
			}
		}
	}
}
