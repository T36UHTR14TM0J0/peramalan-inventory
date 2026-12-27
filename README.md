# Wijaya Inventory — Peramalan Stok & Distribusi Voucher

Sistem Informasi Manajemen Persediaan (*Inventory Management*) dan Peramalan Kebutuhan Stok Voucher terintegrasi untuk jaringan outlet multi-cabang dan gudang logistik pusat.

Dilengkapi dengan metode **Single Exponential Smoothing (SES)** dengan **Auto-Tuning Grid Search Alpha** (atau input $\alpha$ manual), evaluasi akurasi **MAPE**, kalkulasi waktu tunggu pengiriman (**Lead Time**) dan Titik Pemesanan Kembali (**Reorder Point / ROP**), persediaan pengaman dinamis (**Safety Stock**), serta aksi pengadaan instan (*1-Click Auto Restock Proposal*).

---

## 📑 Daftar Isi

- **Gambaran Umum & Instalasi**
  - [🚀 Fitur Utama Sistem](#fitur-utama)
  - [🛠️ Prasyarat Sistem (Prerequisites)](#prasyarat-sistem)
  - [💻 Panduan Instalasi Lokal (Step-by-Step)](#instalasi-lokal)
  - [🔄 Cara Update Aplikasi di Lokal](#update-aplikasi)
  - [👤 Akun Pengguna Demo (Default Credentials)](#akun-demo)
  - [🐳 Alternatif: Menjalankan Menggunakan Docker (FrankenPHP)](#docker)
  - [🧪 Menjalankan Pengujian Otomatis (Testing Suite)](#pengujian)
  - [📥 Import Data Peramalan via Artisan (Excel/CSV)](#import-peramalan)
- **Desain, Arsitektur & Diagram Sistem**
  - [🗄️ Struktur Database & ERD](#erd)
  - [🎯 Use Case Diagram & Tabel Skenario](#use-case)
  - [🏗️ Class Diagram (Model Domain & Layanan Inti)](#class-diagram)
  - [🏛️ Arsitektur Sistem (System Architecture Diagram)](#arsitektur-sistem)
  - [🔀 Activity Diagram (Alur Aktivitas Lengkap)](#activity-diagram)
  - [⏱️ Sequence Diagram (Urutan Interaksi Lengkap)](#sequence-diagram)
  - [🔄 State Diagram (Siklus Status Distribusi & Stok)](#state-diagram)
  - [🚀 Deployment Diagram (Infrastruktur & Runtime)](#deployment-diagram)
  - [🖼️ Dokumentasi Halaman (Screenshots)](#dokumentasi-halaman)
- **Pengembangan & Lisensi**
  - [📂 Struktur Direktori Utama](#struktur-direktori)
  - [🧩 Panduan Menambah Menu & Fitur Baru (Lengkap CRUD)](#panduan-crud)
  - [📄 Lisensi](#lisensi)

---

<a id="fitur-utama"></a>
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

<a id="prasyarat-sistem"></a>
## 🛠️ Prasyarat Sistem (Prerequisites)

Sebelum memulai instalasi di komputer lokal Anda, pastikan telah terpasang:

- **PHP** versi `^8.2` atau `^8.3`
  - Ekstensi PHP wajib: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `gd` / `imagick`, `zip`, `curl`, `xml`, `fileinfo`.
- **Composer** versi `2.x` ([getcomposer.org](https://getcomposer.org/))
- **Node.js** versi `18.x` atau lebih baru & **NPM** ([nodejs.org](https://nodejs.org/))
- **MySQL Database Server** versi `8.0` atau `MariaDB 10.4+` (misal via Laragon, XAMPP, atau MySQL mandiri).
- **Git** ([git-scm.com](https://git-scm.com/))

---

<a id="instalasi-lokal"></a>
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

<a id="update-aplikasi"></a>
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

<a id="akun-demo"></a>
## 👤 Akun Pengguna Demo (Default Credentials)

Setelah proses seeding selesai, Anda dapat login menggunakan salah satu akun berikut:

| Peran (Role) | Email / No. Karyawan | Password | Deskripsi Hak Akses |
| :--- | :--- | :--- | :--- |
| **Owner** | `owner@wijaya.test` | `owner123` | Akses penuh dashboard monitoring eksekutif, peramalan SES, laporan operasional, manajemen pengguna, dan audit trail. |
| **Admin Pusat** | `admin@wijaya.test` | `admin123` | Kelola master data, barang masuk dari pemasok, barang keluar pusat, stok pusat, serta persetujuan & pengiriman distribusi stok cabang. |
| **Karyawan Cabang** | `karyawan1@wijaya.test` *(atau `KRY-001`)* | `karyawan123` | Pencatatan barang keluar cabang + cetak struk, pengajuan restock cabang, serta penerimaan fisik kiriman DO pusat. |

---

<a id="docker"></a>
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

<a id="pengujian"></a>
## 🧪 Menjalankan Pengujian Otomatis (Testing Suite)

Project ini memiliki cakupan pengujian fitur yang lengkap menggunakan **Pest 3**:
```bash
# Jalankan seluruh test suite (61 Feature & Unit Tests)
composer test

# Atau jalankan langsung dengan artisan test
php artisan test

# Atau jalankan khusus pengujian modul peramalan
php artisan test --filter=PeramalanTest
```

### 📋 Tabel Pengujian Black-Box (Referensi Bab 4)

Ringkasan skenario pengujian fungsional seluruh fitur sistem berdasarkan *automated test suite* (`61 passed`):

| No | Modul / Fitur | Skenario Uji | Masukan (Input) | Hasil yang Diharapkan | Status |
| :---: | :--- | :--- | :--- | :--- | :---: |
| 1 | **Autentikasi (Login)** | Login menggunakan Email / No. Karyawan & Captcha valid | `login` (Email / No. Karyawan), `password`, `captcha` cocok | Autentikasi berhasil, menu dimuat sesuai role, diarahkan ke Dashboard | ✅ Valid |
| 2 | **Autentikasi (Validasi & Captcha)** | Login dengan Captcha salah, password salah, atau input kosong & refresh Captcha | `captcha` salah, `password` salah, field kosong, klik refresh | Login ditolak, pesan error tampil di bawah input, SVG Captcha baru tergenerate | ✅ Valid |
| 3 | **Autentikasi (Logout)** | Keluar dari sesi aplikasi | Klik tombol **Logout** (`POST /logout`) | Sesi berakhir, log logout tercatat, diarahkan kembali ke `/login` | ✅ Valid |
| 4 | **Dashboard Terpadu** | Menampilkan metrik KPI & grafik operasional sesuai role (`Owner`, `Admin Pusat`, `Karyawan Cabang`) | Akses `/Admin` atau `/dashboard` setelah login | KPI, info user, dan grafik Chart.js tampil; warna grafik mengikuti master provider | ✅ Valid |
| 5 | **Filter Global Dashboard** | Memfilter data dashboard berdasarkan periode dan lokasi | Pilih filter bulan, tahun, dan lokasi/cabang | Seluruh metrik dan grafik diperbarui sesuai filter | ✅ Valid |
| 6 | **Notifikasi Topbar** | Menampilkan notifikasi permohonan distribusi baru & menandai dibaca | Pengajuan distribusi baru, buka lonceng notifikasi, klik baca | Badge & daftar notifikasi muncul (JSON valid) lalu hilang setelah dibaca | ✅ Valid |
| 7 | **Master Jenis Provider (Read)** | Menampilkan daftar Jenis Provider (Admin Pusat, Owner & view-only Cabang) | Akses halaman `/provider` | Daftar Jenis Provider beserta warna tampil sesuai hak akses | ✅ Valid |
| 8 | **Master Jenis Provider (Create)** | Menambah data Jenis Provider baru | `nama_provider`, `warna` valid; akses oleh Cabang | Data provider tersimpan; Cabang ditolak (`403 Forbidden`) | ✅ Valid |
| 9 | **Master Jenis Provider (Update)** | Mengubah data Jenis Provider | Edit `nama_provider` / `warna` valid | Perubahan tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 10 | **Master Jenis Provider (Delete)** | Menghapus data Jenis Provider | Klik Hapus pada provider yang tidak terikat relasi | Data provider terhapus & tercatat di `ActivityLogger` | ✅ Valid |
| 11 | **Master Jenis Voucher (Read)** | Menampilkan daftar Jenis Voucher (Admin Pusat, Owner & view-only Cabang) | Akses halaman `/jenis-voucher` | Daftar Jenis Voucher tampil sesuai hak akses | ✅ Valid |
| 12 | **Master Jenis Voucher (Create)** | Menambah data Jenis Voucher baru | `nama_jenis` valid (tidak duplikat) | Data jenis voucher tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 13 | **Master Jenis Voucher (Update)** | Mengubah data Jenis Voucher | Edit `nama_jenis` valid | Perubahan tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 14 | **Master Jenis Voucher (Delete)** | Menghapus data Jenis Voucher | Klik Hapus pada jenis voucher | Data jenis voucher terhapus & tercatat di `ActivityLogger` | ✅ Valid |
| 15 | **Master Voucher (Read)** | Menampilkan katalog Voucher & pembatasan mode view-only Cabang | Akses halaman `/voucher` sebagai Pusat, Owner, atau Cabang | Daftar voucher tampil; Cabang tidak melihat tombol tambah | ✅ Valid |
| 16 | **Master Voucher (Create)** | Menambah Voucher baru, cek duplikat & blokir akses Cabang | `nama_voucher`, `provider_id`, `jenis_voucher_id`, `harga_modal`, `harga_jual` | Voucher valid tersimpan; duplikat ditolak; Cabang ditolak (`403`) di `/voucher/tambah` | ✅ Valid |
| 17 | **Master Voucher (Update)** | Mengubah data Voucher | Edit harga atau atribut voucher valid | Perubahan tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 18 | **Master Voucher (Delete)** | Menghapus data Voucher | Klik Hapus pada voucher | Data voucher terhapus & tercatat di `ActivityLogger` | ✅ Valid |
| 19 | **Master Cabang (Read)** | Menampilkan daftar Cabang & blokir akses Cabang | Akses `/cabang` sebagai Admin Pusat, Owner, atau Cabang | Daftar cabang tampil untuk Pusat/Owner; Cabang ditolak (`403`) | ✅ Valid |
| 20 | **Master Cabang (Create)** | Menambah Cabang baru & validasi duplikat nama cabang | `nama_cabang` unik (case/spasi-insensitive), alamat, `no_telepon` | Cabang baru tersimpan; nama cabang duplikat ditolak | ✅ Valid |
| 21 | **Master Cabang (Update)** | Mengubah data Cabang | Edit `nama_cabang`, `no_telepon`, dan alamat cabang | Perubahan tersimpan & form edit menampilkan data terisi | ✅ Valid |
| 22 | **Master Cabang (Delete)** | Menghapus Cabang & proteksi cabang yang memiliki karyawan aktif | Hapus cabang kosong vs cabang dengan karyawan aktif | Cabang kosong terhapus; cabang dengan karyawan aktif ditolak | ✅ Valid |
| 23 | **Master Pemasok (Read)** | Menampilkan daftar Pemasok & blokir akses Cabang | Akses `/pemasok` sebagai Admin Pusat, Owner, atau Cabang | Daftar pemasok tampil untuk Pusat/Owner; Cabang ditolak (`403`) | ✅ Valid |
| 24 | **Master Pemasok (Create)** | Menambah data Pemasok baru | `nama_pemasok`, kontak, alamat valid | Data pemasok tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 25 | **Master Pemasok (Update)** | Mengubah data Pemasok | Edit data pemasok valid | Perubahan tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 26 | **Master Pemasok (Delete)** | Menghapus data Pemasok | Klik Hapus pada pemasok | Data pemasok terhapus & tercatat di `ActivityLogger` | ✅ Valid |
| 27 | **Stok Gudang Pusat** | Menampilkan persediaan pusat & filter status stok | Filter status `aman`, `menipis`, `habis`; akses oleh Cabang | Daftar stok terfilter akurat untuk Admin/Owner; Cabang ditolak (`403`) | ✅ Valid |
| 28 | **Stok Cabang** | Menampilkan persediaan fisik etalase cabang | Akses halaman `/stok-cabang` sebagai Pusat, Owner, atau Cabang | Data stok cabang tampil sesuai cakupan lokasi masing-masing role | ✅ Valid |
| 29 | **Barang Masuk (Pusat)** | Catat pembelian dari pemasok ke gudang pusat (+ opsional bukti struk) | `pemasok_id`, tanggal, voucher, `jumlah > 0`, `harga_beli`, file struk | Transaksi tersimpan, `stok_pusat` bertambah, `harga_modal` terupdate | ✅ Valid |
| 30 | **Distribusi (Validasi Pengajuan)** | Pengajuan cabang dengan jumlah `0`, saat stok pusat `0`, atau sisa pusat `< 20%` | `jumlah_diminta = 0` atau melebihi `80%` stok pusat | Pengajuan ditolak validasi / sistem dengan pesan batas maksimal pengajuan | ✅ Valid |
| 31 | **Distribusi (Siklus Lengkap)** | Pengajuan valid $\rightarrow$ Auto-Konfirmasi $\rightarrow$ Kirim DO Pusat $\rightarrow$ Terima Fisik Cabang | Pengajuan valid $\rightarrow$ klik Kirim $\rightarrow$ input `jumlah_diterima <= jumlah_dikirim` | `stok_pusat` terpotong saat kirim (WIB) & `stok_cabang` bertambah saat diterima | ✅ Valid |
| 32 | **Barang Keluar (Validasi)** | Catat barang keluar dengan `jumlah = 0` atau melebihi stok tersedia | `items[0][jumlah] = 0` atau `jumlah > stok` lokasi | Ditolak validasi form & server (`items.0.jumlah`), stok tidak terpotong | ✅ Valid |
| 33 | **Barang Keluar (Transaksi & Struk)** | Catat barang keluar Pusat/Cabang (tanpa pembayaran) & cetak struk | Voucher valid, `jumlah >= 1`, stok mencukupi | Stok lokasi terpotong, struk barang keluar tampil, akses struk cabang lain ditolak (`403`) | ✅ Valid |
| 34 | **Peramalan Stok (SES, MAPE & ROP)** | Analisis SES (Auto Grid Search `0.1–0.9` & Manual $\alpha$), MAPE Lewis (1982), ROP & fallback data kosong | `voucher_id`, `cabang_id`, `alpha_mode`, `alpha`, `lead_time`; akses oleh Cabang | Proyeksi $F_{t+1}$, MAPE, kategori akurasi, Safety Stock & ROP akurat; tombol draft PO hanya untuk Admin Pusat; Cabang ditolak (`403`) | ✅ Valid |
| 35 | **Laporan & Ekspor Dokumen** | Pratinjau laporan operasional & ekspor ke PDF, Excel, dan Word | Jenis laporan (`pembelian`, `penjualan`, `distribusi`, `stok`), tanggal, lokasi | Tabel pratinjau tampil sesuai role & file `.pdf`, `.xlsx`, `.docx` berhasil diunduh | ✅ Valid |
| 36 | **Manajemen Pengguna (Read)** | Menampilkan daftar akun pengguna & blokir akses non-Owner | Akses `/pengguna` sebagai Owner vs Admin/Cabang | Daftar pengguna tampil untuk Owner; Admin/Cabang ditolak (`403`) | ✅ Valid |
| 37 | **Manajemen Pengguna (Create)** | Menambah pengguna baru & validasi wajib cabang untuk `Karyawan Cabang` | Data user valid vs `Karyawan Cabang` tanpa `cabang_id` | Akun valid tersimpan; `Karyawan Cabang` tanpa cabang ditolak validasi | ✅ Valid |
| 38 | **Manajemen Pengguna (Update)** | Mengubah data & role akun pengguna | Edit profil, role, atau cabang penugasan pengguna | Perubahan tersimpan & tercatat di `ActivityLogger` | ✅ Valid |
| 39 | **Manajemen Pengguna (Delete)** | Menghapus akun pengguna & larangan hapus akun sendiri | Hapus akun lain vs hapus akun yang sedang login | Akun lain terhapus; penghapusan akun sendiri ditolak sistem | ✅ Valid |
| 40 | **Log Aktivitas / Audit Trail (Owner)** | Melihat riwayat aktivitas sistem, detail JSON perubahan & waktu WIB | Filter modul/aksi/tanggal; akses oleh non-Owner | Log aktivitas & detail JSON tampil dengan zona waktu WIB; non-Owner ditolak (`403`) | ✅ Valid |

---

<a id="erd"></a>
## 🗄️ Struktur Database & ERD (Entity Relationship Diagram)

Skema database sudah dinormalisasi (tabel `roles`, `permissions`, dan `menus` dihapus; peran pengguna disimpan langsung di kolom `users.role`, dan kolom pembayaran pada `penjualans` telah dihapus).

```mermaid
erDiagram
    CABANGS ||--o{ USERS : "1:N penugasan (cabang_id)"
    CABANGS ||--o{ STOK_CABANGS : "1:N memiliki (cabang_id)"
    CABANGS ||--o{ DISTRIBUSIS : "1:N tujuan (cabang_id)"
    CABANGS ||--o{ PENJUALANS : "1:N lokasi cabang (cabang_id)"
    CABANGS ||--o{ ACTIVITY_LOGS : "1:N konteks (cabang_id)"

    USERS ||--o{ PEMBELIANS : "1:N mencatat (user_id)"
    USERS ||--o{ PENJUALANS : "1:N mencatat (user_id)"
    USERS ||--o{ DISTRIBUSIS : "1:N mengajukan (diajukan_oleh)"
    USERS ||--o{ DISTRIBUSIS : "1:N menyetujui (disetujui_oleh)"
    USERS ||--o{ ACTIVITY_LOGS : "1:N pelaku (user_id)"
    USERS ||--o{ NOTIFICATION_READS : "1:N membaca (user_id)"

    JENIS_PROVIDERS ||--o{ VOUCHERS : "1:N kategori (provider_id)"
    JENIS_VOUCHERS ||--o{ VOUCHERS : "1:N jenis (jenis_voucher_id)"

    VOUCHERS ||--o| STOK_PUSAT : "1:1 stok pusat (voucher_id)"
    VOUCHERS ||--o{ STOK_CABANGS : "1:N stok cabang (voucher_id)"
    VOUCHERS ||--o{ PEMBELIAN_DETAILS : "1:N item masuk (voucher_id)"
    VOUCHERS ||--o{ DISTRIBUSI_DETAILS : "1:N item distribusi (voucher_id)"
    VOUCHERS ||--o{ PENJUALAN_DETAILS : "1:N item keluar (voucher_id)"

    PEMASOKS ||--o{ PEMBELIANS : "1:N pemasok (pemasok_id)"
    PEMBELIANS ||--|{ PEMBELIAN_DETAILS : "1:N rincian (pembelian_id)"
    DISTRIBUSIS ||--|{ DISTRIBUSI_DETAILS : "1:N rincian (distribusi_id)"
    PENJUALANS ||--|{ PENJUALAN_DETAILS : "1:N rincian (penjualan_id)"

    USERS {
        bigint id PK
        string no_karyawan UK
        string name
        string email UK
        string role "Owner | Admin Pusat | Karyawan Cabang"
        bigint cabang_id FK
    }
    CABANGS {
        bigint id PK
        string nama_cabang UK
        string no_telepon
    }
    JENIS_PROVIDERS {
        bigint id PK
        string nama_provider
        string warna
    }
    JENIS_VOUCHERS {
        bigint id PK
        string nama_jenis
    }
    VOUCHERS {
        bigint id PK
        string nama_voucher
        bigint provider_id FK
        bigint jenis_voucher_id FK
        bigint harga_modal
        bigint harga_jual
    }
    PEMASOKS {
        bigint id PK
        string nama
    }
    STOK_PUSAT {
        bigint id PK
        bigint voucher_id FK
        int stok
    }
    STOK_CABANGS {
        bigint id PK
        bigint cabang_id FK
        bigint voucher_id FK
        int stok
    }
    PEMBELIANS {
        bigint id PK
        string kode_pembelian UK
        datetime tanggal_pembelian
        bigint pemasok_id FK
        bigint user_id FK
        bigint total_pembelian
        string bukti_struk
    }
    PEMBELIAN_DETAILS {
        bigint id PK
        bigint pembelian_id FK
        bigint voucher_id FK
        int jumlah
        bigint harga_beli
        bigint subtotal
    }
    DISTRIBUSIS {
        bigint id PK
        string kode_distribusi UK
        bigint cabang_id FK
        string status_pengajuan
        string status_penerimaan
        bigint diajukan_oleh FK
        bigint disetujui_oleh FK
    }
    DISTRIBUSI_DETAILS {
        bigint id PK
        bigint distribusi_id FK
        bigint voucher_id FK
        int jumlah_diminta
        int jumlah_dikirim
        int jumlah_diterima
    }
    PENJUALANS {
        bigint id PK
        string kode_penjualan UK
        datetime tanggal_penjualan
        enum tipe_penjualan "Pusat | Cabang"
        bigint cabang_id FK
        bigint user_id FK
        bigint total_penjualan
    }
    PENJUALAN_DETAILS {
        bigint id PK
        bigint penjualan_id FK
        bigint voucher_id FK
        int jumlah
        bigint harga_jual
        bigint subtotal
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        bigint cabang_id FK
        string modul
        string aksi
    }
    NOTIFICATION_READS {
        bigint id PK
        bigint user_id FK
        string notification_key
    }
```

### Ringkasan Relasi & Kardinalitas Tabel Utama

Berikut penjelasan hubungan antar-tabel di database dengan bahasa sederhana:

- **One-to-One (`1:1`)**: Satu data di tabel A hanya terhubung ke **maksimal 1 data** di tabel B.
- **One-to-Many (`1:N`)**: Satu data di tabel A bisa terhubung ke **banyak data** di tabel B.
- **Many-to-Many (`M:N`)**: Banyak data di tabel A bisa terhubung ke banyak data di tabel B (dihubungkan lewat tabel perantara/detail).

| Hubungan Tabel | Jenis Relasi | Penghubung (Foreign Key) | Penjelasan Sederhana |
| :--- | :--- | :--- | :--- |
| `cabangs` $\rightarrow$ `users` | **One-to-Many (1:N)** | `users.cabang_id` $\rightarrow$ `cabangs.id` | 1 cabang bisa punya banyak karyawan. Khusus *Owner* & *Admin Pusat*, `cabang_id` kosong (`null`). |
| `jenis_providers` $\rightarrow$ `vouchers` | **One-to-Many (1:N)** | `vouchers.provider_id` $\rightarrow$ `jenis_providers.id` | 1 operator/provider (misal Telkomsel, XL) punya banyak produk voucher. |
| `jenis_vouchers` $\rightarrow$ `vouchers` | **One-to-Many (1:N)** | `vouchers.jenis_voucher_id` $\rightarrow$ `jenis_vouchers.id` | 1 kategori jenis voucher (misal Paket Data, Pulsa) dipakai oleh banyak produk voucher. |
| `vouchers` $\leftrightarrow$ `stok_pusat` | **One-to-One (1:1)** | `stok_pusat.voucher_id` $\rightarrow$ `vouchers.id` | 1 produk voucher hanya punya **1 baris jumlah stok** di gudang pusat. |
| `cabangs` & `vouchers` $\leftrightarrow$ `stok_cabangs` | **Many-to-Many (M:N)** *(via `stok_cabangs`)* | `stok_cabangs.cabang_id` $\rightarrow$ `cabangs.id`, `stok_cabangs.voucher_id` $\rightarrow$ `vouchers.id` | 1 cabang bisa menyimpan stok banyak jenis voucher, dan 1 voucher bisa ada di banyak cabang. |
| `pemasoks` $\rightarrow$ `pembelians` | **One-to-Many (1:N)** | `pembelians.pemasok_id` $\rightarrow$ `pemasoks.id` | 1 pemasok bisa mengirim banyak faktur **Barang Masuk** ke gudang pusat. |
| `users` $\rightarrow$ `pembelians` | **One-to-Many (1:N)** | `pembelians.user_id` $\rightarrow$ `users.id` | 1 petugas pusat bisa mencatat banyak transaksi **Barang Masuk**. |
| `pembelians` $\rightarrow$ `pembelian_details` | **One-to-Many (1:N)** | `pembelian_details.pembelian_id` $\rightarrow$ `pembelians.id` | 1 faktur **Barang Masuk** bisa berisi banyak baris produk voucher. |
| `vouchers` $\rightarrow$ `pembelian_details` | **One-to-Many (1:N)** | `pembelian_details.voucher_id` $\rightarrow$ `vouchers.id` | 1 produk voucher bisa muncul di banyak rincian **Barang Masuk**. |
| `cabangs` $\rightarrow$ `distribusis` | **One-to-Many (1:N)** | `distribusis.cabang_id` $\rightarrow$ `cabangs.id` | 1 cabang bisa mengajukan banyak permohonan distribusi stok ke pusat. |
| `users` $\rightarrow$ `distribusis` *(pemohon)* | **One-to-Many (1:N)** | `distribusis.diajukan_oleh` $\rightarrow$ `users.id` | 1 karyawan cabang bisa membuat banyak pengajuan distribusi stok. |
| `users` $\rightarrow$ `distribusis` *(penyetuju)* | **One-to-Many (1:N)** | `distribusis.disetujui_oleh` $\rightarrow$ `users.id` | 1 admin pusat bisa menyetujui atau menolak banyak pengajuan distribusi. |
| `distribusis` $\rightarrow$ `distribusi_details` | **One-to-Many (1:N)** | `distribusi_details.distribusi_id` $\rightarrow$ `distribusis.id` | 1 pengajuan distribusi bisa berisi banyak jenis voucher yang diminta. |
| `vouchers` $\rightarrow$ `distribusi_details` | **One-to-Many (1:N)** | `distribusi_details.voucher_id` $\rightarrow$ `vouchers.id` | 1 produk voucher bisa diminta di banyak rincian pengajuan distribusi. |
| `cabangs` $\rightarrow$ `penjualans` | **One-to-Many (1:N)** | `penjualans.cabang_id` $\rightarrow$ `cabangs.id` | 1 cabang bisa mencatat banyak transaksi **Barang Keluar** (untuk Gudang Pusat, `cabang_id` bernilai `null`). |
| `users` $\rightarrow$ `penjualans` | **One-to-Many (1:N)** | `penjualans.user_id` $\rightarrow$ `users.id` | 1 petugas bisa mencatat banyak transaksi **Barang Keluar** tanpa pembayaran. |
| `penjualans` $\rightarrow$ `penjualan_details` | **One-to-Many (1:N)** | `penjualan_details.penjualan_id` $\rightarrow$ `penjualans.id` | 1 struk **Barang Keluar** bisa berisi banyak item voucher. |
| `vouchers` $\rightarrow$ `penjualan_details` | **One-to-Many (1:N)** | `penjualan_details.voucher_id` $\rightarrow$ `vouchers.id` | 1 produk voucher bisa tercatat di banyak rincian **Barang Keluar** (dipakai juga sebagai histori peramalan SES). |
| `users` $\rightarrow$ `activity_logs` | **One-to-Many (1:N)** | `activity_logs.user_id` $\rightarrow$ `users.id` | 1 pengguna memiliki banyak riwayat aktivitas (*audit trail*) di sistem. |
| `cabangs` $\rightarrow$ `activity_logs` | **One-to-Many (1:N)** | `activity_logs.cabang_id` $\rightarrow$ `cabangs.id` | 1 cabang terhubung ke banyak catatan log aktivitas yang terjadi di cabang tersebut. |
| `users` $\rightarrow$ `notification_reads` | **One-to-Many (1:N)** | `notification_reads.user_id` $\rightarrow$ `users.id` | 1 pengguna bisa menandai banyak notifikasi topbar sebagai sudah dibaca. |

---

<a id="use-case"></a>
## 🎯 Use Case Diagram (Aktor & Hak Akses)

Diagram berikut menggambarkan interaksi tiga aktor utama (**Owner**, **Admin Pusat**, dan **Karyawan Cabang**) terhadap fitur sistem sesuai pembatasan hak akses (`hasRole()` dan middleware `role:Owner`):

```mermaid
flowchart LR
    Owner(["👤 Owner"])
    Admin(["👤 Admin Pusat"])
    Cabang(["👤 Karyawan Cabang"])

    subgraph Sistem["Sistem Wijaya Inventory"]
        UC_Auth(["Login / Logout + Captcha"])
        UC_Dash(["Dashboard Terpadu & Grafik"])
        UC_MasterView(["Lihat Master Data & Stok"])
        UC_MasterCRUD(["Kelola Master Data (Voucher, Cabang, Provider, Jenis, Pemasok)"])
        UC_Masuk(["Catat Barang Masuk (Pembelian Pusat)"])
        UC_Keluar(["Catat Barang Keluar & Cetak Struk"])
        UC_DistAjukan(["Ajukan & Terima Distribusi Stok"])
        UC_DistKirim(["Konfirmasi & Kirim Distribusi Stok"])
        UC_Peramalan(["Analisis Peramalan SES, MAPE & ROP"])
        UC_Laporan(["Laporan & Ekspor (PDF, Excel, Word)"])
        UC_Admin(["Manajemen Pengguna & Log Aktivitas"])
    end

    Owner --> UC_Auth
    Owner --> UC_Dash
    Owner --> UC_MasterView
    Owner --> UC_Peramalan
    Owner --> UC_Laporan
    Owner --> UC_Admin

    Admin --> UC_Auth
    Admin --> UC_Dash
    Admin --> UC_MasterCRUD
    Admin --> UC_Masuk
    Admin --> UC_Keluar
    Admin --> UC_DistKirim
    Admin --> UC_Peramalan
    Admin --> UC_Laporan

    Cabang --> UC_Auth
    Cabang --> UC_Dash
    Cabang --> UC_MasterView
    Cabang --> UC_DistAjukan
    Cabang --> UC_Keluar
    Cabang --> UC_Laporan
```

### Ringkasan Matriks Use Case per Peran

| Modul / Use Case | Owner | Admin Pusat | Karyawan Cabang |
| :--- | :---: | :---: | :---: |
| Autentikasi (Login, Captcha, Logout) | ✅ | ✅ | ✅ |
| Dashboard Terpadu & Notifikasi Topbar | ✅ | ✅ | ✅ *(Cabang)* |
| Master Data (Voucher, Provider, Jenis) | Lihat | Kelola (CRUD) | Lihat *(View-Only)* |
| Master Cabang & Pemasok | Lihat | Kelola (CRUD) | ❌ |
| Stok Gudang Pusat & Barang Masuk | Lihat | Kelola & Input | ❌ |
| Stok Cabang & Barang Keluar | Lihat | Kelola & Input | Lihat & Input *(Cabang)* |
| Distribusi Stok | Lihat | Konfirmasi & Kirim | Ajukan & Terima Fisik |
| Peramalan Kebutuhan Stok (SES & ROP) | ✅ | ✅ | ❌ |
| Laporan Operasional & Ekspor (PDF/Excel/Word) | ✅ | ✅ | ✅ *(Cabang)* |
| Manajemen Pengguna & Log Aktivitas | ✅ | ❌ | ❌ |

### 📋 Tabel Skenario Use Case (Lengkap)

#### UC-01: Autentikasi (Login, Captcha & Logout)
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-01 — Autentikasi Pengguna |
| **Aktor** | Owner, Admin Pusat, Karyawan Cabang |
| **Kondisi Awal** | Pengguna belum login dan berada di halaman `/login`. |
| **Alur Utama** | 1. Pengguna memasukkan Email atau Nomor Karyawan (`no_karyawan`), password, dan kode Captcha SVG.<br>2. Sistem memvalidasi input dan mencocokkan kode Captcha.<br>3. Sistem memverifikasi kredensial pengguna pada tabel `users`.<br>4. Sistem memuat menu dinamis sesuai `users.role` via `SidebarComposer` dan mengarahkan ke Dashboard.<br>5. Saat pengguna menekan tombol **Logout**, sistem mencatat log aktivitas dan mengakhiri sesi. |
| **Alur Alternatif** | - **Captcha salah/kosong:** Sistem menampilkan pesan error dan pengguna dapat menekan tombol refresh Captcha.<br>- **Email/No. Karyawan atau password salah:** Sistem menolak login dan menampilkan pesan validasi pada formulir. |
| **Kondisi Akhir** | Pengguna berhasil masuk ke portal sesuai perannya atau sesi berakhir saat logout. |

#### UC-02: Dashboard Terpadu & Notifikasi Topbar
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-02 — Melihat Dashboard & Notifikasi |
| **Aktor** | Owner, Admin Pusat, Karyawan Cabang |
| **Kondisi Awal** | Pengguna sudah login ke sistem. |
| **Alur Utama** | 1. Pengguna membuka halaman Dashboard (`/Admin` / `/dashboard`).<br>2. Sistem menampilkan KPI operasional, grafik stok per provider, dan tren barang masuk/keluar sesuai cakupan role.<br>3. Pengguna memilih filter lokasi/periode (khusus Owner & Admin Pusat) untuk memperbarui metrik dan grafik.<br>4. Pengguna membuka ikon lonceng notifikasi di topbar dan menandai notifikasi sebagai sudah dibaca (`notification_reads`). |
| **Alur Alternatif** | - **Karyawan Cabang:** Filter lokasi otomatis dikunci hanya pada data cabang penugasannya. |
| **Kondisi Akhir** | Informasi ringkasan operasional terbaru dan status notifikasi terbaca tersimpan. |

#### UC-03: Pengelolaan Master Data
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-03 — Kelola Master Data (Voucher, Cabang, Provider, Jenis Voucher, Pemasok) |
| **Aktor** | Admin Pusat (CRUD), Owner & Karyawan Cabang (Lihat / *View-Only* sesuai hak akses) |
| **Kondisi Awal** | Pengguna sudah login dan memiliki hak akses pada modul Master Data terkait. |
| **Alur Utama** | 1. Admin Pusat membuka daftar data master (misal Data Voucher atau Data Cabang).<br>2. Admin Pusat menekan tombol **Tambah** atau **Edit**, lalu mengisi formulir.<br>3. Sistem memvalidasi kelengkapan input dan mengecek duplikasi secara *case-insensitive*.<br>4. Sistem menyimpan perubahan ke database dan mencatat log aktivitas (`ActivityLogger`).<br>5. Untuk aksi **Hapus**, sistem memeriksa relasi data terlebih dahulu sebelum menghapus. |
| **Alur Alternatif** | - **Data duplikat:** Sistem menolak penyimpanan dan menampilkan pesan duplikat.<br>- **Data terikat relasi:** Misal cabang masih memiliki karyawan aktif, sistem menolak penghapusan.<br>- **Karyawan Cabang mengakses tambah/edit/hapus:** Sistem menolak akses (`403 Forbidden`). |
| **Kondisi Akhir** | Data master tersimpan, diperbarui, atau terhapus secara konsisten dan tercatat di log aktivitas. |

#### UC-04: Pencatatan Barang Masuk (Pengadaan Gudang Pusat)
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-04 — Catat Barang Masuk (Pembelian Pusat) |
| **Aktor** | Admin Pusat |
| **Kondisi Awal** | Admin Pusat sudah login; data Pemasok dan Master Voucher sudah tersedia. |
| **Alur Utama** | 1. Admin Pusat membuka halaman **Barang Masuk** dan menekan **Input Barang Masuk Baru**.<br>2. Admin Pusat memilih Pemasok, tanggal pembelian, mengunggah bukti struk (opsional), lalu memilih item voucher, jumlah (`>= 1`), dan harga beli.<br>3. Sistem memvalidasi input dan menampilkan dialog konfirmasi.<br>4. Setelah dikonfirmasi, sistem menyimpan data ke `pembelians` & `pembelian_details`, menambah `stok_pusat`, memperbarui `harga_modal` voucher, dan mencatat `ActivityLogger`. |
| **Alur Alternatif** | - **Item kosong atau jumlah `< 1`:** Sistem menolak penyimpanan dan menampilkan pesan validasi.<br>- **Non-Admin Pusat mengakses fitur:** Sistem menolak akses (`403 Forbidden`). |
| **Kondisi Akhir** | Transaksi barang masuk tersimpan dan stok gudang pusat otomatis bertambah. |

#### UC-05: Distribusi Stok (Cabang ↔ Pusat)
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-05 — Pengajuan, Pengiriman, dan Penerimaan Distribusi Stok |
| **Aktor** | Karyawan Cabang (Ajukan & Terima Fisik), Admin Pusat (Konfirmasi & Kirim Fisik) |
| **Kondisi Awal** | Stok Gudang Pusat tersedia dan pengguna sudah login sesuai perannya. |
| **Alur Utama** | 1. Karyawan Cabang membuka form pengajuan distribusi, memilih voucher dan jumlah diminta (`>= 1`).<br>2. Sistem memvalidasi bahwa stok pusat `> 0` dan sisa stok pusat setelah distribusi minimal `20%`.<br>3. Jika memenuhi syarat, sistem menyimpan pengajuan dengan status `Dikonfirmasi` dan mengirim notifikasi ke Admin Pusat.<br>4. Admin Pusat membuka detail distribusi dan menekan tombol **Kirim Barang**, sistem memotong `stok_pusat` dan mencatat waktu pengiriman (`WIB`).<br>5. Karyawan Cabang menerima barang fisik, menginput `jumlah_diterima` (`<= jumlah_dikirim`), dan sistem menambah `stok_cabang` serta mengubah status menjadi `Sudah Diterima`. |
| **Alur Alternatif** | - **Jumlah diminta `0` / kosong:** Form dan server menolak pengajuan.<br>- **Stok pusat habis atau sisa `< 20%`:** Sistem menolak pengajuan otomatis dan menampilkan batas maksimal pengajuan.<br>- **Jumlah diterima `> jumlah_dikirim`:** Sistem menolak input penerimaan. |
| **Kondisi Akhir** | Stok Gudang Pusat berpindah ke Stok Cabang sesuai jumlah fisik yang diterima dan tercatat di log aktivitas. |

#### UC-06: Pencatatan Barang Keluar & Cetak Struk
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-06 — Catat Barang Keluar & Cetak Struk |
| **Aktor** | Admin Pusat (Gudang Pusat), Karyawan Cabang (Cabang Penugasan) |
| **Kondisi Awal** | Pengguna sudah login dan stok voucher di lokasi terkait tersedia. |
| **Alur Utama** | 1. Pengguna membuka halaman **Catat Barang Keluar** (`/penjualan/tambah`).<br>2. Pengguna mengisi tanggal, catatan (opsional), serta menambahkan baris item voucher beserta kuantitas (`>= 1`) dan harga.<br>3. Sistem memvalidasi bahwa seluruh baris memiliki voucher terpilih dan `Qty >= 1` (tidak boleh `0`).<br>4. Sistem memverifikasi kecukupan stok pada `stok_pusat` (Admin Pusat) atau `stok_cabang` (Karyawan Cabang).<br>5. Setelah konfirmasi, sistem menyimpan `penjualans` & `penjualan_details`, memotong stok lokasi, mencatat `ActivityLogger`, dan mengarahkan ke halaman **Cetak Struk Barang Keluar**. |
| **Alur Alternatif** | - **Qty bernilai `0` / kosong atau voucher belum dipilih:** Validasi form memblokir submit dan menampilkan peringatan.<br>- **Stok lokasi tidak mencukupi:** Sistem membatalkan transaksi dan menampilkan pesan sisa stok tersedia.<br>- **Cabang mencoba melihat/cetak struk cabang lain atau Pusat:** Sistem menolak (`403 Forbidden`). |
| **Kondisi Akhir** | Catatan barang keluar tersimpan, stok lokasi terpotong, dan bukti struk siap dicetak. |

#### UC-07: Peramalan Kebutuhan Stok (SES, MAPE & ROP)
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-07 — Analisis Peramalan Kebutuhan Stok (SES, MAPE & ROP) |
| **Aktor** | Owner, Admin Pusat |
| **Kondisi Awal** | Pengguna login sebagai Owner atau Admin Pusat; data voucher tersedia. |
| **Alur Utama** | 1. Pengguna membuka menu **Peramalan** (`/peramalan`).<br>2. Pengguna memilih Produk Voucher, Cakupan Lokasi (Semua, Pusat, atau Cabang tertentu), Mode Alpha (`Otomatis` / `Manual`), dan Lead Time Supplier.<br>3. `ForecastingService` mengambil histori mingguan barang keluar (`penjualan_details`), menghitung proyeksi *Single Exponential Smoothing* (SES), mengevaluasi galat APE & rata-rata MAPE dengan klasifikasi standar **Lewis (1982)** (*Sangat Akurat*, *Baik*, *Layak / Wajar*, *Tidak Akurat*), serta menghitung *Safety Stock* dan *Reorder Point* (ROP).<br>4. Sistem menampilkan banner ringkasan, kartu KPI, grafik Chart.js, rincian rumus terbuka, dan tabel deret waktu mingguan.<br>5. Jika Admin Pusat dan stok berada pada/di bawah ROP, Admin Pusat dapat menekan tombol **1-Click Draft Pembelian Supplier**. |
| **Alur Alternatif** | - **Data histori penjualan kosong / `< 2` minggu:** Sistem menggunakan *fallback* aman dan menampilkan status `Belum Cukup Data Uji`.<br>- **Karyawan Cabang mencoba akses `/peramalan`:** Sistem menolak akses (`403 Forbidden`). |
| **Kondisi Akhir** | Pengguna memperoleh rekomendasi kebutuhan stok minggu berikutnya, tingkat akurasi model, dan status ROP. |

#### UC-08: Laporan Operasional & Ekspor Dokumen
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-08 — Melihat Laporan & Ekspor Dokumen (PDF, Excel, Word) |
| **Aktor** | Owner, Admin Pusat, Karyawan Cabang |
| **Kondisi Awal** | Pengguna sudah login ke sistem. |
| **Alur Utama** | 1. Pengguna membuka menu **Laporan & Audit** (`/laporan`).<br>2. Pengguna memilih jenis laporan (Barang Masuk, Barang Keluar, Distribusi, atau Stok), rentang tanggal, dan lokasi.<br>3. Sistem menampilkan pratinjau tabel laporan sesuai filter dan batasan peran.<br>4. Pengguna memilih tombol ekspor **PDF**, **Excel (`.xlsx`)**, atau **Word (`.docx`)**.<br>5. `LaporanController` men-generate dokumen via DomPDF, PhpSpreadsheet, atau PHPWord dan mengirim file unduhan ke browser. |
| **Alur Alternatif** | - **Karyawan Cabang:** Hanya dapat melihat dan mengekspor laporan untuk cabang penugasannya sendiri. |
| **Kondisi Akhir** | Dokumen laporan berhasil diunduh dalam format yang dipilih. |

#### UC-09: Pengaturan Sistem — Manajemen Pengguna & Log Aktivitas
| Komponen | Deskripsi |
| :--- | :--- |
| **ID & Nama** | UC-09 — Kelola Akun Pengguna & Audit Trail Log Aktivitas |
| **Aktor** | Owner |
| **Kondisi Awal** | Pengguna login dengan role `Owner`. |
| **Alur Utama** | 1. Owner membuka submenu **Manajemen Pengguna** untuk menambah, mengedit, atau menghapus akun pengguna.<br>2. Sistem memvalidasi keunikan Email & No. Karyawan serta mewajibkan pilihan cabang apabila role adalah `Karyawan Cabang`.<br>3. Owner membuka submenu **Log Aktivitas** untuk memfilter riwayat aksi pengguna dan memeriksa detail perubahan data dalam format JSON. |
| **Alur Alternatif** | - **Owner mencoba menghapus akunnya sendiri:** Sistem menolak penghapusan.<br>- **Admin Pusat atau Karyawan Cabang mengakses `/pengguna` atau `/logs`:** Middleware `role:Owner` menolak akses (`403 Forbidden`). |
| **Kondisi Akhir** | Data akun pengguna terkelola aman dan seluruh aktivitas sistem dapat diaudit oleh Owner. |

---

<a id="class-diagram"></a>
## 🏗️ Class Diagram (Model Domain & Layanan Inti)

Diagram kelas berikut memetakan seluruh model Eloquent pada `app/Models/` beserta layanan inti (`ForecastingService` dan `ActivityLogger`):

```mermaid
classDiagram
    class User {
        +int id
        +string no_karyawan
        +string name
        +string email
        +string role
        +int cabang_id
        +hasRole(roles) bool
    }

    class Cabang {
        +int id
        +string nama_cabang
        +string no_telepon
        +string alamat_jalan
    }

    class JenisProvider {
        +int id
        +string nama_provider
        +string warna
    }

    class JenisVoucher {
        +int id
        +string nama_jenis
    }

    class Voucher {
        +int id
        +string nama_voucher
        +int provider_id
        +int jenis_voucher_id
        +int harga_modal
        +int harga_jual
    }

    class Pemasok {
        +int id
        +string nama_pemasok
        +string no_telepon
    }

    class StokPusat {
        +int id
        +int voucher_id
        +int stok
    }

    class StokCabang {
        +int id
        +int cabang_id
        +int voucher_id
        +int stok
    }

    class Pembelian {
        +int id
        +string kode_pembelian
        +datetime tanggal_pembelian
        +int pemasok_id
        +int user_id
        +int total_pembelian
    }

    class PembelianDetail {
        +int id
        +int pembelian_id
        +int voucher_id
        +int jumlah
        +int harga_beli
        +int subtotal
    }

    class Distribusi {
        +int id
        +string kode_distribusi
        +int cabang_id
        +int diajukan_oleh
        +int disetujui_oleh
        +string status_pengajuan
        +string status_penerimaan
    }

    class DistribusiDetail {
        +int id
        +int distribusi_id
        +int voucher_id
        +int jumlah_diminta
        +int jumlah_dikirim
        +int jumlah_diterima
    }

    class Penjualan {
        +int id
        +string kode_penjualan
        +datetime tanggal_penjualan
        +string tipe_penjualan
        +int cabang_id
        +int user_id
        +int total_penjualan
    }

    class PenjualanDetail {
        +int id
        +int penjualan_id
        +int voucher_id
        +int jumlah
        +int harga_jual
        +int subtotal
    }

    class ActivityLog {
        +int id
        +int user_id
        +int cabang_id
        +string modul
        +string aksi
        +string deskripsi
    }

    class NotificationRead {
        +int id
        +int user_id
        +string notification_key
        +datetime read_at
    }

    class ForecastingService {
        +analyze(voucherId, cabangId, alpha, alphaMode, leadTimeDays) array
    }

    class ActivityLogger {
        +log(modul, aksi, deskripsi, perubahan) void
    }

    Cabang "1" --> "*" User : penugasan
    Cabang "1" --> "*" StokCabang : memiliki
    Cabang "1" --> "*" Distribusi : tujuan
    Cabang "1" --> "*" Penjualan : transaksi
    Cabang "1" --> "*" ActivityLog : konteks

    User "1" --> "*" Pembelian : mencatat
    User "1" --> "*" Penjualan : mencatat
    User "1" --> "*" Distribusi : mengajukan/menyetujui
    User "1" --> "*" ActivityLog : pelaku
    User "1" --> "*" NotificationRead : membaca

    JenisProvider "1" --> "*" Voucher : kategori
    JenisVoucher "1" --> "*" Voucher : jenis

    Voucher "1" --> "0..1" StokPusat : stok pusat
    Voucher "1" --> "*" StokCabang : stok cabang
    Voucher "1" --> "*" PembelianDetail : item masuk
    Voucher "1" --> "*" DistribusiDetail : item distribusi
    Voucher "1" --> "*" PenjualanDetail : item keluar

    Pemasok "1" --> "*" Pembelian : memasok
    Pembelian "1" *-- "*" PembelianDetail : rincian
    Distribusi "1" *-- "*" DistribusiDetail : rincian
    Penjualan "1" *-- "*" PenjualanDetail : rincian

    ForecastingService ..> PenjualanDetail : membaca histori
    ForecastingService ..> StokPusat : cek stok
    ForecastingService ..> StokCabang : cek stok
    ActivityLogger ..> ActivityLog : menyimpan
```

---

<a id="arsitektur-sistem"></a>
## 🏛️ Arsitektur Sistem (System Architecture Diagram)

Aplikasi dibangun di atas arsitektur **Laravel 12 Monolith Berlapis (Layered MVC + Service Layer)** dengan pemisahan peran berbasis `users.role`:

```mermaid
flowchart TB
    subgraph Client["🖥️ Client & Presentation Layer"]
        Browser["Browser Pengguna (Owner, Admin Pusat, Karyawan Cabang)"]
        Blade["Blade Templates + Vite (Bootstrap 5, Chart.js, Select2)"]
        Composers["View Composers (SidebarComposer & NotificationComposer)"]
    end

    subgraph Routing["🛡️ Routing & Middleware Layer"]
        WebRoutes["routes/web.php"]
        AuthMW["Middleware auth & CheckRole (role:Owner)"]
    end

    subgraph App["⚙️ Application & Service Layer"]
        Controllers["HTTP Controllers (Dashboard, Master, Pembelian, Distribusi, Penjualan, Peramalan, Laporan, Pengguna)"]
        ForecastSvc["ForecastingService (SES, Auto Alpha, MAPE, Safety Stock & ROP)"]
        NotifSvc["NotificationService & ActivityLogger"]
        ExportLib["Document Exporters (DomPDF, PhpSpreadsheet, PHPWord)"]
    end

    subgraph Data["🗄️ Data & Infrastructure Layer"]
        Models["Eloquent Models (16 Domain Models)"]
        MySQL[("MySQL 8.0 (Data, Session, Cache, Queue)")]
        Storage[("Public Storage (Bukti Struk Pembelian)")]
    end

    Browser -->|HTTP/HTTPS Request| WebRoutes
    WebRoutes --> AuthMW
    AuthMW --> Controllers
    Controllers --> Blade
    Composers --> Blade
    Blade -->|HTML + Assets| Browser

    Controllers --> ForecastSvc
    Controllers --> NotifSvc
    Controllers --> ExportLib
    Controllers --> Models
    Controllers --> Storage

    ForecastSvc --> Models
    NotifSvc --> Models
    Composers --> NotifSvc
    Models -->|PDO / SQL| MySQL
```

---

<a id="activity-diagram"></a>
## 🔀 Activity Diagram (Alur Aktivitas Lengkap Sistem)

Berikut rangkaian **Activity Diagram** lengkap yang menggambarkan alur aktivitas utama di dalam sistem **Wijaya Inventory**:

### 1. Activity Diagram Autentikasi & Akses Portal

```mermaid
flowchart TD
    Start((Mulai)) --> OpenLogin["Buka Halaman Login"]
    OpenLogin --> InputCreds["Input Email / No. Karyawan, Password & Captcha"]
    InputCreds --> CheckValid{"Validasi Input & Captcha Cocok?"}
    CheckValid -- Tidak --> ShowErr["Tampilkan Pesan Error & Refresh Captcha"]
    ShowErr --> InputCreds
    CheckValid -- Ya --> CheckAuth{"Kredensial Valid?"}
    CheckAuth -- Tidak --> ShowAuthErr["Tampilkan Error Kredensial"]
    ShowAuthErr --> InputCreds
    CheckAuth -- Ya --> LoadMenu["Muat Menu Sidebar Sesuai Role (SidebarComposer)"]
    LoadMenu --> Dashboard["Masuk Dashboard Terpadu & Muat Notifikasi Topbar"]
    Dashboard --> ReadNotif{"Klik Notifikasi / Logout?"}
    ReadNotif -- "Tandai Dibaca" --> SaveNotif["Simpan ke notification_reads"]
    SaveNotif --> Dashboard
    ReadNotif -- Logout --> DoLogout["Catat Log Logout & Hapus Sesi"]
    DoLogout --> End((Selesai))
```

### 2. Activity Diagram Barang Masuk (Pengadaan Gudang Pusat)

```mermaid
flowchart TD
    Start((Mulai)) --> OpenForm["Admin Pusat Buka Form Barang Masuk"]
    OpenForm --> InputData["Pilih Pemasok, Tanggal, Item Voucher, Qty >= 1 & Harga Beli (+ Opsional Bukti Struk)"]
    InputData --> Validate{"Data & Qty Valid (>= 1)?"}
    Validate -- Tidak --> ErrVal["Tampilkan Peringatan Validasi"]
    ErrVal --> InputData
    Validate -- Ya --> Confirm["Konfirmasi Simpan Barang Masuk"]
    Confirm --> SaveDB["Simpan Header Pembelian & Detail Item"]
    SaveDB --> AddStock["Tambah Stok Gudang Pusat (stok_pusat) & Perbarui Harga Modal Voucher"]
    AddStock --> LogAct["Catat Audit Trail (ActivityLogger)"]
    LogAct --> End((Selesai))
```

### 3. Activity Diagram Distribusi Stok (Cabang ↔ Pusat)

```mermaid
flowchart TD
    Start((Mulai)) --> CabangReq["Karyawan Cabang Buka Form Pengajuan Distribusi"]
    CabangReq --> InputItems["Pilih Voucher & Isi Jumlah Diminta (Qty >= 1)"]
    InputItems --> ValQty{"Qty >= 1 & Voucher Terpilih?"}
    ValQty -- Tidak --> WarnQty["Tampilkan Peringatan Validasi Form"]
    WarnQty --> InputItems
    ValQty -- Ya --> CheckPusat{"Stok Pusat > 0 & Sisa Setelah Kirim >= 20%?"}
    CheckPusat -- Tidak --> RejectSys["Tolak Pengajuan Otomatis & Tampilkan Sisa Stok Maksimal"]
    RejectSys --> InputItems
    CheckPusat -- Ya --> AutoConf["Simpan Distribusi (Status: Dikonfirmasi)"]
    AutoConf --> NotifPusat["Kirim Notifikasi ke Admin Pusat"]
    NotifPusat --> PusatKirim["Admin Pusat Klik Kirim Barang Fisik"]
    PusatKirim --> CutPusat["Potong Stok Gudang Pusat & Catat Waktu Kirim (WIB)"]
    CutPusat --> CabangTerima["Karyawan Cabang Input Jumlah Diterima (<= Jumlah Dikirim)"]
    CabangTerima --> AddCabang["Tambah Stok Cabang (stok_cabang) & Ubah Status: Sudah Diterima"]
    AddCabang --> LogDist["Catat Audit Trail (ActivityLogger)"]
    LogDist --> End((Selesai))
```

### 4. Activity Diagram Barang Keluar (Pusat & Cabang)

```mermaid
flowchart TD
    Start((Mulai)) --> OpenBK["Admin Pusat / Karyawan Cabang Buka Form Barang Keluar"]
    OpenBK --> InputBK["Pilih Tanggal, Item Voucher, Qty (>= 1) & Harga"]
    InputBK --> ValForm{"Semua Baris Terisi & Qty >= 1?"}
    ValForm -- Tidak --> WarnForm["Tampilkan Peringatan (Qty Tidak Boleh 0)"]
    WarnForm --> InputBK
    ValForm -- Ya --> CheckStock{"Stok Lokasi (Pusat / Cabang) >= Qty Diminta?"}
    CheckStock -- Tidak --> ErrStock["Tolak Transaksi & Tampilkan Sisa Stok"]
    ErrStock --> InputBK
    CheckStock -- Ya --> ConfirmBK["Konfirmasi Simpan & Cetak Struk"]
    ConfirmBK --> SaveBK["Simpan Penjualan & Detail + Potong Stok Lokasi"]
    SaveBK --> LogBK["Catat Audit Trail (ActivityLogger)"]
    LogBK --> Struk["Tampilkan Halaman Cetak Struk Barang Keluar"]
    Struk --> End((Selesai))
```

### 5. Activity Diagram Peramalan Kebutuhan Stok (SES, MAPE & ROP)

```mermaid
flowchart TD
    Start((Mulai)) --> OpenForecast["Owner / Admin Pusat Buka Menu Peramalan"]
    OpenForecast --> SetParam["Pilih Produk Voucher, Lokasi, Mode Alpha (Auto / Manual) & Lead Time"]
    SetParam --> FetchHist["Ambil Histori Mingguan Barang Keluar (penjualan_details)"]
    FetchHist --> CheckMode{"Mode Alpha?"}
    CheckMode -- Auto --> GridSearch["Grid Search Alpha (0.1 - 0.9) untuk MAPE Terkecil"]
    CheckMode -- Manual --> ManualAlpha["Gunakan Alpha Pilihan Pengguna"]
    GridSearch --> CalcSES["Hitung Peramalan SES (F_t+1), Galat APE & Rata-Rata MAPE"]
    ManualAlpha --> CalcSES
    CalcSES --> Classify["Klasifikasi Akurasi Standar Lewis (1982)"]
    Classify --> CalcROP["Hitung Safety Stock (Z = 1.65) & Reorder Point (ROP)"]
    CalcROP --> RenderUI["Tampilkan Hero Summary, KPI, Grafik Chart.js & Tabel Deret Waktu"]
    RenderUI --> CheckAction{"Role Admin Pusat & Stok <= ROP?"}
    CheckAction -- Ya --> DraftPO["Tampilkan Tombol 1-Click Draft Pembelian Supplier"]
    CheckAction -- Tidak --> End((Selesai))
    DraftPO --> End
```

### 6. Activity Diagram Pengelolaan Master Data (Admin Pusat)

```mermaid
flowchart TD
    Start((Mulai)) --> OpenMaster["Admin Pusat Buka Menu Master Data (Voucher, Cabang, Provider, Jenis, Pemasok)"]
    OpenMaster --> ChooseAct{"Pilih Aksi?"}
    ChooseAct -- "Tambah / Edit" --> InputMaster["Isi Formulir Data Master"]
    InputMaster --> CheckDup{"Validasi Input & Cek Duplikat (Case-Insensitive)?"}
    CheckDup -- Tidak --> ErrDup["Tampilkan Pesan Error Validasi / Duplikat"]
    ErrDup --> InputMaster
    CheckDup -- Ya --> SaveMaster["Simpan Perubahan ke Database & Catat ActivityLogger"]
    SaveMaster --> End((Selesai))
    ChooseAct -- Hapus --> CheckRel{"Masih Terikat Relasi (misal Cabang Punya Karyawan / Stok)?"}
    CheckRel -- Ya --> RejectDel["Tolak Penghapusan & Tampilkan Pesan Peringatan"]
    RejectDel --> End
    CheckRel -- Tidak --> DelMaster["Hapus Data & Catat ActivityLogger"]
    DelMaster --> End
```

### 7. Activity Diagram Laporan Operasional & Ekspor Dokumen

```mermaid
flowchart TD
    Start((Mulai)) --> OpenLap["Pengguna (Owner / Admin Pusat / Karyawan Cabang) Buka Menu Laporan"]
    OpenLap --> SetFilter["Pilih Jenis Laporan (Masuk, Keluar, Distribusi, Stok), Rentang Tanggal & Lokasi"]
    SetFilter --> ScopeRole{"Role Karyawan Cabang?"}
    ScopeRole -- Ya --> FilterCabang["Kunci Filter Hanya Data Cabang Penugasan"]
    ScopeRole -- Tidak --> FilterAll["Tampilkan Data Pusat / Cabang Sesuai Filter"]
    FilterCabang --> ShowTable["Tampilkan Pratinjau Tabel Laporan"]
    FilterAll --> ShowTable
    ShowTable --> ChooseExport{"Ekspor Dokumen?"}
    ChooseExport -- Tidak --> End((Selesai))
    ChooseExport -- PDF --> GenPDF["Generate PDF (DomPDF) & Download"]
    ChooseExport -- Excel --> GenXlsx["Generate Excel .xlsx (PhpSpreadsheet) & Download"]
    ChooseExport -- Word --> GenDocx["Generate Word .docx (PHPWord) & Download"]
    GenPDF --> End
    GenXlsx --> End
    GenDocx --> End
```

### 8. Activity Diagram Pengaturan Sistem: Manajemen Pengguna & Log Aktivitas (Owner)

```mermaid
flowchart TD
    Start((Mulai)) --> CheckOwner{"Role Pengguna == Owner?"}
    CheckOwner -- Tidak --> Forbid["Tolak Akses (403 Forbidden)"]
    Forbid --> End((Selesai))
    CheckOwner -- Ya --> ChooseSub{"Pilih Submenu Pengaturan?"}
    ChooseSub -- "Manajemen Pengguna" --> UserAct{"Tambah / Edit / Hapus Pengguna?"}
    UserAct -- "Tambah / Edit" --> ValUser{"Validasi Email/No. Karyawan & Cabang Wajib Jika Karyawan Cabang?"}
    ValUser -- Tidak --> ErrUser["Tampilkan Error Validasi"]
    ErrUser --> UserAct
    ValUser -- Ya --> SaveUser["Simpan Akun Pengguna & Catat ActivityLogger"]
    SaveUser --> End
    UserAct -- Hapus --> CheckSelf{"Target == Akun Sendiri?"}
    CheckSelf -- Ya --> BlockSelf["Tolak Hapus Akun Sendiri"]
    BlockSelf --> End
    CheckSelf -- Tidak --> DelUser["Hapus Akun & Catat ActivityLogger"]
    DelUser --> End
    ChooseSub -- "Log Aktivitas" --> FilterLog["Filter Audit Trail (Modul, Aksi, Tanggal, Pengguna)"]
    FilterLog --> ViewJSON["Lihat Riwayat Aktivitas & Detail Perubahan JSON"]
    ViewJSON --> End
```

---

<a id="sequence-diagram"></a>
## ⏱️ Sequence Diagram (Urutan Interaksi Lengkap Sistem)

Berikut rangkaian **Sequence Diagram** lengkap yang menggambarkan urutan pertukaran pesan antar aktor, controller, service, dan model database pada seluruh alur utama sistem:

### 1. Sequence Diagram Autentikasi (Login, Captcha & Logout)

```mermaid
sequenceDiagram
    actor User as Pengguna
    participant Auth as AuthController
    participant DB as User Model
    participant Sidebar as SidebarComposer
    participant Log as ActivityLogger

    User->>Auth: GET /login
    Auth-->>User: Tampilkan Form Login + Captcha SVG
    User->>Auth: POST /login (email/no_karyawan, password, captcha)
    Auth->>Auth: Validasi input & cocokkan Captcha
    alt Captcha atau Kredensial Salah
        Auth-->>User: Redirect back + pesan error validasi
    else Validasi Berhasil
        Auth->>DB: Cek user & verifikasi password
        DB-->>Auth: Data User + Role
        Auth->>Log: log(LOGIN)
        Auth->>Sidebar: Muat menu sesuai users.role
        Sidebar-->>User: Render Dashboard Terpadu
    end
    User->>Auth: POST /logout
    Auth->>Log: log(LOGOUT)
    Auth-->>User: Hapus sesi & redirect ke /login
```

### 2. Sequence Diagram Barang Masuk (Pengadaan Gudang Pusat)

```mermaid
sequenceDiagram
    actor Admin as Admin Pusat
    participant Ctrl as PembelianController
    participant Beli as Pembelian & Detail
    participant Stok as StokPusat
    participant Vch as Voucher
    participant Log as ActivityLogger

    Admin->>Ctrl: GET /pembelian/tambah
    Ctrl-->>Admin: Tampilkan Form Barang Masuk
    Admin->>Ctrl: POST /pembelian (pemasok_id, items[], bukti_struk)
    Ctrl->>Ctrl: Validasi input & qty >= 1
    Ctrl->>Beli: Simpan header Pembelian & PembelianDetail
    loop Setiap Item Voucher
        Ctrl->>Stok: Increment stok gudang pusat
        Ctrl->>Vch: Update harga_modal terbaru
    end
    Ctrl->>Log: log(CREATE Barang Masuk)
    Ctrl-->>Admin: Redirect /pembelian + toast sukses
```

### 3. Sequence Diagram Distribusi Stok (Cabang ↔ Pusat)

```mermaid
sequenceDiagram
    actor Cabang as Karyawan Cabang
    actor Admin as Admin Pusat
    participant Ctrl as DistribusiController
    participant SP as StokPusat
    participant Dist as Distribusi & Detail
    participant Notif as NotificationService
    participant SC as StokCabang
    participant Log as ActivityLogger

    Cabang->>Ctrl: POST /distribusi (cabang_id, items[])
    Ctrl->>Ctrl: Validasi qty >= 1
    Ctrl->>SP: Cek stok tersedia (harus sisa >= 20%)
    alt Stok Habis atau Sisa < 20%
        Ctrl-->>Cabang: Tolak pengajuan + pesan batas maksimal
    else Memenuhi Syarat
        Ctrl->>Dist: Simpan Distribusi (status: Dikonfirmasi)
        Ctrl->>Notif: Trigger notifikasi permohonan baru
        Ctrl-->>Cabang: Redirect /distribusi + toast sukses
    end

    Admin->>Ctrl: POST /distribusi/{id}/kirim
    Ctrl->>SP: Decrement stok pusat
    Ctrl->>Dist: Set tanggal_pengiriman (WIB)
    Ctrl->>Log: log(KIRIM Distribusi)
    Ctrl-->>Admin: Redirect detail distribusi

    Cabang->>Ctrl: POST /distribusi/{id}/terima (jumlah_diterima)
    Ctrl->>Ctrl: Validasi jumlah_diterima <= jumlah_dikirim
    Ctrl->>SC: Increment stok cabang tujuan
    Ctrl->>Dist: Update status_penerimaan = Sudah Diterima
    Ctrl->>Log: log(TERIMA Distribusi)
    Ctrl-->>Cabang: Redirect detail distribusi + toast sukses
```

### 4. Sequence Diagram Barang Keluar & Cetak Struk

```mermaid
sequenceDiagram
    actor User as Admin Pusat / Karyawan Cabang
    participant Ctrl as PenjualanController
    participant Stok as StokPusat / StokCabang
    participant Jual as Penjualan & Detail
    participant Log as ActivityLogger

    User->>Ctrl: GET /penjualan/tambah
    Ctrl-->>User: Tampilkan Form Barang Keluar
    User->>Ctrl: POST /penjualan (tanggal, items[])
    Ctrl->>Ctrl: Validasi form (voucher wajib, qty >= 1)
    Ctrl->>Stok: Cek kecukupan stok lokasi
    alt Stok Tidak Mencukupi
        Ctrl-->>User: Redirect back + pesan sisa stok
    else Stok Mencukupi
        Ctrl->>Jual: Simpan Penjualan & PenjualanDetail
        Ctrl->>Stok: Decrement stok lokasi (Pusat / Cabang)
        Ctrl->>Log: log(CREATE Barang Keluar)
        Ctrl-->>User: Redirect ke /penjualan/{id}/struk
    end
```

### 5. Sequence Diagram Peramalan Kebutuhan Stok (SES, MAPE & ROP)

```mermaid
sequenceDiagram
    actor User as Owner / Admin Pusat
    participant Ctrl as PeramalanController
    participant Svc as ForecastingService
    participant Detail as PenjualanDetail
    participant Stok as StokPusat / StokCabang

    User->>Ctrl: GET /peramalan (voucher_id, cabang_id, alpha_mode, alpha, lead_time)
    Ctrl->>Ctrl: Cek hasRole([Owner, Admin Pusat])
    Ctrl->>Svc: analyze(voucherId, cabangId, alpha, alphaMode, leadTime)
    Svc->>Detail: Ambil agregasi penjualan mingguan
    Detail-->>Svc: Histori penjualan aktual (A_t)
    alt alpha_mode == auto
        Svc->>Svc: Grid Search alpha (0.1 - 0.9) cari MAPE terkecil
    else alpha_mode == manual
        Svc->>Svc: Gunakan alpha pilihan pengguna
    end
    Svc->>Svc: Hitung proyeksi SES (F_t+1), APE, MAPE & klasifikasi Lewis (1982)
    Svc->>Stok: Ambil stok aktual lokasi
    Svc->>Svc: Hitung Safety Stock (Z=1.65), ROP & saran order
    Svc-->>Ctrl: Kembalikan array hasil analisis lengkap
    Ctrl-->>User: Render View (Hero Summary, KPI, Chart.js, Tabel SES)
```

### 6. Sequence Diagram Laporan Operasional & Ekspor Dokumen

```mermaid
sequenceDiagram
    actor User as Owner / Admin Pusat / Karyawan Cabang
    participant Ctrl as LaporanController
    participant DB as Database (Pembelian, Penjualan, Distribusi, Stok)
    participant Exp as DomPDF / PhpSpreadsheet / PHPWord

    User->>Ctrl: GET /laporan (jenis, tanggal_mulai, tanggal_selesai, lokasi)
    Ctrl->>DB: Query data sesuai filter & batasan role
    DB-->>Ctrl: Koleksi data laporan
    Ctrl-->>User: Tampilkan pratinjau tabel laporan

    User->>Ctrl: GET /laporan/export/{pdf|excel|word}
    Ctrl->>DB: Query data laporan terfilter
    DB-->>Ctrl: Data siap ekspor
    Ctrl->>Exp: Render file PDF / XLSX / DOCX
    Exp-->>User: Stream download dokumen ke browser
```

### 7. Sequence Diagram Pengaturan Sistem: Manajemen Pengguna & Log Aktivitas (Owner)

```mermaid
sequenceDiagram
    actor Owner as Owner
    participant MW as Middleware CheckRole (role:Owner)
    participant Ctrl as PenggunaController / LogController
    participant DB as User / ActivityLog
    participant Log as ActivityLogger

    Owner->>MW: Request /pengguna atau /logs
    alt Role != Owner
        MW-->>Owner: 403 Forbidden
    else Role == Owner
        MW->>Ctrl: Teruskan request
        alt Manajemen Pengguna (Tambah / Edit / Hapus)
            Ctrl->>Ctrl: Validasi unik email/no_karyawan & cek bukan hapus diri sendiri
            Ctrl->>DB: Simpan / Update / Hapus data User
            Ctrl->>Log: log(CREATE / UPDATE / DELETE Pengguna)
            Ctrl-->>Owner: Redirect /pengguna + toast sukses
        else Log Aktivitas (Audit Trail)
            Ctrl->>DB: Query ActivityLog + detail perubahan JSON
            DB-->>Ctrl: Daftar log aktivitas
            Ctrl-->>Owner: Tampilkan halaman Audit Trail
        end
    end
```

---

<a id="state-diagram"></a>
## 🔄 State Diagram (Siklus Status Distribusi & Stok)

### 1. State Diagram Siklus Distribusi Stok (`Distribusi`)

```mermaid
stateDiagram-v2
    [*] --> Pengajuan : Karyawan Cabang ajukan permohonan
    Pengajuan --> Ditolak : Stok Pusat = 0 atau sisa < 20%
    Pengajuan --> Dikonfirmasi : Stok Pusat memenuhi (sisa >= 20%)
    Dikonfirmasi --> Dikirim : Admin Pusat kirim fisik (potong stok pusat)
    Dikirim --> Sudah_Diterima : Karyawan Cabang terima fisik (tambah stok cabang)
    Ditolak --> [*]
    Sudah_Diterima --> [*]
```

### 2. State Diagram Status Persediaan & Reorder Point (`Stok & ROP`)

```mermaid
stateDiagram-v2
    [*] --> Aman : Stok Awal > ROP
    Aman --> Perlu_Restock : Barang Keluar / Kirim Distribusi (Stok <= ROP)
    Perlu_Restock --> Habis : Stok Mencapai 0
    Perlu_Restock --> Aman : Barang Masuk / Terima Distribusi (Stok > ROP)
    Habis --> Aman : Barang Masuk / Terima Distribusi (Stok > ROP)
    Habis --> Perlu_Restock : Restock Parsial (0 < Stok <= ROP)
```

---

<a id="deployment-diagram"></a>
## 🚀 Deployment Diagram (Infrastruktur & Runtime)

Diagram berikut menggambarkan topologi *deployment* aplikasi pada lingkungan **Docker (FrankenPHP)** maupun **Lokal (Laragon / Artisan)**:

```mermaid
flowchart LR
    subgraph ClientNode["💻 Client Device"]
        Browser["Web Browser (Owner, Admin Pusat, Karyawan Cabang)"]
    end

    subgraph AppServer["🐳 Application Server (FrankenPHP / Laragon PHP ^8.2)"]
        WebEngine["HTTP Server & PHP Runtime"]
        LaravelApp["Laravel 12 App (Routes, Controllers, Services, Blade)"]
        ViteAssets["Built Frontend Assets (public/build - Bootstrap 5, Chart.js)"]
        PublicStorage[("Volume Storage (storage/app/public - Bukti Struk)")]
    end

    subgraph DbServer["🗄️ Database Server (MySQL 8.0)"]
        MySQLDB[("wijaya_inventory (Tabel Data, Sessions, Cache, Queue Jobs)")]
    end

    Browser -->|HTTPS / HTTP| WebEngine
    WebEngine --> LaravelApp
    WebEngine --> ViteAssets
    LaravelApp -->|Read / Write File| PublicStorage
    LaravelApp -->|PDO MySQL TCP:3306| MySQLDB
```

---

<a id="dokumentasi-halaman"></a>
## 🖼️ Dokumentasi Halaman (Screenshots)

Seluruh aset gambar antarmuka disimpan di folder [`docs/screenshots/`](docs/screenshots/).

### 1. Halaman Login (`/login`)

Menampilkan formulir masuk menggunakan **Email atau Nomor Karyawan**, **Password**, dan **Kode Keamanan (CAPTCHA)** berbasis SVG.

![Halaman Login Wijaya Inventory](docs/screenshots/login.png)

### 2. Dashboard Terpadu (`/Admin` / `/dashboard`)

Menampilkan ringkasan KPI operasional *real-time*, filter global (Bulan, Tahun, Lokasi, Operator), serta visualisasi grafik Chart.js.

![Dashboard Terpadu Wijaya Inventory](docs/screenshots/dashboard.png)

### 3. Peramalan Kebutuhan Stok — SES, MAPE & ROP (`/peramalan`)

Menampilkan parameter *Single Exponential Smoothing* (Auto/Manual $\alpha$, Lead Time), klasifikasi akurasi MAPE standar **Lewis (1982)**, *Safety Stock*, *Reorder Point* (ROP), grafik aktual vs proyeksi, serta tabel deret waktu mingguan.

![Halaman Peramalan Stok Wijaya Inventory](docs/screenshots/peramalan.png)

### 4. Barang Masuk — Pengadaan Pusat (`/pembelian`)

Menampilkan daftar riwayat transaksi pengadaan voucher dari pemasok ke gudang pusat lengkap dengan fitur input barang masuk dan bukti faktur.

![Halaman Barang Masuk Wijaya Inventory](docs/screenshots/barang-masuk.png)

### 5. Distribusi Stok — Pusat & Cabang (`/distribusi`)

Menampilkan daftar pengajuan distribusi antar cabang dan gudang pusat beserta pelacakan status (`Dikonfirmasi`, `Dikirim`, `Sudah Diterima`).

![Halaman Distribusi Stok Wijaya Inventory](docs/screenshots/distribusi.png)

### 6. Barang Keluar (`/penjualan`)

Menampilkan halaman pencatatan dan riwayat barang keluar (tanpa proses pembayaran) beserta validasi stok dan cetak struk.

![Halaman Barang Keluar Wijaya Inventory](docs/screenshots/barang-keluar.png)

### 7. Laporan Operasional & Ekspor (`/laporan`)

Menampilkan rekapitulasi laporan terpadu dengan filter tanggal/lokasi serta tombol ekspor ke format **PDF**, **Excel (`.xlsx`)**, dan **Word (`.docx`)**.

![Halaman Laporan Wijaya Inventory](docs/screenshots/laporan.png)

---

<a id="struktur-direktori"></a>
## 📂 Struktur Direktori Utama

- `app/Http/Controllers/` — Controller operasional (Voucher, Cabang, Distribusi, `PembelianController` untuk Barang Masuk, `PenjualanController` untuk Barang Keluar, Peramalan, Laporan).
- `app/Services/ForecastingService.php` — Algoritma inti kalkulasi SES, Grid Search Auto-Tuning $\alpha$, evaluasi MAPE, Safety Stock, dan ROP.
- `app/Models/` — Model Eloquent dan relasi data persediaan.
- `resources/views/peramalans/` — Tampilan antarmuka analitik peramalan, parameter input, dan visualisasi Chart.js.
- `routes/web.php` — Definisi rute aplikasi terintegrasi middleware autentikasi dan pembatasan peran (`role:Owner`).
- `docker/` & `docker-compose.yml` — Konfigurasi orkestrasi container FrankenPHP dan MySQL 8.0.

---

<a id="panduan-crud"></a>
## 🧩 Panduan Menambah Menu & Fitur Baru (Lengkap CRUD)

Karena sistem menggunakan pembatasan hak akses langsung (`if / else` melalui `hasRole()`) dan menu sidebar di [`SidebarComposer.php`](app/Http/View/Composers/SidebarComposer.php), penambahan menu dan fitur **CRUD lengkap** (*Create, Read, Update, Delete*) mengikuti **5 langkah berikut** (contoh fitur **Promo**):

### 1. Buat Migration & Model (`Promo`)
Buat migration `php artisan make:migration create_promos_table`:

```php
// database/migrations/xxxx_xx_xx_create_promos_table.php
Schema::create('promos', function (Blueprint $table) {
    $table->id();
    $table->string('nama_promo');
    $table->unsignedInteger('diskon_persen')->default(0);
    $table->text('keterangan')->nullable();
    $table->timestamps();
});
```

Lalu buat Model `app/Models/Promo.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = [
        'nama_promo',
        'diskon_persen',
        'keterangan',
    ];
}
```

Jalankan migrasi:
```bash
php artisan migrate
```

### 2. Daftarkan Route CRUD di `routes/web.php`
Tambahkan seluruh route CRUD di dalam grup `Route::middleware('auth')->group(...)` (atau di dalam `Route::middleware('role:Owner')->group(...)` jika khusus Owner):

```php
use App\Http\Controllers\PromoController;

Route::middleware('auth')->group(function () {
    // CRUD Promo
    Route::get('/promo', [PromoController::class, 'index'])->name('promo.index');
    Route::get('/promo/tambah', [PromoController::class, 'create'])->name('promo.create');
    Route::post('/promo', [PromoController::class, 'store'])->name('promo.store');
    Route::get('/promo/{id}/edit', [PromoController::class, 'edit'])->name('promo.edit');
    Route::put('/promo/{id}', [PromoController::class, 'update'])->name('promo.update');
    Route::delete('/promo/{id}', [PromoController::class, 'destroy'])->name('promo.destroy');
});
```

### 3. Buat Controller CRUD & Proteksi `if / else`
Buat file `app/Http/Controllers/PromoController.php` lengkap dengan validasi, `ActivityLogger::log(...)`, dan pengecekan `hasRole(...)`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    // READ: Daftar data promo
    public function index()
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data promo.');
        }

        $promos = Promo::latest()->paginate(15);

        return view('promos.index', compact('promos'));
    }

    // CREATE: Form tambah promo
    public function create()
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah promo.');
        }

        return view('promos.create');
    }

    // CREATE: Simpan promo baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyimpan promo.');
        }

        $validated = $request->validate([
            'nama_promo' => 'required|string|max:255',
            'diskon_persen' => 'required|integer|min:0|max:100',
            'keterangan' => 'nullable|string',
        ]);

        $promo = Promo::create($validated);

        ActivityLogger::log(
            modul: 'Promo',
            aksi: 'CREATE',
            deskripsi: "Menambahkan promo: {$promo->nama_promo}",
            perubahan: $validated
        );

        return redirect()->route('promo.index')
            ->with('success', "Promo {$promo->nama_promo} berhasil ditambahkan.");
    }

    // UPDATE: Form edit promo
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah promo.');
        }

        $promo = Promo::findOrFail($id);

        return view('promos.edit', compact('promo'));
    }

    // UPDATE: Simpan perubahan promo
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui promo.');
        }

        $promo = Promo::findOrFail($id);

        $validated = $request->validate([
            'nama_promo' => 'required|string|max:255',
            'diskon_persen' => 'required|integer|min:0|max:100',
            'keterangan' => 'nullable|string',
        ]);

        $promo->update($validated);

        ActivityLogger::log(
            modul: 'Promo',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui promo: {$promo->nama_promo}",
            perubahan: $validated
        );

        return redirect()->route('promo.index')
            ->with('success', "Promo {$promo->nama_promo} berhasil diperbarui.");
    }

    // DELETE: Hapus promo
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus promo.');
        }

        $promo = Promo::findOrFail($id);
        $nama = $promo->nama_promo;
        $promo->delete();

        ActivityLogger::log(
            modul: 'Promo',
            aksi: 'DELETE',
            deskripsi: "Menghapus promo: {$nama}"
        );

        return redirect()->route('promo.index')
            ->with('success', "Promo {$nama} berhasil dihapus.");
    }
}
```

### 4. Tambahkan Menu ke Sidebar (`app/Http/View/Composers/SidebarComposer.php`)
Buka method `getMenusForRole(?string $role)` di [`SidebarComposer.php`](app/Http/View/Composers/SidebarComposer.php), lalu sisipkan menu baru menggunakan `$this->makeMenu(...)` dan kondisi `if`:

```php
// Contoh 1: Menu tunggal (tampil untuk semua role)
$items[] = $this->makeMenu('Promo', 'promo.index', 'bi-megaphone');

// Contoh 2: Menu hanya tampil untuk Admin Pusat & Owner
if ($role === 'Admin Pusat' || $role === 'Owner') {
    $items[] = $this->makeMenu('Promo', 'promo.index', 'bi-megaphone');
}

// Contoh 3: Menu dengan sub-menu (dropdown/section)
if ($role === 'Admin Pusat' || $role === 'Owner') {
    $items[] = $this->makeMenu('Promosi', null, 'bi-megaphone', [
        $this->makeMenu('Daftar Promo', 'promo.index', 'bi-list-ul'),
        $this->makeMenu('Tambah Promo', 'promo.create', 'bi-plus-circle'),
    ]);
}
```
> [!TIP]
> Gunakan nama class ikon dari [Bootstrap Icons](https://icons.getbootstrap.com/) (misal `bi-megaphone`, `bi-tag`, `bi-box-seam`), dan pastikan `route_name` sama persis dengan `->name('...')` di `routes/web.php`.

### 5. Buat View Blade CRUD (`resources/views/promos/`)
Buat 3 file view di folder `resources/views/promos/`:

**a. `index.blade.php` (Daftar Data + Tombol Tambah, Edit, Hapus):**
```blade
@extends('layouts.app')

@section('title', 'Data Promo | Wijaya Inventory')
@section('topbar_title', 'Data Promo')

@section('content')
    <x-page-header title="Data Promo" subtitle="Kelola daftar promo voucher." icon="bi-megaphone" category="Operasional">
        @if(auth()->user()?->hasRole('Admin Pusat'))
            <a href="{{ route('promo.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Tambah Promo Baru</span>
            </a>
        @endif
    </x-page-header>

    <x-card title="Daftar Promo" icon="bi-table">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Promo</th>
                    <th>Diskon</th>
                    @if(auth()->user()?->hasRole('Admin Pusat'))
                        <th class="text-center">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($promos as $promo)
                    <tr>
                        <td>{{ $promo->nama_promo }}</td>
                        <td>{{ $promo->diskon_persen }}%</td>
                        @if(auth()->user()?->hasRole('Admin Pusat'))
                            <td class="text-center">
                                <a href="{{ route('promo.edit', $promo->id) }}" class="btn-action-edit" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form method="POST" action="{{ route('promo.destroy', $promo->id) }}" class="d-inline" id="deletePromoForm-{{ $promo->id }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn-action-delete" onclick="confirmDelete('deletePromoForm-{{ $promo->id }}', '{{ $promo->nama_promo }}')" title="Hapus">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">Belum ada data promo.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
@endsection
```

**b. `create.blade.php` (Form Tambah) & `edit.blade.php` (Form Edit):**
```blade
{{-- resources/views/promos/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Tambah Promo | Wijaya Inventory')
@section('topbar_title', 'Tambah Promo')

@section('content')
    <x-card title="Form Tambah Promo" icon="bi-plus-circle">
        <form method="POST" action="{{ route('promo.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Nama Promo</label>
                <input type="text" name="nama_promo" class="form-control" value="{{ old('nama_promo') }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Diskon (%)</label>
                <input type="number" name="diskon_persen" class="form-control" value="{{ old('diskon_persen', 0) }}" min="0" max="100" required>
            </div>
            <button type="submit" class="btn-primary-gradient">Simpan</button>
            <a href="{{ route('promo.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </form>
    </x-card>
@endsection
```

Untuk `edit.blade.php`, gunakan struktur form yang sama dengan mengganti `action="{{ route('promo.update', $promo->id) }}"`, menambahkan `@method('PUT')`, dan mengisi nilai awal dengan `old('nama_promo', $promo->nama_promo)`.

---

<a id="import-peramalan"></a>
## 📥 Import Data Peramalan via Artisan (Excel / CSV)

Selain menggunakan data bawaan dari `MasterDataSeeder`, aplikasi menyediakan *custom Artisan command* **`php artisan peramalan:import`** (`app/Console/Commands/ImportPeramalanCommand.php`) untuk mengimpor dataset histori penjualan baru langsung dari file **Excel (`.xlsx` / `.xls`)** atau **CSV (`.csv`)** tanpa perlu mengubah kode seeder.

### 1. Konsep & Cara Kerja

1. **Sumber Data Peramalan:** `ForecastingService` menghitung peramalan **Single Exponential Smoothing (SES)**, **MAPE**, dan **Saran Order Restock** langsung dari histori transaksi mingguan pada tabel `penjualans` dan `penjualan_details` (dikelompokkan per minggu melalui `DATE_FORMAT(tanggal_penjualan, '%Y-%u')`).
2. **Pembacaan Spreadsheet Otomatis:** Command memanfaatkan library `phpoffice/phpspreadsheet` yang sudah terpasang sehingga dapat membaca `.xlsx`, `.xls`, maupun `.csv`, termasuk mengonversi format tanggal asli Excel secara otomatis.
3. **Aman Terhadap Stok Fisik:** Data yang di-import dianggap sebagai **histori penjualan masa lalu** untuk bahan perhitungan statistik, sehingga **tidak mengurangi stok fisik saat ini** (`stok_pusat` maupun `stok_cabang`).
4. **Idempoten (Anti-Duplikat) & Opsi `--replace`:**
   - **Tanpa `--replace` (Default):** Setiap baris disimpan dengan kode transaksi deterministik (`IMP-V{voucher_id}-{YYYYMMDD}-{lokasi}`) menggunakan `updateOrCreate`. Jika file yang sama di-import ulang, data akan diperbarui tanpa membuat duplikat. Data transaksi lama lainnya tetap dipertahankan.
   - **Dengan `--replace`:** Sebelum mengimpor data baru, sistem menghapus histori penjualan lama (`PenjualanDetail` dan header `Penjualan` terkait) **khusus untuk voucher yang ada di file import**. Mode ini disarankan saat mengganti total dataset uji lama (misalnya dataset 52 minggu bawaan seeder) dengan dataset baru.

---

### 2. Format File yang Didukung

Command otomatis mendeteksi header pada baris pertama dan mendukung **2 format**:

#### A. Format Periode (Single Voucher)
Cocok untuk tabel deret waktu mingguan sederhana seperti `Peramalan dan akurasi mape.xlsx`:

| Periode | Data aktual(xt) |
| :---: | :---: |
| 1 | 196 |
| 2 | 241 |
| 3 | 204 |

- Baris dengan nilai `Periode` bukan angka (misalnya `RATA-RATA MAPE`) atau kolom aktual kosong (misalnya baris prediksi `Periode 53`) akan **otomatis dilewati**.
- Tanggal transaksi dihitung mundur per minggu dari minggu berjalan.

#### B. Format Lengkap (Multi Voucher & Multi Lokasi)
Cocok untuk data transaksi yang sudah memiliki tanggal, nama voucher, dan cabang spesifik:

| tanggal | voucher | lokasi | jumlah |
| :--- | :--- | :--- | :---: |
| 2026-12-01 | Telkomsel Data Max 10 GB | Pusat | 120 |
| 2026-12-08 | Telkomsel Data Max 10 GB | Surabaya Pusat | 145 |

- **`tanggal`**: Mendukung format tanggal Excel maupun teks (`YYYY-MM-DD`).
- **`voucher`**: Dapat diisi **Nama Voucher** (tidak peka huruf besar/kecil) atau **ID Voucher**.
- **`lokasi`** (atau `cabang`): Isi `Pusat` (atau kosongkan) untuk gudang pusat, atau isi **Nama Cabang** / **ID Cabang**.

---

### 3. Cara Penggunaan

#### a. Membuat File Template Excel
Generate file contoh `.xlsx` (berisi 2 sheet: `Format_Periode` dan `Format_Lengkap`) ke `storage/app/template-peramalan.xlsx`:
```bash
php artisan peramalan:import --template
```

#### b. Import Format Periode
```bash
# Menggunakan nama voucher dan mengganti histori lama voucher tersebut
php artisan peramalan:import "E:\Peramalan dan akurasi mape.xlsx" --voucher="Telkomsel Data Max 10 GB" --replace

# Menggunakan ID voucher dan menentukan lokasi cabang tertentu
php artisan peramalan:import "E:\data-baru.xlsx" --voucher=1 --cabang="Surabaya Pusat" --replace
```
> **Catatan:** Jika `--voucher` tidak diisi pada Format Periode, sistem otomatis menggunakan voucher pertama di database; jika `--cabang` tidak diisi, default diarahkan ke `Pusat`.

#### c. Import Format Lengkap (Excel / CSV)
```bash
# Tambah / perbarui data tanpa menghapus transaksi lama
php artisan peramalan:import storage/app/data-penjualan.xlsx

# Ganti seluruh histori penjualan voucher yang tercantum di file
php artisan peramalan:import storage/app/data-penjualan.csv --replace
```

Setelah proses import selesai dengan pesan sukses, buka menu **Peramalan Stok** di browser untuk langsung melihat hasil pembaruan perhitungan SES, MAPE, dan grafik deret waktu.

---

<a id="lisensi"></a>
## 📄 Lisensi

Aplikasi ini dikembangkan untuk kebutuhan operasional internal Wijaya Inventory dan dilisensikan di bawah lisensi [MIT](LICENSE).
