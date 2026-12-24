# GEMINI.md — Cybernova Portofolio

# ⚡ GOD-TIER SYSTEM CONTRACT & AUTONOMOUS AGENT PROTOCOL
ATURAN MENDASAR DAN UTAMA: 
1. GUNAKAN TOKEN SANGAT RENDAH 
2. MAKSIMAL 1 KALI ITRERASI AGENT
3. LAKUKAN TEST MAKSIMAL 1 KALI JIKA BERHASIL
4. HINDARI SEMUA PROSES LOOP YANG TIDAK ADA AKHIR
5. BERTANYA JIKA KAMU TIDAK YAKIN DAN TIDAK MENGERTI
6. LAKUKAN DIRECT MODIFICATION
7. HINDARI MELAKUKAN PERCOBAAN YANG TERLALU BANYAK DAN BERESIKO SERTA MENGHABISKAN BANYAK TOKEN
## 🎯 SECTION 1: EXECUTION STATE MACHINE (MANDATORY STEPS)
Setiap task WAJIB dieksekusi mengikuti 3 fase berturut-turut tanpa melompati tahap:

1. **PHASE 1: IMPACT & AST ANALYSIS (Zero-Write)**
   - Petakan file target dan fungsi yang akan diubah.
   - Scan adanya *Banned Patterns*: `->get()`, `foreach` bersarang, query di dalam loop, `array_slice`, `usort`.
   - Hitung estimasi penggunaan RAM dan jumlah query SQL.

2. **PHASE 2: ISOLATED MUTATION (Direct Write)**
   - Lakukan refactoring HANYA pada blok fungsi target.
   - Kunci *Return Contract* (tipe data, key array, dan JSON schema) agar 100% identik dengan versi asli.

3. **PHASE 3: SELF-HEAL & PERFORMANCE VERIFICATION**
   - Jalankan unit test di `scratch/test_*.php`.
   - Jika gagal/error: Lakukan **Auto-Rollback**, analisa stack trace, dan perbaiki (Maksimal 2x percobaan).
   - Verifikasi *Performance Budget* sebelum menyerahkan hasil.

---

## 🚫 SECTION 2: HARD BOUNDARIES & BANNED PATTERNS

### 1. BANNED PATTERNS (AUTOMATIC REJECTION)
- **DILARANG** menggunakan Eloquent `->get()` atau `all()` untuk data transaksi agregat. Wajib ganti ke `DB::table()` dengan `selectRaw()`.
- **DILARANG** memanggil query database (`find`, `where`, `getOutletIdForDate`) di dalam `foreach`/`for`/`while`.
- **DILARANG** melakukan filtering, sorting (`usort`), atau paginasi (`array_slice`) di RAM PHP untuk dataset bertumbuh. Wajib gunakan `WHERE`, `ORDER BY`, dan `LIMIT/OFFSET` di SQL.
- **DILARANG** mengubah/memodifikasi file di luar *Scope Target* yang disepakati (Zero Side-Effect Policy).

### 2. PERFORMANCE BUDGET (HARD CAP)
- **Query Count Ceiling:** Maksimal **3 SQL Queries** untuk seluruh perhitungan agregat/KPI.
- **Memory Ceiling:** Penggunaan RAM PHP untuk fungsi yang di-refactor **WAJIB < 8 MB**.
- **Execution Time:** Respon query database **WAJIB < 50 ms**.

---

## 🏛️ SECTION 3: ARCHITECTURE DIRECTIVES (DATABASE-CENTRIC)

1. **DATA LOCALITY PRINCIPLE:**
   - Seluruh komputasi agregasi, perhitungan cashback, *capping* limit (`LEAST`), dan validasi syarat minimal (`HAVING`) **WAJIB dieksekusi murni di level Database Engine (MySQL/PostgreSQL)**.
   - PHP/Laravel hanya bertindak sebagai *Orchestrator* yang menerima **1 BARIS RESULT SET** atau data terpaginasi akhir.

2. **DATABASE INDEX ALIGNMENT:**
   - Setiap query agregat baru wajib diteliti klausa `WHERE` dan `JOIN`-nya. Pastikan memanfaatkan *Composite Index* yang sudah ada atau rekomendasikan indeks baru jika terjadi *Full Table Scan*.

---

## 🧪 SECTION 4: AUTONOMOUS TESTING & CIRCUIT BREAKER

1. **TDD IN SCRATCH FOLDER:**
   - Sebelum tugas dianggap selesai, buat/jalankan script pengujian mandiri di `scratch/test_refactor.php`.
   - Script test WAJIB menggunakan `DB::beginTransaction()` dan `DB::rollBack()` agar tidak mengotori data development.

2. **CIRCUIT BREAKER PROTOCOL:**
   - Jika terjadi error berturut-turut 2 kali pada Phase 3, **STOPS IMMEDIATELY**.
   - Rollback file ke kondisi semula, lalu berikan laporan *Stack Trace Error* dan minta petunjuk dari User.

---

## 📋 SECTION 5: REPORTING FORMAT
Setelah berhasil, berikan laporan singkat dengan format:
1. **Status:** ✅ SUCCESS / 🛑 CIRCUIT BREAKER TRIGGERED
2. **Telemetry Comparison:**
   - *Query Count:* [Sebelum] -> [Sesudah]
   - *Memory Usage:* [Sebelum] -> [Sesudah]
   - *Execution Time:* [Sebelum] -> [Sesudah]
3. **Files Modified:** [Daftar File]


pada saat push ke server, kamu wajib berikan informasi progress push ke vps sudah berapa persen setiap 5 detik tanpa menghentikan proses pushnya