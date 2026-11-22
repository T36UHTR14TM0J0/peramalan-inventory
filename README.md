# Wijaya Inventory — Peramalan Stok & Distribusi Voucher

Sistem Informasi Manajemen Persediaan (*Inventory Management*) dan Peramalan Kebutuhan Stok Voucher Berbasis AI terintegrasi untuk jaringan outlet multi-cabang dan gudang logistik pusat.

Dilengkapi dengan algoritma **Single Exponential Smoothing (SES)** dengan **Auto-Tuning Grid Search Alpha**, pembanding model **Double Exponential Smoothing (Holt's Linear Trend)** dan **Simple Moving Average (SMA-3)**, kalkulasi waktu tunggu pengiriman (**Lead Time**) dan Titik Pemesanan Kembali (**Reorder Point / ROP**), persediaan pengaman dinamis (**Safety Stock**), serta aksi pengadaan instan (*1-Click Auto Restock Proposal*).

---

## 🚀 Fitur Utama Sistem

1. **Dashboard Operasional & Eksekutif**:
   - Perspektif khusus untuk **Owner**, **Admin Pusat**, dan **Karyawan Cabang**.
   - Ringkasan KPI *real-time* (estimasi omset, laba kotor, sisa stok gudang pusat & cabang, status ROP).
   - Grafik deret waktu dan visualisasi distribusi penjualan.

2. **Mesin Peramalan Stok (AI & Multi-Model Forecasting)**:
   - **Auto-Optimization Grid Search $\alpha$**: Menguji secara otomatis rentang $\alpha \in [0.05, 0.95]$ untuk memilih $\alpha$ dengan nilai MAPE (*Mean Absolute Percentage Error*) terendah per masing-masing voucher.
   - **Evaluasi Multi-Model**: Membandingkan akurasi SES, Holt's Linear Trend, dan SMA 3-Minggu untuk memilih rekomendasi terbaik secara adaptif.
   - **Kalkulasi Lead Time & ROP Dinamis**:
     $$\text{ROP} = (\text{Daily Demand} \times \text{Lead Time}) + \text{Safety Stock}$$
     $$\text{Safety Stock} = \max(10, \, 1.65 \times \sigma_d \times \sqrt{\text{Lead Time}})$$
   - **1-Click Restock Proposal**: Tombol otomatis untuk membuat draft pembelian ke supplier atau draft distribusi antar-cabang dengan kuantitas yang direkomendasikan sistem.

3. **Manajemen Logistik & Distribusi Multi-Cabang**:
   - Siklus distribusi terpadu: Pengajuan Cabang $\rightarrow$ Persetujuan Pusat $\rightarrow$ Pengiriman DO $\rightarrow$ Penerimaan Fisik di Cabang (dengan toleransi pencatatan selisih barang).
   - Pengurangan stok fisik gudang pusat dan penambahan stok cabang secara otomatis dan aman (transaksional DB).

4. **Transaksi Pembelian & Penjualan**:
   - Pembelian stok dari pemasok (restock gudang pusat) dengan upload bukti struk/faktur.
   - Penjualan langsung di kasir pusat maupun kasir outlet cabang.

5. **Keamanan & Tata Kelola (RBAC & Audit Trail)**:
   - Role-Based Access Control (*Owner*, *Admin Pusat*, *Karyawan Cabang*).
   - Dynamic Navigation Menu berbasis hak akses.
   - Log Aktivitas & Jejak Audit (*Audit Trail*) lengkap dengan alamat IP, user-agent, dan payload transaksi.
   - Ekspor Laporan ke format PDF, Excel (.xlsx), dan Word (.docx).

---

## 🛠️ Prasyarat Sistem (Prerequisites)

Sebelum memulai instalasi di komputer lokal Anda, pastikan telah terpasang:

- **PHP** versi `^8.2` atau `^8.3`
  - Ekstensi PHP wajib: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `gd` / `imagick`, `zip`, `curl`, `xml`, `fileinfo`.
- **Composer** versi `2.x` ([getcomposer.org](https://getcomposer.org/))
- **Node.js** versi `18.x` atau lebih baru & **NPM** ([nodejs.org](https://nodejs.org/))
- **MySQL Database Server** versi `8.0` atau `MariaDB 10.4+` (misal via Laragon, XAMPP, atau MySQL mandiri).
- **Git** ([git-scm.com](https://git-scm.com/))

---

## 💻 Panduan Instalasi Lokal (Step-by-Step)

### 1. Clone Repository
Buka terminal / command prompt, lalu clone repository ini:
```bash
git clone https://github.com/T36UHTR14TM0J0/peramalan-inventory.git
cd peramalan-inventory
```

---

### 2. Install Dependensi PHP (Composer)
Jalankan composer install untuk mengunduh seluruh vendor library:
```bash
composer install
```

---

### 3. Konfigurasi Environment (`.env`)
Salin file konfigurasi contoh `.env.example` menjadi `.env`:

**Windows (PowerShell / CMD):**
```powershell
copy .env.example .env
```

**Linux / macOS:**
```bash
cp .env.example .env
```

Buka file `.env` menggunakan teks editor (VS Code, Notepad, dll), lalu sesuaikan konfigurasi database dan timezone:
```env
APP_NAME="Wijaya Inventory"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wijaya_inventory
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

> [!NOTE]
> Pastikan database dengan nama **`wijaya_inventory`** telah dibuat di MySQL server Anda (misal via HeidiSQL, phpMyAdmin, atau query `CREATE DATABASE wijaya_inventory;`).

---

### 4. Generate Application Key
Buat encryption key aplikasi Laravel:
```bash
php artisan key:generate
```

---

### 5. Jalankan Migrasi & Database Seeder
Eksekusi migrasi skema tabel database dan isi data awal (Role, Menu, Akun Demo, Master Voucher, Cabang, dan Histori Transaksi):
```bash
php artisan migrate --seed
```

> [!TIP]
> Jika di kemudian hari Anda ingin me-reset database ke kondisi awal sampel transaksi secara bersih:
> ```bash
> php artisan migrate:fresh --seed
> ```

---

### 6. Hubungkan Storage Symlink
Buat link symlink agar file upload struk dan dokumen dapat diakses publik:
```bash
php artisan storage:link
```

---

### 7. Install & Build Front-End Assets (Vite)
Install dependensi JavaScript dan kompilasi asset Bootstrap / Vite:
```bash
npm install
npm run build
```

Jika Anda sedang aktif mengembangkan tampilan/CSS dan membutuhkan *Hot Reload*:
```bash
npm run dev
```

---

### 8. Menjalankan Aplikasi
Anda dapat menjalankan server lokal dengan salah satu cara berikut:

#### Opsi A: Jalankan Semua Layanan Sekaligus (Rekomendasi)
Menjalankan Web Server, Queue Worker, dan Vite secara paralel:
```bash
composer dev
```

#### Opsi B: Menggunakan Artisan Server Saja
```bash
php artisan serve
```

Buka browser dan akses aplikasi pada URL:
👉 **`http://localhost:8000`** atau **`http://127.0.0.1:8000`** (Anda akan diarahkan ke halaman login).

---

## 👤 Akun Pengguna Demo (Default Credentials)

Setelah proses seeding selesai, Anda dapat login menggunakan salah satu akun berikut:

| Peran (Role) | Email / No. Karyawan | Password | Deskripsi Hak Akses |
| :--- | :--- | :--- | :--- |
| **Owner** | `owner@wijaya.test` | `owner123` | Akses penuh dashboard monitoring eksekutif, peramalan AI, laporan omset/laba, dan audit trail. |
| **Admin Pusat** | `admin@wijaya.test` | `admin123` | Kelola master data, pembelian supplier, stok pusat, persetujuan & pengiriman distribusi stok cabang. |
| **Karyawan Cabang** | `karyawan1@wijaya.test` *(atau `KRY-001`)* | `karyawan123` | Kasir penjualan cabang, pengajuan mutasi/restock cabang, penerimaan fisik kiriman DO pusat. |

---

## 🐳 Alternatif: Menjalankan Menggunakan Docker (FrankenPHP)

Jika Anda memiliki Docker & Docker Compose:

1. Salin konfigurasi environment docker:
   ```bash
   cp .env.docker.example .env
   ```
2. Jalankan container:
   ```bash
   docker compose up -d --build
   ```
3. Akses aplikasi di **`http://localhost:8088`**. Container akan secara otomatis mengurus database MySQL, migrasi, seeder, symlink storage, dan server FrankenPHP dengan performa tinggi.

---

## 🧪 Menjalankan Pengujian Otomatis (Testing Suite)

Project ini memiliki cakupan pengujian fitur yang lengkap menggunakan **Pest 3**:
```bash
# Jalankan seluruh test suite (46 Feature & Unit Tests)
php artisan test

# Atau jalankan khusus pengujian modul peramalan
php artisan test --filter=PeramalanTest
```

---

## 📂 Struktur Direktori Utama

- `app/Http/Controllers/` — Controller operasional (Voucher, Cabang, Distribusi, Pembelian, Penjualan, Peramalan).
- `app/Services/ForecastingService.php` — Algoritma inti kalkulasi SES, Grid Search Auto-Tuning $\alpha$, Holt's Linear Trend, SMA-3, Lead Time, dan ROP.
- `app/Models/` — Model Eloquent dan relasi data persediaan.
- `resources/views/peramalans/` — Tampilan antarmuka analitik peramalan, parameter input, dan visualisasi Chart.js.
- `routes/web.php` — Definisi rute aplikasi terintegrasi middleware RBAC.
- `docker/` & `docker-compose.yml` — Konfigurasi orkestrasi container FrankenPHP dan MySQL 8.0.

---

## 📄 Lisensi

Aplikasi ini dikembangkan untuk kebutuhan operasional internal Wijaya Inventory dan dilisensikan di bawah lisensi [MIT](LICENSE).
