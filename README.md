# EcoFab ERP - Platform Manufaktur Sirkular Berkelanjutan (SDG 12)

EcoFab adalah sistem Enterprise Resource Planning (ERP) pabrik berbasis web terintegrasi yang mengelola alur bisnis konvensional (SDM, pengadaan, gudang, produksi, dan penjualan), sekaligus menghadirkan tiga inovasi inti:
1. **Green BoM**: Kalkulasi jejak karbon (*embodied carbon* dalam kg CO₂e) dan biaya produksi (Rp) per unit secara transparan.
2. **Bursa Limbah Sirkular**: Katalog bursa limbah terbuka agar sisa potongan kayu FSC, rotan, dan serbuk daur ulang dapat dimanfaatkan pengrajin lokal tanpa dibuang ke TPA.
3. **Eco-Passport**: Paspor digital produk dengan verifikasi QR Code pada kemasan untuk transparansi asal bahan baku dan kepatuhan standar lingkungan tanpa mengekspos rahasia biaya internal.

Proyek ini mendukung pencapaian **SDG 12: Konsumsi dan Produksi yang Bertanggung Jawab** (Target 12.2, 12.5, 12.6, dan 12.8).

---

## 🛠️ Stack Teknologi

- **Backend**: PHP 8.2+, Laravel 12.x (MVC Monolit Modular + Service Layer, PSR-12)
- **Basis Data**: MySQL 8.x / MariaDB 10.x
- **Frontend**: Blade Template, Tailwind CSS v4, Chart.js, Vite
- **Paket Khusus**:
  - `spatie/laravel-permission`: Manajemen Peran & Hak Akses (RBAC)
  - `simplesoftwareio/simple-qrcode`: Pembuatan QR Code Paspor Digital
  - `barryvdh/laravel-dompdf`: Ekspor Faktur Penjualan & Surat Jalan PDF
- **Pengujian & Kualitas Kode**: PHPUnit, Laravel Pint (PSR-12 Preset)

---

##  Panduan Setup Proyek (Dari Nol)

### 1. Prasyarat Sistem
- PHP >= 8.2 (ekstensi: `pdo_mysql`, `openssl`, `mbstring`, `gd`, `bcmath`)
- Composer >= 2.x
- Node.js >= 18.x & npm
- Layanan MySQL 8 berjalan di `localhost:3306`

### 2. Kloning & Pemasangan Dependensi
```bash
# Salin konfigurasi environment
cp .env.example .env

# Pasang dependensi PHP dan Node
composer install
npm install
```

### 3. Konfigurasi Basis Data & Kunci Aplikasi
Pastikan basis data `ecofab` telah dibuat di MySQL:
```sql
CREATE DATABASE IF NOT EXISTS ecofab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Jalankan perintah generate key, migrasi, seeding lengkap, dan build aset frontend:
```bash
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
```

### 4. Menjalankan Server Pengembangan
Jalankan server aplikasi:
```bash
php artisan serve
```
Akses sistem di peramban: `http://127.0.0.1:8000` (atau `http://localhost:8000`).

---

## ✅ Cakupan Modul & Fitur Selesai (`FR-01` s.d. `FR-28`)

- **Fondasi & Dashboard:** Autentikasi, 6 peran RBAC Spatie & kelola pengguna (`FR-01`), Dashboard ringkasan emisi, stok kritis, WO aktif, & tren limbah (`FR-02`), serta trait pencarian/filter & paginasi bersama (`FR-28`).
- **HR & Organisasi:** CRUD Departemen (`FR-03`), Karyawan (`FR-04`), dan Absensi beserta rekap bulanan (`FR-05`).
- **Pengadaan & Gudang:** CRUD Supplier (`FR-06`), Purchase Order master-detail + approval (`FR-07`), Penerimaan Barang / GRN (`FR-08`), Gudang (`FR-09`), Material Sirkular (`FR-10`), serta Mutasi Stok & log audit anti-minus (`FR-11`).
- **Manufaktur Sirkular:** Faktor Emisi (`FR-12`), Mesin (`FR-13`), Produk Jadi (`FR-14`), Green BoM master-detail (`FR-15`) dengan `CarbonCalculatorService` (`FR-16`), Work Order (`FR-17`), dan penyelesaian WO otomatis (`FR-18`).
- **Penjualan & Komersial:** CRUD Customer (`FR-19`), Sales Order master-detail (`FR-20`), serta Pengiriman & cetak Invoice PDF (`FR-21`).
- **Bursa Limbah & Eco-Passport:** Limbah Produksi (`FR-22`), Listing Bursa Internal (`FR-23`), Katalog Publik tanpa login (`FR-24`), Order Limbah & approval (`FR-25`), manajemen Eco-Passport + QR Code (`FR-26`), dan halaman pindai publik mobile-first tanpa kebocoran biaya internal (`FR-27`).

---

## 🎯 Panduan Singkat Demo End-to-End (UAT)

1. **Login & RBAC (`FR-01`, `FR-02`):** Masuk sebagai `admin@ecofab.local` (`password123`), lihat ringkasan emisi & stok kritis di `/dashboard`, dan uji tombol **Simulasi Peran**.
2. **Pengadaan → Gudang (`FR-07`, `FR-08`, `FR-11`):** Buat & setujui PO di `/pembelian/po`, lalu terima barang di `/gudang/grn` untuk melihat saldo stok gudang bertambah otomatis.
3. **Green BoM → Work Order (`FR-12`–`FR-18`, `FR-22`):** Data contoh Faktor Emisi, Mesin, Produk, dan Green BoM tersedia setelah `php artisan migrate --seed` (rincian di `docs/verification/fr-12-16.md`). Lihat perhitungan emisi pada `/produksi/bom`, jalankan Work Order di `/produksi/wo` (*Mulai* → *Selesai*) hingga emisi aktual dan catatan limbah tercatat otomatis.
4. **Bursa Limbah Publik (`FR-23`–`FR-25`):** Publikasikan limbah di `/bursa/listing`, buka `/bursa/katalog` tanpa login untuk mencari & memesan limbah, lalu setujui pesanan di `/bursa/order` agar stok listing otomatis berkurang.
5. **Penjualan & Eco-Passport (`FR-20`, `FR-21`, `FR-26`, `FR-27`):** Buat Sales Order & Pengiriman (+ cetak Invoice PDF) di `/penjualan`, lalu terbitkan Eco-Passport di `/passport` dan pindai halaman publiknya di `/passport/{kode}`.

---

##  Akun Uji Coba Pengguna (Local/Demo)

Semua akun dummy awal menggunakan kata sandi: **`password123`**

| Peran (Role) | Kelompok Peran | Email | Hak Akses Utama |
|---|---|---|---|
| **Admin Sistem** | Admin Pabrik | `admin@ecofab.local` | Akses penuh seluruh modul, kelola user & role, setujui PO & order limbah |
| **Staf HR** | Operasional | `hr@ecofab.local` | CRUD Departemen, Karyawan, dan Absensi |
| **Staf Pembelian** | Operasional | `pembelian@ecofab.local` | CRUD Supplier, ajukan Purchase Order (PO) |
| **Staf Gudang** | Operasional | `gudang@ecofab.local` | CRUD Gudang, Material Sirkular, Mutasi Stok, GRN Penerimaan |
| **Staf Produksi** | Operasional | `produksi@ecofab.local` | Mesin, Produk, Green BoM, Work Order, Limbah Produksi, Eco-Passport |
| **Staf Penjualan** | Komersial | `penjualan@ecofab.local` | Customer, Sales Order (SO), Pengiriman, Listing Bursa Limbah |

> **Catatan Pengujian:** Di environment `local`, tersedia kontrol **"SIMULASI PERAN"** di header halaman `/dashboard` untuk berpindah peran secara cepat tanpa perlu logout.

---

##  Struktur Modular Aplikasi

Agar 7 anggota tim dapat bekerja paralel tanpa bentrok (*merge conflicts*):

```
app/
├── Helpers/helpers.php           # Helper format angka Indonesia (12.480, 4,2, Rupiah, CO2e)
├── Http/Controllers/
│   ├── Admin/                    # Manajemen Pengguna & Peran (UserController)
│   ├── Auth/                     # Login & Logout (AuthenticatedSessionController)
│   ├── Hr/                       # Controller modul HR (Departemen, Karyawan, Absensi)
│   ├── Pembelian/                # Controller modul Pengadaan (Supplier, PO)
│   ├── Gudang/                   # Controller modul Gudang (Gudang, Material, Mutasi, GRN)
│   ├── Produksi/                 # Controller modul Manufaktur (Mesin, Produk, BoM, WO, Limbah)
│   ├── Penjualan/                # Controller modul Penjualan (Customer, SO, Surat Jalan)
│   ├── Green/                    # Controller Faktor Emisi (EmissionFactorController)
│   ├── Bursa/                    # Controller Listing & Order Bursa Limbah
│   ├── Passport/                 # Controller Eco-Passport internal
│   └── Public/                   # Controller Katalog Publik & QR Scan publik
├── Models/
│   └── User.php                  # Model Pengguna dengan trait Spatie HasRoles & helper peran
├── Services/                     # Service Layer bersama
│   ├── CarbonCalculatorService.php # Satu-satunya rumus kalkulasi emisi & biaya
│   ├── GreenBomService.php       # Simpan, versi, kunci, & hitung ulang Green BoM
│   ├── StockService.php          # Logika pergerakan stok gudang & anti stok minus
│   ├── WasteMarketService.php    # Siklus limbah produksi & pesanan bursa
│   ├── EcoPassportService.php    # Pembuatan kode unik, QR Code, dan data rantai pasok
│   └── InvoiceService.php        # Cetak invoice PDF & surat jalan
└── Traits/
    ├── Searchable.php            # Trait pencarian & filter multi-kolom Eloquent (FR-28)
    └── Auditable.php             # Trait pencatat created_by & updated_by otomatis (NFR-12)

config/
└── menu.php                      # Single source of truth navigasi sidebar per modul

routes/
├── web.php                       # Router utama (memuat otomatis routes/modules/*.php)
├── public.php                    # Rute publik bursa katalog & scan passport tanpa auth
└── modules/                      # File rute modular per tanggung jawab anggota tim:
    ├── hr.php (Prefix /hr)
    ├── pembelian.php (Prefix /pembelian)
    ├── gudang.php (Prefix /gudang)
    ├── produksi.php (Prefix /produksi)
    ├── penjualan.php (Prefix /penjualan)
    ├── green.php (Prefix /green)
    ├── bursa.php (Prefix /bursa)
    └── passport.php (Prefix /passport)

resources/views/
├── components/                   # Komponen Blade bersama (<x-card>, <x-stat-card>, <x-badge>, dll)
├── layouts/                      # Layout utama (app.blade.php dan public.blade.php)
├── auth/                         # Halaman login
├── admin/                        # Tampilan manajemen user & role
└── {modul}/                      # View khusus per modul
```

---

##  Panduan Menambah Fitur Baru bagi Anggota Tim

1. **Buat Controller:** Buat controller di folder modul Anda, misalnya `app/Http/Controllers/Gudang/MaterialController.php`.
2. **Definisikan Rute:** Tambahkan rute di file modul Anda pada `routes/modules/{modul}.php` (misal `routes/modules/gudang.php`). Anda **tidak perlu** mengedit `routes/web.php`.
3. **Pencarian & Filter (FR-28):** Gunakan trait `Searchable` pada Model Anda:
   ```php
   use App\Traits\Searchable;
   class Material extends Model {
       use Searchable;
   }
   
   // Di Controller:
   $materials = Material::search($request->cari, ['code', 'name', 'category'])
       ->filter($request->only(['category']))
       ->latest()
       ->paginate(15)
       ->withQueryString();
   ```
4. **Helper Angka Indonesia:** Gunakan helper global di view atau controller:
   - `format_angka(12480)` &rarr; `12.480`
   - `format_angka(4.2, 1)` &rarr; `4,2`
   - `format_kuantitas(4.000, 3)` &rarr; `4` (tanpa nol desimal berlebih, untuk jumlah/jam/daya)
   - `format_rupiah(4250000)` &rarr; `Rp 4.250.000`
   - `format_emisi(12480)` &rarr; `12.480,0 kg CO₂e`
   - `format_tanggal($record->created_at)` &rarr; `01 Nov 2026`
5. **Navigasi Sidebar:** Tambahkan entri baru di `config/menu.php` dengan menentukan rute dan `permission` yang sesuai.

---

##  Pengujian & Standar Kode

```bash
# Menjalankan seluruh pengujian (Feature & Unit)
php artisan test

# Memeriksa kepatuhan standar kode PSR-12
composer lint

# Memperbaiki formatting kode otomatis via Pint
composer run lint:fix

# Membangun bundle aset produksi
npm run build
```

### Pengujian Browser (Laravel Dusk)

Test browser untuk Faktor Emisi, Mesin, Produk, Green BoM, dan Kalkulasi Karbon (FR-12 s.d. FR-16) ada di `tests/Browser`. Google Chrome harus terpasang.

```bash
# Sekali saja, dan setiap kali Chrome naik versi
php artisan dusk:chrome-driver --detect

# Aset harus sudah dibangun
npm run build

# Menjalankan semua test browser
php artisan dusk

# Satu modul saja, dengan jendela Chrome terlihat
php artisan dusk tests/Browser/GreenBomTest.php --browse
```

Dusk menyalakan server sendiri di port 8089 dengan database SQLite sementara, jadi `.env` dan database lokal tidak tersentuh. Screenshot kegagalan tersimpan di `tests/Browser/screenshots`.
