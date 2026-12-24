# GEMINI.md - PROJECT ARCHITECTURE, HARDENING & EXECUTION CONSTRAINTS
**PROJECT CODENAME:** THE LIVING DIGITAL MONOLITH (EGO-PLAYGROUND)
**STATUS:** CLASSIFIED // PRODUCTION RIGID SPECIFICATION
**CORE DIRECTIVE:** ZERO COMPROMISE. ULTRA-PERFORMANCE (< 0.5ms SLA). ZERO VULNERABILITY SURFACE.
note: respon chat selalu menggunakan bahasa indonesia
---

## 1. ABSOLUTE SYSTEM CONSTRAINTS (NON-NEGOTIABLE)

### A. Strict File Size Ceiling
- **MAXIMUM 450 LINES PER FILE (Hard Limit).** No exceptions.
- Any module, component, handler, or shader approaching 400 lines MUST be immediately decomposed into atomic sub-modules, hooks, utilities, or services.
- If an agent generates or refactors a file exceeding 450 lines, the build pipeline must consider it an architectural failure.

### B. Sub-0.5ms Response Time Guarantee (< 500µs SLA)
To guarantee `< 0.5ms` endpoint response latency regardless of database load or concurrent traffic:
1. **In-Memory Zero-Allocation Read Cache (Backend):**
   - The Go API MUST implement a high-speed lock-free / RWMutex-synchronized in-memory cache (`sync.Map` or atomic pointers) for all read paths (`GET /manifest`, `GET /engine-config`).
   - Read requests MUST NEVER hit MySQL directly on the critical hot path. The Go service fetches from MySQL only on boot and invalidates/updates the in-memory cache upon write mutations (`PATCH`, `PUT`).
   - API endpoints must serve public read requests strictly in **sub-100 microseconds (0.1ms)** directly from RAM.
2. **High-Efficiency Allocation (Go Fiber v3):**
   - Use `fasthttp` byte-level manipulation without unnecessary heap allocations.
   - Utilize memory byte pools (`sync.Pool`) for JSON encoding/decoding.
3. **Frontend Edge Caching & SSG:**
   - Static Asset Cache-Control: `public, max-age=31536000, immutable`.
   - API Response Cache Headers: `Cache-Control: public, max-age=60, stale-while-revalidate=300`.
   - Zero-blocking SSR: Render layout shell immediately, fetch shader configurations via non-blocking lightweight client RPC.

---

## 2. DEFENSIVE SYSTEM HARDENING & ZERO-ATTACK SURFACE

Any attempt to flood, exploit, or degrade this system must be nullified at the kernel/socket and application layer:

### A. DoS & Slowloris Annihilation
- **Kernel & Socket Timeout Guards:**
  - `ReadTimeout = 1 * time.Second`
  - `WriteTimeout = 1 * time.Second`
  - `IdleTimeout = 5 * time.Second`
  - Drop idle, incomplete, or malformed HTTP connections instantly before memory is allocated.
- **Aggressive Leaky-Bucket Rate Limiting (In-Memory Fiber Limiter):**
  - Public endpoints: Max 30 requests/minute per IP. Exceeding drops connections immediately with `429 Too Many Requests`.
  - Admin auth: Max 5 failed attempts per 15 minutes per IP. Automatic IP jail.
  - Body Limit Enforcement: Strictly cap request payload to `16 KB` for standard endpoints and `4 MB` for dossier uploads. Drop anything larger instantly at stream entry.

### B. Zero-Trust Access & Cryptographic Hardening
- **Authentication:**
  - Password hashing: **Argon2id** with memory cost `64MB`, time cost `3`, parallelism `2`.
  - Sessions: Stateless, cryptographically signed PASETO v4 or hardened JWT with HMAC-SHA256, 15-minute expiration, strict issuer/audience claims.
  - Secrets: All encryption keys injected exclusively via sealed runtime environment variables (`.env`).
- **SQL Injection Prevention:**
  - ZERO string concatenation in queries. 100% prepared statements (`sqlx` or `database/sql` parameter bindings).
  - MySQL user account partitioned with minimum privilege (`GRANT SELECT, INSERT, UPDATE`). Drop `FILE`, `SUPER`, `ALTER`, `DROP` permissions in production.
- **XSS, CSRF & Protocol Hardening:**
  - HTTP Security Headers enforced on every response:
    - `Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self' *;`
    - `X-Frame-Options: DENY`
    - `X-Content-Type-Options: nosniff`
    - `Referrer-Policy: strict-origin-when-cross-origin`
    - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - Input Sanitization: Strict regex validation and HTML entity escaping on all user transmission payloads.

---

## 3. MONOREPO STRUCTURE & FILE BOUNDARIES (< 450 LINES/FILE)

```text
.
├── apps/
│   ├── api/
│   │   ├── cmd/server/
│   │   │   └── main.go                  # Bootstrap, server lifecycle (< 150 lines)
│   │   ├── internal/
│   │   │   ├── cache/
│   │   │   │   └── store.go             # Sub-0.1ms atomic in-memory cache (< 200 lines)
│   │   │   ├── config/
│   │   │   │   └── env.go               # Validated env loader (< 100 lines)
│   │   │   ├── database/
│   │   │   │   └── mysql.go             # Connection pool & tuning (< 120 lines)
│   │   │   ├── handler/
│   │   │   │   ├── auth_handler.go      # Login, token issuance (< 180 lines)
│   │   │   │   ├── config_handler.go    # Shader configs with cache-invalidation (< 150 lines)
│   │   │   │   ├── profile_handler.go   # Manifest/Bio handler (< 160 lines)
│   │   │   │   └── transmission.go      # Contact submissions & sanitization (< 200 lines)
│   │   │   ├── middleware/
│   │   │   │   ├── security.go          # Hardened headers & CORS (< 120 lines)
│   │   │   │   ├── ratelimit.go         # Low-overhead IP bucket (< 150 lines)
│   │   │   │   └── auth_guard.go        # JWT/PASETO token verification (< 140 lines)
│   │   │   └── model/
│   │   │       ├── entity.go            # Structs & DB entities (< 150 lines)
│   │   │       └── dto.go               # Request/Response payloads (< 150 lines)
│   │   ├── Dockerfile
│   │   ├── go.mod
│   │   └── go.sum
│   └── web/
│       ├── src/
│       │   ├── app/
│       │   │   ├── page.tsx             # Master fixed-viewport orchestrator (< 250 lines)
│       │   │   ├── layout.tsx           # Global font, metadata, baseline CSS (< 100 lines)
│       │   │   └── admin/
│       │   │       ├── page.tsx         # Dashboard control center (< 350 lines)
│       │   │       └── login/page.tsx   # Minimalist credentials form (< 180 lines)
│       │   ├── canvas/
│       │   │   ├── CanvasRoot.tsx       # R3F Canvas & context initialization (< 160 lines)
│       │   │   ├── CameraRig.tsx        # Dynamic spatial camera & Lerp physics (< 220 lines)
│       │   │   ├── PointCloud.tsx       # Avatar particles & buffer geometry (< 280 lines)
│       │   │   └── PostProcess.tsx      # DOF, Bokeh, and Velocity Motion Blur (< 180 lines)
│       │   ├── shaders/
│       │   │   ├── pointCloud.vert.glsl # Vertex displacement & Simplex noise (< 120 lines)
│       │   │   └── pointCloud.frag.glsl # Particle shape & gypsum texture (< 100 lines)
│       │   ├── components/
│       │   │   ├── SceneTypography.tsx  # Editorial kinetic type overlay (< 220 lines)
│       │   │   ├── ContactTerminal.tsx  # Zero-box single-line transmission form (< 200 lines)
│       │   │   └── DossierViewer.tsx    # Career archive & interactive links (< 180 lines)
│       │   ├── hooks/
│       │   │   ├── useVirtualScroll.ts  # Lenis + GSAP timeline binding (< 150 lines)
│       │   │   └── useEngineConfig.ts   # SWR/React-Query sync with Go API (< 120 lines)
│       │   └── lib/
│       │       ├── api.ts               # Resilient fetch client (< 160 lines)
│       │       └── math.ts              # Procedural fibonacci sphere coordinates (< 140 lines)
│       ├── Dockerfile
│       ├── next.config.mjs
│       └── package.json
├── infra/
│   ├── init.sql                         # Optimized tables, indexes & initial seeds (< 150 lines)
│   └── my.cnf                           # MySQL low-latency buffer tuning
├── docker-compose.yml
└── .env.example
```

---

## 4. AGENT OPERATIONAL RULES & CODING STANDARDS

1. **NO LAZY IMPLEMENTATIONS:**
   - Writing `// TODO`, placeholder logic, mock data fallbacks, or unfinished handlers is strictly forbidden.
   - Every route, query, shader calculation, and input validator must be fully written and operational.
2. **FALLBACK PROCEDURAL GENERATION:**
   - In `lib/math.ts` & `PointCloud.tsx`, generate an analytical point-cloud bust (Fibonacci lattice on dual ellipsoids) so the canvas renders an imposing, high-fidelity 3D bust immediately, even before the user uploads an explicit `.glb` scan.
3. **GPU CONTEXT SAFETY:**
   - Dispose of WebGL geometries, materials, and textures cleanly on unmount.
   - Never allow memory leaks in the render loop (`useFrame`). Keep allocations outside the loop.
4. **MONOCHROME RIGOR:**
   - Styling must enforce the pure monochrome palette: `#050505` (Obsidian), `#161616` (Graphite), `#EDEDED` (Gypsum/Chalk), with zero neon or saturation.

---

## 5. DOCKER & SYSTEM EXECUTION VERIFICATION

Running:
```bash
docker compose up --build -d
```
Must result in:
1. `mysql-db` initializes and passes healthcheck within 5 seconds.
2. `go-api` connects to MySQL, warms in-memory cache, and binds port 8080 with `< 0.5ms` response time on benchmark.
3. `web-client` compiles Next.js in standalone mode, exposes port 3000, and connects seamlessly to the backend.
4. Total idle system memory footprint across all three containers: `< 250 MB RAM`.