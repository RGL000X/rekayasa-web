# Instruksi Pengembangan eM-Kost

**Proyek:** eM-Kost — sistem informasi pengelolaan Kost Rancang
**Tujuan:** membangun aplikasi web eM-Kost sesuai kebutuhan pada PRD, dengan UI yang mengikuti panduan desain.

## Dokumen acuan

Sebelum merencanakan atau mengerjakan fitur, baca:

1. `AGENTS.md` untuk aturan dan kondisi aktual repositori.
2. `agent/prd.md` sebagai sumber kebutuhan dan batas cakupan produk.
3. `agent/design.md` untuk navigasi, halaman, komponen, dan perilaku responsif.
4. Kode, migration, route, dan test terkait untuk memastikan kondisi implementasi yang sebenarnya.
5. Profil agent yang relevan di `.github/agents/` bila tersedia.

Jika dokumen atau kebutuhan bertentangan dengan kode aktual, jangan menganggap fitur sudah tersedia. Jelaskan selisihnya dan implementasikan perubahan yang diminta secara bertahap.

## Kondisi awal proyek

Repositori saat ini adalah aplikasi Laravel 11 untuk CRUD inventaris (`products`, `stocks`, dan `transactions`), bukan aplikasi eM-Kost yang sudah selesai. Autentikasi, peran pengguna, kamar, booking, pembayaran, keluhan, notifikasi, dan laporan eM-Kost belum tersedia. README bawaan Laravel bukan spesifikasi produk; gunakan PRD dan desain di folder `agent/`.

Periksa kembali kondisi ini terhadap kode sebelum setiap pekerjaan karena implementasi dapat berubah. Jangan menyimpulkan bahwa suatu fitur sudah dibuat hanya karena tercantum di PRD, desain, atau instruksi ini.

## Cakupan dan keputusan produk

- Implementasikan fitur **Must** pada `agent/prd.md`: informasi kamar, pendaftaran dan autentikasi, booking dan persetujuan, pengelolaan penghuni, tagihan dan verifikasi pembayaran, pengingat jatuh tempo, keluhan, laporan bulanan, serta dashboard sesuai peran.
- Implementasikan fitur **Should** setelah alur Must berjalan, sesuai urutan prioritas dan dependensinya.
- Fitur **Could**, terutama integrasi payment gateway/VA/e-wallet, tidak otomatis masuk cakupan. Minta keputusan sebelum memilih penyedia atau mengubah perilaku pembayaran.
- Untuk hal yang belum ditetapkan PRD/desain—misalnya aturan bentrok booking, periode tagihan, atau kebijakan keterlambatan—jangan membuat keputusan bisnis diam-diam. Ajukan pertanyaan terarah jika pilihannya berdampak pada data, hak akses, atau alur pengguna; selain itu, catat asumsi yang diperlukan.
- Jaga data pribadi dan keuangan sesuai hak akses. Jangan mencatat kredensial, data KTP, atau bukti pembayaran ke log maupun respons yang tidak berwenang.

## Urutan pengerjaan

Kerjakan dalam tahap kecil yang dapat diuji. Audit kondisi dan dependensi aktual sebelum mengubah skema atau menambah paket.

1. **Audit dan fondasi:** petakan kode yang dapat dipakai ulang, rute, skema, dependensi, konfigurasi, dan test; catat gap terhadap PRD.
2. **Domain dan database:** rancang model, relasi, migration, status, dan constraint untuk kamar, akun/peran, booking, penghuni, tagihan/pembayaran, keluhan, serta notifikasi. Hindari kehilangan data dan operasi destruktif.
3. **Akun dan hak akses:** implementasikan registrasi, login, serta otorisasi peran admin/pemilik, penghuni, dan calon penghuni sebelum membuka area terlindungi.
4. **Informasi publik dan booking:** bangun katalog/detail kamar, pendaftaran, pengajuan booking, dan alur persetujuan/penolakan.
5. **Area penghuni dan pembayaran:** bangun dashboard penghuni, tagihan, konfirmasi pembayaran, unggah bukti bila diperlukan, verifikasi admin, serta riwayat.
6. **Keluhan dan notifikasi:** implementasikan alur status keluhan dan pengingat/notifikasi sesuai PRD.
7. **Area admin dan laporan:** bangun pengelolaan kamar, penghuni, booking, pembayaran, keluhan, dashboard, dan laporan keuangan bulanan.
8. **Penyelesaian:** uji alur lintas peran, akses tidak sah, validasi dan unggahan, tampilan responsif, perhitungan laporan, serta dokumentasi penggunaan dan konfigurasi.

Urutan dapat disesuaikan jika audit menemukan dependensi yang nyata. Jelaskan perubahan urutan dan jangan menggabungkan perubahan besar yang tidak saling terkait dalam satu task.

## Aturan implementasi

- Ikuti pola Laravel dan Blade yang sudah digunakan. Inspeksi route, controller, model, migration, view, dan test sebelum menentukan implementasi.
- Validasi semua input di server dan simpan hanya field tervalidasi. Terapkan otorisasi pada setiap operasi dan pastikan pengguna tidak dapat membaca atau mengubah data milik peran lain.
- Lindungi CSRF, cegah mass assignment dan akses langsung tanpa izin, serta validasi jenis dan ukuran file unggahan. Simpan file privat (contoh: KTP dan bukti pembayaran) di lokasi yang tidak dapat diakses publik secara langsung.
- Gunakan transaksi database bila satu aksi mengubah beberapa catatan yang harus konsisten. Jangan menghapus riwayat pembayaran atau booking secara destruktif.
- Desain menyebut Bootstrap 5, tetapi proyek saat ini memakai CSS tulisan tangan dan Bootstrap belum tentu terpasang. Periksa manifest dan implementasi aktual; jika Bootstrap diperlukan untuk memenuhi desain, tambahkan secara eksplisit melalui package manager dan bangun aset. Jangan mengandalkan class atau CDN yang belum dikonfigurasi.
- Pertahankan antarmuka responsif, aksesibel, memiliki label form dan pesan validasi yang jelas, dan menggunakan format uang/tanggal lokal seperti dijelaskan dalam desain.
- Tampilkan error melalui validasi atau penanganan error Laravel yang sesuai. Jangan menyembunyikan error dengan catch luas, nilai fallback yang menyesatkan, atau kegagalan senyap.
- Jangan mengubah `.env`, konfigurasi database lokal, atau data pengguna tanpa kebutuhan dan persetujuan eksplisit.

## Tasklist dan pelaporan

Gunakan `.agents/tasklist.md` sebagai catatan progres:

1. Pecah pekerjaan menjadi task yang jelas dan kelompokkan menurut area produk; tandai dependensi jika ada.
2. Setelah satu task atau satu grup task selesai **dan diverifikasi**, perbarui tasklist sebelum melapor.
3. Tandai task selesai dengan `[x] ✅`, tambahkan catatan singkat tentang file/perilaku yang berubah, dan perbarui progres berdasarkan task yang benar-benar selesai.
4. Bedakan progres konfigurasi/dokumentasi dari progres implementasi eM-Kost. Jangan menyatakan fitur selesai hanya karena checklist atau dokumen sudah dibuat.
5. Laporkan cakupan perubahan, verifikasi yang dijalankan, hasilnya, serta kegagalan baseline yang tidak terkait secara terpisah.

## Verifikasi

- Tambahkan test terarah untuk perilaku baru atau yang diperbaiki, terutama validasi, otorisasi, transisi status, dan perhitungan pembayaran/laporan.
- Jalankan test terpilih dengan `php artisan test`; perluas ke suite penuh jika hasil terarah mengindikasikannya.
- Untuk test yang memakai database, gunakan SQLite `:memory:` atau database test terisolasi. Jangan menjalankan migration test terhadap MySQL lokal `rekayasa-web`.
- Jalankan `vendor\bin\pint --test` untuk file PHP yang berubah dan `npm run build` bila mengubah CSS, JavaScript, atau input Vite.
- Tes root route lama dapat gagal karena route `/` belum tersedia; bedakan kegagalan baseline tersebut dari regresi yang diperkenalkan.
- Jangan mengklaim verifikasi yang tidak dijalankan. Dokumentasi saja tidak memerlukan test kecuali ada pemeriksaan dokumentasi khusus.
