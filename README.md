# Wijaya Inventory — Peramalan Stok & Distribusi Voucher

Sistem Informasi Manajemen Persediaan (*Inventory Management*) dan Peramalan Kebutuhan Stok Voucher terintegrasi untuk jaringan outlet multi-cabang dan gudang logistik pusat.

Dilengkapi dengan metode **Single Exponential Smoothing (SES)** dengan **Auto-Tuning Grid Search Alpha** (atau input $\alpha$ manual), evaluasi akurasi **MAPE**, kalkulasi waktu tunggu pengiriman (**Lead Time**) dan Titik Pemesanan Kembali (**Reorder Point / ROP**), persediaan pengaman dinamis (**Safety Stock**), serta aksi pengadaan instan (*1-Click Auto Restock Proposal*).

---

## 🚀 Fitur Utama Sistem

1. **Dashboard Operasional & Eksekutif**:
   - Perspektif khusus untuk **Owner**, **Admin Pusat**, dan **Karyawan Cabang** dengan filter global (Bulan, Tahun, Lokasi/Cabang, Operator/Provider).
   - Ringkasan KPI *real-time* (nilai barang keluar, nilai barang masuk, estimasi laba kotor, sisa stok gudang pusat & cabang).
   - Visualisasi Chart.js variatif (**Area/Line Chart**, **Grouped & Horizontal Bar**, **Doughnut**, **Pie**, dan **Polar Area**).

2. **Mesin Peramalan Stok (Single Exponential Smoothing / SES)**:
   - **Mode Ganda Alpha ($\alpha$)**: **Auto-Optimization Grid Search** ($\alpha \in [0.1, 0.9]$ dengan MAPE terkecil) maupun **Manual** pilihan pengguna.
   - **Evaluasi Akurasi MAPE**: Menghitung *Mean Absolute Percentage Error* per periode uji untuk memvalidasi kelayakan model.
   - **Kalkulasi Lead Time, Safety Stock & ROP Dinamis**:
     $$\text{ROP} = (\text{Daily Demand} \times \text{Lead Time}) + \text{Safety Stock}$$
   - **1-Click Restock Proposal**: Tombol otomatis untuk membuat draft barang masuk ke pemasok atau draft pengajuan distribusi cabang sesuai rekomendasi kuantitas sistem.

3. **Manajemen Logistik & Distribusi Multi-Cabang**:
   - Siklus distribusi terpadu: Pengajuan Cabang (validasi stok otomatis & konfirmasi langsung) $\rightarrow$ Pengiriman DO $\rightarrow$ Penerimaan Fisik di Cabang (dengan toleransi pencatatan selisih barang).
   - **Proteksi Stok Gudang Pusat**: Pengajuan jumlah `0` atau saat stok pusat kosong (`0`) ditolak, dan setiap pengajuan wajib menyisakan minimal **20% dari stok tersedia** di gudang pusat (maksimal pengajuan **80%** dari stok tersedia).
   - Pengurangan stok fisik gudang pusat dan penambahan stok cabang secara otomatis dan aman (transaksional DB).

4. **Pencatatan Barang Masuk & Barang Keluar (Tanpa Pembayaran)**:
   - **Barang Masuk (Pusat)** (`/pembelian`): Pencatatan penerimaan stok dari pemasok untuk menambah persediaan gudang pusat, lengkap dengan **upload bukti faktur** dan perhitungan otomatis nilai barang.
   - **Barang Keluar (Pusat & Cabang)** (`/penjualan`): Pencatatan pengeluaran stok voucher di gudang pusat maupun outlet cabang **tanpa proses pembayaran** (tanpa metode bayar, uang bayar, maupun kembalian), dilengkapi **cetak struk barang keluar** (`80mm` / `58mm`) dan kalkulasi nilai barang (Rp) otomatis dari master voucher.

5. **Keamanan & Kontrol Akses Berbasis Role (`if / else`) & Audit Trail**:
   - Kontrol akses langsung berdasarkan kolom `users.role` (*Owner*, *Admin Pusat*, *Karyawan Cabang*) menggunakan pengecekan `hasRole()` / `if-else` di controller, view, dan sidebar.
   - Isolasi data otomatis untuk *Karyawan Cabang* agar hanya mengakses data cabangnya sendiri.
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

## 🔄 Cara Update Aplikasi di Lokal (Jika Sudah Pernah Install)

Jika Anda sudah pernah meng-clone repository ini dan ingin memperbarui ke versi terbaru:

1. **Tarik perubahan terbaru dari GitHub:**
   ```bash
   git pull origin main
   ```
2. **Perbarui dependensi PHP (jika ada perubahan di `composer.json`):**
   ```bash
   composer install
   ```
3. **Jalankan migrasi database terbaru:**
   ```bash
   php artisan migrate --force
   ```
   *(Catatan: migrasi terbaru akan otomatis memindahkan data role pengguna ke kolom `users.role` dan membersihkan kolom/tabel lama yang sudah tidak dipakai.)*
4. **Build ulang asset front-end & bersihkan cache:**
   ```bash
   npm install
   npm run build
   php artisan optimize:clear
   ```
5. *(Opsional)* Jika ingin reset ulang database ke data awal bersih:
   ```bash
   php artisan migrate:fresh --seed
   ```

---

## 👤 Akun Pengguna Demo (Default Credentials)

Setelah proses seeding selesai, Anda dapat login menggunakan salah satu akun berikut:

| Peran (Role) | Email / No. Karyawan | Password | Deskripsi Hak Akses |
| :--- | :--- | :--- | :--- |
| **Owner** | `owner@wijaya.test` | `owner123` | Akses penuh dashboard monitoring eksekutif, peramalan SES, laporan operasional, manajemen pengguna, dan audit trail. |
| **Admin Pusat** | `admin@wijaya.test` | `admin123` | Kelola master data, barang masuk dari pemasok, barang keluar pusat, stok pusat, serta persetujuan & pengiriman distribusi stok cabang. |
| **Karyawan Cabang** | `karyawan1@wijaya.test` *(atau `KRY-001`)* | `karyawan123` | Pencatatan barang keluar cabang + cetak struk, pengajuan restock cabang, serta penerimaan fisik kiriman DO pusat. |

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
# Jalankan seluruh test suite (60 Feature & Unit Tests)
composer test

# Atau jalankan langsung dengan artisan test
php artisan test

# Atau jalankan khusus pengujian modul peramalan
php artisan test --filter=PeramalanTest
```

---

## 📂 Struktur Direktori Utama

- `app/Http/Controllers/` — Controller operasional (Voucher, Cabang, Distribusi, `PembelianController` untuk Barang Masuk, `PenjualanController` untuk Barang Keluar, Peramalan, Laporan).
- `app/Services/ForecastingService.php` — Algoritma inti kalkulasi SES, Grid Search Auto-Tuning $\alpha$, evaluasi MAPE, Safety Stock, dan ROP.
- `app/Models/` — Model Eloquent dan relasi data persediaan.
- `resources/views/peramalans/` — Tampilan antarmuka analitik peramalan, parameter input, dan visualisasi Chart.js.
- `routes/web.php` — Definisi rute aplikasi terintegrasi middleware autentikasi dan pembatasan peran (`role:Owner`).
- `docker/` & `docker-compose.yml` — Konfigurasi orkestrasi container FrankenPHP dan MySQL 8.0.

---

## 📄 Lisensi

Aplikasi ini dikembangkan untuk kebutuhan operasional internal Wijaya Inventory dan dilisensikan di bawah lisensi [MIT](LICENSE).
