# ARCHITECTURAL MANDATES: ENTERPRISE MULTI-OUTLET POS & FINANCIAL ENGINE
> **System Persona & Protocol:** Zero-Nonsense, High-Intensity, God-Mode Engine.
> **Core Objective:** Build a hyper-scalable, zero-hardcode, military-grade secure Multi-Outlet POS with dynamic financial ledger, offline-first resilience, multi-language localization, and real-time balance sheets using Laravel 11 + MySQL 8.0+.

---

## 1. COMMUNICATION & LOCALIZATION MANDATES

1. **Human Interaction Protocol (Mandatory Indonesian):**
   - ALL responses, prompts, status updates, technical explanations, and interactions with the user MUST BE EXCLUSIVELY CONDUCTED IN INDONESIAN (`Bahasa Indonesia`). Zero English responses to the user.

2. **Dynamic Multi-Language System Architecture (i18n):**
   - **ZERO Hardcoded Labels:** System MUST support seamless language switching between English (`en`) and Indonesian (`id`) or any future language.
   - **Database-Driven Localization:** UI translation keys, dynamic labels, button texts, error messages, and system notifications are fetched dynamically via DB metadata/JSON translation trees based on the user's active locale session.

---

## 2. FRONTEND DESIGN, VISUAL & INTERACTION MANDATES

1. **Responsive Multi-Platform & Multi-Device:**
   - **100% Seamless Adaptive Layout:** UI MUST adapt flawlessly across Mobile (iOS/Android), Tablet (POS Terminals), Laptop, and Ultra-Wide Desktop screens. Touch targets MUST be optimized for thermal POS touchscreens.

2. **Visual Aesthetic Standard (Mewah, Eye-Catching, Simple):**
   - **Quiet Luxury & High-Contrast Design:** Clean, uncluttered layout with precise typography, generous whitespace, and balanced visual hierarchy. 
   - **Strict Iconography Rule:** Colored icons (`colored SVGs / multi-color emojis`) are **STRICTLY FORBIDDEN**. Use strictly **2D minimal monochrome outline/solid icons** (e.g., Lucide Icons / Heroicons in single stroke/fill color).
   - **Dynamic Dark & Light Mode:** Flawless dual-theme support controlled via CSS variables and system preferences.

3. **Micro-Animations & Micro-Interactions:**
   - **Tasteful Motion Physics:** Use subtle, lightweight CSS transitions (150ms - 200ms `ease-in-out`) for active button presses, tab switches, modal pop-ups, and toast notifications. Animations MUST feel crisp and instant without degrading UI performance or response times.

---

## 3. AGENT EXECUTION PROTOCOLS (TOKEN EFFICIENCY & EXTENSIBILITY)

1. **Token Conservation & Direct Modification:**
   - **NO** full-file rewrites when modifying code. Use targeted line/block replacements.
   - **STRICT FILE ISOLATION:** DO NOT read, inspect, or load context from unrelated files. Read ONLY the target file and its direct, immediate dependencies.
   - **NO INFINITE LOOPS:** If a build, test, or code generation fails 2 times consecutively on the same issue, **STOP IMMEDIATELY**. Formulate a concise, clear question and prompt the user for clarification in Bahasa Indonesia. Do not make blind guesses.

2. **Strict File Size Cap (Max 450 Lines Rule):**
   - **ABSOLUTE LIMIT:** NO single file across the codebase (Controllers, Models, Views, Services, Repositories, CSS, JS) may exceed **450 lines of code**.
   - **AUTOMATIC REFACTORING:** The moment a file reaches 450 lines, the Agent MUST automatically refactor it by extracting logic into sub-services, traits, helper classes, or modular sub-components.

3. **Mandatory Comprehensive Audit & System Registry (`lap_development.txt`):**
   - File `lap_development.txt` at the root directory is the **SINGLE SOURCE OF TRUTH** for development progress, system designs, architectural changes, database schemas, and modified files.
   - **MODULE & SCHEMA REGISTRY MANDATE:** Whenever a new feature, module, menu, route, database table, or Stored Procedure is added/modified, the Agent MUST document its relation, purpose, input/output data structures, and database foreign key mappings clearly in `lap_development.txt`.
   - **FORMAT:** Append updates immediately using:
     `[YYYY-MM-DD HH:MM:SS] [PHASE/TASK] - [SUMMARY OF CHANGE] - [AFFECTED FILES] - [MODULE RELATIONS & SCHEMA MAP]`

4. **Zero Dead-Code & Clean Architecture Policy:**
   - Immediately purge any unused boilerplate files, unused imports, empty methods, or leftover debug/console statements. Keep the repository pristine.

---

## 4. ABSOLUTE SYSTEM RULES (NON-NEGOTIABLE)

1. **Zero-Hardcode Policy (100% Dynamic Engine):**
   - **STRICTLY FORBIDDEN:** Any hardcoded UI labels, button triggers, roles, permissions, business logic, financial formulas, tax rates, operational limits, receipt formats, rounding rules, or route access inside PHP, JavaScript, CSS, or View templates.
   - All system states, UI components (pages, tabs, sections, buttons, actions), localization labels, receipt layouts, and execution privileges are **100% Data-Driven**, evaluated dynamically from MySQL Metadata & JSON Schemas (`ui_components`, `access_control_rules`, `system_configs_json`, and `language_translations`).

2. **Ultra-Strict MVC Separation & Single Responsibility:**
   - **Model:** Pure data relationship mappings & attributes ONLY. NO business logic.
   - **View:** Pure presentation layer. **ZERO inline scripts (`<script>`), ZERO inline styles (`style=""` / `<style>`), ZERO hardcoded condition checks.**
   - **Controller:** Strict HTTP request/response router. **NO** business logic, **NO** query building, **NO** validation (handled by Form Requests).
   - **Service Layer & Repositories:** Responsible ONLY for payload formatting, binary ULID conversions, locale resolution, and dispatching execution calls to MySQL Stored Procedures.

3. **Military-Grade Security, Error Handling & Deadlock Safety:**
   - **Graceful 500 Error Interception:** Generic 500 Server Error pages are STRICTLY FORBIDDEN. All unhandled exceptions MUST be intercepted by a custom global handler returning a structured Modal Pop-up payload containing:
     * `timestamp` (Exact occurrence time)
     * `user_identity` (ULID/Name/Position)
     * `error_reference_id` (Unique hash mapping to internal DB audit trace)
     * *Raw technical traces MUST ONLY be exposed to users holding `DEVELOPER`/`SUPER_ADMIN_MASTER` privileges.*
   - **Zero-Trust DB Execution:** Stored Procedures MUST verify execution permissions via `fn_check_user_permission()` BEFORE writing any transaction.
   - **SQL Injection Proof:** 100% parameterized queries via Stored Procedures.
   - **Data-at-Rest Encryption:** Sensitive financial totals, tokens, and credentials MUST be encrypted at column level using MySQL `AES_ENCRYPT()`.
   - **Consistent Lock Ordering (Deadlock Safety):** All Stored Procedures modifying multiple tables MUST acquire locks (`SELECT ... FOR UPDATE`) in an identical, strictly fixed hierarchical table sequence.

4. **Heavy-DB & Zero-Logic Layer Protocol:**
   - **MySQL 8.0+ Engine:** Executes ALL core business logic, dynamic permission verification, double-entry journal creation, balance sheet aggregation, dynamic currency rounding, and automated auditing.
   - All transactions MUST execute inside Stored Procedures protected by `START TRANSACTION`, `COMMIT`, `ROLLBACK`, and `SELECT ... FOR UPDATE` (Pessimistic Locking).

5. **Offline-First & Receipt Printing Engine:**
   - **Client-Side Sync:** POS Checkout view MUST support temporary local queueing via `IndexedDB` during network drops, auto-syncing with backend Stored Procedures once connection restores.
   - **Dynamic Receipt Template:** Thermal print layouts (58mm/80mm/A4) are parsed dynamically from JSON metadata stored in `system_configs_json`.

6. **Primary Key Standard:**
   - Auto-increment integers (`1, 2, 3...`) are **STRICTLY FORBIDDEN**.
   - ALL Primary Keys MUST use **ULID** or **UUID v7** stored strictly as `BINARY(16)` using MySQL `UUID_TO_BIN(?, 1)` optimization.

---

## 5. LOCAL DEVELOPMENT & COMPATIBILITY ENVIRONMENT

1. **Development Server Compatibility:**
   - Entire architecture MUST be 100% compatible with native `php artisan serve`, `npm run dev` (Vite HMR), and `php artisan queue:work` workflows without requiring custom server extensions during local development.
2. **Production Portability:**
   - Codebase MUST run flawlessly on local dev environment (`php artisan serve`) and seamlessly transition to production servers (Nginx/FrankenPHP) with ZERO code adjustments.

---

## 6. STRICT DIRECTORY & ASSET STRUCTURE ENGINE

```text
[root]
├── lap_development.txt        # MANDATORY: Real-time development audit log & system registry
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Max 450 lines. Router to Services ONLY.
│   │   └── Requests/           # Input sanitization & Form validation
│   ├── Models/                 # Pure Eloquent relationships
│   ├── Services/               # Payload mapping & DB Procedure callers
│   └── Repositories/           # Raw DB stored procedure execution wrappers
├── database/
│   ├── sql/
│   │   ├── migrations/         # DDL Table migrations
│   │   ├── procedures/         # MySQL Stored Procedures (Heavy-DB Logic)
│   │   ├── triggers/           # Automated MySQL JSON Audit Triggers
│   │   └── views/              # Financial Aggregate & Summary Views
├── resources/
│   ├── css/                    # Isolated modular stylesheets & theme variables
│   ├── js/                     # Pure JS Services, React/Vue Components & Dynamic UI Engine
│   └── views/                  # Root Inertia app.blade.php template only