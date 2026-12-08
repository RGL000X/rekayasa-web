# Task Checklist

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

- [x] ✅ Manajemen peran pengguna + verifikasi KTP admin `[Selesai]`
  - Admin `/admin/penghuni`: semua pengguna; badge peran Indonesia **Calon penghuni / Penghuni / Admin**; `text-bg-warning` calon penghuni + `text-bg-success` penghuni + `text-bg-primary` admin; pilih peran `prospective`, `tenant`, `admin`; server validation + `changeRole` admin-only; route `POST /admin/penghuni/{user}/role`.
  - Verifikasi KTP `admin.penghuni.verify`: KTP privat + unduh **Unduh KTP** via `GET /id-card/{user}/download`, `user.id-card.download`, `viewIdCard`, private disk + anti path traversal + attachment.
  - Keputusan admin `POST /admin/penghuni/{user}/ktp/valid` + `.../ktp/invalid`; **Valid** mencatat `users.id_card_verified_at` + `role=tenant` (penghuni); **Tidak Valid** membiarkan peran calon penghuni + membersihkan verifikasi + pesan `Tolong cek lagi data yang kamu berikan, statusnya tetap calon penghuni.`
  - Tombol verification pada daftar: **Verifikasi → Lihat** bila `id_card_verified_at`.
  - Migration `2026_12_08_020216_add_id_card_verification_to_users_table`; `User::id_card_verified_at` cast + `isIdCardVerified`.
  - Label/status dipusatkan `App\Support\StatusLabels`; status booking, pembayaran, tagihan, kamar, keluhan, penghuni, peran, verifikasi, metode, kategori, notifikasi, dan peran pengguna ditampilkan Bahasa Indonesia; key status database tidak diubah.
  - Test `tests/Feature/Admin/UserRoleAndKtpVerificationTest.php`; test lama disesuaikan ke label Bahasa Indonesia tanpa melemahkan pemeriksaan.
  - Verifikasi: `php artisan test` **187 passed (1004 assertions)**; Pint `--test` untuk seluruh PHP yang berubah passed. Pint `--test` seluruh repo melaporkan baseline `bootstrap/providers.php` + `config/auth.php` (tidak diubah); `npm run build` tidak perlu karena tidak ada perubahan CSS/JS/Vite. Tidak menjalankan migration terhadap MySQL lokal; `.env` tidak diubah.
