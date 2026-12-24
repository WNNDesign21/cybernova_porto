# GEMINI.md — MitraSubur Project Rules
> Aturan permanen wajib untuk AI Coding Assistant. Dibaca setiap sesi.
utama sekali: Jangan pernah push ke github tanpa perintah dari saya

---

## 1. STRATEGI ULTRA-LOW TOKEN (MANDATORY)

- **Batasi Pembacaan File**: BACA HANYA baris/file yang bersangkutan. Dilarang keras melakukan scanning direktori global atau membaca file-file helper yang tidak diminta.
- **Direct Modification**: Gunakan tool `replace_file_content` untuk edit langsung blok kode spesifik secara presisi. Jangan pernah menimpa seluruh isi file (overwrite) jika hanya sedikit perubahan.
- **Pengecekan Minimal (Satu Kali & Selesai)**: 
  - Jalankan test atau syntax checking (`php -l`) MAKSIMAL 1 kali per perubahan.
  - Jika hasil run test/syntax check pertama sukses tanpa error, langsung akhiri tugas (Terminated).
- **Maksimal 2 Iterasi Agen**: Selesaikan seluruh workflow request dalam maksimal 2 putaran tool calls. Dilarang looping berulang-ulang untuk modifikasi minor.

---

## 2. REFACTORING OTOMATIS (>500 BARIS)

Setiap kali Anda diminta menambahkan fitur, periksa ukuran file target terlebih dahulu.
- **Jika file PHP Class > 500 baris**: Hentikan penambahan fitur. Lakukan refactoring ekstraksi logika ke `app/Services/` terlebih dahulu agar file utama < 300 baris.
- **Jika file Blade View > 400 baris**: Pecah file HTML menjadi sub-components menggunakan `@include` ke folder `resources/views/livewire/{role}/{fitur}/`.
- **Unit Testing**: Wajib membuat/mengupdate Unit Test di `tests/Feature/` untuk setiap Service baru yang dihasilkan dari refactoring.

---

## 3. STANDAR UI/UX (Mewah, Clean & Minimalis)

- **Light Mode Only**: Tampilan WAJIB menggunakan warna dasar terang (light mode). Dilarang keras menggunakan background gelap (dark mode) pada layout utama.
- **Warna Palette**: Kombinasi bersih (White, Slate/Neutral) dengan aksen warna yang tenang (seperti Emerald Green atau Blue Slate). Hindari warna neon/mencolok.
- **Ikon Sederhana**:
  - Gunakan Lucide Icons atau Heroicons tipe **Stroke/Outline** saja.
  - Ikon harus **monokrom / tanpa warna** (kecuali indikator status kritikal).
  - Dilarang menggunakan emoji visual pada elemen navigasi atau tombol UI utama.

---

## 4. WORKFLOW CEPAT & LANGSUNG

1. Temukan file target → check line count.
2. Jika >500 baris → refactor logic ke service baru + buat unit test.
3. Tulis kode modifikasi presisi → Syntax Check 1x → Test Run 1x.
4. Jika OK → STOP dan serahkan ke user.

## 5. CEK AKSES SISTEM: /owner/system-access
1.Setiap perubahan code maka wajib cek keseluruhan halaman yang ada di dalam project ini kemudian cek apakah sudah masuk kedalam Akses sitem
2. jika belum di daftarkan atau masuk ke halaman akses sitem, maka buat. agar halaman tersebut bisa di atur aksesnya melalui akses sistem
3. pastikan tidak merubah hak akases yang sudah di setting sebelumnya!

# ⚡ GOD-TIER SYSTEM CONTRACT & AUTONOMOUS AGENT PROTOCOL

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