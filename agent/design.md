# Desain Produk eM-Kost — Wireframe dan UI (Bootstrap 5)

## 1. Sumber dan Prinsip
Dokumen desain ini merangkum wireframe dalam **Wireframe eM-Kost.pdf** dan spesifikasi SRS. Implementasi UI menggunakan **Bootstrap 5** (grid, cards, navbar, forms, tables, badges, alerts, buttons, modal/offcanvas bila diperlukan). Wireframe asal dominan sederhana/monokrom; implementasi dapat memakai styling Bootstrap dengan tetap menjaga struktur dan kemudahan akses.
- **Tampilkan seperlunya:** prioritaskan status penting dan tindakan utama; ringkasan/aktivitas tambahan serta filter lanjutan dibuka saat diperlukan. Pada halaman daftar, pencarian dan hasil tetap terlihat sementara KPI dan filter lanjutan dapat dibuka. Informasi transaksi dan aksi inti tetap dapat diakses.

## 2. Navigasi dan Peran
- **Publik/Calon penghuni:** Beranda, daftar kamar, detail kamar, fasilitas, lokasi, masuk, daftar, pengajuan booking.
- **Penghuni:** Dashboard, pembayaran, riwayat transaksi, keluhan, notifikasi.
- **Admin/Pemilik:** Dashboard, kamar, fasilitas, penghuni, pemesanan, pembayaran, keluhan, laporan keuangan.

## 3. Halaman dan Komponen
### 3.1 Beranda / katalog
- Navbar: brand Em-Kost, Beranda, Kamar, Fasilitas, Lokasi, Masuk, Daftar.
- Hero: judul, deskripsi, CTA Lihat Kamar dan Daftar; foto bangunan Em-Kost.
- Ringkasan kost: gedung/kamar, ketentuan sewa, alamat.
- Kartu tiga gedung Em-Kost dengan foto dan jumlah kamar.
- Katalog kamar dalam Bootstrap `row` + `col` + `card`: foto, nomor, status, ukuran, fasilitas, harga dan tombol detail.
- Daftar kamar menggunakan pagination 10 kamar per halaman, menampilkan rentang/jumlah kamar dan kontrol halaman sebelumnya/berikutnya serta nomor halaman.
- Fasilitas bersama ditampilkan sebagai daftar/card.
- Lokasi dan kontak pemilik.

### 3.2 Detail kamar
- Breadcrumb, tombol kembali.
- Layout dua kolom: foto kamar; panel ringkasan kamar, status, harga sewa, iuran air, total, ketentuan, tanggal tersedia.
- Tombol Ajukan Pemesanan dan Hubungi Pemilik.
- Deskripsi, fasilitas kamar dan lokasi.

### 3.3 Masuk
- Form terpusat: email dan password, tombol masuk.
- Informasi bahwa dashboard menyesuaikan peran.
- Link daftar dan kembali ke beranda.

### 3.4 Pendaftaran akun
- Form: nama lengkap, email, WhatsApp, alamat asal, password, konfirmasi password, upload KTP.
- Validasi field, helper text dan pesan error Bootstrap.

### 3.5 Pengajuan booking
- Layout dua kolom.
- Form data calon penghuni dan tanggal mulai sewa.
- Panel ringkasan kamar, biaya dan persetujuan pemilik.
- CTA Ajukan Pemesanan dan Batal; pengajuan berstatus menunggu persetujuan.
- Satu akun hanya dapat memiliki satu kamar aktif; daftar admin menonaktifkan persetujuan booking lain sampai masa tinggal berakhir, dan server memvalidasi aturan ini secara transaksional.
- Akun yang sama tidak dapat mengajukan kamar yang sama lagi selama ada booking berstatus pending atau disetujui, sekalipun periode berbeda. Pengajuan yang ditolak/dibatalkan tidak menghalangi percobaan ulang. Form menampilkan tautan ke pengajuan yang masih aktif.

### 3.6 Dashboard penghuni
- Navbar akun dan menu: Dashboard, Pembayaran, Riwayat transaksi, Keluhan, Notifikasi.
- Tampilkan peringatan hanya untuk kondisi penting, lalu ringkasan kamar dan tagihan aktif.
- Detail kamar (lantai, ukuran, tanggal mulai) dapat dibuka saat diperlukan.
- Periode dan jatuh tempo tagihan tersedia dalam detail yang dapat dibuka.
- Riwayat pembayaran, keluhan, dan notifikasi terbaru berada di bagian aktivitas yang dapat dibuka; navigasi lengkap tetap tersedia.

### 3.7 Keluhan penghuni
- Form keluhan: kamar (terisi otomatis), judul, deskripsi.
- Tabel keluhan: ID, tanggal, isi, status, penanganan terakhir.
- Status alur ketat: Diajukan → Diproses → Selesai; tidak boleh melompati tahap, kembali ke status sebelumnya, atau mengubah keluhan Selesai.
- Admin wajib mengisi catatan untuk setiap perubahan status. Saat mengubah Diajukan menjadi Diproses, admin mengisi estimasi penyelesaian 1–365 hari kalender; sistem menyimpan dan menampilkan tanggal target kepada admin dan penghuni.

### 3.8 Pembayaran
- Detail invoice, periode, tanggal terbit, jatuh tempo, rincian sewa dan air.
- Pilihan metode: transfer bank atau tunai kepada pemilik (berdasarkan wireframe).
- Untuk transfer: rekening tujuan, nominal, tanggal pembayaran, nama pengirim, bukti transfer.
- Status pembayaran: belum dibayar, menunggu verifikasi, lunas/ditolak sesuai proses.
- Riwayat transaksi tersedia bagi penghuni.

### 3.9 Dashboard admin/pemilik
- Sidebar: Dashboard, Kamar, Penghuni, Pemesanan, Pembayaran, Keluhan, Laporan Keuangan, Notifikasi.
- Antrean prioritas yang perlu ditindaklanjuti menjadi informasi utama.
- KPI ringkas penghuni aktif, calon penghuni, pemesanan menunggu, dan keluhan terbuka tampil di dashboard.
- Ketersediaan kamar dan ringkasan pembayaran tampil langsung dalam dua panel; tidak dibungkus disclosure ringkasan.
- Antrean menampilkan hanya booking, pembayaran, atau keluhan yang perlu tindakan; bila kosong, tampilkan satu status selesai.
- Aksi pengelolaan tetap tersedia melalui antrean dan navigasi.
- CTA pengelolaan penghuni dan laporan.

### 3.10 Laporan keuangan
- Filter periode/bulan.
- Ringkasan total pembayaran diterima dan belum diterima/tertunggak berdasarkan data transaksi.
- Tabel transaksi dan rekap per periode; akses pemilik/admin berwenang.

### 3.11 Daftar kamar admin
- Ringkasan total kamar berdasarkan status.
- Daftar kamar dicari, difilter, dan diurutkan; tampilkan paling banyak 10 baris per halaman dengan rentang/jumlah hasil dan navigasi halaman.
- Pencarian/filter/sort tetap mencakup semua kamar, bukan hanya baris pada halaman yang sedang tampil.

### 3.12 Adaptasi prototype `index.html`
- Pola visual yang diadaptasi: sidebar putih tetap pada desktop, identitas brand berbentuk ikon, judul kelompok menu, tautan aktif berlatar warna lembut, header putih sticky dengan garis bawah, judul halaman, aksi pencarian/notifikasi, profil, KPI cards, serta menu mobile sebagai panel kiri dengan backdrop.
- Implementasi memakai Bootstrap 5 dan palet Navy Blue eM-Kost (`#144272`, hover `#0E3358`, soft `#E7EFF7`; dark navy `#4F8FD1`); tidak memakai Tailwind browser CDN, data contoh, chart dummy, atau JavaScript CRUD in-memory dari prototype.
- Pencarian cepat pada header menyaring halaman/menu yang tersedia sesuai peran dan mendukung pintasan Ctrl/Cmd+K; indikator lonceng memakai jumlah notifikasi belum dibaca dari backend.
- Header responsif admin dan penghuni memuat judul halaman, pencarian cepat, lonceng notifikasi, profil berperan, dan toggle tema; pencarian ditujukan untuk navigasi halaman, bukan mengklaim mencari isi data.
- Tema terang/gelap berlaku konsisten pada layout publik, admin, dan penghuni; pilihan eksplisit disimpan per browser, tema sistem digunakan sebelum ada pilihan, dan perubahan preferensi sistem/tab lain disinkronkan.
- Menu disusun berdasarkan route yang benar-benar tersedia: Dashboard, Manajemen Kamar, Data Penyewa, Pemesanan, Pembayaran, Laporan, Tagihan, Pengaduan, dan Notifikasi. Pemesanan tetap ditampilkan karena merupakan alur wajib PRD walaupun tidak ada pada menu prototype.
- Fasilitas, Pengumuman, Pengguna, dan Pengaturan pada prototype tidak ditambahkan sebagai tautan palsu karena halaman/route admin tersebut belum tersedia di aplikasi. Pengelolaan fasilitas dapat dimasukkan setelah implementasi route dan halaman nyata.

## 4. Bootstrap 5 Component Mapping
| Pola | Komponen Bootstrap 5 |
|---|---|
| Navbar | `navbar`, `navbar-expand-lg`, `navbar-toggler` |
| Responsive layout | `container`, `row`, `col-*`, `g-*` |
| Card kamar / KPI | `card`, `card-body`, `card-title` |
| Status | `badge`, `alert` |
| Form | `form-label`, `form-control`, `form-select`, `invalid-feedback` |
| Tables | `table`, `table-responsive`, `table-striped` |
| CTA | `btn`, `btn-primary`, `btn-outline-secondary` |
| Sidebar | `list-group`, layout grid / offcanvas pada mobile |
| Breadcrumb | `breadcrumb` |
| Dialog | `modal` (konfirmasi aksi) |

## 5. Responsive behavior
- Mobile: navbar collapsible, card kamar satu kolom, form satu kolom, daftar admin penghuni/calon penghuni berubah menjadi kartu berlabel agar kolom dan aksi tetap terbaca, sidebar menjadi offcanvas ringkas; tabel finansial tetap dapat digulir horizontal bila semua kolom perlu dipertahankan.
- Tablet: dua kolom bila ruang cukup.
- Desktop: katalog dua kolom/lebih, dashboard grid, sidebar tetap.
- Gunakan label form, kontras warna, ukuran tombol nyaman dan status tidak hanya dibedakan dengan warna.
- Filter status dan pengurutan pada daftar admin disembunyikan di kontrol disclosure agar pencarian dan jumlah hasil tetap menjadi fokus awal.

## 6. Struktur halaman (sitemap)
```text
/
├── Kamar / Detail Kamar
├── Fasilitas
├── Lokasi
├── Masuk
├── Daftar
└── Area akun
    ├── Calon penghuni: katalog, booking, status
    ├── Penghuni: dashboard, pembayaran, riwayat, keluhan, notifikasi
    └── Admin/Pemilik: dashboard, kamar, fasilitas, penghuni, booking,
        pembayaran, keluhan, laporan
```

## 7. Catatan Implementasi
- Gunakan Bootstrap 5 CSS/JS via package atau CDN (sesuai keputusan proyek).
- Jangan mengandalkan data placeholder wireframe untuk informasi operasional yang benar.
- Lindungi halaman dan aksi berdasarkan peran.
- Validasi input di sisi server; file upload dibatasi tipe/ukuran.
- Format uang Indonesia (`Rp`) dan tanggal lokal.
- Konfirmasi aksi penting (persetujuan booking, verifikasi, perubahan status).
- Wireframe PDF memuat placeholder gambar; implementasi perlu aset nyata atau placeholder yang jelas.
