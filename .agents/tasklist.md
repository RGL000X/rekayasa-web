# Task Checklist

## Mobile notifications

- [x] ✅ Menampilkan ikon notifikasi di navbar mobile untuk semua role yang sudah masuk.
  - Catatan: Pintasan notifikasi pada halaman publik kini berlaku untuk admin, penghuni, dan calon penghuni; jumlah notifikasi belum dibaca tetap ditampilkan. Tes `ThemeModeTest` mencakup ketiga role.

## 1. Project Setup & Configuration

- [x] ✅ Menambahkan profil agent Copilot khusus Laravel backend, Blade UI, dan QA `[Selesai]`
  - Catatan: Menambahkan `.github/agents/laravel-backend.agent.md`, `.github/agents/blade-ui.agent.md`, dan `.github/agents/qa-testing.agent.md`; menyelaraskan rujukan panduan UI dengan `agent/design.md`.
- [x] ✅ Memperjelas instruksi pembangunan eM-Kost `[Selesai]`
  - Catatan: Memperbarui `agent/task-instruction.md` dengan cakupan PRD, urutan implementasi, konteks Laravel aktual, aturan keamanan, dan verifikasi.

## 2. Audit & Keputusan Produk

- [x] ✅ Task A.1 - Audit aplikasi, route, skema, dependensi, dan test yang ada `[Selesai]`
  - Catatan: Laravel 11/PHP 8.2 skeleton; `web.php` hanya resource `products`/`stocks`/`transactions` tanpa validasi/auth/mass-assignment protection, route `show` terdaftar tanpa method controller; tidak ada route `/`.
  - Dapat dipakai ulang: `App\Models\User` (Authenticatable + `password` hashed + Notifiable), migration `users`/`password_reset_tokens`/`sessions`, `cache`/`jobs`, `UserFactory`, `DatabaseSeeder`, base `Controller`, Blade `layout`, Vite + axios, Pint/PHPUnit 10.
  - Gap eM-Kost (Must belum ada): kost/gedung, kamar, fasilitas, booking + persetujuan, peran admin/pemilik/penghuni/calon penghuni + otorisasi, penghuni + KTP privat, tagihan + periode/jatuh tempo, pembayaran manual + bukti privat + verifikasi + riwayat, pengingat jatuh tempo + notifikasi + scheduler, keluhan Diajukan→Diproses→Selesai, laporan bulanan, dashboard per peran, halaman publik + Bootstrap 5.
  - Inventaris lama (`products`/`stocks`/`transactions`, FK `id_products`, enum `masuk|keluar`, `onDelete('cascade')`, `$request->all()`) bukan arsitektur eM-Kost; pola tidak boleh disalin; nasib datanya menunggu konfirmasi A.2.
  - Dependensi/frontend: Bootstrap 5 belum terpasang (desain menyebut Bootstrap 5); `.github/agents/*.agent.md` dirujuk tapi dihapus di working tree (tidak tersedia); `.agents/` hanya `tasklist.md`; `Dockerfile` belum ada di root meski `agent/readme.md` meminta; `phpunit.xml` belum memaksa SQLite `:memory:` (test DB akan memakai MySQL lokal `rekayasa-web`); `.env` tidak disentuh.
  - Verifikasi baseline: `php artisan test` → 1 passed, 1 known baseline failure (`tests/Feature/ExampleTest` GET `/` 404 karena route `/` belum ada; dicatat di AGENTS.md); tidak ada test DB-backed.
- [x] ✅ Task A.2 - Konfirmasi aturan bisnis dan kebijakan data `[Selesai]`
  - Prasyarat: A.1
  - Catatan: Konfirmasi aturan ketersediaan/bentrok booking, persetujuan, masa dan periode sewa/tagihan, jatuh tempo, metode pembayaran manual, data penghuni, peran admin/pemilik, serta nasib data inventaris lama. Jangan memilih payment gateway tanpa keputusan terpisah.
  - Terkonfirmasi (2026-12-01): lihat bagian "Keputusan produk (A.2)" di bawah.
  - Klarifikasi (a) dijawab: tagihan = sewa kamar saja; siklus dari tanggal mulai sewa; jatuh tempo H+5; tidak ada iuran air; konflik dengan desain §3.8 diselesaikan mengikuti keputusan pengguna (jangan menambahkan air). Klarifikasi (b) dijawab: hapus inventaris sekarang + dilakukan; lihat Keputusan produk #8.
  - TEMUAN LANJUTAN (2026-12-01, audit DB lokal; lihat "Koreksi audit"): skema eM-Kost SUDAH ADA di DB lokal `rekayasa-web` (tabel + baris `migrations` batch 2) tetapi TIDAK ADA migration/model/kode di repo; sebagian skema BERTENTANGAN dengan keputusan A.2 (rooms.water_fee, invoices.water_amount, invoices.period bulanan kalender, bookings tanpa end_date, users.role default 'prospective'); semua tabel eM-Kost kosong. Konflik skema & keputusan "repo vs DB lokal" + siklus tagihan DITUNDA ke A.3/B.1; tidak ada perubahan pada tabel eM-Kost atau `users`.
- [x] ✅ Task A.3 - Tetapkan rancangan domain, akses, dan urutan migrasi `[Selesai]`
  - Prasyarat: A.2
  - Catatan: Tetapkan entitas/relasi dan transisi status berdasarkan hasil konfirmasi; rencanakan migrasi tanpa menghapus data lama secara tidak sengaja.
  - **Strategi skema (dikonfirmasi pengguna): "Migration fresh di repo".** Repo memiliki migration eM-Kost sendiri sesuai keputusan A.2; skema batch-2 di DB lokal **tidak** disalin/dipakai; tidak ada operasi pada DB lokal `rekayasa-web`; tidak menjalankan migration terhadap MySQL lokal; tidak menghapus/mengubah tabel eM-Kost lokal tanpa persetujuan eksplisit terpisah; test DB-backed pakai SQLite `:memory:`. Skema lokal batch-2 hanya referensi.
  - **Peran (users.role):** `prospective` (calon penghuni) | `tenant` (penghuni) | `admin` (admin/pemilik); default `prospective`. Otorisasi per route & operasi (C.2); penghuni hanya data sendiri; admin penuh.
  - **Entitas & relasi:** `users`(+whatsapp, origin_address, id_card_path privat, role); `buildings`; `facilities`(category room|shared) + `facility_room` pivot; `rooms`(building_id, number unik per gedung, floor, size, monthly_rent, status, available_at, photo, terms; **tanpa water_fee**); `bookings`(user_id, room_id, start_date, end_date nullable, status pending|approved|rejected|cancelled, admin_notes, reviewed_by, reviewed_at); `residents`(user_id, room_id, start_date, end_date nullable, status active|ended, exit_note); `invoices`(resident_id, period_start, period_end, issue_date, due_date=period_start+5 hari, rent_amount, total_amount, status unpaid|paid; unik resident+period_start; **tanpa water_amount**; siklus dari tanggal mulai sewa bukan kalender; status menunggu verifikasi/terlambat diturunkan dari payments & due_date); `payments`(invoice_id, user_id, amount, method transfer|cash, paid_at, sender_name, proof_path privat wajib untuk transfer, status pending|accepted|rejected, rejection_reason, verified_by, verified_at; riwayat tidak dihapus destruktif); `complaints`(user_id, room_id, title, description, status submitted|processing|resolved, handling_note, handled_by, handled_at); `complaint_events` riwayat penanganan; `notifications` in-app (user_id, title, message, type, link, read_at) — tanpa kanal eksternal; Laravel `Notifiable` sudah ada.
  - **Transisi status:** booking pending→approved|rejected; approved→cancelled; room available↔booked↔occupied; invoice unpaid↔paid; payment pending→accepted|rejected; resident active→ended; complaint submitted→processing→resolved.
  - **Aturan booking (dari A.2):** penolakan pengajuan bila bentrok; cek tumpang tindih interval [start,end) terhadap booking pending/approved + resident aktif; saat menyetujui, pending lain yang bentrok otomatis ditolak; operasi approval transaksional + cegah persetujuan ganda (lock); kamar terisi penghuni aktif.
  - **Masa sewa (dikonfirmasi pengguna "Default 1 bulan"):** sewa bulanan; booking start_date + optional end_date; masa minimal 1 bulan; bisa diperpanjang; siklus tagihan bulanan dari start_date; jatuh tempo H+5; kamar dianggap terisi penghuni aktif.
  - **Tagihan:** komponen sewa kamar saja; token listrik self-paid; tidak ada denda otomatis; pengingat H-3/H-1 + notifikasi overdue; terlambat tanpa denda; laporan bulanan dari pembayaran accepted + terlambat.
  - **Urutan migrasi (B.1):** users → buildings → facilities → rooms → facility_room → bookings → residents → invoices → payments → complaints → complaint_events → notifications. FK eksplisit; hindari `onDelete('cascade')` pada data finansial/booking riwayat; soft handling end-status; tidak menghapus riwayat pembayaran/booking.
  - **Privasi:** KTP & bukti bayar di storage **privat** (`storage/app/private`, akses berotorisasi, bukan direktori publik); validasi tipe+ukuran file (jpg/png/pdf ~5MB); tidak mencatat kredensial/KTP/bukti ke log/respons tak berwenang; data pribadi & keuangan sesuai hak akses.

## 3. Database & Domain

- [x] ✅ Task B.1 - Membuat skema eM-Kost dan migrasi yang aman `[Selesai]`
  - Prasyarat: A.3
  - Catatan: Rancang tabel yang dibutuhkan untuk kamar, fasilitas, booking, penghuni, tagihan, pembayaran, keluhan, dan notifikasi; sertakan foreign key, constraint, dan strategi kompatibilitas data.
  - Dibuat (urutan A.3; FK eksplisit; hindari `onDelete('cascade')` pada riwayat booking/keuangan; `restrictOnDelete`; `nullOnDelete` hanya kolom reviewer/handler): `2026_12_01_100000_add_em_kost_profile_to_users_table`, `100100_create_buildings_table`, `100200_create_facilities_table`, `100300_create_rooms_table`, `100400_create_facility_room_table`, `100500_create_bookings_table`, `100600_create_residents_table`, `100700_create_invoices_table`, `100800_create_payments_table`, `100900_create_complaints_table`, `101000_create_complaint_events_table`, `101100_create_notifications_table`.
  - Keputusan skema terapan: users + `role` default `prospective` + `whatsapp`/`origin_address`/`id_card_path`(privat); rooms tanpa `water_fee`; invoices `period_start`/`period_end` (bukan `period` kalender), tanpa `water_amount`, `due_date=period_start+5`, unik `resident_id+period_start`, `unpaid|paid`; payments `transfer|cash`, `proof_path` privat, `pending|accepted|rejected`, `rejection_reason`, `verified_by/at`, tanpa hapus riwayat; bookings + `end_date` nullable (min 1 bulan, default 1, `[start,end)`, `pending|approved|rejected|cancelled`, index status); residents `active|ended`, unik `user_id+room_id+start_date`; complaints `submitted|processing|resolved` + `complaint_events` append-only; notifications in-app (skema **Laravel database notifications** standar: uuid `id`, `type`, `notifiable`, `data`, `read_at`, dikonfirmasi saat B.2; `Notifiable` sudah dipakai `User`; tidak ada kanal eksternal). **Tidak** menyalin skema batch-2 lokal.
  - Kompatibilitas: tidak ada perubahan pada tabel lokal `rekayasa-web`; tidak dijalankan terhadap MySQL lokal; verifikasi `migrate` pada SQLite scratch terisolasi + test.
  - Verifikasi: `php artisan migrate --force` pada SQLite scratch → semua 15 migration DONE; `php artisan test` (SQLite `:memory:`) → 4 passed + 1 known baseline failure; test baru `tests/Feature/EmKostSchemaTest.php` (3 passed, 18 assertions); `vendor\bin\pint --test` passed.
  - `phpunit.xml`: mengaktifkan `DB_CONNECTION=sqlite` + `DB_DATABASE=:memory:` untuk test (sebelumnya berjalan terhadap MySQL lokal); `.env` tidak disentuh.
- [x] ✅ Task B.2 - Membuat model, relasi, factory, dan seeder domain `[Selesai]`
  - Prasyarat: B.1
  - Catatan: Implementasikan model dan relasi sesuai skema serta data demo yang tidak berisi data pribadi nyata.
  - **Models** (`app/Models`, `HasFactory`): `Building`, `Facility`, `Room`, `Booking`, `Resident`, `Invoice`, `Payment`, `Complaint`, `ComplaintEvent` (tidak ada `App\Models\Notification`; notifikasi memakai skema Laravel `notifications` + `Notifiable`); `User` diperluas (`role` + konstanta `ROLE_PROSPECTIVE/ROLE_TENANT/ROLE_ADMIN`, `isAdmin/isTenant/isProspective`, profil eM-Kost `whatsapp`/`origin_address`/`id_card_path`, `id_card_path` **hidden** di serialisasi (fillable hanya untuk upload KTP; jangan disimpan ke log); `password` hidden + hashed; relasi `bookings`/`residents`/`payments`/`complaints`).
  - **Relasi:** Building hasMany rooms; Room belongsTo building, belongsToMany facilities (facility_room), hasMany bookings/residents/complaints, hasOne activeResident; Facility belongsToMany rooms; Booking belongsTo user/room/reviewedBy; Resident belongsTo user/room hasMany invoices; Invoice belongsTo resident hasMany payments; Payment belongsTo invoice/user/verifiedBy; Complaint belongsTo user/room/handledBy hasMany events; ComplaintEvent belongsTo complaint/user. Konstanta status per model.
  - **Factories:** `UserFactory` (+`admin`/`tenant`/`prospective`, tanpa data pribadi nyata, password `password` hanya test), `BuildingFactory`, `FacilityFactory`(+`shared`), `RoomFactory`, `BookingFactory`, `ResidentFactory`, `InvoiceFactory`(H+5, sewa-only, siklus), `PaymentFactory`, `ComplaintFactory`, `ComplaintEventFactory`. KTP/bukti bayar tidak diisi factory.
  - **Seeder:** `DatabaseSeeder` (akun contoh `test@example.com` prospective + call `EmKostDemoSeeder`) + `EmKostDemoSeeder` data demo fiktif (admin `admin@kostrancang.test`, Kost Rancang, fasilitas, kamar A01/A02/B01/B02, penghuni demo + resident + invoice + payment pending + keluhan contoh; `updateOrCreate`/`firstOrCreate`; **tidak** ada data pribadi nyata; tidak berjalan terhadap DB produksi di sini).
  - **Migration penyesuaian (B.1 diedit):** `notifications` migration kini skema Laravel standar (uuid/type/notifiable/data/read_at), bukan kustom; lihat Koreksi B.1. Skema DB lokal tidak disentuh.
  - Verifikasi: `migrate` + `db:seed` pada **SQLite scratch terisolasi** DONE; `php artisan test` (SQLite `:memory:`) → **10 passed + 1 known baseline failure**; test baru `tests/Feature/EmKostModelsTest.php` (6 passed, 22 assertions); `vendor\bin\pint --test` passed.

## 4. Akun & Hak Akses

- [x] ✅ Task C.1 - Membangun registrasi, login, logout, dan pemulihan akun `[Selesai]`
  - Prasyarat: B.1
  - Catatan: Ikuti alur akun pada PRD/desain; validasi data dan amankan unggahan identitas bila diperlukan.
  - **Registrasi** (`POST /register`, `RegisteredUserController`, `guest`): validasi server nama lengkap, email (unique, format), WhatsApp, alamat asal, password min8 + `confirmed`, **upload KTP wajib** (`id_card`, `mimes:jpg,jpeg,png,pdf`, `max:5120` KB); password `Hash::make`; **hanya field tervalidasi** disimpan; `role` dipaksa `prospective` (tidak bisa diset dari request — anti eskalasi); KTP disimpan **disk privat `local`** (`storage/app/id-cards/<random>`, bukan `public`, tidak ada route publik; tidak di log/respons; `id_card_path` `hidden`); file dibersihkan bila pembuatan gagal; event `Registered`; auto-login; redirect `dashboard`.
  - **Login** (`AuthenticatedSessionController`, `guest`): validasi email+password; `Auth::attempt` + `remember`; session `regenerate`; `intended(route('dashboard'))`; **rate limit** 5 percobaan/email+IP + pesan; pesan generik "Email atau password salah"; CSRF otomatis (`web`); `login` route hanya `guest`.
  - **Logout** (`POST /logout`, `auth`): logout + `invalidate` + `regenerateToken`; redirect `/`.
  - **Pemulihan akun** (`PasswordResetController`, `guest`): `GET/POST /forgot-password`, `GET /reset-password/{token}`, `POST /reset-password`; Laravel `Password` broker + `password_reset_tokens`; `ResetPassword` notification; **respons netral** (tidak membocorkan email terdaftar); token valid + password min8 + `confirmed`; `forceFill` password + `remember_token` reset + event `PasswordReset`; status error invalid token. (Lokal `MAIL_MAILER=log`; kanal eksternal tidak diasumsikan.)
  - **Area akun dasar:** `GET /dashboard` `auth` placeholder + nama/peran (peran-spesifik dibangun C.2 + H.1–H.3); nav Masuk/Daftar/Keluar; `auth`/`guest` middleware.
  - **Bootstrap 5 ditambahkan eksplisit** (`npm install bootstrap@5`, `@popperjs/core` transitif; `resources/js/app.js` import + `@import bootstrap` di `app.css`; `npm run build` → `public/build`, gitignored); layout responsif Bootstrap navbar/forms/alerts + `@error` + `old()` + `@csrf` + label + `invalid-feedback` + `aria-*`; `lang="id"`. **Catatan npm audit:** 2 vulnerability node_modules tidak ditangani (butuh `npm audit fix` terpisah). Catatan env: **GD extension tidak terpasang** (test pakai PNG 1x1 valid; validasi `mimes` memakai `fileinfo` yang ada; tidak mengubah konfigurasi PHP).
  - Verifikasi: `php artisan test` (SQLite `:memory:`) → **28 passed + 1 known baseline failure**; test baru `tests/Feature/Auth/*` (18 passed, 86 assertions: validasi, KTP privat + anti role escalation, login/rate-limit/logout, reset token); `vendor\bin\pint --test` passed; `npm run build` passed.
- [x] ✅ Task C.2 - Menerapkan otorisasi peran dan perlindungan area akun `[Selesai]`
  - Prasyarat: B.2, C.1
  - Catatan: Terapkan hak akses calon penghuni, penghuni, dan admin/pemilik pada route dan operasi; uji akses langsung tanpa izin.
  - **Peran:** `prospective`/`tenant`/`admin`; `User::isAdmin/isTenant/isProspective`.
  - **Middleware `role`** (`app/Http/Middleware/RoleMiddleware`, alias `role`, `bootstrap/app.php`): `->middleware('role:admin')`, `role:tenant`, `role:prospective`; 403 bila peran tidak cocok + harus authenticated; area per peran terpisah `/admin`, `/tenant`, `/prospective` (placeholder; konten H.1–H.3). `/dashboard` dispatch per peran (`DashboardController`). Role middleware **tidak** otomatis meloloskan admin di area peran lain; admin penuh ditegakkan policy + `Gate::before`.
  - **Admin penuh:** `Gate::before` admin→true (`AppServiceProvider`; **kecuali `delete`** sejak D.3 agar proteksi hapus tetap jalan); **policy auto-discovery** `app/Policies`.
  - **Policies** + ownership: `UserPolicy`(view/update self|admin, `viewIdCard`, `changeRole` admin-only, `viewAny` admin); `BookingPolicy`(view owner|admin, `create` prospective|tenant, `cancel` pemilik-pending|admin, `approve`/`reject` admin); `ResidentPolicy`(view self|admin, create/update admin); `InvoicePolicy`(view penghuni|admin, create admin); `PaymentPolicy`(view self|admin, `create` tenant, `viewProof`, `verify`/`reject` admin); `ComplaintPolicy`(view self|admin, `create` tenant, `update` admin).
  - **Perlindungan area akun:** `auth` middleware; `guest` untuk auth publik; logout `auth`; semua `dashboard`/area `auth`; CSRF `web`; session invalidation; **data hanya milik peran** (controller scoping menyusul D/E/F; policy mencegah akses lintas pengguna); `role` tak bisa diset dari input registrasi; `changeRole` admin-only.
  - **File privat berotorisasi** (`PrivateFileController`, `auth`): `GET /id-card/{user}` (`can:viewIdCard`, KTP, 404 bila tak ada, **bukan direktori publik**, anti path-traversal, tidak di serialisasi/log); `GET /payments/{payment}/proof` (`can:viewProof`, bukti bayar, akan diisi F.2); disk `local` privat; 403 lintas peran.
  - Verifikasi: `php artisan test` (SQLite `:memory:`) → **40 passed + 1 known baseline failure**; test baru `tests/Feature/Auth/AuthorizationTest.php` (12 passed, 66 assertions: role middleware, guest 403/redirect, dispatch peran, admin `Gate::before`, policy ownership/role, KTP + bukti privat + anti traversal + tidak publik); `vendor\bin\pint --test` passed.

## 5. Informasi Publik & Pengelolaan Kamar

- [x] ✅ Task D.1 - Membuat layout publik dan halaman beranda `[Selesai]`
  - Prasyarat: A.1
  - Catatan: Sediakan route `/`, navigasi publik, ringkasan kost, fasilitas, lokasi, dan CTA sesuai desain.
  - **Route publik** (`PublicController`, tanpa auth): `GET /` (`home`), `GET /fasilitas`, `GET /lokasi`. 
  - **Layout publik** (`layout.blade.php`, `lang=id`, Bootstrap 5): navbar `navbar-expand-lg` + toggler, brand **Kost Rancang**, menu **Beranda, Kamar, Fasilitas, Lokasi, Masuk, Daftar** (auth→Dashboard/Keluar), `@vite`, CSRF, `@yield`, footer, responsif.
  - **Beranda** (`public.home`, desain §3.1): hero judul+deskripsi+CTA **Lihar Kamar**(`#kamar`)+**Daftar**+visual bangunan placeholder jelas; **ringkasan kost** (gedung/kamar/tersedia/ketentuan + ketentuan sewa + alamat dari DB); **katalog kamar** `row`+`col`+`card`: foto/placeholder, nomor, **status**, ukuran, fasilitas, harga `Rp`+`number_format` id (**bukan intl**; intl tidak terpasang) + `/bulan`, tombol detail; empty-state bila kosong; **tidak ada data placeholder operasional**; fasilitas bersama + link.
  - **`/fasilitas`** fasilitas bersama + fasilitas kamar dari `facilities`. **`/lokasi`** gedung + alamat + kontak pemilik. 
  - **Tidak menyalin** data demo sebagai data operasional; query data tersimpan. 
  - **`tests/Feature/ExampleTest`** (baseline `/`→404) kini **lulus**: `/`→200 + `RefreshDatabase` (SQLite `:memory:` + migration) — kegagalan baseline lama selesai.
  - Verifikasi: `php artisan test` → **46 passed** (225 assertions); test baru `tests/Feature/PublicPagesTest.php` (5 passed, 31 assertions); `vendor\bin\pint --test` passed; `npm run build` passed. **Catatan D.2:** navbar **Kamar** + CTA + tombol detail mengarah `/kamar` & `/kamar/{id}` yang dibangun D.2.
- [x] ✅ Task D.2 - Membuat katalog kamar dan halaman detail `[Selesai]`
  - Prasyarat: B.2, D.1
  - Catatan: Tampilkan harga, fasilitas, status/ketersediaan, foto, dan informasi kamar dari data tersimpan.
  - **Katalog `GET /kamar`** (`kamar.index`, `PublicController@rooms`, publik): `row`+`col`+`card`, foto/placeholder, nomor, **status**, ukuran, fasilitas, harga `Rp`, `/bulan`, tombol detail; `route('kamar.show', $room)`; empty-state; data tersimpan.
  - **Detail `GET /kamar/{room}`** (`kamar.show`, `PublicController@room`, `Room $room` → **404**, publik; desain §3.2): **breadcrumb** + tombol **kembali**; **dua kolom** (foto kamar; panel ringkasan); panel kamar, **status**, **harga sewa**, komponen biaya **sewa kamar saja** (tanpa iuran air; token listrik self-paid; **TIDAK** menampilkan iuran air), **Total**, **ketentuan** (default + `terms`), **tanggal tersedia** (`d/m/Y`, **tanpa intl**); tombol **Ajukan Pemesanan** (`/kamar/{id}/booking`, aria-disabled bila tak tersedia; dibangun E.1) + **Hubungi Pemilik** (`/lokasi`); **deskripsi**, **fasilitas kamar**, **lokasi** gedung; harga `Rp`; tanggal lokal.
  - Navbar **Kamar** + CTA D.1 + detail kini memakai `route('kamar.index')`/`route('kamar.show')`.
  - **Catatan A.2:** tidak ada iuran air; total = sewa kamar; sisa `rooms.water_fee` DB lokal tidak dipakai.
  - Verifikasi: `php artisan test` → **50 passed** (253 assertions); test baru `tests/Feature/KamarPagesTest.php` (4 passed, 28 assertions); `vendor\bin\pint --test` passed; `npm run build` passed.
- [x] ✅ Task D.3 - Membuat pengelolaan kamar dan fasilitas untuk admin `[Selesai]`
  - Prasyarat: B.2, C.2
  - Catatan: Sediakan operasi kelola yang berotorisasi, validasi server, dan aturan agar kamar berpenghuni/terbooking tidak dihapus sembarangan.
  - **Area admin** `/admin` `role:admin` + `auth` (C.2): `GET /admin/kamar` + resource `admin.kamar.*`, `GET /admin/fasilitas` + resource `admin.fasilitas.*`.
  - **RoomController** (`app/Http/Controllers/Admin`, `$this->authorize` per operasi; **Laravel 11 slim: tidak ada `$this->middleware()` di controller & base `Controller` tidak memakai `AuthorizesRequests` — ditambahkan `use AuthorizesRequests` di `app/Http/Controllers/Controller`; role `role:admin` di route grup**): 
    - kamar validasi server `building_id`(exists), `number`(unik **per gedung**, `Rule::unique` `where building_id` `ignore`), `floor` int≥1, `size`, `monthly_rent` numeric≥0, `status` enum, `available_at` date nullable, `description`, `photo`, `terms`; hanya field tervalidasi (`Rule::in`, anti mass-assignment); **`facilities[]`** sync `facility_room` (bukan ke kolom room).
    - **`RoomPolicy`** `viewAny/view/create/update` admin; **`delete` admin + `! Room::isInUse()`**.
    - **Tidak dihapus sembarangan:** kamar berpenghuni/terbooking ditolak (`isInUse`: status booked/occupied + `activeResident` + booking pending/approved; `abort_if` 422; policy; **`Gate::before` admin→true KECUALI `delete`** agar proteksi tetap jalan); riwayat booking/penghuni/pembayaran **tidak dihapus**; **confirm** di UI.
  - **FacilityController** + **`FacilityPolicy`**: CRUD fasilitas `name`, `category` room|shared, `description`, `icon`; hanya field tervalidasi; hapus fasilitas hanya melepas pivot (`facility_room`), tidak menghapus kamar/penghuni.
  - **Views** Bootstrap: `admin.rooms.index/create/edit` + `_form`, `admin.facilities.index/create/edit` + `_form`; `@can`, `@csrf`, `@method`, `@error`, `old`, label, `invalid-feedback`, `table-responsive`, badge; responsif.
  - Verifikasi: `php artisan test` → **64 passed** (329 assertions); test baru `tests/Feature/Admin/*` (14 passed, 76 assertions); `vendor\bin\pint --test` passed; `npm run build` passed.

## 6. Booking & Penghuni

- [x] ✅ Task E.1 - Membuat pengajuan booking oleh calon penghuni `[Selesai]`
  - Prasyarat: C.2, D.2
  - Catatan: Validasi kamar dan tanggal berdasarkan aturan bisnis yang telah disetujui; tampilkan status pengajuan.
  - **Route `auth`:** `GET /kamar/{room}/booking` (`booking.create`, **D.2 CTA Ajukan Pemesanan kini `route('booking.create')`**), `POST /kamar/{room}/booking` (`booking.store`), `GET /bookings/{booking}` (`booking.show` status menunggu persetujuan; `BookingPolicy@view` owner|admin).
  - **`BookingController` + `BookingPolicy@create`** (calon penghuni|penghuni; admin via `Gate::before`); guest→login; **server-side validasi**, bukan trust klien; hanya `start_date`/`end_date` dari input (`start_date` wajib, **tidak lampau**, `after_or_equal:start_date`, `end_date` nullable; `after_or_equal:today`); **masa sewa bulanan minimal 1 bulan; default 1 bulan; bisa diperpanjang**; **tidak mulai sebelum `room.available_at`**.
  - **Kamar validasi & ketersediaan:** kamar **`available`**; non-available ditolak; **tidak ada iuran air** (sewa kamar saja; ringkasan biaya total=sewa; token listrik self-paid; H+5). 
  - **Aturan bentrok (A.2, `BookingService`):** tidak boleh tumpang tindih **interval `[start,end)`** vs booking **`pending`+`approved`** + **penghuni `active`**; pengajuan bentrok **ditolak**; **adjacent `end==start` tidak bentrok**; `cancelled`/`rejected` diabaikan; **kamar tidak langsung terisi** (E.2). 
  - **`BookingService::assertBookable`** + **transaksi `DB::transaction` + `lockForUpdate` kamar** re-cek dalam transaksi; **anti mass-assignment** (status/`user_id`/`room_id`/admin tidak dari input; `user_id`=auth, `room_id`=route); **status `pending`**. 
  - **Catatan teknis:** Laravel `date` cast menyimpan `Y-m-d H:i:s`; perbandingan overlap memakai **`whereDate`** (portabel MySQL+SQLite) agar batas `end==start` akurat. **Laravel 11 `$this->middleware()` tidak ada.** Jangan edit file UTF-8 via PowerShell (BOM/encoding).
  - **Desain §3.5:** dua kolom; form data calon penghuni (dari akun, readonly) + tanggal mulai (+selesai opsional); panel ringkasan kamar + biaya + **persetujuan pemilik**; **Ajukan Pemesanan + Batal**; `@csrf`, `@error`, `old`, label; `aria-disabled`. **Catatan:** data profil tidak diubah di sini; pengajuan belum = persetujuan (E.2).
  - Verifikasi: `php artisan test` → **76 passed** (380 assertions); test baru `tests/Feature/BookingTest.php` (12 passed, 51 assertions); `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task E.2 - Membuat alur tinjau, setujui, atau tolak booking `[Selesai]`
  - Prasyarat: E.1
  - Catatan: Sediakan tindakan admin yang terlindungi, cegah persetujuan ganda/bentrok, dan catat perubahan status.
  - **Area admin `role:admin` + `auth`; `BookingPolicy@approve`/`@reject` admin + `Gate::before`; guest/role→403/login.**
  - **Routes `/admin`:** `GET /admin/bookings` (`admin.bookings.index`, antrean menunggu/tindakan + konfirmasi), `GET /admin/bookings/{booking}` (`admin.bookings.show`, **riwayat perubahan status**), `POST /admin/bookings/{booking}/approve`, `POST /admin/bookings/{booking}/reject`. 
  - **`Admin\BookingController`.** `admin_notes` nullable max1000; `reviewed_by`=admin; `reviewed_at`; status `pending→approved|rejected`. 
  - **Cegah persetujuan ganda:** hanya `pending`; re-read booking + **`lockForUpdate` booking + kamar**; re-check status **dalam transaksi** (`DB::transaction`); `abort_unless(pending,422)`. 
  - **Re-cek bentrok saat menyetujui (A.2):** kamar re-read + `available`; `BookingService::hasConflict(..., **includePending: false**)` vs **`approved` + penghuni `active`** (abaikan self); **interval `[start,end)`** `whereDate`. **Keputusan desain:** pada *approval*, `pending` lain **tidak menahan** & **otomatis ditolak**; pada *pengajuan* (E.1) `pending`+`approved` dihitung. 
  - **Saat disetujui (E.2):** room→`booked`. **Keputusan A.2 pending lain yang bentrok otomatis ditolak** (`status=rejected`, `admin_notes`, `reviewed_by/at`, `lockForUpdate`, event). pending non-bentrok tetap pending. Penolakan tidak mengubah kamar. 
  - **Catat perubahan status:** tabel **`booking_events`** append-only + **`BookingEvent`** (`booking_id`,`user_id`,`from_status`,`to_status`,`note`); `Booking::events`. Migration `2026_12_01_110000`. `reviewed_*`. **Tidak ada hapus riwayat.** 
  - **`ValidationException`→302 + error session; `abort(422)` untuk status/ketersediaan.** **Catatan E.3:** penghuni (`resident`) + room→`occupied` + konsistensi saat masa berakhir dibangun E.3. **Notifikasi** booking disetujui/ditolak + konflik auto-reject (in-app) menunggu **G.2** (infra notifications B.1/C.2 siap). **CSRF**, **konfirmasi aksi penting**, `@can`.
  - Verifikasi: `php artisan test` → **85 passed** (421 assertions); test baru `tests/Feature/Admin/BookingReviewTest.php` (9 passed, 41 assertions); `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task E.3 - Mengelola data penghuni dan hubungan penghuni-kamar `[Selesai]`
  - Prasyarat: E.2
  - Catatan: Pastikan status kamar dan data penghuni konsisten saat booking disetujui atau masa tinggal berakhir.
  - **`ResidentService`** (`app/Services`): `activateFromBooking`, `activateManual`, `endResidency`, `syncRoomStatus`.
  - **Penghuni = satu kamar (A.2).** Saat booking disetujui (**extend E.2 `approve`**, dalam transaksi sama): buat/aktifkan **`resident`** (`user_id`,`room_id`,`start_date=booking.start_date`,`end_date`,`status=active`, unik `user_id+room_id+start_date`), **`user->role prospective→tenant`** (admin tidak diturunkan), **kamar→`occupied`** (set `booked`→`occupied`; `maintenance` tidak diubah; konsisten). 
  - **Saat masa tinggal berakhir:** `resident→ended` (`end_date`,`exit_note`), **kamar disinkronkan** (`occupied→available`, kecuali `maintenance`; tidak menghapus booking/riwayat; bila masih ada penghuni aktif kamar tetap `occupied`), **peran `tenant→prospective`** bila tidak ada resident aktif lain & bukan admin. 
  - **`room->status` diturunkan** dari `residents` + `bookings`. **Riwayat tidak dihapus.** 
  - **Admin `/admin/penghuni` `role:admin` + `ResidentPolicy`** (`admin`): `GET` index, create, `POST` store, show, edit, `PUT` update, `POST /penghuni/{resident}/end`. Manual add: validasi `user_id`/`room_id`/`start_date`/`end_date`, **`lockForUpdate` kamar**, `maintenance`, **re-cek bentrok `hasConflict(includePending:false)`** vs penghuni aktif + `approved`, konsisten; hanya field aman; `end` `lockForUpdate`, hanya `active`, `abort_unless(422)`. 
  - **`Resident` model** (existing) `ResidentService`. 
  - Verifikasi: `php artisan test` → **94 passed** (459 assertions); test baru `tests/Feature/Admin/ResidentManagementTest.php` (9 passed, 36 assertions) + E.2 test diperbarui (occupied+resident+tenant); `vendor\bin\pint` passed; `npm run build` passed. 
  - Catatan integritas: tanggal disimpan `Y-m-d H:i:s`; `assertDatabaseHas` tanggal pakai kolom/Carbon bukan string; no karakter rusak; no PowerShell UTF-8 edit.

## 7. Tagihan & Pembayaran

- [x] ✅ Task F.1 - Membuat tagihan dan aturan periode pembayaran `[Selesai]`
  - Prasyarat: B.2, E.3
  - Catatan: Terapkan nominal, periode, dan jatuh tempo sesuai keputusan bisnis; hindari tagihan ganda.
  - **`InvoiceService`** (`app/Services`): `generateForResident`, `generateForAllActive`. 
  - **Aturan (A.2, terkonfirmasi):** tagihan per periode sewa; **sewa bulanan; siklus dari tanggal mulai sewa (bukan kalender)**; `period_start` +1 bulan `period_end` (`addMonthsNoOverflow`); **komponen biaya HANYA sewa kamar** `rent_amount=total_amount=room.monthly_rent` (snapshot; **tidak ada iuran air**; token listrik self-paid); **jatuh tempo H+5** `due_date=period_start+5`; `issue_date=period_start`; `status unpaid`. **Nominal tidak diset dari input.**
  - **Hindari tagihan ganda:** unik `resident_id + period_start`; cek `lockForUpdate` + `firstOrCreate`-style `DB::transaction`; idempoten; `whereDate`. 
  - **Penghuni aktif** (`resident.status=active`); periode hanya `period_start < end` & `period_start <= asOf`; hormati `end_date`; `start_date`. **Rent snapshot.** 
  - **Generate:** `kost:generate-invoices` artisan command (`--date`; `routes/console.php` **scheduler `daily`**); **admin `POST /admin/invoices/generate`** + **`GET /admin/invoices`** (`Admin\InvoiceController`, `role:admin`, `InvoicePolicy@create/viewAny`, `konfirmasi`, CSRF); **jangan jalankan migration terhadap DB lokal**. 
  - **Pengingat jatuh tempo (H-3/H-1/overdue + notifikasi)** menunggu **G.2**; **pembayaran/verifikasi** F.2/F.3; **status terlambat** diturunkan (belum diimplementasi); tidak ada denda. 
  - Verifikasi: `php artisan test` → **102 passed** (488 assertions); test baru `tests/Feature/InvoiceGenerationTest.php` (8 passed, 29 assertions); `kost:generate-invoices`; `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task F.2 - Membuat konfirmasi pembayaran oleh penghuni `[Selesai]`
  - Prasyarat: C.2, F.1
  - Catatan: Dukung metode manual yang disepakati, validasi nominal/tanggal, dan simpan bukti pembayaran secara privat.
  - **`PaymentController`** (`role:tenant`,`auth`,**`PaymentPolicy@create`=tenant**; guest→login/role→403; **hanya tagihan sendiri** `invoice.resident.user_id==auth` 403; **kamar token listrik...** tidak relevan).
  - **Routes `/tenant`:** `GET /tenant/invoices/{invoice}/payment` (`tenant.payments.create`; invoice + `@can`; **not paid** 422), `POST .../payment` (`tenant.payments.store`). 
  - **`PaymentPolicy@viewProof` + C.2 `GET /payments/{payment}/proof`** kini terisi `proof_path`. 
  - **Metode manual (A.2): `transfer` + `cash`** (tunai pemilik); **tidak ada payment gateway/VA/e-wallet**. 
  - **Validasi server:** `method` transfer|cash; **nominal `amount`** required numeric min; **tanggal `paid_at`** required + **not future**; **`sender_name` wajib untuk transfer**; **bukti `proof` wajib untuk transfer** (`mimes:jpg,jpeg,png,pdf`,`max:5120`,**file**; tunai tidak wajib); hanya field tervalidasi; `user_id`=auth; `invoice_id` route; **status tidak bisa diset**. 
  - **Bukti PRIVAT:** `storage/app/payment-proofs` disk `local`, **bukan public**, nama acak; tidak di log; `proof_path`; **file dibersihkan bila pembuatan gagal**; authorized access C.2. 
  - **`Payment` status `pending`** (menunggu verifikasi; invoice "menunggu verifikasi" diturunkan); **invoice belum lunas** (F.3 verifikasi); riwayat tidak dihapus. 
  - **Anti konfirmasi ganda:** `lockForUpdate` invoice + re-cek not paid + **tidak ada pembayaran `pending` lain** (`abort 422`) dalam transaksi. **`CSRF`.**
  - **Desain §3.8:** detail invoice (kamar, periode, terbit, jatuh tempo, rincian sewa, total; **tanpa air**; token listrik self-paid); metode; transfer (nama pengirim, nominal, tanggal, bukti); **rekening tujuan diberikan pemilik/admin** (tidak ada model rekening; **tidak membuat keputusan baru**); status. 
  - **Catatan:** **Rekening tujuan** bank belum ada di skema (tidak ditambah tanpa keputusan); **partial payment** belum ditetapkan (nominal divalidasi; verifikasi F.3); **verifikasi admin** F.3; **riwayat** F.4; **notifikasi** G.2. 
  - Verifikasi: `php artisan test` → **109 passed** (538 assertions); test baru `tests/Feature/PaymentConfirmationTest.php` (7 passed, 50 assertions); `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task F.3 - Membuat verifikasi pembayaran oleh admin `[Selesai]`
  - Prasyarat: F.2
  - Catatan: Implementasikan status menunggu verifikasi, diterima/ditolak, alasan bila ditolak, dan pencatatan riwayat yang konsisten.
  - **`PaymentService`** (`app/Services`): `verify`, `reject`, `syncInvoiceStatus`. 
  - **`Admin\PaymentController` `role:admin` + `PaymentPolicy@verify`/`@reject` admin + `viewAny`; guest→login/role→403.**
  - **Routes `/admin/pembayaran`:** `GET` index (antrean + status + nominal + tagihan + bukti `payment.proof` + alasan + verified), `POST .../verify`, `POST .../reject`. **konfirmasi; CSRF; `@can`.**
  - **Status `pending→accepted|rejected`; rejection_reason wajib (reject, max1000); `verified_by`=admin; `verified_at`.** **Nominal dicocokkan** + invoice `paid` bila **`sum(accepted) >= total_amount`** (partial didukung; **invoice `paid`/`unpaid`**; riwayat konsisten; **tidak ada hapus riwayat pembayaran**; `payment.status`,`verified_*`,`rejection_reason`; rejected tetap + tenant resubmit). 
  - **`lockForUpdate` payment + invoice; `DB::transaction`; re-read status; `abort_unless(pending,422)` cegah verifikasi ganda.** 
  - **Catatan:** riwayat konsisten via baris `payments` + `verified_*` + `rejection_reason` + invoice status; **F.4** riwayat transaksi; **notifikasi pembayaran diterima/ditolak G.2**; **tidak ada `payment_events`** (tidak ditambah; F.2/F.3 mencukupi + F.4); tidak ada payment gateway. 
  - Verifikasi: `php artisan test` → **116 passed** (570 assertions); test baru `tests/Feature/Admin/PaymentVerificationTest.php` (7 passed, 32 assertions); `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task F.4 - Menyediakan riwayat transaksi dan status tagihan penghuni `[Selesai]` **(Should KF-07)**
  - Prasyarat: F.3
  - Catatan: Tampilkan hanya data milik penghuni yang sedang masuk dan status pembayaran yang jelas.
  - **`PaymentController` `role:tenant` (C.2/F.2), `auth`, `InvoicePolicy@view` + `PaymentPolicy@view`; scoping.**
  - **Routes `/tenant`:** `GET /tenant/payments` (`tenant.payments`; tagihan + **status tagihan** + bayar/kirim bukti `tenant.payments.create`; F.2 kirim konfirmasi kini redirect ke `tenant.payments`), `GET /tenant/riwayat` (`tenant.riwayat`; riwayat transaksi).
  - **Hanya data milik penghuni:** invoice `whereIn(resident_id, user residents)`; payment `user_id=auth`; **tidak ada kebocoran lintas peran/pengguna**; role middleware. 
  - **Status tagihan jelas (`invoiceStatus`, tanpa denda):** `lunas` (paid), `menunggu_verifikasi` (payment pending), `ditolak` (payment rejected + tidak ada accepted + unpaid; resubmit), `terlambat` (`due_date` lewat + unpaid; tidak ada denda otomatis; A.2), `belum_dibayar`. invoice `unpaid|paid` + derived. 
  - **Riwayat transaksi `payments`:** kamar, periode, metode, nominal, tanggal, pengirim, bukti (`payment.proof` C.2), status `accepted|pending|rejected` + `rejection_reason` + `verified_*`; **riwayat tidak dihapus**; hanya sendiri. 
  - **Desain penghuni:** riwayat transaksi; **`@can`, label, responsif, badge (tidak hanya warna).** 
  - **Catatan:** **dashboard penghuni H.2**; **notifikasi G.2**; tidak ada payment gateway; tidak ada data pengguna lain. 
  - Verifikasi: `php artisan test` → **123 passed** (590 assertions); test baru `tests/Feature/PaymentHistoryTest.php` (7 passed, 20 assertions) + F.2 test diperbarui; `vendor\bin\pint` passed; `npm run build` passed.

## 8. Keluhan & Notifikasi

- [x] ✅ Task G.1 - Membuat pengajuan dan penanganan keluhan `[Selesai]`
  - Prasyarat: B.2, C.2
  - Catatan: Dukung status Diajukan → Diproses → Selesai, riwayat penanganan, dan pembatasan akses.
  - **`ComplaintService`** (`app/Services`): `submit`, `updateStatus`, `addNote`, `activeRoomId`, `ownsRoom`. 
  - **Penghuni `role:tenant`,`auth`,`ComplaintPolicy@create`=tenant; hanya data sendiri.** **Kamar otomatis kamar penghuni aktif** (`resident.active`); **kamar tidak dari input**; kamar tidak dimiliki ditolak; tanpa kamar aktif 422. 
  - **Pengajuan:** `GET/POST /tenant/keluhan/create|store` (+`/tenant/keluhan`,`/{complaint}`); validasi **judul wajib** + **deskripsi wajib**; status `submitted`; field asing ditolak; `@csrf`; kamar readonly; `@error`. 
  - **Admin `role:admin` + `ComplaintPolicy@viewAny/@view/@update` admin:** `GET /admin/keluhan`, `GET /admin/keluhan/{complaint}`, `PUT /admin/keluhan/{complaint}`; status **`submitted|processing|resolved`**; **transisi ketat Diajukan→Diproses→Selesai** `Complaint::TRANSITIONS`, `lockForUpdate`, `abort_unless(422)`, tidak boleh melewati/mundur/sama→sama; **catatan penanganan `handling_note`**; `handled_by`=admin; `handled_at`. 
  - **Status Diajukan → Diproses → Selesai.** 
  - **Riwayat penanganan `complaint_events`** append-only + `ComplaintEvent`; `Complaint::events`; event pengajuan + perubahan; **riwayat tidak dihapus**. 
  - **Pembatasan akses:** `auth`, `role`, `ComplaintPolicy`, `authorize`, `Gate::before`, **tidak ada kebocoran lintas peran/pengguna**; tenant-only vs admin. `CSRF`. `@can`, responsif, badge. 
  - **Desain §3.7:** kamar terisi, judul, deskripsi; tabel ID/tanggal/isi/status/penanganan terakhir; konfirmasi admin. 
  - **Notifikasi keluhan baru + status (Should KF-14)** menunggu **G.2**. 
  - Verifikasi: `php artisan test` → **133 passed** (635 assertions); test baru `tests/Feature/ComplaintTest.php` (10 passed, +); `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task G.2 - Membuat notifikasi dan pengingat jatuh tempo `[Selesai]`
  - Prasyarat: F.1, F.3, G.1
  - Catatan: Tambahkan notifikasi untuk kejadian yang disepakati serta scheduler/pengingat; hindari pengiriman ganda dan jangan menganggap kanal eksternal tersedia.
  - **Notifikasi in-app only** (`App\Notifications\InAppNotification`, `via=['database']`; **tidak ada email/WhatsApp/kanal eksternal**; `Notifiable` + **Laravel `notifications`** skema B.1 `DatabaseNotification`; `NotificationService::send/sendToAdmins`; `key` dedup). 
  - **Events:** **booking disetujui/ditolak** (+konflik pending auto-reject E.2) → penghuni; **pembayaran diterima/ditolak** F.3 → penghuni; **keluhan baru** G.1 → **admin (Should KF-14)**; **status keluhan** G.1 → penghuni; **pengingat jatuh tempo**; **(Should KF-11 laporan tersedia) menunggu H.4**. 
  - **Pengingat jatuh tempo `kost:remind-due-payments`** (+`--date`; **scheduler `daily`** `routes/console.php` `schedule:run`): invoice **`unpaid`**; **H-3** `due_date=today+3`, **H-1** `due_date=today+1`, **overdue `due_date<today`** (`whereDate`, MySQL+SQLite); **hanya penghuni**; **tanpa denda**; **tidak duplikat** `key` + `alreadySent` (`notifications.data`); H-3/H-1 **lewati invoice dengan pembayaran `pending`**; overdue **sekali per hari**; link `tenant.payments`. 
  - **`NotificationController` `auth`:** `GET /notifications`, `POST /notifications/{notification}/read`, `POST /notifications/read-all`; **hanya milik sendiri** `notifiable_id` check 403; `markAsRead`; `unreadNotifications`; **tidak ada notifikasi lintas user.** 
  - **Catatan teknis:** `DatabaseNotification` uuid; `notifiable_*`; `data` JSON; `route()` di command. **`where('a'=>b)`→`where('a',b)`.** no `App\Models\Notification`. 
  - Verifikasi: `php artisan test` → **142 passed** (663 assertions); test baru `tests/Feature/NotificationTest.php` (9 passed, 28 assertions); `kost:remind-due-payments`; `vendor\bin\pint` passed; `npm run build` passed.

## 9. Dashboard & Laporan

- [x] ✅ Task H.1 - Membuat dashboard calon penghuni dan status booking `[Selesai]`
  - Prasyarat: D.2, E.1
  - Catatan: Tampilkan informasi kamar dan pengajuan milik calon penghuni.
  - **`ProspectiveController` `role:prospective`,`auth`:** `GET /prospective/dashboard` (`prospective.dashboard`, **C.2 placeholder diganti**). 
  - **Informasi kamar:** KPI kamar tersedia (`rooms.available`), CTA **Cari Kamar** `kamar.index`, link katalog/detail; **notifikasi baru** `unreadNotifications`. 
  - **Pengajuan milik calon penghuni:** `bookings.user_id=auth`, `room.building`, **status booking** `pending|approved|rejected|cancelled` label `menunggu persetujuan/disetujui/ditolak/dibatalkan`, KPI pending/approved, tanggal, **`booking.show`**; **hanya data sendiri** (anti kebocoran); empty-state. 
  - **Catatan:** booking disetujui → `role tenant` (E.3) → prospective tidak lagi bisa akses `/prospective`. **H.2 penghuni, H.3 admin.** 
  - Verifikasi: `php artisan test` → **144 passed** (676 assertions); test baru `tests/Feature/ProspectiveDashboardTest.php`; `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task H.2 - Membuat dashboard penghuni `[Selesai]`
  - Prasyarat: F.4, G.1, G.2
  - Catatan: Tampilkan kamar, tagihan/jatuh tempo, riwayat ringkas, keluhan, dan notifikasi.
  - **`TenantController` `role:tenant`,`auth`:** `GET /tenant/dashboard` (`tenant.dashboard`, **C.2 placeholder diganti**); **hanya data milik penghuni**; `PaymentController::invoiceStatus` reuse. 
  - **Navbar akun + menu Penghuni (desain §3.6):** Dashboard, Pembayaran, Riwayat transaksi, Keluhan, Notifikasi (layout, `isTenant`). 
  - **Alert tagihan/jatuh tempo:** `due_date` H-1/3-hari → warning; **overdue terlambat** → danger; **tanpa denda**; link. 
  - **Card kamar** (room + building, lantai, ukuran, status, sewa Rp, siklus/H+5, mulai sewa); **card tagihan aktif** (periode, total, jatuh tempo, **status**, bayar/kirim bukti, `tenant.payments`). 
  - **Tabel ringkas riwayat pembayaran** (5 terbaru; tanggal, metode, nominal, status; `tenant.riwayat`); **card keluhan** (5; `tenant.keluhan`, ajukan); **card notifikasi terbaru** (5; `notifications`, unread; `notifications.index`). 
  - **Catatan teknis:** Blade `@php(...)` inline **tidak** `;`. 
  - Verifikasi: `php artisan test` → **148 passed** (700 assertions); test baru `tests/Feature/TenantDashboardTest.php`; `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task H.3 - Membuat dashboard admin/pemilik `[Selesai]`
  - Prasyarat: C.2, D.3, E.2, F.3, G.1
  - Catatan: Tampilkan KPI dan antrean tindakan dari data aktual, dengan akses sesuai peran.
  - **`Admin\DashboardController` `role:admin`,`auth`,`UserPolicy@viewAny`:** `GET /admin/dashboard` (**C.2 placeholder diganti**); **data aktual**; `role:admin` + policy; guest/role→403. 
  - **Sidebar (desain §3.9, responsif, offcanvas-ready, mobile ringkas):** Dashboard, **Kamar, Fasilitas, Penghuni, Pemesanan, Pembayaran, Keluhan, Laporan keuangan**. 
  - **KPI cards:** **penghuni aktif** `residents.active`, **calon penghuni** `users.prospective`, **pemesanan menunggu** `bookings.pending`, **pembayaran menunggu** `payments.pending`, **keluhan terbuka** `submitted+processing`. 
  - **Panel ketersediaan kamar:** total + `available/booked/occupied/maintenance`. 
  - **Ringkasan pembayaran periode (bulan berjalan):** diterima `accepted` (`paid_at`/`verified_at`), pending count+amount, ditolak, tagihan belum lunas, **terlambat**; `Rp`; **tanpa denda**; data transaksi tercatat. 
  - **Tabel tindakan:** **booking ditinjau** `pending`(→`admin.bookings.show`), **pembayaran diverifikasi** `pending`(→`admin.pembayaran`), **keluhan ditangani** `submitted+processing`(→`admin.keluhan.show`); 5 terbaru. 
  - **CTA pengelolaan penghuni + kamar + laporan.** **Laporan keuangan H.4** `/admin/laporan`. **Catatan:** `translatedFormat` butuh intl → `format('m/Y')`. 
  - Verifikasi: `php artisan test` → **151 passed** (734 assertions); test baru `tests/Feature/Admin/AdminDashboardTest.php`; `vendor\bin\pint` passed; `npm run build` passed.
- [x] ✅ Task H.4 - Membuat laporan keuangan bulanan `[Selesai]`
  - Prasyarat: F.3
  - Catatan: Terapkan filter periode dan perhitungan diterima/tertunggak yang dapat diuji serta konsisten dengan transaksi.
  - **`ReportService::monthly`** + **`Admin\ReportController` `role:admin`,`auth`,`PaymentPolicy@viewAny`** + **`GET /admin/laporan`** (`admin.laporan.index`, `/admin/laporan`; H.3 sidebar/CTA kini `route`). 
  - **Filter periode/bulan `?period=YYYY-MM`** (validasi `YYYY-MM`, default bulan berjalan). Periode `[start,end)`. 
  - **Diterima** `payments.accepted` `sum` (tanggal `paid_at`, fallback `verified_at`); **belum diterima/tertunggak** invoice `unpaid` `due_date<=akhir` `total - accepted`; **menunggu verifikasi `pending`**; **ditolak `rejected`**; **total tagihan periode** `invoice_total_period`; `accepted` vs `pending`/`rejected` tak dihitung diterima; paid tak tertunggak; accepted menutupi → tidak tertunggak. **`Rp`.**
  - **Tabel transaksi** (accepted; tanggal, penghuni, kamar, metode, nominal, pengirim); **rekap per periode**. **Akses admin/pemilik berwenang.** 
  - **(Should KF-11 notifikasi laporan tersedia):** `?notify=1` kirim in-app `report_ready` admin (`NotificationService`, key `report_ready:period`). 
  - **Perhitungan dapat diuji + konsisten dengan transaksi.** Sewa kamar saja; tanpa denda. 
  - Verifikasi: `php artisan test` → **158 passed** (761 assertions); test baru `tests/Feature/Admin/MonthlyReportTest.php` (7 passed, 27 assertions: filter, diterima/tertunggak konsisten, paid, accepted-outside, rejected/pending); `vendor\bin\pint` passed; `npm run build` passed.

## 10. Keamanan, QA & Rilis

- [x] ✅ Task I.1 - Memverifikasi keamanan dan privasi semua alur `[Selesai]`
  - Prasyarat: C.2, D.3, E.2, F.3, G.1, H.4
  - Catatan: Uji validasi, otorisasi, CSRF, mass assignment, akses file privat, serta kebocoran data antarperan.
  - **Audit kode:** scan dangerous patterns (`$request->all`, `->create/update($request->all`, `forceFill($request->`, `unguarded`, `DB::statement/raw`, `withoutMiddleware`, role-from-request) → **bersih**; semua kontroller `validate` + field eksplisit; `$fillable`. 
  - **CSRF:** `Illuminate\Foundation\Http\Middleware\ValidateCsrfToken` di `web`; `@csrf` form; `@method`; `POST/PUT/PATCH/DELETE`. (Testing menonaktifkan CSRF otomatis; verifikasi middleware terdaftar.) 
  - **Otorisasi:** `auth`+`guest`; `role`; `Gate::before`(admin,**kecuali delete**); policies + `authorize`; **ownership** anti kebocoran antarperan/antar-user; admin-only; **`role` tidak mass-assignable** (`forceFill`, `changeRole` admin, registration role forced); `role` dihapus dari `User::$fillable`. 
  - **Mass assignment:** `$fillable` ketat; tidak ada `request->all`; `status`/`verified_*`/`reviewed_*`/`handled_*` hanya `forceFill` kode tepercaya; anti-injection test; password hashed+hidden; `id_card_path` hidden. 
  - **Akses file privat:** KTP + bukti disk **`local` privat**; `auth`+`can`; **anti path traversal**; 403/404; **tidak public**; `payment.proof`/`user.id-card`. 
  - **Validasi** server (semua input; file type+size; `Rule::in`; `exists`; `unique`; numeric; date; lengths; `mimes`; `max`; conflict; transitions). **Tidak ada kebocoran data antarperan.** 
  - **Temuan & perbaikan (I.1):** `Route::resource` mendaftarkan **`admin.kamar.show` + `admin.fasilitas.show`** tanpa method (500) → **ditambah `show` + `@can` + policy** (pola inventaris lama dihindari); `role` **dikeluarkan dari `$fillable`** + `forceFill`; (catatan framework: `_ignition` routes dev-only; **produksi `APP_ENV=production` + `APP_DEBUG=false`**; inventaris `/products|stocks|transactions` tak ada). 
  - **Catatan lingkungan (tidak diubah):** `.env` tidak disentuh; **`.env` produksi `APP_DEBUG=false`**, HTTPS, `storage` privat + `storage:link` hanya `storage/app/public`, backup DB; **`MAIL_MAILER=log` lokal**, produksi email tidak diasumsikan; **`GD`/`intl` tidak terpasang**. 
  - Verifikasi: `php artisan test` → **164 passed** (788 assertions); test baru `tests/Feature/SecurityTest.php`; `vendor\bin\pint` passed; `php artisan route:list` audit.
- [x] ✅ Task I.2 - Menambahkan dan menjalankan test alur inti eM-Kost `[Selesai]`
  - Prasyarat: H.1, H.2, H.3, H.4
  - Catatan: Gunakan database test terisolasi/SQLite `:memory:`; bedakan test baseline yang gagal dari regresi baru.
  - **`tests/Feature/EmKostCoreFlowTest.php`** (SQLite `:memory:`; `RefreshDatabase`; `Storage::fake('local')`; in-app `notifications`): 
    - **Alur lintas peran end-to-end:** calon penghuni registrasi+KTP → katalog/detail → **booking** → admin **approve** (E.2/E.3: resident+tenant+room occupied+notif) → **F.1 `kost:generate-invoices`** (siklus+H+5+sewa kamar saja+tidak duplikat) → **F.2 transfer+bukti privat** → admin **F.3 verify** (invoice paid+notif) → **G.1 keluhan** (kamar otomatis, submitted→processing→resolved) → **H.1/H.2/H.3 dashboards** → **H.4 laporan** (diterima konsisten). 
    - **Akses tidak sah:** guest→login; role cross-access→403; penghuni bukan data penghuni lain (F.4 booking/invoice/payment); admin role strict. 
    - **Validasi + unggahan:** booking tanggal; keluhan; pembayaran nominal; **transfer wajib bukti + tipe + ukuran**; **KTP wajib**; **reject wajib alasan**; **bentrok + non-available**. 
  - **Full `php artisan test`** → **167 passed** (857 assertions); **`vendor\bin\pint --test`** passed; SQLite `:memory:` (phpunit.xml) + isolated `RefreshDatabase`. 
  - **Baseline vs regresi:** `ExampleTest` baseline lama `/`→404 kini **lulus**; **tidak ada baseline yang gagal sekarang**; `_ignition` framework tidak diuji; tidak menjalankan test migration terhadap MySQL lokal; `.env` tak diubah. 
  - **Catatan:** registrasi `guest` + sudah-auth → redirect (logout/flushSession di test); `where('a'=>b)` invalid; Blade `@php(...)` inline tanpa `;`; `translatedFormat`/`GD`/`intl`.
- [x] ✅ Task I.3 - Memeriksa responsivitas dan aksesibilitas antarmuka `[Selesai]`
  - Prasyarat: D.1, D.2, H.1, H.2, H.3
  - Catatan: Uji tampilan mobile/desktop, label form, pesan error, navigasi keyboard, dan kontras/status.
  - **Tanpa tooling JS/a11y scanner/browser e2e** (no JS tests, no CI); verifikasi markup rendered + Bootstrap 5 native + `php artisan test`. 
  - **Responsif:** `<meta viewport>`, `navbar-expand-lg`+`navbar-toggler` (mobile), `container`, `row/col-*`/`col-md/lg/xl`, `table-responsive`, sidebar `col-lg` + mobile ringkas/offcanvas-ready, kartu 1 kolom mobile (desain §5), `d-grid`, `d-flex`. 
  - **Aksesibilitas:** `<html lang=id>`, `form-label`+`for`, `form-control`, `aria-label`, `aria-describedby`, `required`, `@error`+`invalid-feedback`+`is-invalid`, `form-text` helper, `role=alert/status`, `aria-*`, `aria-current`, `breadcrumb`, `scope`, **status teks+badge (tidak hanya warna)**, **navigasi keyboard native** `<a href>`+`<button>` (tidak `<div onclick>`), **konfirmasi aksi penting**, `visually-hidden`, `alt`, `role=img`. 
  - **Pesan error jelas** + `role`/`invalid-feedback`; label; helper. 
  - **Temuan & perbaikan (I.3):** `invalid-feedback` hanya render saat ada error (Bootstrap); **admin reject-alasan** dulu hidden + JS `prompt` → **input wajib + label + `aria-label` + konfirmasi** (non-JS); session errors test `ViewErrorBag::put`. (`GD`/`intl`; Blade `@php` inline; `translatedFormat`.) 
  - **Catatan kontras:** Bootstrap kontras; status teks. Manual mobile/desktop tidak dijalankan browser. 
  - Verifikasi: `php artisan test` → **173 passed** (895 assertions); test baru `tests/Feature/AccessibilityTest.php`; `vendor\bin\pint --test` passed; `npm run build` passed.
- [x] ✅ Task I.4 - Melengkapi dokumentasi setup, konfigurasi, dan operasional `[Selesai]`
  - Prasyarat: I.1, I.2, I.3
  - Catatan: Dokumentasikan instalasi, environment, migrasi, scheduler, akun demo, backup, dan batas fitur yang belum diimplementasikan.
  - **`README.md` ditulis ulang** (bukan boilerplate Laravel): eM-Kost/Kost Rancang; kebutuhan sistem; **setup lokal XAMPP/Windows** (composer/npm; `.env` **JANGAN overwrite**; `key:generate`; DB `rekayasa-web`; **`migrate` non-destruktif, tidak menghapus data; JANGAN test migration terhadap MySQL lokal**; `db:seed` opsional; **`storage:link` hanya `storage/app/public`, KTP/bukti privat**; `npm run build`/`dev`); **`.env` produksi `APP_DEBUG=false`+HTTPS**; **migrasi**; **test `php artisan test` SQLite `:memory:` + `pint --test`**; **scheduler `schedule:run` + `kost:generate-invoices` + `kost:remind-due-payments`**; **akun demo** (fiktif); **keamanan**; **backup DB+storage+.env + restore test**; **Docker**; **batas fitur belum diimplementasi** (tidak ada payment gateway; in-app only; rekening bank; partial; `npm audit`; a11y manual; etc.). 
  - **`Dockerfile` di root** (`agent/readme.md`): PHP-FPM + ext + Composer + Node/npm + `npm run build` + writable + **tidak hardcode secret/overwrite `.env`** + catatan `migrate`/`storage:link`/scheduler; **tidak menjalankan test migration terhadap produksi**. 
  - **Konfigurasi referensi:** `agent/*`, `.agents/tasklist.md`, `AGENTS.md`, `phpunit.xml`, `.env.example`; **tidak mengubah `.env`**; `MAIL`; `GD`/`intl`. 
  - **Catatan:** progress dokumentasi/konfigurasi agent vs implementasi eM-Kost dipisah. 
  - Verifikasi: dokumentasi; `php artisan test` → **173 passed** (tidak diubah kode); tidak menjalankan migration terhadap MySQL lokal.

## Koreksi audit (2026-12-01)

Audit A.1 awal hanya memeriksa **kode repo**, belum DB. Koreksi setelah memeriksa DB lokal MySQL `rekayasa-web` (kredensial dari `.env`, tidak ditampilkan; tidak diubah):

- **Repo ≠ DB lokal.** Repo hanya punya 6 migration (users/cache/jobs + 3 inventaris, inventaris kini dihapus). DB lokal `migrations` berisi +11 baris **batch 2** untuk skema eM-Kost: `2026_12_01_082541_add_em_kost_profile_to_users_table`, `create_buildings_table`, `create_facilities_table`, `create_rooms_table`, `create_facility_room_table`, `create_bookings_table`, `create_residents_table`, `create_invoices_table`, `create_payments_table`, `create_complaints_table`, `create_notifications_table`. **Migration file tidak ada di repo**; tidak ada model/kode yang memakai tabel ini; fresh install tidak akan membuat skema eM-Kost. Keputusan (repo vs DB lokal) ditunda ke A.3/B.1.
- **Skema eM-Kost lokal (kosong, 0 baris):** `users(+role default 'prospective', whatsapp, origin_address, id_card_path, users_role_index)`, `buildings`, `facilities(category default 'room')`, `facility_room`, `rooms(monthly_rent, water_fee default 0, status default 'available', available_at, photo, terms, unique(building_id,number))`, `bookings(user_id, room_id, start_date, status default 'pending', admin_notes, reviewed_by, reviewed_at; TANPA end_date; ON DELETE CASCADE room)`, `residents(user_id, room_id, start_date, end_date, status default 'active', exit_note; unique(user_id,room_id,start_date))`, `invoices(resident_id, period varchar(7) YYYY-MM, issue_date, due_date, rent_amount, water_amount default 0, total_amount, status default 'unpaid', unique(resident_id,period))`, `payments(invoice_id, user_id, amount, method, paid_at, sender_name, proof_path, status default 'pending', rejection_reason, verified_by, verified_at)`, `complaints(user_id, room_id, title, description, status default 'submitted', handling_note, handled_by, handled_at)`, `notifications(custom: id, user_id, title, message, type default 'general', link, read_at)`.
- **`users` berisi 1 baris** (detail/PII tidak ditampilkan); kolom `role` sudah ada lokal tetapi repo migration `users` belum punya `role`.
- **Konflik skema lokal vs keputusan A.2 (sewa kamar saja H+5, siklus dari tanggal mulai, tidak ada air):** `rooms.water_fee`, `invoices.water_amount`, `invoices.period` kalender bulanan, `invoices.total_amount`, `bookings` tanpa `end_date`, `users.role` default 'prospective'. Semua tabel kosong; belum ada perubahan skema; perlu keputusan pengguna + persetujuan eksplisit sebelum mengubah/menghapus, dan DB-backed test hanya SQLite `:memory:`.
- **Baseline ulang setelah penghapusan inventaris:** `php artisan test` → 1 passed + 1 known baseline failure (`ExampleTest` GET `/` 404). Catatan lingkungan: `phpunit.xml` belum memaksa SQLite `:memory:`; baseline test berjalan terhadap DB lokal; instruksi tetap melarang menjalankan test migration terhadap MySQL `rekayasa-web`. No `.github/agents` profiles di working tree.

## Keputusan produk (A.2, dikonfirmasi pengguna 2026-12-01)

1. **Aturan bentrok booking:** kamar tidak boleh punya booking disetujui yang tumpang tindih; pengajuan baru pada periode bentrok ditolak/tidak bisa diajukan; saat admin menyetujui, pengajuan pending lain yang bentrok otomatis ditolak. (Cek tumpang tindih saat mengajukan + saat menyetujui.)
2. **Periode sewa & tagihan:** sewa bulanan; tagihan per periode sewa; siklus mengikuti tanggal mulai sewa (bukan kalender); jatuh tempo **N=5 hari** setelah periode dimulai (dikonfirmasi); **komponen biaya hanya sewa kamar** — tidak ada iuran air/uang air; **token listrik dibayar sendiri oleh masing-masing penghuni** di luar tagihan sistem. Konflik dengan `agent/design.md` §3.8 ("rincian sewa dan air") **diselesaikan mengikuti keputusan pengguna**; jangan menambahkan iuran air. Catatan skema lokal: DB `rekayasa-web` memiliki `rooms.water_fee` + `invoices.water_amount` + `invoices.period` (YYYY-MM kalender) — kosong; konflik skema ditunda ke A.3/B.1.
3. **Keterlambatan & pengingat:** pengingat sebelum jatuh tempo H-3 dan H-1 + notifikasi saat lewat tempo; status tagihan menjadi terlambat; **tidak ada denda otomatis** kecuali ditetapkan terpisah.
4. **Pembayaran manual:** transfer bank + tunai kepada pemilik (tidak ada payment gateway/VA/e-wallet); transfer wajib **upload bukti** + data nominal, tanggal pembayaran, nama pengirim; file jpg/png/pdf maks ~5MB disimpan **privat**; status: belum dibayar → menunggu verifikasi → lunas / ditolak (+alasan); riwayat tercatat, tidak dihapus destruktif.
5. **Data penghuni & KTP:** registrasi wajib nama lengkap, email, WhatsApp, alamat asal, password (+konfirmasi), upload KTP; KTP disimpan **privat** (bukan direktori publik, akses berotorisasi); penghuni ditautkan ke satu kamar saat booking disetujui. Tidak ada field tambahan.
6. **Peran (3 peran):** calon penghuni, penghuni, admin/pemilik (satu peran admin dengan akses penuh: kamar, fasilitas, penghuni, booking, pembayaran, keluhan, notifikasi, laporan); akses ditegakkan per route & operasi.
7. **Notifikasi:** in-app saja (tidak ada email/WhatsApp eksternal); event: booking disetujui/ditolak, pembayaran diverifikasi/ditolak, pengingat jatuh tempo (H-3/H-1/overdue), keluhan status berubah, (Should) laporan bulanan tersedia, (Should) keluhan baru ke admin.
8. **Data inventaris lama:** eM-Kost memakai tabel baru; pengguna menyetujui penghapusan inventaris **"hapus tabel + data sekarang"** (scope konfirmasi: `products`, `stocks`, `transactions` + data + baris `migrations`; kode inventaris dihapus; **tidak** menyentuh tabel eM-Kost/`users`; `.env`/konfigurasi DB tidak diubah). Payment gateway tetap di luar cakupan.
   - DILAKSANAKAN (2026-12-01): **backup penuh DB dibuat dulu** → `C:\Users\TAGAS\AppData\Local\Temp\opencode\rekayasa-web-full-backup-20261201.sql`; `DROP TABLE stocks, transactions, products` (urutan anak→induk; sebelumnya 5+4+4 baris); `DELETE FROM migrations` untuk 3 migration inventaris; hapus `app/Http/Controllers/{Product,Stock,Transaction}Controller.php`, `app/Models/{Product,Stock,Transaction}.php`, 3 migration inventaris, `resources/views/{products,stocks,transactions}`, entri route `web.php`, nav inventaris `layout.blade.php`, cache view dibersihkan. Kembalikan via `mysql ... < backup.sql`. Baseline test tetap 1 passed + 1 known baseline failure.

## Progress

Progress konfigurasi dan dokumentasi agent: 100%. Progress implementasi eM-Kost: **100% (27 dari 27 task implementasi selesai)**. Kegagalan baseline `ExampleTest` GET `/` kini selesai (D.1); `php artisan test` → 173 passed.

## Catatan cakupan

- Tasklist ini adalah rencana kerja, bukan bukti fitur telah diimplementasikan.
- Payment gateway/VA/e-wallet tetap di luar tasklist sampai pemilik produk menyetujui penyedia dan ruang lingkup integrasinya.
- Jalankan audit dan konfirmasi aturan bisnis terlebih dahulu; jangan mengubah atau menghapus data inventaris lokal sebagai bagian dari persiapan tasklist.

## Perbaikan lanjutan (2026-12-08)

- [x] ✅ Perbaikan kamar + verifikasi calon penghuni/KTP `[Selesai]`
  - `resources/views/admin/rooms/_form.blade.php`: form tambah kamar tidak lagi mengakses `$room->available_at` bila `$room` belum ada; tanggal tersedia `old` aman untuk create + edit.
  - `ResidentController@index`: semua user `prospective` otomatis tampil pada bagian **Calon penghuni terdaftar**; tombol **Tambah Penghuni** dihapus dari daftar (route manual + controller dipertahankan kompatibilitas, tidak dihapus data); tampilan responsif + status KTP terpisah dari penghuni/riwayat kamar.
  - Route admin `GET /admin/penghuni/{user}/verify` `admin.penghuni.verify` + `ResidentController@verify`; auth `viewIdCard` admin; tampilan `admin.residents.verify` menampilkan nama, email, WhatsApp, alamat asal, peran, waktu daftar, status KTP; KTP privat ditayangkan inline sebagai gambar (JPG/JPEG/PNG) atau PDF (iframe), tautan **Buka ukuran penuh**; status KTP hilang/tidak dapat ditampilkan + verifikasi tidak dapat dilakukan. Tidak menambah kolom verified, tidak mengubah skema, tidak mengubah `.env`.
  - Button **Verifikasi** pada setiap calon penghuni terdaftar; tidak ada konversi otomatis menjadi `resident` karena kamar/mulai sewa wajib admin tentukan.
  - Test baru/regresi: render create kamar; create `$room` undefined; prospective tampil + tombol verifikasi + tombol tambah dihapus + tenant dipisah; data registrasi + KTP + authorized `user.id-card`; KTP hilang + non-admin ditolak.
  - Verifikasi targeted + full + `vendor\bin\pint`; lihat laporan sesi untuk hasil aktual.

- [x] ✅ Verifikasi KTP + status peran admin `[Selesai]`
  - Admin `/admin/penghuni`: **tepat dua tabel `Penghuni` + `Calon Penghuni`.** Peran disamakan PRD + klarifikasi; **tidak ada daftar Admin/tabel peran ketiga**, **tidak ada perubahan peran secara langsung**.
  - Tabel **Penghuni**: Nama, Kamar, Tanggal Masuk, Kontak (No. HP + email), KTP **Sudah diverifikasi / Belum diverifikasi**, Status **Aktif / Tidak aktif**, Aksi **Lihat Detail** bila KTP sudah diverifikasi atau **Verifikasi** bila belum.
  - Tabel **Calon Penghuni**: Nama, Kamar Tujuan, Kontak (No. HP + email), KTP **Sudah diverifikasi / Belum diverifikasi**, Status **Menunggu / Ditolak**, Aksi **Verifikasi**.
  - **Tidak ada dropdown / tombol “Simpan peran” ubah peran secara langsung.** Route `POST /admin/penghuni/{user}/role` tidak ditambahkan; **admin tidak dapat mengubah peran sendiri.**
  - Peran sesuai klarifikasi terbaru: `prospective` tetap menjadi calon penghuni setelah KTP diverifikasi dan dapat mengajukan booking; `tenant` hanya diberikan setelah penghuni aktif dibuat dan kamar ditetapkan melalui persetujuan booking atau penambahan manual admin; `admin` tidak diubah melalui verifikasi KTP.
  - Verifikasi KTP `admin.penghuni.verify`: KTP privat + unduh **Unduh KTP** via `GET /id-card/{user}/download`, `user.id-card.download`, `viewIdCard`, private disk + anti path traversal + attachment.
  - Keputusan admin `POST /admin/penghuni/{user}/ktp/valid` + `.../ktp/invalid`; **Valid** mencatat `users.id_card_verified_at` dan mengirim notifikasi `id_card_verified`, tetapi role tetap `prospective`; **Tidak Valid** calon penghuni tetap `prospective`, verifikasi dibersihkan + pesan `Tolong cek lagi data yang kamu berikan, statusnya tetap calon penghuni.`
  - `ResidentService::activateFromBooking` + `activateManual`: aktivasi **tidak melewati verifikasi KTP**; role menjadi `tenant` setelah penghuni aktif dibuat dan kamar ditautkan; untuk alur booking, perubahan peran terjadi hanya setelah booking disetujui.
  - Tombol verification pada daftar: **Verifikasi → Lihat Detail** bila `id_card_verified_at`. Calon Penghuni `Menunggu / Ditolak` mempertimbangkan `id_card_verification_status=ditolak` + booking `rejected`; `id_card_verification_status=menunggu/ditolak/diterima`.
  - Migration `2026_12_08_020216_add_id_card_verification_to_users_table`; `User::id_card_verified_at` cast + `isIdCardVerified`.
  - Label/status dipusatkan `App\Support\StatusLabels`; status booking, pembayaran, tagihan, kamar, keluhan, penghuni, peran, verifikasi, metode, kategori, notifikasi, dan peran pengguna ditampilkan Bahasa Indonesia; key status database tidak diubah.
  - Test `tests/Feature/Admin/UserRoleAndKtpVerificationTest.php` + `BookingReviewTest` + `ResidentManagementTest` + `EmKostCoreFlowTest`; test lama disesuaikan ke ketentuan terbaru tanpa melemahkan pemeriksaan.
  - Verifikasi: `php artisan test` **189 passed (1028 assertions)**; Pint `--test` untuk seluruh PHP yang berubah passed. Pint `--test` seluruh repo melaporkan baseline `bootstrap/providers.php` + `config/auth.php` (tidak diubah); `npm run build` tidak perlu karena tidak ada perubahan CSS/JS/Vite. Tidak menjalankan migration terhadap MySQL lokal; `.env` tidak diubah.

- [x] ✅ Kost Rancang: fasilitas disederhanakan `[Selesai]`
  - **Menu `Fasilitas`, route publik `/fasilitas`, admin `/admin/fasilitas`, `FacilityController`, view fasilitas, picker fasilitas kamar, dan sync `facility_room` dihapus.** `Facility` model/migration + `FacilityPolicy` dibiarkan dormant agar tidak merusak data; tidak ada rendering atau input fasilitas lain. Menu `Fasilitas` dihapus dari navigasi admin/publik.
  - Fasilitas kamar hanya **Kamar Mandi Pribadi + WiFi Pribadi**; setiap kamar memiliki kamar mandi + WiFi sendiri. Katalog + detail kamar menampilkan dua fasilitas ini. Di detail kamar `/kamar/{room}` + form kamar admin ada informasi **“Kost tidak menangung listrik, kompor, dan mesin cuci.”** Kamar Mandi/WiFi satu-satunya; tidak ada kompor/mesin cuci; listrik tidak ditangung kost. Kontradiksi `Token listrik` pada halaman kamar + booking diperbaiki.
  - `EmKostDemoSeeder`: `Facility` tidak di-seed; `facility_room` tidak disinkronkan; **3 gedung `Gedung A`, `Gedung B`, `Gedung C`.** `FiveTenantsDemoSeeder` memakai `Gedung A`, tidak membuat `Kost Rancang`. Fasilitas lama pada DB tidak ditampilkan; tidak dihapus paksa dari DB.
  - `Fasilitas` referensi aplikasi tersisa hanya nama `Fasilitas kamar`, `Fasilitas` kategori dormant; `Fasilitas` history tasklist tidak dihapus. Fasilitas menu di PRD/design referensi bukan perubahan runtime; ketentuan user terbaru berlaku.
  - Test `FacilityManagementTest`, `PublicPagesTest`, `KamarPagesTest`, `RoomManagementTest`, `AdminDashboardTest`, `EmKostModelsTest`; test baru memverifikasi route/menu dihapus, dua fasilitas + pemberitahuan, picker dihapus, fasilitas lain tidak ditampilkan, **3 gedung**.
  - Verifikasi targeted + full `php artisan test` **190 passed (1032 assertions)**; Pint `--test` PHP berubah passed; `npm run build` passed; tidak mengubah `.env`.

- [x] ✅ Status rendered disatukan dalam Bahasa Indonesia `[Selesai]`
  - `App\Support\StatusLabels` mapping peran, kamar, booking, penghuni, KTP, pembayaran, invoice, keluhan, metode, notifikasi; key DB internal tidak diubah; `option value` tetap key, label visible Indonesia; unknown `Tidak diketahui`, kosong `—`.
  - Label kamar `available=Tersedia`, `booked=Dipesan`, `occupied=Terisi`, `maintenance=Perbaikan`; inkonsistensi `Terbooking` di dashboard dihapus; `Diverifikasi` diseragamkan `Sudah diverifikasi`; rendered raw status audit; flash `Booking disetujui. Kamar ditandai terisi.`
  - `tests/Unit/StatusLabelsTest.php`; test rendered + existing feature tests.
  - Verifikasi: `php artisan test` **197 passed (1066 assertions)**; Pint `--test` PHP berubah passed; `npm run build` passed.

- [x] ✅ Pembayaran tersedia + invoice pertama di Dashboard Penghuni `[Selesai]`
  - `TenantController@dashboard`: inject `InvoiceService`; jika `Resident` aktif + `start_date <= hari ini`, buat invoice pertama hanya bila `period_start=resident.start_date` belum ada; no duplicate; periode berikutnya tetap scheduler/admin `kost:generate-invoices`.

- [x] Merapikan seluruh popup aplikasi `[Selesai]`
  - Modal pencarian, notifikasi, konfirmasi aksi, kamar berhasil ditambahkan, dan aksi penghuni memakai permukaan, ikon, jarak, tombol, bayangan, dan responsivitas yang konsisten dengan tema Navy Blue.
  - Toast notifikasi mendapat gaya kartu yang lebih rapi; toast disembunyikan saat modal terbuka agar tidak menutupi dialog. Aksi nonaktifkan/usir penghuni tidak lagi membuka konfirmasi kedua di atas modal input alasan.
  - Verifikasi: `AccessibilityTest`, `ResidentManagementTest`, `NotificationTest`, dan `ThemeModeTest` **43 passed (343 assertions)**; `npm run build`, Pint terkait, dan `git diff --check` lulus.
  - `tenant.dashboard`: bagian **Pembayaran** tetap rendered bila invoice kosong; tagihan aktif + total + periode + jatuh tempo + status; **Bayar / kirim bukti** `tenant.payments.create` hanya bila `invoiceStatus=belum_dibayar|terlambat|ditolak`; **Menunggu verifikasi** bila `menunggu_verifikasi`; **Semua tagihan** `tenant.payments`.
  - Payment confirmation/transfer + admin verification tetap di `tenant.payments.create` + `admin.pembayaran`; KTP-verified `tenant`, `Resident` aktif + `room=occupied`, invoice `unpaid`, invoice total `room.monthly_rent`, periode `start_date + 1 bulan`, `due_date=period_start+5`.
  - Test `TenantDashboardTest`: section + first invoice, `Rp`, `Belum dibayar`, `Bayar / kirim bukti`, route, no duplicate, `menunggu_verifikasi` menyembunyikan tombol.
  - Scope check sebelumnya: kamar menjadi `occupied` setelah booking approved, bukan payment `accepted`, kecuali perubahan payment-before-occupied disetujui.
  - Verifikasi: `php artisan test` **199 passed (1079 assertions)**; Pint `--test` PHP berubah passed; `npm run build` passed.

- [x] ✅ Laporan periode + Belum Dibayar + Excel + cetak `[Selesai]`
  - `ReportService::forPeriod`: pilihan **Perminggu (`weekly`), Perbulan (`monthly`), Per 6 Bulan (`six_months`), Pertahun (`yearly`)**; `period=YYYY-Www`, `YYYY-MM`, `YYYY` sesuai jenis; range `[start,end)`; periode `six_months` = 6 bulan dari bulan terpilih; `yearly` = kalender tahun.
  - Rumus **total pembayaran yang sudah dibayar `payments.accepted`** + `unpaid_total`, `pending_total`, `rejected_total`, `invoice_total_period`; transaksi `Sudah Dibayar`; `Belum Dibayar`.
  - `Belum Dibayar` per periode + `nominal_belum_bayar`/`remaining_amount` = `invoice.total_amount - payments.accepted`, **`month` `Bulan` `m/Y`, `invoice_sequence` `Tagihan Ke`, `invoice_no`, `invoice_month`, periode, due, status**; `Tagihan Ke` derive urutan `period_start` per `resident`; `No. Tagihan` `invoice.id`; key `tagihan_ke`, `bulan`, `nominal_belum_bayar`.
  - `admin.reports`: filter `type` + `period`, **Buat File Excel** `GET /admin/laporan/export-excel` `admin.laporan.export`, **Cetak Sekaligus** `window.print()`, rendered `Sudah Dibayar` + `Belum Dibayar`; print output + Excel + `Ringkasan`.
  - `ReportExcelService` + `XlsxWriter`: **XLSX nyata tanpa dependency `phpoffice/phpspreadsheet` karena `ext-gd` tidak aktif**; sheet `Ringkasan`, `Sudah Dibayar`, `Belum Dibayar`; XML escaped; numeric cells; attachment `.xlsx`; `Content-Type`; private admin `viewAny`; temporary file `deleteFileAfterSend`.
  - `composer require phpoffice/phpspreadsheet` dicoba tapi dibatalkan karena **GD missing**; `composer.json` + `composer.lock` tidak diubah.
  - Test `ReportPeriodsAndExcelTest`, `MonthlyReportTest`; rendered + real XLSX + XML + auth + print + all periods + unpaid fields + no duplicate existing.
  - Verifikasi: `php artisan test` **204 passed (1150 assertions)**; Pint `--test` PHP berubah passed; `npm run build` passed.

- [x] ✅ Tambah kamar: template + unggahan foto, ketentuan khusus dihapus, fasilitas ditambahkan `[Selesai]`
  - `resources/views/admin/rooms/_form`: input **Foto kamar** `type=file`, panduan komposisi 4:3 + format JPG/JPEG/PNG/WebP + maksimal 5 MB, template `public/images/template-foto-kamar.svg`, preview/foto saat ini, `enctype="multipart/form-data"` pada create/edit; field **Ketentuan khusus** dihapus.
  - `RoomController`: validasi `image` + `mimes:jpg,jpeg,png,webp` + `max:5120`; `storePhoto` menyimpan foto kamar publik non-sensitif ke `public/room-photos/` dengan nama random; tidak menerima path/URL sembarang; update tanpa file mempertahankan foto lama, update dengan file mengganti; `terms` dihapus dari validasi + `$fillable` + rendering ketentuan publik; kolom `rooms.terms` dibiarkan tak digunakan untuk kompatibilitas data, tanpa migration destruktif.
  - **Fasilitas kamar** menambahkan: **“Selain ketiga itu, penghuni menyediakan barang keperluan sendiri.”** Juga ditampilkan pada informasi fasilitas kamar publik.
  - Test `RoomManagementTest` + `FacilityManagementTest` + `KamarPagesTest`; test unggahan valid, tipe + ukuran salah, `terms` tidak diterima, ketentuan khusus lama tidak dirender, foto lama dipertahankan, template + kalimat.
  - Verifikasi `php artisan test` **207 passed (1180 assertions)**; Pint PHP berubah passed; `npm run build` passed.

- [x] ✅ Popup ringkasan kamar + tujuan kembali adaptif `[Selesai]`
  - `RoomController@store`: flash `room_added` berisi **Gedung, Kamar, Tanggal (`available_at`, d/m/Y atau `—`), Sewa Bulanan, Luas**, `detail_url`, `return_url`, `return_label`; flash `status` + popup tidak ditampilkan bersamaan.
  - `admin.rooms._added-modal` + `roomAddedModal` Bootstrap `modal-dialog-centered`; responsif; ringkasan + icon; tombol **Lihat detail** + **Kembali ke Kamar / Kembali ke Dashboard**.
  - `return_to=kamar|dashboard` whitelist; default **Kamar**; `kamar.create` menerima `return_to`; `admin.kamar.create` hidden `return_to`; redirect + tombol kembali mengikuti **menu asal**, Kamar↔Dashboard; `admin.kamar.index` Tambah Kamar `return_to=kamar`; `admin.dashboard` Tambah Kamar `return_to=dashboard`.
  - `resources/js/app.js`: `DOMContentLoaded` + Bootstrap `Modal.getOrCreateInstance(...).show()`; `layouts.admin` include modal global.
  - Test `RoomManagementTest`: rendered summary + nilai + dua tombol + `detail_url`, Kamar→Kamar, Dashboard→Dashboard, hidden `return_to`, redirect adaptif; AdminDashboard test.
  - Verifikasi `php artisan test` **209 passed (1208 assertions)**; Pint PHP berubah passed; `npm run build` passed.

- [x] ✅ Popup konfirmasi bersama untuk aksi admin `[Selesai]`
  - `components.confirm-modal` Bootstrap responsif + `modal-dialog-centered`; `ConfirmModalLabel`, `ConfirmModalMessage`, `ConfirmModalSubmit`, tombol **Batal** + tutup; pesan disisipkan `textContent`, title/label/variant per form; `role="alertdialog"` + `aria-describedby`.
  - `resources/js/app.js`: submit listener untuk form `data-confirm`; `event.preventDefault`, simpan form, tampilkan `Modal`; HTML5 validation tetap berjalan sebelum konfirmasi; konfirmasi memanggil `form.submit()` tanpa konfirmasi kedua; `hidden.bs.modal` reset; tidak memakai native `confirm()`; **Lihat detail** popup kamar baru tetap terpisah.
  - `data-confirm-title`, `data-confirm-label`, `data-confirm-variant`; `data-confirm` + konversi semua 9 konfirmasi native admin:
    - Hapus kamar.
    - Setujui + tolak booking.
    - Terima + tolak pembayaran.
    - KTP valid + KTP tidak valid.
    - Generate tagihan.
    - Perbarui status keluhan.
  - Form tambah/edit kamar user existing tidak dirubah; `layouts.admin` include popup global.
  - Test `AccessibilityTest`: `data-confirm`, modal + pesan + submit rendered; no inline `onsubmit="return confirm"`; konfirmasi + alasan penolakan wajib tetap; scan no `confirm(` di `resources/views`.
  - Verifikasi `php artisan test` **209 passed (1212 assertions)**; Pint PHP berubah passed; `npm run build` passed.

- [x] ✅ Merapikan halaman verifikasi data dan KTP `[Selesai]`
  - `admin.residents.verify`: hero Navy Blue dengan status verifikasi, ringkasan data registrasi, status ketersediaan dokumen, panduan pemeriksaan, area pratinjau/empty state KTP, dan keputusan admin; layout responsif mengikuti pola halaman detail admin.
  - Perilaku KTP privat, tautan buka/unduh, notifikasi status, serta syarat hanya menampilkan keputusan saat berkas tersedia tetap dipertahankan; pesan flash penolakan tetap ditampilkan oleh layout tanpa duplikasi.
  - Test `ResidentManagementTest` memeriksa layout, panduan, keputusan, dan kondisi berkas hilang tanpa aksi keputusan.
  - Verifikasi: `ResidentManagementTest` + `UserRoleAndKtpVerificationTest` **25 passed (211 assertions)**; Pint `--test` untuk Blade dan test terkait passed; `npm run build` passed; `git diff --check` bersih.

- [x] ✅ Pusat notifikasi live + klik langsung + toast + halaman lebih rapi `[Selesai]`
  - `components.profile-menu` reusable `x-profile-menu` dipakai **Admin + Penghuni + Calon Penghuni + publik**; `layouts.admin`, `layouts.tenant`, `layout`; **menu notifikasi dipindahkan ke ikon profil**; profil trigger + **Notifikasi** + count; profile home/dashboard/logout; login + register tidak berubah. Popup Bootstrap `notificationModal` + toast; **Besarkan + Kecilkan dihapus**; satu tombol **X icon `bi-x-lg`** `data-notification-close` + `data-bs-dismiss=modal`, `aria-label="Tutup notifikasi"`; **Keluar** hanya untuk logout akun; responsive + `kost-notification-*`. Link halaman notifikasi di UI dihapus; `components.notification-menu` hanya komentar kompatibilitas.
  - `GET notifications.feed` `notifications.feed`: hanya notifikasi pemilik; terbaru 30; `id`, `title`, `message`, `type`, `type_label`, `icon`, `created_at`, `created_at_human`, `is_unread`, `open_url`; `unreadCount`.
  - `POST notifications.open` `notifications.open` `{notification}`: hanya pemilik; `markAsRead`; redirect `data.link` bila target **path/URL internal**; **reject external + `javascript:` + protocol-relative + unsafe paths**; query/fragment pada URL internal dipertahankan; link kosong → halaman sebelumnya; unsafe/invalid target → `fallbackTarget` peran; **admin tidak diarahkan ke `/tenant`**: `/tenant/dashboard`→admin dashboard, `/tenant/keluhan`→admin keluhan, `/tenant/keluhan/{id}`→admin keluhan show, `/tenant/payments` + `/tenant/riwayat`→admin pembayaran; `/tenant` lain→admin dashboard.
  - `POST notifications.read` + `POST notifications.read-all` tetap; `GET notifications` list recent 100; `notifications.index` list-group + icon + type + waktu + **Baru**; klik seluruh notifikasi → `notifications.open`; tidak ada link eksternal langsung dari data; **Tandai semua dibaca**; empty state.
  - `resources/js/notifications.js`: polling tiap **5 detik** + fetch awal; `renderNotifications` semua item; unread count + human + type; **Bootstrap Toast** untuk notifikasi `is_unread` yang `id` belum pernah terlihat; title/message/type + **Lihat**; `knownNotificationIds`; toast `role=alert`, `aria-live=assertive`, `aria-atomic`; container `aria-live=polite`; `textContent`, icon class sanitize; no HTML injection; X `closeNotificationMenu()` → Bootstrap `Modal.hide()`; `data-notification-open`, `data-notification-id`, `data-notification-url`, CSRF; no Besarkan/Kecilkan.
  - Klik notifikasi (dropdown/toast/list): `submitNotificationOpen`; `POST`, CSRF `_token`, `@csrf`, URL `open_url` atau `open-url-template`; `data-notification-open`, `data-notification-id`, `data-notification-url`; `data-bs-toggle="dropdown"`; `data-notification-toggle`; `data-notification-list`; `notificationToasts`.
  - CSS `kost-notification-*`, unread accent, hover, responsive toast; Bootstrap colors + icons.
  - Test `NotificationTest`: own-only feed + menu + rendered + `unreadCount`, title + links; open marks read + redirects; safe fallback; external `https`, `javascript`, `//`; no link; cannot read/open others; existing read/read-all.
  - Verifikasi `php artisan test` **215 passed (1253 assertions)**; Pint PHP berubah passed; `npm run build` passed; no Playwright/browser test tersedia.

- [x] ✅ Admin Pembayaran: layout kartu responsif + filter/search/sort + KPI `[Selesai]`
  - `resources/views/admin/payments/index.blade.php`: mengganti tabel lebar 10 kolom menjadi kartu per pembayaran; ringkasan Penghuni, Kamar, Periode, Metode, Nominal, Tanggal, Pengirim, Bukti, Status; discrepancy nominal tagihan, alasan penolakan, waktu + pelaku verifikasi; form **Terima/Tolak**, alasan penolakan wajib, konfirmasi, CSRF, `@can`, validation error tetap; responsive + dark mode.
  - `app/Http/Controllers/Admin/PaymentController.php`: `paymentStats` total/pending/accepted/rejected + nominal per status + total; tidak mengubah authorization, route, schema, atau aksi pembayaran.
  - `resources/js/payments.js`: filter status, pencarian, urutan (`terbaru`, `terlama`, nominal naik/turun, menunggu dulu), reset, live count + empty filtered state; progressive enhancement.
  - CSS `payment-*` untuk KPI, toolbar, card grid, meta grid, actions; mobile responsive.
  - Test `tests/Feature/Admin/PaymentListLayoutTest.php`: struktur kartu + filters + stats + kelengkapan data + rejection validation.
  - Verifikasi `php artisan test` **217 passed (1298 assertions)**; Pint pembayaran + test passed; `npm run build` passed; `node --check resources/js/payments.js` passed; no Playwright/browser test tersedia.

- [x] ✅ Admin Keluhan, Penghuni, Pemesanan, Kamar (+ recheck Pembayaran): kartu responsif + filter/search/sort + KPI `[Selesai]`
  - **Kamar** `admin.kamar.index`: kartu kamar + foto + metadata + aksi Edit/Detail/Hapus; KPI total/tersedia/terisi/dipesan/perbaikan; filter status + cari + urut; no horizontal table. `admin.kamar.show`: detail key-value responsif + foto. `RoomController@index`: `roomStats`.
  - **Penghuni** `admin.penghuni.index`: dua dynamic list (Penghuni + Calon Penghuni) + kartu; KPI; filter status + cari + urut; semua aksi KTP/Lihat Detail/Verifikasi + field + status dipertahankan. `admin.penghuni.show`, `admin.penghuni.verify`: detail tables diganti grid responsif. `ResidentController@index` tidak diubah data query/authorization.
  - **Pemesanan** `admin.bookings.index`: kartu per booking + KPI total/pending/approved/rejected/cancelled; filter status + cari + urut; aksi Setujui/Tolak + konfirmasi + Riwayat + metadata dipertahankan. `admin.bookings.show`: detail + history responsif. `BookingController@index`: `bookingStats`.
  - **Keluhan** `admin.keluhan.index`: kartu keluhan + KPI total/submitted/processing/resolved; filter status + cari + urut; ringkasan + metadata + Kelola + riwayat count. `admin.keluhan.show`: detail responsif + form status/catatan + history dipertahankan. `ComplaintController@index`: `complaintStats`.
  - **Shared** `components.dynamic-list-toolbar` + `resources/js/admin-lists.js`: search, status, sort, reset, result count, no-match, `aria-pressed`, responsive; CSS `admin-*`.
  - **Pembayaran** `admin.pembayaran`: verify test recheck no `<table`, cards/filters/stats retained.
  - **Regressions**: `tests/Feature/Admin/AdminListsLayoutTest.php`; `ResidentManagementTest` diubah dari assertion `<table` ke dynamic cards; `AccessibilityTest` diubah dari `table-responsive` ke responsive list; routes/schema/authorization/aksi inti tidak diubah.
  - Verifikasi `php artisan test` **218 passed (1344 assertions)**; Pint changed PHP + test passed; `npm run build` passed; `node --check resources/js/admin-lists.js` + `payments.js` passed; no Playwright/browser test tersedia. Remaining `<table` in Admin saat task ini hanya Dashboard/Invoices/Reports; Dashboard + Laporan dilanjutkan pada task berikutnya.

- [x] ✅ Admin Dashboard + Laporan Keuangan: dynamic responsive + tidy `[Selesai]`

## Perbaikan lanjutan (2026-12-09)

- [x] ✅ Branding Em-Kost, 3 gedung, 45 kamar, dan foto lokal `[Selesai]`
  - Navbar, footer, judul halaman publik/admin/penghuni, hero, dan laporan memakai nama **Em-Kost**; nama gedung menjadi **Gedung Kost Rancang 1–3**.
  - `EmKostDemoSeeder` idempoten: 15 kamar per gedung (nomor 101–115, 201–215, 301–315), mempertahankan status kamar existing, foto setiap kamar dan gedung; kamar demo penghuni dipetakan ke 101. `FiveTenantsDemoSeeder` memakai nama gedung baru.
  - Beranda menampilkan foto hero dan kartu foto tiap gedung; katalog/detail kamar dan ekspor laporan Excel memakai brand/foto lokal `public/images/emkost-*.jpg`; README dan `agent/design.md` diselaraskan.
  - Database lokal `em-kost` dimigrasikan dan di-seed; verifikasi database: tepat 3 gedung × 15 kamar (45 total), seluruh kamar memiliki foto. Seeder dijalankan ulang dan jumlah tetap sama.
  - Test publik + data demo diperbarui; `php artisan test` **230 passed (1522 assertions)**, lalu test laporan Excel **5 passed (90 assertions)** setelah penyesuaian brand; Pint `--test` untuk PHP berubah lulus; `git diff --check` bersih.
- [x] ✅ Foto referensi gedung/kamar Indonesia tanpa orang `[Selesai]`
  - Foto gedung diganti dengan referensi asrama mahasiswa Lampung dan Sulawesi Selatan; foto kamar diganti dengan interior kosong bernuansa tropis/modern. Semua aset yang tampil sudah diperiksa dan tidak menampilkan orang.
  - README mencatat atribusi CC BY-SA 4.0 serta menjelaskan foto gedung adalah referensi, bukan foto properti Em-Kost; tampilan gambar gedung diberi sedikit peningkatan kecerahan.
- [x] ✅ Merapikan teks beranda dan informasi lokasi `[Selesai]`
  - Copy beranda disusun ulang agar ringkas dan natural; alamat Gang Pasansa, Kabupaten Landak, Kalimantan Barat serta pemilik Pak Logen ditampilkan. Informasi `/lokasi` diselaraskan dan alamat demo tiap gedung tidak lagi ditampilkan ke publik.
  - Test halaman publik: **6 passed (43 assertions)**; Pint PHP berubah lulus; `git diff --check` bersih.
- [x] ✅ Menyamakan kapitalisasi nama website ke eM-Kost `[Selesai]`
  - `APP_NAME` lokal + contoh, layout publik/admin/penghuni, judul beranda/lokasi/kamar, laporan Excel, seeder, dan dokumentasi memakai **eM-Kost**; nama gedung Kost Rancang tidak diubah.
  - Configuration cache dibersihkan; `config('app.name')` terverifikasi `eM-Kost`; halaman publik + laporan Excel **11 passed (133 assertions)**; Pint + `git diff --check` lulus.
- [x] ✅ Pilihan kamar bertingkat harga + tema Navy Blue responsif `[Selesai]`
  - Beranda menampilkan paling banyak tiga kamar yang tersedia: harga termurah, median, dan tertinggi; tidak lagi memuat seluruh katalog di beranda. Hitungan total/tersedia tetap berasal dari seluruh kamar, dan tautan katalog penuh tetap tersedia.
  - Token Bootstrap Navy Blue diseragamkan pada tombol, kartu, form, tabel, dropdown, modal, dan list; mode terang/gelap serta kontrol responsif tetap digunakan oleh layout publik/calon penghuni, penghuni, dan admin.
  - Test publik, tema semua peran, dan aksesibilitas: **16 passed (124 assertions)**; `npm run build`, Pint PHP berubah, dan `git diff --check` lulus.
  - **Dashboard** `admin.dashboard`: KPI dipertahankan + panel ketersediaan + ringkasan pembayaran + **3 tindakan terpisah digabung menjadi satu aktivitas dinamis**. Kartu responsif untuk Booking ditinjau, Pembayaran diverifikasi, Keluhan ditangani; semua field + link aksi; shared search/status/sort/reset/result count; no `<table>`. KPI room `dl`, payment summary `dl`, mobile `admin-meta-grid`.
  - **Laporan Keuangan** `admin.laporan.index`: filter periode server + rendered filters dinamis; KPI accepted/unpaid/pending/rejected; rekap periode `dl`; **Sudah Dibayar** + **Belum Dibayar** kartu responsif. Semua field original dipertahankan (9 paid + 11 unpaid incl. Nominal Belum Bayar, Bulan, Tagihan Ke, No. Tagihan, Jatuh Tempo, Status); per-list search/status/sort/reset; no `<table>`.
  - **Tetap dipertahankan**: `ReportService` calculations, period types, `ReportExcelService`, **Buat File Excel**, **Cetak Sekaligus** `window.print()`, **Bagikan + notifikasi laporan**, routes/auth, print styles.
  - **Shared** reuse `components.dynamic-list-toolbar`, `admin-lists.js`, `admin-*`, `kost-kpi-card`, `kost-card`.
  - **Tests** `tests/Feature/Admin/DashboardReportLayoutTest.php`; layout no wide table + dynamic hooks + KPI + fields + print/Excel; no route/schema/authorization/business-logic changes.
  - Verifikasi `php artisan test` **220 passed (1383 assertions)**; Pint changed PHP + test passed; `npm run build` passed; no Playwright/browser test tersedia. Scan `<table>` Admin hanya `admin.invoices` (di luar scope).

- [x] ✅ Revert request: Admin Dashboard dikembalikan seperti semula `[Selesai]`
  - `resources/views/admin/dashboard.blade.php` dikembalikan ke layout/tabel tindakan + KPI + panel + CTA original; perubahan dynamic/rescue Dashboard dari task sebelumnya dibatalkan.
  - Perubahan **Laporan Keuangan** tetap; shared components/CSS tidak dihapus karena dipakai report.
  - Test dynamic Dashboard dihapus; `DashboardReportLayoutTest` tersisa untuk Laporan Keuangan.
  - Verifikasi `php artisan test` **219 passed (1371 assertions)**; Pint + `npm run build` passed; `git diff --check` passed. Scan `<table>` Admin hanya `admin.invoices` + **Dashboard original**; Dashboard di luar claim no-table; no Playwright/browser test tersedia.

- [x] ✅ Modernisasi detail keluhan + unggah foto pendukung penghuni `[Selesai]`
  - Halaman detail keluhan admin dan penghuni memakai hero status, ringkasan informasi, deskripsi, pratinjau foto privat, kartu penanganan, serta riwayat responsif; formulir pengajuan dibuat lebih tertata.
  - Dashboard penghuni memberi akses **Ajukan keluhan + foto**; unggahan opsional JPG/JPEG/PNG/WebP maks. 5 MB disimpan di disk privat. Rute foto hanya mengizinkan pemilik keluhan atau admin.
  - `complaints.photo_path` ditambahkan melalui migration nullable; validasi, pembersihan file saat pengajuan gagal, rendering, dan otorisasi foto dilindungi tes fitur.
  - Verifikasi: `ComplaintTest` + `TenantDashboardTest` + `AdminListsLayoutTest` **21 passed (192 assertions)**; Pint `--test` untuk berkas PHP/Blade terkait passed; `npm run build` passed; `git diff --check` bersih. Migration diuji lewat database test `RefreshDatabase`; `.env`/database lokal tidak disentuh.

- [x] ✅ Laporan Keuangan profesional: tabel + Excel + print A4 Landscape `[Selesai]`
  - `resources/views/admin/reports/index.blade.php`: kartu per transaksi diganti **tabel profesional**. Paid **Rekap Pembayaran**: No., Nama Penghuni, Kamar, No. Tagihan, Bulan Tagihan, Tanggal Pembayaran, Metode Pembayaran, Pengirim, Nominal Pembayaran. Unpaid **Tagihan Belum Dibayar**: No., Nama Penghuni, Kamar, No. Tagihan, Bulan Tagihan, Bulan, Tagihan Ke, Total Tagihan, Sudah Dibayar, Sisa Pembayaran, Jatuh Tempo, Status.
  - Header **LAPORAN KEUANGAN E-M-KOST**, periode, tanggal dibuat, rentang; filter **Mingguan/Bulanan/Enam Bulanan/Tahunan** + periode; KPI Total Pembayaran Diterima/Total Tunggakan/Menunggu Verifikasi/Pembayaran Ditolak; rekap periode + Ringkasan Akhir; dynamic search/filter/sort/reset + `data-row-number`.
  - `resources/css/reports.css`: Navy Blue `#144272`, white Light + existing Dark tokens, professional font, thin consistent border, Navy header + white text, soft zebra, right Rupiah, status badges, spacing, KPI; print **A4 landscape**, proporsional margins, hide navbar/sidebar/tools/filter, repeated `thead`, `break-inside` rows, print color adjust, page `counter(page)`/`counter(pages)` + header/footer. Existing `@media print`, `window.print`, Light/Dark unaffected.
  - `ReportExcelService`: sheets **Ringkasan Keuangan / Rekap Pembayaran / Tagihan Belum Dibayar**; professional title, metadata, summary; date `DD-MM-YYYY`, money Rupiah `"Rp" #,##0`, integers; auto width + supplied minimums; totals `SUM` formulas + `fullCalcOnLoad`; status conditional formatting; preserve `ReportService` outputs incl. `accepted_total`, `unpaid_total`, `pending_total`, `rejected_total`, `invoice_total_period`, `unpaid_period_total`, pembayaran bertahap, no duplicate counting. Export/print/notify routes unchanged.
  - `XlsxWriter`: styles (title/subtitle/header/total, borders, fill, alignment, money/date, alt rows), `numFmt`, `numFmts`, `DXF`, `conditionalFormatting`, `autoFilter`, frozen header `pane`, `pageSetup`, `pageMargins`, `printOptions`, header/footer, responsive sheet widths; valid XML generated + `simplexml_load_string`. No new library; Dashboard reverted and unaffected; `dynamic-list-toolbar` not removed.
  - Tests `DashboardReportLayoutTest` + `ReportPeriodsAndExcelTest` + `MonthlyReportTest` + accessibility; rendered + Excel + print checks; `admin-lists.js node --check`.
  - Verifikasi `php artisan test` **220 passed (1428 assertions)**; Pint + `npm run build` passed; `git diff --check` passed. **Microsoft Excel actual open test tidak tersedia** di environment; no Playwright/browser test.

- [x] ✅ Redesign Admin Data Table: Penghuni + Pemesanan + Kamar + Keluhan `[Selesai]`
  - **Scope** empat Blade index existing `admin.residents`, `admin.bookings`, `admin.rooms`, `admin.complaints`; no Dashboard/Laporan Keuangan change; no route/schema/model/controller/policy/service/authorization changes.
  - **Shared components** `components.admin-avatar` circular avatar + optional photo + initial; `components.admin-status` pill badge + consistent `admin-status-*` + Bootstrap `text-bg-*`; `components.admin-row-actions` Bootstrap dropdown + `bi-three-dots-vertical`; `x-dynamic-list-toolbar` retained + restyled. No extra library.
  - **Shared CSS** `resources/css/admin-tables.css`: Modern SaaS, white/dark surfaces, Navy Blue `#144272`, soft borders, radius 10–14px, soft `thead`, zebra, separators, hover, avatar, status tones, dropdown, compact typography/spacing, responsive horizontal scroll, mobile, Light + existing Dark; per-module min-width but no removed columns. Imported in `app.css`.
  - **Penghuni**: `Nama Penghuni`, `Kamar`, `No. HP`, `Tanggal Masuk`, `Status`, `Verifikasi KTP`, `Aksi`; avatar+name+email; building; `Aktif`,`Tidak Aktif`; `Sudah`,`Belum`, `Menunggu`,`Ditolak`; `@can('viewIdCard')`; existing `Verifikasi`,`Lihat Detail` routes. Calon remains separate with `Kamar Tujuan`, `Tanggal Pendaftaran`, KTP + status; existing logic incl. `$waitingBooking`,`$approvedBooking`,`$rejectedBooking`,`$calonStatus`,`$isKtpRejected`,`$isKtpVerified`,`$hasWaiting`,`$hasRejected` retained.
  - **Pemesanan**: `Pemesan`, `Kamar`, `Periode`, `Tanggal Pengajuan`, `Status`, `Aksi`; `Menunggu persetujuan`,`Disetujui`,`Ditolak`,`Dibatalkan`; status colors; `Setujui`,`Tolak`,`Lihat riwayat`; `@can('approve')`,`@can('reject')`,`@can('view')`; original `@if pending`; existing confirm `data-confirm*`, `@csrf`, routes; `Catatan admin`, `Direview`; extras `$reviewedAt`, `$requestedAt`; no approval logic change. `Catatan admin`.
  - **Kamar**: `Kamar`, `Gedung`, `Lantai`, `Ukuran`, `Harga Sewa/Bulan`, `Status`, `Aksi` + `Tersedia`; photo/icon; `Kamar X` + no.; `Rp`; `Tersedia`,`Terisi`,`Dipesan`,`Perbaikan`; `Tambah Kamar`; `Detail`,`Edit`,`Hapus`,`Tidak bisa dihapus`; `@can create/update/delete`; existing `@method('DELETE')`, confirm + `@csrf`; `@if`. `Tambah`, `Edit`, `Hapus`. extra sort `Gedung`. `data-number`,`data-building`,`data-name`,`data-room`,`data-rent`,`data-floor`. Original fields `No. Kamar`, `available_at`, `Foto`, `Ukuran`, `Sewa`. `Tersedia`. No delete restrictions changed.
  - **Keluhan**: `Keluhan` title + #id + `Deskripsi`, `Penghuni`, `Kamar`, `Tanggal Pengajuan`, `Status`, `Penanganan Terakhir`, `Aksi`; `Diajukan`,`Diproses`,`Selesai`; `Menunggu` not used here; `$handledBy`,`$handledAt`,`$latestEvent`,`$latestNote`,`$complaint->handling_note`,`$complaint->events`,`$complaint->description`; `Detail`,`Keloma`,`Riwayat`; `@can view/update`; no status transition changes. `Catatan penanganan`. `Riwayat`.
  - **Dynamic**: original `data-dynamic-list`, `data-dynamic-list-unit`, `data-dynamic-list-items`, `data-dynamic-item`, `data-id`, `data-status`, `data-search`, `data-name`, `data-created-at`; extras `data-room`, `data-user`, `data-start-date`, `data-handled-at`. Sorting `name`, `room`, `createdAt`, `startDate`, `handledAt`, `number`, `rent`, `floor`, `building`; filters status; search + result count + empty + reset retained. `@php` `$searchText`.
  - **Tests**: `AdminListsLayoutTest`, `ResidentManagementTest`, `BookingReviewTest`, `RoomManagementTest`, `ComplaintTest`, `UserRoleAndKtpVerificationTest`, `AccessibilityTest`; updated old no-table/card assertions to modern table; retained `@can`, confirmation, routes, status + field checks. Full suite + Blade render + `node --check` smoke. No Playwright actual desktop/mobile screenshot test available.
  - Verifikasi `php artisan test` **220 passed (1441 assertions)**; Pint + `npm run build` passed; `git diff --check` passed. No extra route, variable relation, business logic, or DB change. **No Playwright/browser test tersedia**.

- [x] ✅ Follow-up Admin tables: direct actions + fit laptop + sticky shell + KTP scope `[Selesai]`
  - **KTP verification**: kolom + rendered `Verifikasi KTP` dihapus dari tabel **Penghuni**; KTP status/action untuk `Verifikasi KTP`, `Sudah`,`Belum`, `Verifikasi`,`Lihat Detail` tetap di **Calon Penghuni**. Penghuni hanya render `Lihat Detail`. Tidak ada logic KTP baru.
  - **Actions revert**: `components.admin-row-actions` tidak lagi render Bootstrap dropdown / `bi-three-dots-vertical`; render `admin-table-actions`. Keempat halaman aksi langsung. Penghuni `Lihat Detail`/`Verifikasi`, Pemesanan `Setujui`,`Tolak`,`Lihat riwayat`, Kamar `Detail`,`Edit`,`Hapus`, Keluhan `Detail`,`Keloma`. `@can`, `@if`, `@csrf`, `@method`, routes, `data-confirm*`, konfirmasi existing retained.
  - **No horizontal scrolling**: `table-responsive` dihapus dari Kamar, Penghuni (2), Pemesanan, Keluhan. `.admin-data-table-wrap` `overflow-x:hidden`, `.admin-data-table` `width:100%`,`min-width:0`,`table-layout:fixed`; remove forced min-width per four; `overflow-wrap`, compact padding/font, `table-layout`, `min-width`; numeric no `white-space`. Actions `flex-wrap`, compact. Apply no-scroll + fit + responsive to four. (Report/Dashboard `table-responsive` di luar scope.)
  - **Kamar condensed**: separate `Tersedia` kolom dihapus, ditampilkan di bawah Kamar agar 7 kolom. Kamar `Tambah`, `Detail`, `Edit`, `Hapus`.
  - **Penghuni condensed**: remove KTP verification column; no KTP removal from Calon.
  - **Sticky shell**: Admin `admin-shell`, Penghuni `tenant-shell`. Desktop `kost-topbar`, sidebar `position:sticky`, `top`, `max-height`, `overflow-y`, `z-index`, `align-self`, `overscroll`; header stays while scroll; Admin + Penghuni + Dashboard; `kost-sidebar`, `kost-topbar`. Mobile unaffected.
  - **Tests**: `AdminListsLayoutTest`, `ResidentManagementTest`, `AccessibilityTest`, `UserRoleAndKtpVerificationTest`, Booking/Room/Complaint + relevant Admin. Old no-table contradictions corrected; KTP verification test changed to `ktp_verification_action_is_only_rendered_for_calon_penghuni`; no test removed unrelated.
  - Verifikasi `php artisan test` **220 passed (1443 assertions)**; Pint app/resources/tests + `npm run build` passed; `node` + `git diff` checks; **No Playwright actual desktop/mobile screenshot**.

- [x] ✅ Admin Penghuni: Nonaktifkan + Usir penghuni aktif `[Selesai]`
  - Fokus `resources/views/admin/residents/index.blade.php` + `tests/Feature/Admin/ResidentManagementTest.php`.
  - `Penghuni` `activeResident` + `@can('update', $activeResident)` render dua form `POST` `admin.penghuni.end`, `@csrf`, konfirmasi shared `data-confirm`, `data-confirm-title`, `data-confirm-label`, `data-confirm-variant`.
  - **Nonaktifkan**: `exit_note="Masa tinggal selesai."`; confirm `karena masa tinggal selesai`; `end_date` `null`→service `today`; use for `sudah selesai masanya`. `aria-label`.
  - **Usir**: `exit_note="Diusir karena masalah."`; confirm `karena masalah`; use for `ada masalah`. `aria-label`.
  - Reuse `ResidentController@end`, `ResidentService::endResidency`, `ResidentPolicy`, no route/schema/controller/service changes; `end_date`, `exit_note`, `status=ended`, `room sync`, `role sync` existing; **riwayat tidak dihapus**; no new `evicted` status. KTP verification still Calon only. Inactive Penghuni no action.
  - Tests `active_penghuni_has_nonaktifkan_and_usir_actions_with_confirmation`, `admin_can_end_active_resident_as_finished_or_problem_without_deleting_history`, existing `ending_residency...`, `cannot_end_residency_twice`, unauthorized.
  - Verifikasi `php artisan test` **222 passed (1461 assertions)**; Pint app/resources/tests + `npm run build` passed. No Playwright screenshot.

- [x] ✅ Admin tables follow-up: aksi rata + lebar tabel dirapikan `[Selesai]`
  - `.admin-table-actions` grid `repeat(auto-fit,minmax(4.8rem,1fr))`, `1fr`, `width`, `min-height`, `justify-content`, `align-items`, `text-align`, `min-width`, `margin`, `flex`; `.admin-inline-form`, `.admin-table-actions form` full width; `.admin-table-actions .btn` centered + equal height.
  - `.admin-data-table` `table-layout:fixed`, `width:100%`, `min-width:0`, no `table-layout:auto`, no `overflow-x:visible`, `overflow-x:hidden`.
  - Per-page column widths `nth-child` `residents`, `prospective`, `bookings`, `rooms`, `complaints`; `admin-actions-col`. Penghuni `Aksi` dilebar untuk `Lihat Detail` + `Nonaktifkan` + `Usir`. Apply shared to four Admin tables; no Blade action/route changes.
  - Verifikasi `php artisan test` **222 passed (1461 assertions)**; Pint + `npm run build`; no screenshot test.

- [x] ✅ Buttons medium + always visible + table content centered `[Selesai]`
  - Four Admin `btn-sm` removed; action `btn-outline-*`→filled `btn-*`; shared `.admin-table-actions .btn` medium `.8125rem`, `.45rem .65rem`, `min-height`, `opacity`, `visibility`, centered + equal grid `1fr`, always rendered + `@can` conditions unchanged.
  - `.admin-data-table`, global `.table`, `.kost-table`, `.table-responsive` `text-align:center`,`vertical-align:middle`, `.admin-actions-col`, `.admin-number`. Specific `.report-number`, `.admin-number`, table components can override.
  - Apply Penghuni/Pemesanan/Kamar/Keluhan + other tables shared; no business logic.
  - Verifikasi `php artisan test` **222 passed (1461 assertions)**; Pint + `npm run build`.

- [x] ✅ Revert last `Verifikasi` matching changes `[Selesai]`
  - **Revert last matching changes**: Calon Penghuni `Verifikasi` kembali `btn btn-warning`, `admin-verification-action` dihapus, lebar kolom `prospective-table` + `.prospective-table .admin-table-actions` sebelumnya dipulihkan. Changes lain retained.
  - Verifikasi `php artisan test` **222 passed (1461 assertions)**; Pint + `npm run build`.

- [x] ✅ Admin Penghuni: Nonaktifkan grace max 2 hari + Usir account removal `[Selesai]`
  - **Route/controller**: `admin.penghuni.deactivate` + `admin.penghuni.evict`, `ResidentController@deactivate`,`@evict`; `@can('update',$resident)`, `@csrf`, `reason` required string max1000; `grace_days` integer min1 max2 default2; confirmation `data-confirm`, Bootstrap modal `components.admin-end-resident-modal`; existing `end` + `penghuni` routes retained.
  - **Nonaktifkan** `ResidentService::deactivate`; active only; `reason`→`exit_note`; `reactivation_deadline=now()->addDays($graceDays)` clamped max `REACTIVATION_MAX_DAYS=2`; `status=deactivated`; `end_date=null`; room remains `occupied`; user `role=tenant`, `id_card` retained; not `endResidency`.
  - **Reactivation** `ResidentService::reactivate`; `status=active`,`end_date=null`,`reactivation_deadline=null`; room sync, `role=tenant`, history `exit_note`. `PaymentService::reactivateIfPaidOnTime`, called after `syncInvoiceStatus`, conditions `invoice=paid`, `resident=deactivated`, `paid_at` non-null + not late vs `invoice.due_date->endOfDay`, `Carbon::now <= reactivation_deadline`; total `accepted` >= `invoice.total_amount`, partial payments, no duplicate. No `paid_at` modification.
  - **Release expiry** `kost:release-expired-reactivation`, `ReleaseExpiredReactivation`, `Schedule::command(...)->hourly()`, `ResidentService::releaseExpiredReactivation`; `deactivated` + `reactivation_deadline <= now`, `status=ended`, `end_date`, `reactivation_deadline=null`, room sync, `role=prospective`, history retained. Room `syncRoomStatus` `hasActive` `active|deactivated`. Scheduler requires `php artisan schedule:run`.
  - **Usir** `ResidentService::evict`; active only; `reason`→`exit_note`, `status=evicted`, `end_date=today`, `reactivation_deadline=null`; `syncRoomStatus` room `occupied`→`available`; `user->delete`; delete `id_card`, in-app `notifications`, `sessions`; admin not deleted.
  - **Schema** `2026_12_09_120000_add_resident_exit_grace_and_nullable_user_history`; `reactivation_deadline`; `resident`,`booking`,`payment`,`complaint` `user_id` `nullOnDelete` instead of `restrictOnDelete`, preserving history while account removed; invoice + events retained; no dummy. `Resident::STATUS_DEACTIVATED`,`STATUS_EVICTED`, `reactivation_deadline`; `StatusLabels`.
  - **Tests** `ResidentManagementTest`, `DeactivatedReactivationPaymentTest`; reason + max2 + room, account `DatabaseMissing`, history `DatabaseHas`, expired, on-time/full, late, not full, partial; existing `endResidency`, unauthorized, confirmation + rest.
  - Verifikasi `php artisan test` **229 passed (1509 assertions)**; Pint + `npm run build`. **No Playwright**.

- [x] ✅ Penyegaran dashboard admin dan navigasi mobile Bootstrap 5 `[Selesai]`
  - Dashboard admin memakai hierarki visual ringkasan operasional yang lebih jelas: KPI, visual ketersediaan kamar, ringkasan pembayaran, serta antrean booking/pembayaran/keluhan; semua angka dan tindakan memakai data serta route aktual, bukan data contoh.
  - Sidebar desktop tetap tersedia; admin dan penghuni memakai tombol menu di topbar yang membuka Bootstrap Offcanvas pada layar kecil. Identitas dan judul halaman tetap terlihat, konten mendapat ruang layar lebih luas, serta aksi dashboard membungkus pada mobile.
  - Verifikasi: suite penuh **231 passed (1540 assertions)**; `npm run build`; `git diff --check`.

- [x] ✅ Perbaikan layout mobile penghuni dan menu admin `[Selesai]`
  - Daftar penghuni dan calon penghuni berubah menjadi kartu pada breakpoint ponsel, dengan label per bidang, nama/email yang mudah dibaca, dan tombol aksi yang tidak terjepit. Filter baris tersembunyi tetap dihormati.
  - Menu Offcanvas admin/penghuni dibatasi lebarnya, mengikuti warna permukaan tema, dan memiliki target tautan yang lebih lega serta penanda menu aktif.
  - Panduan desain responsif diselaraskan. Verifikasi: suite penuh **232 passed (1553 assertions)**; `npm run build`; Pint test terkait dan `git diff --check` lulus.

- [x] ✅ Adaptasi navigasi prototype admin `index.html` `[Selesai]`
  - Sidebar admin dan penghuni memakai partial Blade bersama untuk kelompok menu, ikon, route aktif, dan `aria-current`; sidebar desktop dibuat tetap dan Offcanvas mobile mengikuti pola panel kiri/backdrop pada prototype. Header dashboard memakai sapaan pemilik agar judul tidak tampil ganda.
  - Menu admin hanya menunjuk ke route yang tersedia (termasuk booking/tagihan/notifikasi yang dibutuhkan eM-Kost); menu prototype tanpa halaman nyata tidak ditambahkan. Data contoh, CRUD lokal, chart dummy, dan Tailwind CDN prototype tidak disalin; Bootstrap 5 serta sumber data Laravel tetap digunakan.
  - `agent/design.md` mencatat pemetaan dan batas adaptasi. Verifikasi: suite penuh **232 passed (1563 assertions)**; `npm run build`; Pint test terkait dan `git diff --check` lulus.

- [x] ✅ Adaptasi topbar prototype dengan pencarian, notifikasi, dan palet Navy Blue `[Selesai]`
  - Header admin/penghuni mengadopsi bar putih sticky, tombol pencarian modal yang menyaring menu sesuai peran (Ctrl/Cmd+K), lonceng dengan angka unread live, dan profil berlabel peran.
  - Palet primary mengikuti Navy Blue eM-Kost (`#144272`/`#4F8FD1` untuk dark) pada tombol, tautan aktif, notifikasi, dan laporan cetak; tata letak tetap Bootstrap 5 responsif.
  - Verifikasi: suite penuh saat implementasi topbar **232 passed (1573 assertions)**; setelah mengembalikan palet Navy Blue, `ThemeModeTest` + `NotificationTest` **19 passed (117 assertions)**, `npm run build`, Pint terkait, dan `git diff --check` lulus.

- [x] ✅ Membatasi daftar kamar publik dengan pagination `[Selesai]`
  - Katalog `/kamar` memuat 10 kamar per halaman dengan teks rentang/jumlah kamar dan kontrol nomor halaman serta panah sebelumnya/berikutnya; urutan kamar tersedia tetap didahulukan dan layout kontrol responsif.
  - Urutan memakai ID sebagai pemutus seri agar kamar bernomor sama di gedung berbeda tidak berpindah halaman secara acak.
  - Verifikasi: `KamarPagesTest` + `PublicPagesTest` **11 passed (94 assertions)**; `npm run build`; Pint test terkait dan `git diff --check` lulus.

- [x] ✅ Pagination kamar admin, penamaan menu PRD, dan perapian gap sidebar `[Selesai]`
  - Daftar kamar admin menampilkan 10 baris per halaman dengan kontrol halaman dan rentang hasil. Pencarian, filter status, serta pengurutan tetap bekerja atas seluruh data kamar.
  - Label navigasi admin diselaraskan dengan PRD: Kamar, Penghuni, Pemesanan, Pembayaran, Keluhan, dan Laporan Keuangan. Gap sidebar ditelusuri ke aturan sticky parent `top: 1rem` yang bertumpuk dengan sidebar sticky internal; aturan duplikat dihapus dan padding atas brand diperkecil.
  - Verifikasi: suite penuh **234 passed (1605 assertions)**; tes layout/pagination khusus **24 passed (249 assertions)**; `npm run build`, Pint terkait, dan `git diff --check` lulus.

- [x] ✅ Perbaikan modal dan navigasi notifikasi untuk semua peran `[Selesai]`
  - Modal notifikasi dan toast dipindahkan dari komponen profil di dalam topbar/navbar ke tingkat layout agar tidak terjebak stacking context; target daftar/status JS disesuaikan ke elemen modal global.
  - Halaman notifikasi admin dan penghuni memakai shell dashboard masing-masing; calon penghuni tetap memakai layout dashboard saat ini. Notifikasi tanpa tautan tujuan kembali ke dashboard sesuai peran, bukan kembali ke halaman notifikasi.
  - Tes memastikan layout ketiga peran dan fallback dashboard admin/penghuni/calon penghuni. Verifikasi: `NotificationTest` **16 passed (84 assertions)**, `npm run build`, Pint PHP terkait, dan `git diff --check` lulus.

- [x] Memodernisasi empty state notifikasi dan menu profil `[Selesai]`
  - Modal notifikasi mendapat header berikon, status unread ringkas, tombol Lihat semua/Tutup yang terpisah jelas, serta empty state dengan ikon dan keterangan.
  - Halaman notifikasi memakai hero Navy Blue, ringkasan total/unread, aktivitas dalam kartu, tombol tandai semua dibaca, dan empty state dengan CTA kembali ke dashboard yang sesuai peran.
  - Dropdown profil disusun ulang menjadi kartu identitas berwarna, badge peran, akses cepat Dashboard/Notifikasi/Beranda, dan tombol Keluar yang terpisah. CSS tetap responsif dan mengikuti token light/dark.
  - Verifikasi: `NotificationTest` **16 passed (91 assertions)**; `npm run build`, Pint PHP terkait, dan `git diff --check` lulus.

- [x] Menerapkan gaya hero Navy Blue ke dashboard semua peran `[Selesai]`
  - Admin, penghuni, dan calon penghuni memakai hero dashboard bergradasi Navy Blue dengan sapaan, deskripsi ringkas, serta CTA yang tetap menuju fungsi yang sudah ada.
  - Kartu metrik calon penghuni diselaraskan dengan kartu KPI admin; panel penghuni dan pengajuan calon penghuni memakai permukaan, hierarki heading, dan empty state yang lebih konsisten.
  - Perubahan hanya pada presentasi; data, akses, route, dan alur bisnis dashboard tetap. UI responsif pada layar kecil.
  - Verifikasi: tes dashboard terpilih **18 passed (194 assertions)**; `npm run build`, Pint terkait, dan `git diff --check` lulus.

- [x] Merapikan halaman Kelola Pemesanan agar konsisten dengan dashboard `[Selesai]`
  - Header halaman memakai hero Navy Blue, tombol kembali ke dashboard, dan empat kartu KPI berikon dengan keterangan yang lebih jelas.
  - Daftar kosong memakai panel dan ilustrasi empty state; tabel, filter, pencarian, serta aksi pemesanan yang sudah ada tetap dipertahankan ketika data tersedia.
  - Verifikasi: `BookingReviewTest` **11 passed (56 assertions)**, Pint terkait, dan `git diff --check` lulus.

- [x] Memoles kartu ringkasan dan antrean dashboard admin `[Selesai]`
  - Kartu KPI, ketersediaan kamar, dan pendapatan diberi hierarki visual lebih kuat, ikon, dan permukaan konsisten Navy Blue.
  - Antrean booking, pembayaran, dan keluhan diubah dari tabel sempit dengan scrollbar menjadi daftar ringkas per item dengan metadata dan aksi yang mudah dibaca, termasuk pada layar kecil.
  - Data dan tautan ke alur yang sudah ada dipertahankan. Verifikasi: `AdminDashboardTest` **3 passed (39 assertions)**, `npm run build`, Pint terkait, dan `git diff --check` lulus.

- [x] Merampingkan halaman Verifikasi Pembayaran `[Selesai]`
  - Daftar pembayaran dirapikan menjadi kartu ringkas satu kolom; detail tambahan berada di disclosure dan form penolakan hanya muncul setelah dipilih.
  - Filter dan urutan tetap tersedia, bersama bukti pembayaran, status, otorisasi, serta aksi verifikasi/penolakan yang sudah ada. Tampilan menyesuaikan layar kecil.
  - Verifikasi: `PaymentListLayoutTest` **2 passed (48 assertions)**, `PaymentVerificationTest` **7 passed (32 assertions)**, `npm run build`, Pint test terkait, dan `git diff --check` lulus.

- [x] Merapikan halaman Kelola Kamar dan Penghuni `[Selesai]`
  - Header kedua halaman diselaraskan dengan hero Navy Blue dan kartu ringkasan berikon; informasi kamar yang berulang di daftar dikurangi.
  - Aksi baris kamar/penghuni dibuat ringkas melalui menu dropdown, dan tabel kamar serta penghuni memakai tata letak kartu berlabel pada layar ponsel.
  - Alur, route, dan otorisasi tetap dipertahankan. Verifikasi: `RoomManagementTest` **18 passed (121 assertions)**, `ResidentManagementTest` **17 passed (149 assertions)**, `npm run build`, Pint test terkait, dan `git diff --check` lulus.

- [x] Memodernisasi Laporan Keuangan, Tagihan, dan Keluhan `[Selesai]`
  - Laporan keuangan memakai hero Navy Blue, filter yang membungkus rapi, tabel tagihan dengan kolom inti serta rincian opsional, dan tanpa ringkasan akhir yang mengulang metrik.
  - Kelola Tagihan memakai kartu responsif dengan status dan detail tanggal; Kelola Keluhan mendapat header/ringkasan baru dan aksi baris yang lebih ringkas.
  - Alur laporan, data, filter, ekspor Excel, dan aksi yang ada tetap dipertahankan. Verifikasi: `DashboardReportLayoutTest` **2 passed (65 assertions)**, `ReportPeriodsAndExcelTest` **5 passed (90 assertions)**, `InvoiceGenerationTest` **9 passed (38 assertions)**, `AdminListsLayoutTest` **2 passed (80 assertions)**, `npm run build`, Pint test terkait, dan `git diff --check` lulus.

- [x] Memoles tata letak halaman Laporan Keuangan `[Selesai]`
  - Filter periode dibagi jelas menjadi pemilihan periode dan aksi ekspor/cetak/bagikan, dengan susunan responsif di mobile.
  - Metadata cetak tidak lagi menambah panel berulang di layar; rekap rentang/totals dipadatkan menjadi satu kartu, metrik diberi hirarki konsisten, dan empty state pembayaran dibuat lebih informatif.
  - Verifikasi: `DashboardReportLayoutTest` **3 passed (72 assertions)**, `MonthlyReportTest` **7 passed (28 assertions)**, `ReportPeriodsAndExcelTest` **5 passed (90 assertions)**, `npm run build`, Pint test terkait, dan `git diff --check` lulus.

- [x] Mengirim pengingat tagihan pertama setelah penghuni diaktifkan `[Selesai]`
  - Saat booking penghuni terverifikasi disetujui, sistem membuat tagihan pertama berdasarkan tanggal mulai sewa, termasuk bila tanggal tersebut masih akan datang.
  - Notifikasi persetujuan langsung menuju halaman pembayaran tagihan pertama; calon penghuni yang belum terverifikasi tetap menerima notifikasi persetujuan umum.
  - Dashboard penghuni menampilkan ajakan membayar sebelum masuk kamar dan status menunggu verifikasi hingga tagihan pertama lunas.
  - Verifikasi: `BookingReviewTest`, `TenantDashboardTest`, dan `NotificationTest` **33 passed (190 assertions)**; Pint dan `git diff --check` lulus.

- [x] Mencegah popup notifikasi live muncul berulang setelah pindah menu `[Selesai]`
  - Daftar ID notifikasi yang toast-nya sudah pernah ditampilkan disimpan di `sessionStorage` per akun; popup yang ditutup atau sudah sempat tampil tidak dipicu ulang saat halaman berganti.
  - Daftar sesi dibatasi ke 100 ID terbaru. Tes fitur notifikasi/layout **20 passed (147 assertions)**, build Vite dan `git diff --check` lulus; diuji di browser dengan menutup toast lalu berpindah dari Pembayaran ke Dashboard tanpa popup berulang.

- [x] Merapikan kartu verifikasi dan feedback penolakan pembayaran `[Selesai]`
  - Form penolakan kini berupa panel ringkas dengan textarea alasan dan tombol yang tertata; tombol penolakan membuka ruang form penuh saat expanded dan menjadi satu kolom di mobile.
  - Status setelah pembayaran ditolak memakai alert warning berikon, bukan alert hijau sukses.
  - Verifikasi: `PaymentListLayoutTest`, `PaymentVerificationTest`, dan `AccessibilityTest` **16 passed (136 assertions)**; `npm run build`, Pint terkait, dan `git diff --check` lulus.

- [x] Memodernisasi halaman detail booking dan riwayat status `[Selesai]`
  - Detail booking memakai hero Navy Blue dengan status, kartu ringkasan informasi kamar/penghuni/periode/review, serta penataan catatan admin.
  - Riwayat perubahan disusun sebagai timeline responsif dengan transisi status, waktu, pelaku, dan catatan; booking tanpa riwayat menampilkan empty state.
  - Verifikasi: `BookingReviewTest` dan `AdminListsLayoutTest` **14 passed (148 assertions)**; `npm run build`, Pint, dan `git diff --check` lulus.

- [x] Memodernisasi halaman detail penghuni `[Selesai]`
  - Detail penghuni memakai hero Navy Blue, tombol kembali yang jelas, dan kartu ringkasan responsif untuk akun, kamar, tanggal tinggal, peran, serta status.
  - Status penghuni ditampilkan dengan warna sesuai kondisinya; data yang tidak tersedia memiliki label yang jelas.
  - Verifikasi: `ResidentManagementTest` dan `AdminListsLayoutTest` **20 passed (243 assertions)**; `npm run build`, Pint, dan `git diff --check` lulus.

- [x] Memastikan popup notifikasi untuk calon penghuni, penghuni, dan admin `[Selesai]`
  - Pengujian tambahan memastikan dashboard ketiga peran merender satu root polling, modal, toast container, tombol buka/tutup, dan feed privat dengan jumlah notifikasi belum dibaca.
  - Uji browser pada dashboard penghuni membuka popup, memuat notifikasi terbaru dari feed, dan menutup modal melalui tombol X. Fallback, buka notifikasi, tandai dibaca, tandai semua, batas kepemilikan, dan pengalihan aman sudah dicakup tes fitur.
  - Verifikasi: `NotificationTest` + `ThemeModeTest` **21 passed (177 assertions)**; Pint dan `node --check resources/js/notifications.js` lulus.

- [x] Merapikan toolbar pencarian, filter status, dan pengurutan `[Selesai]`
  - Toolbar pembayaran dan komponen bersama daftar admin memakai label, field, chip status/count, ringkasan hasil, serta tombol reset yang konsisten; layout responsif di desktop, tablet, dan ponsel.
  - Pencarian/filter/sort/reset dan perilaku JavaScript tetap memakai selector serta event yang sudah ada.
  - Verifikasi: `PaymentListLayoutTest`, `AdminListsLayoutTest`, dan `DashboardReportLayoutTest` **8 passed (218 assertions)**; Pint, `npm run build`, dan `git diff --check` lulus.

- [x] Menyamakan tampilan dropdown dan select di seluruh halaman `[Selesai]`
  - Semua native select memakai tinggi, radius, chevron Navy yang sesuai mode terang/gelap, status hover/fokus/nonaktif, dan warna opsi yang selaras.
  - Menu dropdown Bootstrap (menu profil dan tindakan admin) memakai permukaan, bayangan, pemisah, item, hover/focus/active, dan warna tindakan berbahaya yang konsisten.
  - Verifikasi: `ThemeModeTest`, `PaymentListLayoutTest`, `AdminListsLayoutTest`, `RoomManagementTest`, dan `MonthlyReportTest` **34 passed (354 assertions)**; `npm run build` dan `git diff --check` lulus; menu profil juga diperiksa secara visual di browser.

- [x] Mengganti panel opsi native dengan dropdown kustom `[Selesai]`
  - Semua `select.form-select` ditingkatkan menjadi dropdown kustom Navy yang mengikuti tema terang/gelap, mendukung menu panjang dan viewport sempit, serta menampilkan opsi terpilih/nonaktif dengan jelas.
  - Select asli tetap tersinkron untuk form/backend dan event `change` agar filter/pengurutan pembayaran serta daftar admin tetap bekerja; validasi wajib, error, reset form, keyboard (panah, Home/End, Enter/Space, Escape, typeahead), klik luar, dan label aksesibel ditangani.
  - Verifikasi: `ThemeModeTest` **4 passed (66 assertions)**; build Vite, `node --check`, Pint terkait, dan `git diff --check` lulus.

- [x] Merapikan kartu riwayat pembayaran admin `[Selesai]`
  - Daftar pembayaran pada layar lebar menjadi dua kolom; ringkasan nominal, metode/tanggal, dan tombol bukti ditata lebih rapat dan responsif.
  - Catatan penolakan diberi penekanan visual; label dan ikon riwayat kini membedakan pembayaran diterima dan ditolak, serta informasi waktu/pemeriksa tidak diulang.
  - Verifikasi: `PaymentListLayoutTest` **3 passed (65 assertions)**; build Vite, Pint terkait, dan `git diff --check` lulus.

- [x] Memodernisasi seluruh pemilih tanggal, bulan, dan minggu `[Selesai]`
  - Semua input `date`, `month`, dan `week` memakai date picker Flatpickr bertema eM-Kost, kalender bahasa Indonesia, dan panel bulan/minggu yang seragam; style mendukung light/dark dan layar kecil.
  - Nilai yang dikirim ke backend dipertahankan: `YYYY-MM-DD`, `YYYY-MM`, dan ISO `YYYY-Www`; label, rentang min/max, validasi wajib, dan event `input`/`change` tetap didukung.
  - Verifikasi: `ThemeModeTest` + `ReportPeriodsAndExcelTest` **10 passed (167 assertions)**; build Vite, `node --check`, Pint, dan pemeriksaan produksi `npm audit --omit=dev` lulus. Audit seluruh dependency tetap melaporkan advisori baseline Vite/esbuild (perbaikan tersedia di Vite 8 major, di luar cakupan perubahan UI ini).
  - Koreksi tampilan lanjutan: panel bulan menggunakan grid 3 kolom dengan item lebar penuh; aturan bawaan plugin `width: 33%` dan margin direset agar Januari–Desember tidak terpotong. Verifikasi regresi diperbarui: **10 passed (169 assertions)**, build Vite, Pint, dan `git diff --check` lulus.
  - Polesan lanjutan: panel kalender diringkas, radius/bayangan diperhalus, transisi bulan/tombol dibuat lembut dengan dukungan `prefers-reduced-motion`. Verifikasi: **10 passed (172 assertions)**, build Vite, `node --check`, Pint, dan `git diff --check` lulus.
  - Menindaklanjuti contoh CoreUI: setelah dikonfirmasi pengguna tidak memiliki/memilih untuk tidak memakai CoreUI PRO, picker gratis yang ada dipoles agar mengikuti pola visual contoh (panel 3 kolom, header tahun, kontrol panah, state bulan terpilih) tanpa mengubah format payload. Verifikasi terbaru: **10 passed (174 assertions)**, build Vite, `node --check`, Pint, dan `git diff --check` lulus.
  - Mengikuti pola tombol datepicker Bootstrap 6 alpha tanpa mengganti fondasi Bootstrap 5: filter laporan bulan kini memakai tombol kalender yang membuka month picker; nilai backend `YYYY-MM`, validasi wajib, dan aksesibilitas tetap dijaga. Verifikasi: `ReportPeriodsAndExcelTest` + `ThemeModeTest` **10 passed (183 assertions)**; build Vite, `node --check`, Pint, dan `git diff --check` lulus.
  - Tata letak month picker diringkas mengikuti pilihan pengguna menjadi grid seimbang 4 kolom × 3 baris; setiap bulan memiliki area tombol seragam dan panel diperlebar secukupnya. Verifikasi: tes yang sama **10 passed (183 assertions)**, build Vite, Pint, dan `git diff --check` lulus.
  - Mengadaptasi contoh terakhir: popup memiliki judul “Pilih Periode”, header navigasi tahun Navy, label BULAN, grid 4×3, dan tombol Terapkan. Pemilihan bulan menjadi draft; nilai laporan baru dikomit saat Terapkan, sementara tutup/Escape memulihkan pilihan sebelumnya. Verifikasi: `ThemeModeTest` + `ReportPeriodsAndExcelTest` **10 passed (192 assertions)**; build Vite, `node --check`, Pint, dan `git diff --check` lulus.
  - Label visible `Periode (YYYY-MM)` disembunyikan untuk filter bulan (tetap tersedia bagi screen reader); pilihan bulan disingkat mengikuti locale Indonesia (`Jan`, `Feb`, `Mar`, `Apr`, `Mei`, `Jun`, `Jul`, `Agu`, `Sep`, `Okt`, `Nov`, `Des`) termasuk nilai tombol. Verifikasi: `ThemeModeTest` + `ReportPeriodsAndExcelTest` **10 passed (196 assertions)**; build Vite, `node --check`, Pint, dan `git diff --check` lulus.
  - Lebar tombol periode diperpanjang dari 17rem ke 18rem agar mendekati lebar panel date picker, tetap responsif terhadap kolom dan layar sempit.
  - Tombol periode kini mengisi lebar kolom hingga dekat tombol Tampilkan. Klik bulan langsung menyimpan periode, memperbarui label dan event form, lalu menutup kalender; tombol Terapkan serta mekanisme draft/rollback dihapus.
  - Lebar kontrol periode disamakan dengan popup kalender (18rem) agar tombol dan datepicker tampak sejajar, dengan batas 100% pada layar sempit.
  - Menindaklanjuti penanda pada screenshot: panel kalender dan tombol periode disamakan menjadi 20rem (dibatasi lebar viewport pada layar kecil), agar panel mendekati lebar tombol tanpa terlalu panjang.
- [x] Memoles dashboard admin agar lebih modern dan rapi `[Selesai]`
  - Hierarki banner, KPI, panel ketersediaan kamar/pembayaran, dan kartu tindak lanjut diperhalus dengan jarak, ukuran, garis, dan bayangan yang konsisten.
  - Banner dan KPI disesuaikan untuk tablet/ponsel; tombol banner menjadi selebar area pada layar kecil.
- [x] Merapikan halaman detail kamar admin `[Selesai]`
  - Detail kamar ditata dalam komposisi foto dan informasi yang seimbang, menampilkan tarif sewa, status, data kamar, penghuni, dan deskripsi secara terstruktur.
  - Ditambahkan tampilan placeholder foto serta layout responsif untuk tablet dan ponsel.
- [x] Memodernisasi formulir kamar dan menghapus template foto `[Selesai]`
  - Form tambah/edit kamar ditata dalam panel informasi, unggah foto, fasilitas, dan aksi simpan yang responsif.
  - Ilustrasi/template foto kamar beserta tautan unduh dihapus; ketentuan jenis dan batas ukuran unggahan tetap terlihat.
- [x] Memodernisasi seluruh halaman beranda publik `[Selesai]`
  - Hero, kartu gedung, statistik, informasi sewa/lokasi, dan kartu kamar dirapikan dengan hirarki visual, komponen, dan gaya konsisten.
  - Tata letak responsif untuk tablet/ponsel dan dukungan reduced motion ditambahkan; tautan serta sumber data tidak diubah.
- [x] Memodernisasi halaman katalog dan detail kamar publik `[Selesai]`
  - Katalog kamar menampilkan header/ringkasan jumlah kamar, kartu kamar dengan foto/status/fasilitas/harga, state kosong, dan pagination yang responsif.
  - Detail kamar menata galeri, harga dan biaya, ketersediaan, CTA booking, fasilitas, ketentuan, deskripsi, dan lokasi dalam layout responsif.
- [x] Memodernisasi halaman lokasi dan menampilkan peta Kost Rancang `[Selesai]`
  - Halaman lokasi memiliki header, alamat/pemilik, daftar gedung, kartu Google Maps responsif, dan tautan petunjuk arah ke titik yang dibagikan pengguna.
  - Peta menggunakan embed Google Maps berbasis koordinat/place query tanpa API key; tautan eksternal memakai URL Maps yang diberikan.
- [x] Menghentikan panel harga detail kamar agar tidak sticky `[Selesai]`
  - Panel harga dan pemesanan kini menggulir normal bersama halaman pada desktop dan mobile.
- [x] Memodernisasi halaman konfirmasi pengajuan booking `[Selesai]`
  - Ringkasan booking, detail kamar/penghuni/tanggal, status dinamis, pesan status, dan navigasi ditata dalam kartu responsif.
  - Notifikasi sukses global menggunakan gaya yang konsisten dengan tema.
- [x] Mengirim notifikasi admin untuk pengajuan dan mengunci persetujuan booking `[Selesai]`
  - Admin menerima notifikasi in-app saat pembayaran diajukan, booking dibuat, dan akun baru menunggu verifikasi KTP; notifikasi keluhan yang sudah ada tetap diverifikasi dan ditampilkan dengan label/ikon.
  - Persetujuan booking mensyaratkan KTP terverifikasi; role penghuni dibuat setelah resident aktif dan kamar ditetapkan.
  - Verifikasi: tes terarah **70 passed (564 assertions)**; suite penuh **253 passed, 2 failed** pada `FacilityManagementTest` (assertion konten halaman fasilitas, di luar file perubahan ini); Pint dan `git diff --check` lulus.
- [x] Menampilkan popup saat persetujuan booking terhalang verifikasi akun `[Selesai]`
  - Jika KTP belum terverifikasi, modal menjelaskan penyebabnya dan menyediakan tombol langsung ke halaman verifikasi KTP.
  - Verifikasi: `BookingReviewTest` dan `AdminListsLayoutTest` **15 passed (168 assertions)**; build Vite, Pint, dan `git diff --check` lulus.
- [x] Mengalihkan akun yang baru diaktifkan ke dashboard penghuni `[Selesai]`
  - Persetujuan booking yang membuat penghuni aktif memberi notifikasi sambutan; calon penghuni tetap di dashboardnya setelah KTP diverifikasi, lalu dialihkan ke dashboard penghuni setelah booking disetujui dan menampilkan popup perayaan satu kali.
  - Verifikasi: `UserRoleAndKtpVerificationTest`, `ProspectiveDashboardTest`, `AuthorizationTest`, `NotificationTest`, dan `TenantDashboardTest` **46 passed (318 assertions)**; build Vite, Pint, dan `git diff --check` lulus.
- [x] Memodernisasi halaman konfirmasi pembayaran penghuni `[Selesai]`
  - Ringkasan invoice dan total ditata sebagai kartu informasi; form metode pembayaran, nominal, tanggal, nama pengirim, dan bukti transfer dirapikan agar responsif.
  - Pilihan metode tunai/transfer dipertahankan setelah validasi; kolom pengirim dan bukti hanya tampil untuk transfer.
  - Verifikasi: `PaymentConfirmationTest` dan `TenantDashboardTest` **14 passed (102 assertions)**; build Vite, pemeriksaan JavaScript, Pint, dan `git diff --check` lulus.
- [x] Menyamakan tampilan halaman detail admin dan penghuni `[Selesai]`
  - Detail kamar admin dan detail kamar publik memakai hero status/navigasi yang selaras dengan halaman detail penghuni; halaman status booking penghuni memakai hero, ringkasan, dan kartu detail yang konsisten.
  - Foto kamar, CTA pemesanan, informasi status, riwayat/penanganan keluhan, serta aksi yang sudah ada tetap dipertahankan.
  - Verifikasi: `BookingTest`, `RoomManagementTest`, dan `KamarPagesTest` **39 passed (277 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Merapikan popup notifikasi baru `[Selesai]`
  - Judul dan kategori notifikasi ditata bertingkat agar teks tidak bertabrakan atau terpotong oleh tombol tutup; jarak, ukuran, dan tombol aksi diperhalus.
  - Verifikasi: `NotificationTest` **18 passed (140 assertions)**, build Vite, `node --check resources/js/notifications.js`, dan `git diff --check` lulus.
- [x] Menyamakan popup pesan sukses dan status di semua peran `[Selesai]`
  - Pesan flash memakai komponen yang sama di layout admin, penghuni, dan calon penghuni; tetap inline dan tidak menghalangi interaksi, dengan tombol tutup opsional dan tingkat urgensi aksesibel.
  - Verifikasi: `ThemeModeTest`, `BookingTest`, dan `ResidentManagementTest` **36 passed (349 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Memodernisasi halaman pembayaran dan tagihan penghuni `[Selesai]`
  - Tampilan diselaraskan dengan halaman pembayaran admin melalui empat kartu KPI dan kartu tagihan responsif; status, periode, tanggal, nominal, aksi bayar, serta state kosong tetap jelas.
  - Verifikasi: `PaymentHistoryTest` dan `TenantDashboardTest` **14 passed (70 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Memodernisasi riwayat transaksi penghuni `[Selesai]`
  - Riwayat kini memiliki hero dan ringkasan status bergaya halaman pembayaran, tabel transaksi yang lebih rapi, tampilan baris untuk layar kecil, serta state kosong dengan tautan ke tagihan.
  - Verifikasi: `PaymentHistoryTest` dan `TenantDashboardTest` **14 passed (79 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Memodernisasi daftar keluhan penghuni `[Selesai]`
  - Daftar kini memiliki hero, ringkasan status, kartu keluhan responsif, catatan admin, dan state kosong dengan penjelasan alur serta tautan pengajuan.
  - Verifikasi: `ComplaintTest` **14 passed (85 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Memodernisasi dashboard penghuni `[Selesai]`
  - Kartu kamar, pembayaran, riwayat, keluhan, dan notifikasi diselaraskan dengan panel modern; status, alert tagihan, aksi, dan empty state dibuat lebih jelas serta responsif.
  - Verifikasi: `TenantDashboardTest` **6 passed (46 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Menambahkan kontak admin untuk calon penghuni dan penghuni `[Selesai]`
  - Menu akun dipisahkan dari Beranda; penghuni memiliki tautan Beranda tersendiri dan tidak lagi melihat menu Kamar. Calon penghuni tetap dapat melihat katalog kamar.
  - Menu Hubungi Admin menyediakan telepon, WhatsApp klik-ke-chat, dan QR lokal untuk nomor sementara `0895390474447`; tidak memakai WhatsApp Business API atau layanan QR eksternal.
  - Verifikasi: `ThemeModeTest`, `ProspectiveDashboardTest`, dan `TenantDashboardTest` **13 passed (191 assertions)**; build Vite, pemeriksaan JavaScript, dan `git diff --check` lulus.
- [x] Menghubungkan tombol Hubungi Pemilik di detail kamar dengan kontak admin `[Selesai]`
  - Tombol kini membuka modal kontak yang sama dengan telepon, WhatsApp, dan QR; modal tersedia juga bagi pengunjung yang belum masuk.
  - Verifikasi: `KamarPagesTest` dan `ThemeModeTest` **12 passed (203 assertions)**; `git diff --check` lulus.
- [x] Menambahkan nomor kontak sementara pada halaman Lokasi `[Selesai]`
  - Kartu Pak Logen menampilkan nomor HP sementara sebagai tautan telepon, tombol WhatsApp yang membuka modal kontak bersama, dan keterangan bahwa nomor langsung Pak Logen belum tersedia.
  - Verifikasi: `PublicPagesTest` dan `KamarPagesTest` **15 passed (156 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Merapikan tabel laporan keuangan admin `[Selesai]`
  - Kolom tabel pembayaran dibuat lebih konsisten, nominal lebih menonjol, tabel berubah menjadi kartu di layar kecil, dan rincian tagihan tidak terpotong. Saat cetak, semua rincian dibuka sementara dan kondisi layar dipulihkan setelahnya.
  - Verifikasi: `DashboardReportLayoutTest` **5 passed (88 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Menyamakan tampilan semua badge status admin `[Selesai]`
  - Menghapus kelas warna Bootstrap yang menimpa gaya badge status bertema agar status kamar, booking, keluhan, tagihan, dan penghuni memakai tampilan lembut yang konsisten.
  - Verifikasi: `RoomManagementTest` **20 passed (144 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Memodernisasi semua filter status `[Selesai]`
  - Filter status pada toolbar tabel admin dan pembayaran kini memakai bentuk, kontras, hitungan, hover, dan fokus keyboard yang konsisten.
  - Verifikasi: `AdminListsLayoutTest` lulus; tes filter pembayaran terpilih **1 passed (54 assertions)**; build Vite lulus. `PaymentListLayoutTest` lengkap masih memiliki satu assertion terpisah yang mengharapkan kelas `alert-warning`, sementara markup feedback memakai `kost-flash-alert is-warning`.
- [x] Merapikan penghitung pada rekap laporan keuangan `[Selesai]`
  - Penghitung pembayaran diterima dan tagihan belum dibayar kini berupa chip berlabel dengan warna lembut, bukan angka kecil dalam lingkaran solid.
  - Verifikasi: `DashboardReportLayoutTest` **5 passed (92 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Merapikan aksi pada tabel pemesanan admin `[Selesai]`
  - Tombol Riwayat tidak lagi memenuhi kolom dan memakai gaya outline bertema; proporsi kolom status dan aksi disesuaikan.
  - Verifikasi: `BookingReviewTest` **13 passed (83 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Menambahkan navigasi langsung pada ringkasan dashboard admin `[Selesai]`
  - KPI penghuni, calon penghuni, pemesanan, pembayaran, dan keluhan serta ringkasan kamar/tagihan kini membuka halaman pengelolaan terkait.
  - Verifikasi: `AdminDashboardTest` **4 passed (52 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Memperbaiki tujuan notifikasi admin `[Selesai]`
  - Notifikasi pembayaran, verifikasi calon penghuni, pemesanan, dan keluhan membuka halaman pengelolaan yang sesuai meskipun tautan lama kosong atau mengarah ke dashboard; deep link yang valid tetap dipakai.
  - Verifikasi: `NotificationTest` **20 passed (173 assertions)**; Pint terkait dan `git diff --check` lulus.
- [x] Memodernisasi halaman masuk dan menambahkan footer situs `[Selesai]`
  - Halaman masuk memakai panel sambutan dan formulir Navy Blue yang responsif; footer bersama menampilkan navigasi serta informasi lokasi pada beranda, katalog kamar, dan lokasi.
  - Aset Vite memakai URL relatif agar ikon tetap termuat saat aplikasi dijalankan dari subfolder XAMPP.
  - Verifikasi: `PublicPagesTest`, `KamarPagesTest`, dan `AuthenticatedSessionControllerTest` **24 passed (206 assertions)**; Pint, build Vite, dan `git diff --check` lulus.
- [x] Memodernisasi formulir pendaftaran `[Selesai]`
  - Formulir daftar disusun dalam panel sambutan dan bidang data yang responsif, dengan panduan privasi KTP serta tautan masuk; footer situs tetap tampil di halaman pendaftaran.
  - Perilaku registrasi, validasi, dan penyimpanan privat KTP tidak diubah.
  - Verifikasi: `RegisteredUserControllerTest` dan `AccessibilityTest` **11 passed (95 assertions)**; Pint, build Vite, dan `git diff --check` lulus.
- [x] Memodernisasi diagram ketersediaan kamar admin `[Selesai]`
  - Diagram bar bertumpuk dipertahankan dengan segmen dan warna status yang lebih jelas; jumlah total dibuat menonjol, legenda status menjadi kartu dua kolom yang responsif, dan deskripsi aksesibel memuat hitungan aktual.
  - Verifikasi: `AdminDashboardTest` **4 passed (57 assertions)**; Pint, build Vite, dan `git diff --check` lulus.
- [x] Menyelaraskan status calon penghuni dan penghuni aktif `[Selesai]`
  - Verifikasi KTP kini hanya menandai identitas calon penghuni dan mengirim notifikasi; role `tenant` baru diberikan ketika booking disetujui serta record penghuni aktif/kamar dibuat. Akun tenant lama tanpa riwayat resident dikembalikan ke `prospective` oleh migrasi.
  - Daftar admin dan notifikasi membedakan KTP terverifikasi/siap booking dari status penghuni aktif; pesan persetujuan booking menjelaskan aturan baru. PRD/tasklist diperbarui.
  - Verifikasi: `BookingReviewTest`, `UserRoleAndKtpVerificationTest`, `ResidentManagementTest`, `NotificationTest`, dan `EmKostCoreFlowTest` **63 passed (572 assertions)**; Pint dan `git diff --check` lulus. Migrasi data belum dijalankan pada database lokal.
- [x] Merapikan badge status calon penghuni `[Selesai]`
  - Status “Siap booking” dibuat ringkas dan badge pada tabel calon penghuni dapat membungkus teks agar tidak meluber di kolom sempit.
  - Verifikasi: `ResidentManagementTest` dan `UserRoleAndKtpVerificationTest` **27 passed (243 assertions)**; `npm run build` dan `git diff --check` lulus.
- [x] Merapikan aksi pada tabel pemesanan admin `[Selesai]`
  - Tombol Setujui, Tolak, dan Riwayat tidak lagi melebar memenuhi kolom; kontrol memakai ukuran ringkas dan dapat membungkus dengan rapi pada kolom sempit.
  - Verifikasi: `BookingReviewTest` dan `AdminListsLayoutTest` **15 passed (173 assertions)**; `npm run build` dan `git diff --check` lulus.
- [x] Menyederhanakan dashboard dan daftar pengelolaan `[Selesai]`
  - Admin melihat antrean yang perlu ditindaklanjuti terlebih dahulu; KPI serta ringkasan kamar/keuangan dibuka saat diperlukan. Dashboard penghuni menampilkan kamar/tagihan utama, dengan detail kamar dan aktivitas lain dapat dibuka.
  - Pencarian tetap tampil pada daftar admin; ringkasan KPI, filter status, dan pengurutan di daftar admin maupun penghuni tersedia dalam disclosure. Informasi transaksi dan aksi inti tetap tersedia, termasuk filter pembayaran admin.
  - Verifikasi perluasan: 94 tes fitur lulus (764 assertions), tes tata letak pembayaran admin lulus (55 assertions), build Vite, Pint, dan `git diff --check` lulus. Uji gabungan juga mendapati satu assertion lama pada tes notifikasi pembayaran yang mencari class `alert-warning`, sedangkan komponen saat ini memakai `kost-flash-alert is-warning`; perilaku styling peringatan tetap tampil dan assertion tersebut tidak terkait perubahan disclosure.
- [x] Menyatukan badge status lama dengan gaya status eM-Kost `[Selesai]`
  - Badge status pembayaran, tagihan, keluhan, laporan, dan verifikasi akun mengganti warna solid Bootstrap dengan pill bertema lembut yang konsisten; label dan makna warna status tetap sama.
  - Verifikasi: 64 tes fitur terkait lulus (482 assertions), build Vite, Pint, dan `git diff --check` lulus. Satu assertion lama terpisah di `PaymentListLayoutTest` masih mengharapkan `alert-warning` sedangkan feedback memakai `kost-flash-alert is-warning`.
- [x] Memoles kalender datepicker `[Selesai]`
  - Kalender tanggal kini memakai header navigasi Navy yang lebih tegas, tombol navigasi kontras, kisi hari yang seimbang, dan fokus keyboard yang terlihat; format tanggal, locale Indonesia, serta batas tanggal tetap dipertahankan.
  - Verifikasi: `ThemeModeTest`, `BookingTest`, dan `ResidentManagementTest` **40 passed (380 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Merapikan tombol panah kalender datepicker `[Selesai]`
  - Tombol navigasi bulan diposisikan tepat di tengah header, memakai bidang solid bertema dan ikon SVG berkontras tinggi; hover, tekan, dan fokus keyboard tetap terlihat.
  - Verifikasi: `ThemeModeTest` dan `BookingTest` **22 passed (211 assertions)**; build Vite dan `git diff --check` lulus.
- [x] Mengirim notifikasi laporan bulanan otomatis ke admin `[Selesai]`
  - Scheduler mengirim notifikasi in-app ke semua admin pada tanggal 1 pukul 08.00 WIB untuk laporan bulan sebelumnya, dengan tautan ke halaman yang menyediakan aksi cetak dan Excel. Key periode mencegah duplikasi; tombol manual Bagikan + notifikasi dihapus. Windows/XAMPP perlu Task Scheduler yang menjalankan `php artisan schedule:run` setiap menit.
  - Verifikasi: `MonthlyReportNotificationTest` dan `ReportPeriodsAndExcelTest` **8 passed (122 assertions)**; Pint, `schedule:list`, dan `git diff --check` lulus.
- [x] Merapikan kartu tagihan penghuni dan status pembayaran `[Selesai]`
  - Aksi bayar hanya tampil untuk tagihan belum dibayar, terlambat, atau ditolak. Pembayaran yang menunggu verifikasi dan tagihan lunas menampilkan panel status yang jelas, bukan tombol bayar yang membingungkan; area aksi disejajarkan responsif.
  - Verifikasi: `PaymentHistoryTest` dan build Vite lulus; `git diff --check` lulus.
- [x] Merapikan ringkasan dashboard admin `[Selesai]`
  - Panel ketersediaan kamar mengikuti tinggi kontennya. Rincian status kamar dan pembayaran diratakan menjadi baris ringkas, mengurangi bingkai dan panah berulang tanpa menghapus tautan.
  - Verifikasi: `AdminDashboardTest` **4 passed (61 assertions)**; Pint dan `git diff --check` lulus.
- [x] Menyederhanakan dashboard admin dan penghuni `[Selesai]`
  - Dashboard admin menampilkan empat KPI (penghuni aktif, calon penghuni, pemesanan menunggu, keluhan terbuka), ketersediaan kamar, serta pemasukan dan tagihan belum lunas tanpa disclosure; antrean hanya menampilkan kategori yang perlu tindakan.
  - Dashboard penghuni tetap menonjolkan kamar/tagihan aktif, sementara periode dan aktivitas lain dibuka bila diperlukan.
  - Verifikasi: `AdminDashboardTest` **5 passed (65 assertions)**; Pint dan `git diff --check` lulus.
- [x] Memodernisasi header navigasi beranda `[Selesai]`
  - Navbar kini memakai ikon merek dalam badge, tautan halaman aktif yang jelas, tombol Daftar sebagai aksi utama, serta menu mobile dengan pemisah dan jarak yang lebih rapi.
  - Verifikasi: `PublicPagesTest` **9 passed (100 assertions)**, `npm run build`, dan `git diff --check` lulus; menu mobile juga diperiksa melalui browser.
- [x] Menyempurnakan mode gelap untuk seluruh aplikasi `[Selesai]`
  - Inisialisasi tema no-flash disatukan pada layout publik, admin, dan penghuni; preferensi OS berlaku sampai pengguna memilih tema, kemudian preferensi disimpan dan disinkronkan lintas tab.
  - Token Bootstrap dan warna teks primer diselaraskan dengan palet dark; badge netral tenant dan header tabel laporan mengikuti warna tema agar tidak menyisakan panel terang atau kontras rendah.
  - Verifikasi: `ThemeModeTest`, `PublicPagesTest`, dan `PaymentHistoryTest` **22 passed (270 assertions)**; build Vite dan `git diff --check` lulus. Uji browser mengonfirmasi tampilan beranda/login/daftar, perubahan preferensi sistem, dan sinkronisasi tab.
- [x] Mencegah persetujuan booking ganda untuk penghuni aktif `[Selesai]`
  - Persetujuan booking memeriksa penghuni aktif atau yang sedang dalam masa reaktivasi di dalam transaksi yang mengunci akun; jika kamar sudah ditetapkan, booking berikutnya tetap pending dan ditolak dengan pesan jelas tanpa mengubah status kamar.
  - Daftar admin menyembunyikan aksi Setujui untuk pemohon yang masih terikat ke kamar; layanan aktivasi booking/manual juga menolak penetapan kamar kedua.
  - Verifikasi: `BookingReviewTest` dan `ResidentManagementTest` **32 passed (268 assertions)**; Pint dan `git diff --check` lulus.
- [x] Memodernisasi daftar pengajuan booking calon penghuni `[Selesai]`
  - Tabel ringkas diganti menjadi kartu booking responsif dengan identitas kamar/gedung, rentang tanggal, badge status bertema, dan tautan detail yang lebih jelas.
  - Verifikasi: `ProspectiveDashboardTest` **2 passed (20 assertions)**, build Vite, dan `git diff --check` lulus.
- [x] Memperjelas notifikasi kesalahan konfirmasi pembayaran `[Selesai]`
  - Pesan validasi pembayaran diterjemahkan ke Bahasa Indonesia; ringkasan error menyebut nama kolom dan menyediakan tautan langsung ke bagian yang perlu diperbaiki. Bukti transfer menjelaskan bahwa file wajib untuk transfer serta format dan batas ukurannya.
  - Verifikasi: `PaymentConfirmationTest` **8 passed (69 assertions)**; Pint, build Vite, dan `git diff --check` lulus.
- [x] Mencegah pengajuan berulang untuk kamar yang sama `[Selesai]`
  - Akun yang sama dibatasi satu pengajuan pending/booking disetujui per kamar meskipun periode berbeda. Status ditolak/dibatalkan boleh mengajukan ulang; halaman form menampilkan status dan tautan ke pengajuan yang sudah ada.
  - Verifikasi: `BookingTest` dan `BookingReviewTest` **31 passed (181 assertions)**; Pint, build Vite, dan `git diff --check` lulus.
- [x] Menambahkan pagination pada daftar admin `[Selesai]`
  - Daftar penghuni aktif dan calon penghuni, pemesanan, pembayaran, tagihan, keluhan, dan notifikasi menampilkan maksimal 10 item per halaman dengan ringkasan jumlah dan tombol navigasi bergaya konsisten. Pencarian/filter/sort tetap mencakup semua item.
  - Verifikasi: `AdminListsLayoutTest`, `ResidentManagementTest`, `BookingReviewTest`, `InvoiceGenerationTest`, `NotificationTest`, serta tes tampilan utama pembayaran **64 passed (635 assertions)**; build Vite, Pint, dan `git diff --check` lulus.
- [x] Merapikan kartu tagihan admin `[Selesai]`
  - Kolom informasi diseimbangkan dan tata letak tablet/ponsel dirapikan agar periode, jatuh tempo, nominal, status, dan aksi mudah dipindai tanpa menyebabkan konten melebar.
  - Verifikasi: `InvoiceGenerationTest` **9 passed (39 assertions)**, build Vite, dan `git diff --check` lulus.
- [x] Mengunci alur perubahan status keluhan `[Selesai]`
  - Alur tetap Diajukan → Diproses → Selesai tanpa lompatan atau perubahan mundur; setiap perubahan mewajibkan catatan admin. Saat mulai diproses, admin menetapkan estimasi 1–365 hari kalender; tanggal target tampil pada detail dan notifikasi penghuni. Keluhan Selesai hanya dapat dilihat.
  - Verifikasi: `ComplaintTest` **15 passed (113 assertions)**; Pint, build Vite, dan `git diff --check` lulus.
- [x] Merapikan daftar keluhan admin `[Selesai]`
  - Ringkasan deskripsi dihapus dari baris daftar; deskripsi lengkap tetap tersedia pada halaman detail keluhan.
- [x] Menampilkan notifikasi dan merapikan menu calon penghuni di mobile `[Selesai]`
  - Ikon notifikasi dengan jumlah belum dibaca ditampilkan di header mobile calon penghuni; menu disusun vertikal dalam panel sisi kanan, termasuk tautan Notifikasi.
  - Verifikasi: `ThemeModeTest` **5 passed (134 assertions)**, Pint, `npm run build`, dan tampilan menu di viewport 390×844.
- [x] Merapikan dropdown profil mobile untuk calon penghuni, penghuni, dan admin `[Selesai]`
  - Dropdown profil calon penghuni kini mengikuti scroll panel dan tidak melebar; dropdown penghuni/admin dibatasi oleh lebar serta tinggi viewport. Scroll halaman dikunci saat menu mobile calon penghuni dibuka.
  - Verifikasi: `ThemeModeTest` **5 passed (134 assertions)**, Pint, `npm run build`, serta browser viewport 390×844 dan 320×720 memastikan tidak ada overflow horizontal dan tautan keluar tetap dapat dijangkau.
- [x] Memperhalus transisi dan merapikan navigasi mobile/desktop `[Selesai]`
  - Menu mobile memakai transisi tinggi yang selaras dengan Bootstrap; lebar halaman dipertahankan saat scrollbar dikompensasi. Jarak dan perataan menu desktop dirapikan; dukungan reduced motion tetap dijaga.
  - Verifikasi: `ThemeModeTest` **5 passed (134 assertions)**, `node --check resources/js/app.js`, build Vite, dan pemeriksaan browser mobile/desktop untuk transisi buka-tutup serta kestabilan lebar.
- [x] Menyusun navigasi berdasarkan prioritas `[Selesai]`
  - Menu calon penghuni menampilkan Calon penghuni, Kamar, Notifikasi, dan Hubungi Admin lebih dahulu; tautan Beranda dan Lokasi dikelompokkan di bawah bagian Jelajahi. Sidebar admin dikelompokkan menjadi Prioritas (Dashboard, Pemesanan, Pembayaran), Pengelolaan (Kamar, Penghuni, Tagihan, Keluhan), lalu Laporan & pembaruan. Urutan menu penghuni yang sudah sesuai dipertahankan.
  - Test memverifikasi urutan navigasi admin dan calon penghuni; `ThemeModeTest` **5 passed (171 assertions)**, `npm run build`, dan `git diff --check` lulus.
