# eM-Kost — Kost Rancang

Sistem informasi pengelolaan **Kost Rancang** berbasis **Laravel 12 / PHP 8.2** + **Bootstrap 5**. Produk ini **eM-Kost**; nama kost **Kost Rancang**. (Dokumen produk asal berbahasa Indonesia di `agent/prd.md`, `agent/design.md`, `agent/task-instruction.md`; checklist `.agents/tasklist.md`.)

> Status: implementasi **Must** inti eM-Kost sedang dibangun secara bertahap. Lihat **"Batas fitur yang belum diimplementasi"** di bawah. Bukan aplikasi inventaris lama (inventaris `products/stocks/transactions` telah dihapus).

## Fitur (terimplementasi)

- **Publik/D.1–D.2:** beranda `/`, katalog `/kamar`, detail `/kamar/{id}`, `/lokasi`; navbar; data tersimpan; `Rp`/tanggal lokal.
- **Akun/C.1–C.2:** registrasi (nama,email,WhatsApp,alamat,password,**KTP privat**), login, logout, reset password (email token); **peran `prospective`/`tenant`/`admin`**; otorisasi `auth`+`guest`+`role`+**Policy**+`Gate::before`; CSRF; mass-assignment ketat; rate-limit login; file privat.
- **Booking/E.1–E.3:** pengajuan `/kamar/{id}/booking`; **cek bentrok `[start,end)`**; masa minimal 1 bulan; admin **approve/reject** transaksional + anti-ganda + re-cek; **konflik pending auto-ditolak**; `booking_events`; **penghuni `resident` + room↔user konsisten**; admin `/admin/penghuni`.
- **Tagihan/Pembayaran/F.1–F.4:** `invoices` bulanan dari tanggal mulai, **sewa kamar saja**, **jatuh tempo H+5**, tidak duplikat; `kost:generate-invoices`; konfirmasi **transfer + tunai**, bukti privat; admin **verifikasi**; riwayat; status.
- **Keluhan/G.1:** penghuni + admin; **Diajukan→Diproses→Selesai** ketat; riwayat; `complaint_events`.
- **Notifikasi/G.2:** **in-app** (Laravel `notifications`); event; **`kost:remind-due-payments` H-3/H-1/overdue**, tidak duplikat; laporan bulan sebelumnya otomatis diberitahukan ke semua admin tanggal 1 pukul 08.00 WIB; `/notifications`.
- **Dashboard/H.1–H.3 + Laporan/H.4:** calon penghuni, penghuni, admin/pemilik; KPI; **laporan keuangan bulanan** filter periode; diterima/tertunggak konsisten; sidebar Bootstrap.
- **Keamanan/I.1–I.4:** audit; test inti lintas peran; a11y; dokumentasi.

## Kebutuhan sistem

- **PHP 8.2+** (Laravel 12), **Composer**, **MySQL 8+/MariaDB** (XAMPP lokal; PRD menyebut MySQL; **SQLite untuk test**; lingkungan produksi MySQL).
- **Node 18+ + npm** (Vite + **Bootstrap 5**).
- **Ekstensi PHP:** pdo_mysql, pdo_sqlite, mbstring, openssl, tokenizer, json, ctype, **fileinfo**, dom, xml, curl. **Opsional `intl`** (untuk penamaan lokal; kode memakai `format()`/`number_format` agar bisa tanpa intl); **`GD`** hanya dibutuhkan sebagian alat test gambar (tidak diperlukan app; test memakai PNG valid + `fileinfo`). 
- **Mail:** `MAIL_MAILER` (lokal `log`; produksi konfigurasi SMTP — **tidak menganggap kanal eksternal** untuk notifikasi; notifikasi in-app). 

## Setup lokal (XAMPP / Windows)

```bash
# 1. Kode
git clone <repo> && cd <repo>

# 2. Dependensi
composer install
npm install

# 3. Environment — JANGAN overwrite .env yang sudah ada; salin hanya bila perlu
cp .env.example .env        # JANGAN `cp .env.example .env` menimpa .env yang sudah ada!
php artisan key:generate    # hanya jika APP_KEY kosong

# 4. Database (lokal MySQL `rekayasa-web`; JANGAN menghapus data; backup dulu)
#    Buat DB kosong `rekayasa-web`, set DB_* di .env (JANGAN overwrite .env dengan .env.example).
php artisan migrate         # migration aman, tidak menghapus data lama; JANGAN menjalankan test migration terhadap MySQL lokal

# 5. Demo (OPSIONAL; data fiktif; JANGAN di produksi)
php artisan db:seed         # lihat "Akun demo"

# 6. Storage symlink (foto kamar publik) — KTP & bukti bayar TETAP privat
php artisan storage:link    # hanya `storage/app/public` disalurkan

# 7. Frontend
npm run build               # produksi; `public/build` (gitignored); `npm run dev` saat editing
```

**Penting `.env`:** JANGAN overwrite `.env`; **`.env` gitignored**; `DB_CONNECTION=mysql`, `DB_DATABASE=rekayasa-web`; produksi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `LOG_*`; **HTTPS**. `.env.example` default SQLite **bukan** menimpa `.env`. 

## Migrasi

- `php artisan migrate` — migration **non-destruktif**; **tidak ada drop data**; **`restrictOnDelete`** riwayat; append-only event; urutan domain (users→buildings→facilities→rooms→...→notifications).
- **`php artisan migrate:fresh --seed`** hanya di **DB test/dev kosong terisolasi**, **JANGAN** terhadap `rekayasa-web`/produksi/data pengguna.
- eM-Kost = migration repo fresh; skema lokal batch-2 tidak dipakai.

## Test

```bash
php artisan test                 # suite penuh; SQLite :memory: (phpunit.xml); isolated RefreshDatabase
php artisan test tests/Feature/EmKostCoreFlowTest.php
vendor\bin\pint --test           # format check (Windows); `vendor/bin/pint --test`
npm run build
```

- **DB test SQLite `:memory:`** (`phpunit.xml`); **tidak menjalankan test migration terhadap MySQL lokal `rekayasa-web`.**
- Baseline lama `/`→404 kini lulus. **Tidak ada kegagalan baseline.** Tidak ada JS tests/CI.

## Scheduler (operasional)

Jalankan cron/scheduler Laravel (`php artisan schedule:run` setiap menit):

```bash
# cron produksi, tiap menit:
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal terdaftar (`routes/console.php`):
- **`kost:generate-invoices`** — generate tagihan bulanan penghuni aktif; **tidak duplikat**. Manual: `php artisan kost:generate-invoices [--date=YYYY-MM-DD]`.
- **`kost:remind-due-payments`** — pengingat in-app **H-3/H-1/terlambat**; **tidak duplikat**. Manual: `php artisan kost:remind-due-payments [--date=YYYY-MM-DD]`.
- **`kost:notify-monthly-report`** — notifikasi in-app ke semua admin setiap tanggal 1 pukul **08.00 WIB**, berisi tautan laporan bulan sebelumnya untuk dicetak/diunduh sebagai Excel; **tidak duplikat**. Manual: `php artisan kost:notify-monthly-report [--date=YYYY-MM-DD]`.

Di Windows/XAMPP, daftarkan **Task Scheduler** untuk menjalankan `php artisan schedule:run` setiap menit dari folder proyek. Tanpa scheduler yang berjalan, notifikasi otomatis tidak akan terkirim.

> **Tidak menganggap kanal eksternal.** `MAIL_MAILER=log` lokal; email reset akun memakai mailer Laravel. **Notifikasi eM-Kost in-app.** **Failure logging**; cek periodik. 

## Akun demo

Dari `php artisan db:seed` (**`EmKostDemoSeeder` + `DatabaseSeeder`; data fiktif; JANGAN produksi; password hanya demo**):

| Email | Password | Peran |
|---|---|---|
| `admin@kostrancang.test` | `password` | admin/pemilik |
| `penghuni@kostrancang.test` | `password` | penghuni |
| `test@example.com` | `password` | calon penghuni |

Data demo: eM-Kost, Gedung Kost Rancang 1–3 dengan 15 kamar per gedung (45 kamar total, nomor 101–115, 201–215, dan 301–315), foto gedung/kamar, kamar mandi + WiFi, resident, invoice, keluhan. **Tidak ada data pribadi nyata; KTP/bukti bayar tidak di-seed.** Ganti password & hapus akun demo di produksi.

### Foto referensi

Foto gedung adalah referensi asrama di Indonesia (bukan foto properti eM-Kost) dan tidak menampilkan orang:

- [Asrama Mahasiswa Lampung di Bandung](https://commons.wikimedia.org/wiki/File:Asrama_Mahasiswa_Lampung_di_Bandung.jpg) — RXerself, CC BY-SA 4.0.
- [Asrama Mahasiswa SulSel Lontara 2](https://commons.wikimedia.org/wiki/File:Asrama_Mahasiswa_SulSel_Lontara_2.jpg) dan [Lontara 3](https://commons.wikimedia.org/wiki/File:Asrama_Mahasiswa_SulSel_Lontara_3.jpg) — Pijri Paijar, CC BY-SA 4.0.

Foto kamar merupakan foto interior referensi Unsplash tanpa orang. Semua aset gambar lokal berada di `public/images/`.

## Keamanan & privasi (ringkas; I.1)

`auth`/`guest`,`role`,`Gate`,**Policy**; **`role` tidak mass-assignable**; `password` hashed+hidden; `id_card_path` hidden; **CSRF**; validasi + file type/size; **KTP & bukti bayar disk privat** `storage/app`, **bukan `public`**, akses berotorisasi, anti path-traversal; **tidak ada kebocoran antarperan**; **tidak mencatat kredensial/KTP/bukti ke log**; **`.env` tidak diubah**; produksi `APP_DEBUG=false`,HTTPS,`storage:link` hanya `storage/app/public`. 

## Backup & restore

- **Backup DB** sebelum migration/deploy & berkala: `mysqldump -u <user> -p <db> > backup-$(date +%F).sql`. 
- **Backup `storage/app`** (privat KTP/bukti + `storage/app/public` foto). 
- **Backup `.env`.** 
- **Restore test** ke DB terisolasi; verifikasi; **jangan restore menimpa produksi tanpa backup + persetujuan.** 
- Contoh backup inventaris yang diganti disimpan di temp sebelum penghapusan (lihat tasklist).

## Deploy: Alwaysdata Free (demo)

Target ini untuk **presentasi dengan data fiktif**, bukan penggunaan kos sungguhan. Paket gratis Alwaysdata ditujukan untuk kebutuhan personal dan menyediakan 1 GB disk, 256 MB RAM, ¼ CPU, serta backup 3 hari. Gunakan subdomain Alwaysdata; domain sendiri tidak termasuk gratis.

Dokumentasi Alwaysdata menyatakan dukungan PHP 8.2+, SSH, Composer, MariaDB, dan tugas terjadwal. Atur document root situs ke folder `public/` Laravel, dan simpan seluruh source code di luar document root.

### Persiapan di komputer

```bash
npm ci
npm run build
```

Unggah source terbaru beserta `composer.json`, `composer.lock`, dan `public/build/`. **Jangan unggah `.env`, dump database lokal, `node_modules/`, atau isi lokal `storage/app/`**; buat database dan environment baru untuk demo. Jangan masukkan KTP atau bukti pembayaran nyata.

### Konfigurasi akun Alwaysdata

1. Buat akun Free, situs bertipe PHP, dan gunakan subdomain `alwaysdata.net`. Pilih PHP 8.2 atau versi yang lebih baru.
2. Buat database MariaDB dan user database dari panel Alwaysdata. Tambahkan SSH user, lalu unggah/checkout source ke direktori aplikasi, misalnya `/home/<akun>/emkost` (di luar direktori situs).
3. Dari SSH, masuk ke direktori aplikasi dan jalankan:

   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```

4. Buat `.env` **hanya di server**, isi dengan kredensial database dari panel, lalu atur paling tidak `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<subdomain>.alwaysdata.net`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, dan `DB_CONNECTION=mysql`. Jangan menaruh secret di Git atau mengirimkannya lewat chat. Buat `APP_KEY` unik di server:

   ```bash
   php artisan key:generate
   ```

5. Untuk database demo yang baru dan kosong saja, jalankan `php artisan migrate --force`. `php artisan db:seed --force` opsional untuk membuat data demo; gunakan hanya database fiktif dan ubah password akun demo sebelum membagikan situs.
6. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh aplikasi. Jalankan `php artisan storage:link` hanya bila file pada `storage/app/public` memang perlu dipublikasikan; file privat tetap jangan ditaruh di document root.
7. Di menu tugas terjadwal Alwaysdata, atur perintah berikut agar berjalan setiap menit:

   ```bash
   cd /home/<akun>/emkost && php artisan schedule:run
   ```

8. Aktifkan HTTPS, buka situs, lalu uji login dan alur presentasi menggunakan akun demo.

**Jangan deploy melalui Dockerfile saat ini.** Image tersebut hanya menjalankan PHP-FPM, bukan web server HTTP mandiri; jalur Alwaysdata di atas menggunakan hosting PHP biasa.

## Batas fitur yang belum diimplementasi

- **Tidak ada payment gateway/VA/e-wallet** (PRD Could; **keputusan terpisah**); **pembayaran manual** transfer/tunai + verifikasi. 
- **Notifikasi hanya in-app**; **tidak ada email/WhatsApp eksternal** untuk notifikasi eM-Kost (reset password memakai email mailer Laravel). 
- **Rekening tujuan bank** belum ada di skema; diberikan pemilik/admin; **partial payment belum ditetapkan**; **tidak ada denda otomatis**; token listrik self-paid. 
- **Rekening/profil update pengguna self-service** belum ada; **perubahan peran `changeRole`** admin; **keamanan tambahan produksi** perlu konfigurasi. 
- **Notifikasi laporan** dikirim otomatis in-app ke semua admin setiap awal bulan; **kanal eksternal tidak.**
- Inventaris lama dihapus (bukan eM-Kost). 
- **I.4 docs**; manual a11y/mobile browser tidak dijalankan; `npm audit` 2 vuln node_modules tak ditangani. 

## Lisensi

Aplikasi ini dikembangkan sebagai proyek **eM-Kost**. (Kerangka Laravel berlisensi MIT.)
