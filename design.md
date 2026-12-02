# DESIGN SYSTEM: Toko Sedjati Elektronik POS & Inventory Web Desktop System

Dokumentasi sistem desain antarmuka komprehensif khusus lingkungan **Web Desktop (PC / Laptop Terminal Kasir & Admin Pemilik)** untuk Point of Sale (POS), Manajemen Inventaris, Pembukuan Kartu Stok Dagang Distribusi, Rekonsiliasi Kas, dan Dashboard Pemantauan Toko.

---

## 1. BRAND IDENTITY & KARAKTER DESAIN

* **Nama Produk/Brand**: Toko Sedjati Elektronik
* **Target Lingkungan**: Web Desktop (Resolusi standar 1280px, 1440px, hingga 1920px Full HD).
* **Karakter Visual**: Profesional, utiliter, rapi, presisi akuntansi/ERP, dan kontras tinggi (high legibility) agar nyaman digunakan di monitor kasir maupun laptop pemilik.
* **Prinsip Utama**:
  1. *Fungsi Nyata & Tanpa Komponen Artifisial*: Setiap elemen UI memiliki fungsi operasional langsung (bebas istilah AI abstrak atau dekorasi yang membingungkan kasir/owner).
  2. *Presisi Angka Akuntansi*: Wajib menggunakan angka tabular monospace rata kanan untuk rekonsiliasi kas rupiah, mutasi stok, dan nomor faktur.
  3. *Status Operasional Waktu Nyata*: Header bilah atas terintegrasi dengan penanda jam operasional toko (`OPEN` / `CLOSED`) dan shift kasir aktif.

---

## 2. COLOR PALETTE & DESIGN TOKENS

### Primary & Dark Accent (Sidebar & Header Master)
* **Primary (Deep Slate / Dark Charcoal)**: `#0F172A` (Slate 900)
  * Digunakan untuk bilah navigasi sidebar kiri, kop tabel laporan resmi, dan teks heading utama.
* **Primary Container / Dark Surface**: `#1E293B` (Slate 800)
  * Latar aktif sidebar menu dan kontainer gelap status toko.
* **Secondary / Active Action (Amber Gold)**: `#F59E0B` (Amber 500) / `#D97706` (Amber 600)
  * Digunakan untuk tombol aksi prioritas (Cetak Laporan, Order Kulakan, Terapkan Filter).
* **Secondary Container**: `#FEF3C7` (Amber 100) / Teks `#92400E`

### Status & Feedback Tokens
* **Status OPEN / Lunas / Kas Cocok (Emerald Green)**:
  * Badge/Dot: `#10B981` (Emerald 500) dengan efek *pulsing dot*.
  * Background: `#ECFDF5` (Emerald 50)
  * Border / Teks: `#047857` (Emerald 700)
* **Status CLOSED / Stok Kritis / Alert (Ruby Red)**:
  * Background: `#FEF2F2` (Red 50)
  * Border: `#FCA5A5` (Red 300)
  * Teks / Badge: `#DC2626` (Red 600) / `#991B1B` (Red 800)
* **Info & Rekonsiliasi Kas (Sky Blue)**:
  * Background: `#F0F9FF` (Sky 50)
  * Border / Teks: `#0369A1` (Sky 700)

### Surfaces, Backgrounds & Neutral
* **Body Background**: `#F8FAFC` (Slate 50)
* **Card Container / Table Surface**: `#FFFFFF` (Pure White)
* **Border & Dividers**: `#E2E8F0` (Slate 200) / `#CBD5E1` (Slate 300)
* **Text Primary**: `#0F172A`
* **Text Secondary / Muted**: `#64748B` (Slate 500)
* **Text on Dark Sidebar**: `#F8FAFC` / `#94A3B8`

---

## 3. TYPOGRAPHY & FONT SPECIFICATION

* **Font UI Utama**: `Plus Jakarta Sans`, sans-serif (untuk navigasi, tombol aksi, judul modul, dan form input).
* **Font Tabular & Akuntansi**: `JetBrains Mono` / `font-mono` (wajib untuk seluruh nominal uang `Rp`, nomor nota `#POS-9948`, surat jalan `SJ`, faktur `PJ`, kode SKU, dan unit kuantitas stok).

### Skala Tipografi Desktop:
* **Page Title (Header Modul)**: `24px - 28px` (`font-bold`, Slate 900)
* **Section / Card Headline**: `18px - 20px` (`font-bold`)
* **Subheading / Stat Label**: `14px - 16px` (`font-semibold`)
* **Body Text**: `13px - 14px` (`font-normal`, Slate 600)
* **Table Header**: `11px - 12px` (`font-semibold`, uppercase, `tracking-wider`, Slate 700)
* **Tabular Numbers**: `13px - 16px` (`font-mono`, tabular-nums, right-aligned untuk kolom angka nominal).

---

## 4. STRUKTUR LAYOUT DESKTOP (SHELL & GRID)

* **Layout Structure**: 2-Column Desktop Shell (Fixed Sidebar + Scrollable Main Content).
* **Sidebar Navigasi Kiri**:
  * Lebar tetap: `256px` (`w-64`), tinggi `100vh` (`fixed left-0 top-0`).
  * Latar belakang: `#0F172A`.
  * Header Sidebar: Logo petir kuning Toko Sedjati Elektronik + Nama Toko & Terminal.
  * **6 Menu Utama Desktop**:
    1. **Pantau Toko** (`dashboard` icon) — KPI omset harian, grafik 7 hari/kustom, status shift kasir.
    2. **Stok & Kulakan** (`inventory_2` icon) — Katalog barang, peringatan batas minimum, restock supplier.
    3. **Laporan Keuangan** (`account_balance_wallet` icon) — Arus kas masuk/keluar, buku kas harian.
    4. **Riwayat Transaksi Kasir** (`receipt_long` icon) — Arsip nota penjualan real-time & rincian struk kasir.
    5. **Pusat Cetak Laporan** (`print` icon) — Modul cetak terpadu Kartu Stok, Mutasi Dagang, & Rekap Kas.
    6. **Pengaturan Toko** (`settings` icon) — Jam operasional (08:00 - 21:00 WIB), data master toko.
  * Footer Sidebar: Tombol **Keluar Shift** (`logout` icon) dengan status kasir bertugas.
* **Area Konten Utama (Main Workspace)**:
  * Margin kiri: `ml-64` (`pl-64`), lebar penuh responsif.
  * Padding konten: `p-6` hingga `p-8` (`px-8 py-6`).
  * Grid Ringkasan KPI: 4 Kolom (`grid grid-cols-4 gap-6`).

---

## 5. SPESIFIKASI KOMPONEN KHUSUS (DESKTOP COMPONENTS)

### A. Operational Status Header (Header Bilah Atas)
Bilah header horizontal desktop yang menyatu dengan status operasional real-time:
* **Mode Buka**: Badge pil `● OPEN (08:00 - 21:00 WIB)` dengan titik hijau pulsing.
* **Mode Tutup**: Badge pil `● CLOSED (Toko Tutup - Buka 08:00 WIB Besok)` saat di luar jam kerja malam hari (e.g. 21:45 WIB).
* **Aksi Cepat Header**: Tombol sekunder cetak laporan cepat, indikator kas fisik cocok (`Kas Selesai Diverifikasi`), dan profil user (`Bambang Sedjati - Pemilik`).

### B. Standard Format "Kartu Stok & Mutasi Dagang Distribusi"
Format resmi pembukuan stok dagang retail & grosir (desktop full-width):
* **Header Dokumen**: Tanggal cetak sistem, nama entitas dagang, judul dokumen (*Kartu Stok - Umum*), dan rentang periode transaksi.
* **Kolom Tabel Monospace Terstruktur**:
  1. `Tanggal` (`DD/MM/YYYY`)
  2. `Nomor Referensi` (`O/B`, `PJ 00000001`, `SJ 00000005`)
  3. `Unit` (`Pcs`, `Roll`, `Set`)
  4. `Masuk` (Kuantitas, Harga Pokok, Nilai Total)
  5. `Keluar` (Kuantitas, Harga Pokok, Nilai Total)
  6. `Saldo Akhir` (Sisa Unit, Harga Pokok, Nilai Total Persediaan)
* **Baris Total & Pengesahan**: Total kuantitas dan nilai rupiah per grup barang, diakhiri kolom legalitas tanda tangan resmi (*Petugas Gudang* dan *Pemilik Toko*).

### C. Kartu Stok Kritis (Urgent Reorder Card)
* **Wadah**: Card putih dengan aksen border merah lembut (`border-red-200`) dan badge jumlah barang kritis (`4 Barang`).
* **Informasi Baris**: Nama barang & SKU, nomor rak gudang, sisa stok (badge merah tebal), batas minimum, saran jumlah kulakan, dan tombol aksi langsung `+ Order Supplier`.

### D. Filter Tanggal & Kategori Terpadu
* Baris kontrol desktop dengan tombol cepat (*Hari Ini*, *7 Hari*, *Bulan Ini*, *Kustom*).
* Input rentang tanggal ganda (`Dari Tanggal` s/d `Sampai Tanggal`) dengan tombol aksi `Terapkan Filter` berwarna amber gold.

---

## 6. CATATAN IMPLEMENTASI & STATUS

| Fitur | Status | Catatan |
|---|---|---|
| Redesign visual (warna, font, layout) | ✅ Siap | Sesuai design doc |
| Filter tanggal terpadu | ✅ Siap | Hari Ini / 7 Hari / Bulan Ini / Kustom |
| Typography monospace angka | ✅ Siap | JetBrains Mono untuk semua nominal |
| Sidebar fixed 256px | ✅ Siap | Desktop shell |
| KPI 4 kolom dashboard | ✅ Siap | Grid 4 kolom |
| Status OPEN/CLOSED otomatis | ✅ Siap | Hardcode 08:00–21:00, bisa diubah |
| Nomor nota otomatis (#POS-xxx) | ✅ Diimplementasi | POS-00001 (penjualan), STK-00001 (restok) |
| Rekonsiliasi kas fisik | ⏳ Skip (v2) | Dikonfirmasi skip oleh owner |
| Halaman cetak laporan terpadu | ✅ Diimplementasi | 5 halaman: ringkasan, vendor, stok, rekap bulanan, harian |
| Pemisahan file database | ✅ Diimplementasi | db.php terpisah, index.php pakai require_once |
| Jam operasional OPEN/CLOSED | ✅ Diimplementasi | Bisa diubah dari Pengaturan Toko |
