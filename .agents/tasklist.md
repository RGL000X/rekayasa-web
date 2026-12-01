# Task Checklist

## 1. Project Setup & Configuration

- [x] ✅ Menambahkan profil agent Copilot khusus Laravel backend, Blade UI, dan QA `[Selesai]`
  - Catatan: Menambahkan `.github/agents/laravel-backend.agent.md`, `.github/agents/blade-ui.agent.md`, dan `.github/agents/qa-testing.agent.md`; menyelaraskan rujukan panduan UI dengan `agent/design.md`.
- [x] ✅ Memperjelas instruksi pembangunan eM-Kost `[Selesai]`
  - Catatan: Memperbarui `agent/task-instruction.md` dengan cakupan PRD, urutan implementasi, konteks Laravel aktual, aturan keamanan, dan verifikasi.

## 2. Audit & Keputusan Produk

- [ ] Task A.1 - Audit aplikasi, route, skema, dependensi, dan test yang ada
  - Catatan: Petakan apa yang dapat digunakan kembali dari CRUD inventaris; catat gap eM-Kost, termasuk route `show` yang belum didukung controller dan route beranda yang belum tersedia.
- [ ] Task A.2 - Konfirmasi aturan bisnis dan kebijakan data
  - Prasyarat: A.1
  - Catatan: Konfirmasi aturan ketersediaan/bentrok booking, persetujuan, masa dan periode sewa/tagihan, jatuh tempo, metode pembayaran manual, data penghuni, peran admin/pemilik, serta nasib data inventaris lama. Jangan memilih payment gateway tanpa keputusan terpisah.
- [ ] Task A.3 - Tetapkan rancangan domain, akses, dan urutan migrasi
  - Prasyarat: A.2
  - Catatan: Tetapkan entitas/relasi dan transisi status berdasarkan hasil konfirmasi; rencanakan migrasi tanpa menghapus data lama secara tidak sengaja.

## 3. Database & Domain

- [ ] Task B.1 - Membuat skema eM-Kost dan migrasi yang aman
  - Prasyarat: A.3
  - Catatan: Rancang tabel yang dibutuhkan untuk kamar, fasilitas, booking, penghuni, tagihan, pembayaran, keluhan, dan notifikasi; sertakan foreign key, constraint, dan strategi kompatibilitas data.
- [ ] Task B.2 - Membuat model, relasi, factory, dan seeder domain
  - Prasyarat: B.1
  - Catatan: Implementasikan model dan relasi sesuai skema serta data demo yang tidak berisi data pribadi nyata.

## 4. Akun & Hak Akses

- [ ] Task C.1 - Membangun registrasi, login, logout, dan pemulihan akun
  - Prasyarat: B.1
  - Catatan: Ikuti alur akun pada PRD/desain; validasi data dan amankan unggahan identitas bila diperlukan.
- [ ] Task C.2 - Menerapkan otorisasi peran dan perlindungan area akun
  - Prasyarat: B.2, C.1
  - Catatan: Terapkan hak akses calon penghuni, penghuni, dan admin/pemilik pada route dan operasi; uji akses langsung tanpa izin.

## 5. Informasi Publik & Pengelolaan Kamar

- [ ] Task D.1 - Membuat layout publik dan halaman beranda
  - Prasyarat: A.1
  - Catatan: Sediakan route `/`, navigasi publik, ringkasan kost, fasilitas, lokasi, dan CTA sesuai desain.
- [ ] Task D.2 - Membuat katalog kamar dan halaman detail
  - Prasyarat: B.2, D.1
  - Catatan: Tampilkan harga, fasilitas, status/ketersediaan, foto, dan informasi kamar dari data tersimpan.
- [ ] Task D.3 - Membuat pengelolaan kamar dan fasilitas untuk admin
  - Prasyarat: B.2, C.2
  - Catatan: Sediakan operasi kelola yang berotorisasi, validasi server, dan aturan agar kamar berpenghuni/terbooking tidak dihapus sembarangan.

## 6. Booking & Penghuni

- [ ] Task E.1 - Membuat pengajuan booking oleh calon penghuni
  - Prasyarat: C.2, D.2
  - Catatan: Validasi kamar dan tanggal berdasarkan aturan bisnis yang telah disetujui; tampilkan status pengajuan.
- [ ] Task E.2 - Membuat alur tinjau, setujui, atau tolak booking
  - Prasyarat: E.1
  - Catatan: Sediakan tindakan admin yang terlindungi, cegah persetujuan ganda/bentrok, dan catat perubahan status.
- [ ] Task E.3 - Mengelola data penghuni dan hubungan penghuni-kamar
  - Prasyarat: E.2
  - Catatan: Pastikan status kamar dan data penghuni konsisten saat booking disetujui atau masa tinggal berakhir.

## 7. Tagihan & Pembayaran

- [ ] Task F.1 - Membuat tagihan dan aturan periode pembayaran
  - Prasyarat: B.2, E.3
  - Catatan: Terapkan nominal, periode, dan jatuh tempo sesuai keputusan bisnis; hindari tagihan ganda.
- [ ] Task F.2 - Membuat konfirmasi pembayaran oleh penghuni
  - Prasyarat: C.2, F.1
  - Catatan: Dukung metode manual yang disepakati, validasi nominal/tanggal, dan simpan bukti pembayaran secara privat.
- [ ] Task F.3 - Membuat verifikasi pembayaran oleh admin
  - Prasyarat: F.2
  - Catatan: Implementasikan status menunggu verifikasi, diterima/ditolak, alasan bila ditolak, dan pencatatan riwayat yang konsisten.
- [ ] Task F.4 - Menyediakan riwayat transaksi dan status tagihan penghuni
  - Prasyarat: F.3
  - Catatan: Tampilkan hanya data milik penghuni yang sedang masuk dan status pembayaran yang jelas.

## 8. Keluhan & Notifikasi

- [ ] Task G.1 - Membuat pengajuan dan penanganan keluhan
  - Prasyarat: B.2, C.2
  - Catatan: Dukung status Diajukan → Diproses → Selesai, riwayat penanganan, dan pembatasan akses.
- [ ] Task G.2 - Membuat notifikasi dan pengingat jatuh tempo
  - Prasyarat: F.1, F.3, G.1
  - Catatan: Tambahkan notifikasi untuk kejadian yang disepakati serta scheduler/pengingat; hindari pengiriman ganda dan jangan menganggap kanal eksternal tersedia.

## 9. Dashboard & Laporan

- [ ] Task H.1 - Membuat dashboard calon penghuni dan status booking
  - Prasyarat: D.2, E.1
  - Catatan: Tampilkan informasi kamar dan pengajuan milik calon penghuni.
- [ ] Task H.2 - Membuat dashboard penghuni
  - Prasyarat: F.4, G.1, G.2
  - Catatan: Tampilkan kamar, tagihan/jatuh tempo, riwayat ringkas, keluhan, dan notifikasi.
- [ ] Task H.3 - Membuat dashboard admin/pemilik
  - Prasyarat: C.2, D.3, E.2, F.3, G.1
  - Catatan: Tampilkan KPI dan antrean tindakan dari data aktual, dengan akses sesuai peran.
- [ ] Task H.4 - Membuat laporan keuangan bulanan
  - Prasyarat: F.3
  - Catatan: Terapkan filter periode dan perhitungan diterima/tertunggak yang dapat diuji serta konsisten dengan transaksi.

## 10. Keamanan, QA & Rilis

- [ ] Task I.1 - Memverifikasi keamanan dan privasi semua alur
  - Prasyarat: C.2, D.3, E.2, F.3, G.1, H.4
  - Catatan: Uji validasi, otorisasi, CSRF, mass assignment, akses file privat, serta kebocoran data antarperan.
- [ ] Task I.2 - Menambahkan dan menjalankan test alur inti eM-Kost
  - Prasyarat: H.1, H.2, H.3, H.4
  - Catatan: Gunakan database test terisolasi/SQLite `:memory:`; bedakan test baseline yang gagal dari regresi baru.
- [ ] Task I.3 - Memeriksa responsivitas dan aksesibilitas antarmuka
  - Prasyarat: D.1, D.2, H.1, H.2, H.3
  - Catatan: Uji tampilan mobile/desktop, label form, pesan error, navigasi keyboard, dan kontras/status.
- [ ] Task I.4 - Melengkapi dokumentasi setup, konfigurasi, dan operasional
  - Prasyarat: I.1, I.2, I.3
  - Catatan: Dokumentasikan instalasi, environment, migrasi, scheduler, akun demo, backup, dan batas fitur yang belum diimplementasikan.

## Progress

Progress konfigurasi dan dokumentasi agent: 100%. Progress implementasi eM-Kost: 0% (27 task implementasi belum selesai).

## Catatan cakupan

- Tasklist ini adalah rencana kerja, bukan bukti fitur telah diimplementasikan.
- Payment gateway/VA/e-wallet tetap di luar tasklist sampai pemilik produk menyetujui penyedia dan ruang lingkup integrasinya.
- Jalankan audit dan konfirmasi aturan bisnis terlebih dahulu; jangan mengubah atau menghapus data inventaris lokal sebagai bagian dari persiapan tasklist.
