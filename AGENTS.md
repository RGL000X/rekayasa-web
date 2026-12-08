# AGENTS.md

## Project reality
- The current code is a Laravel 11 / PHP 8.2 inventory CRUD (`products`, `stocks`, `transactions`) used only as a starter template. The actual target is the eM-Kost system specified in `agent/prd.md` and `agent/design.md` (Indonesian); replace or ignore the inventory CRUD as needed.
- `README.md` is stock Laravel boilerplate. The product requirements and UI guidance are `agent/prd.md` and `agent/design.md`.
- `agent/task-instruction.md` requires updating `.agents/tasklist.md` after each task, but that file is currently deleted from the working tree; recreate it if you follow that workflow. The docs are in `agent/`, not `.agents/`.
- No auth, roles, bookings, payments, or complaints exist yet; build them for eM-Kost. `User` is default Laravel only.

## Commands
- Tests: `php artisan test`; single file: `php artisan test tests/Feature/ExampleTest.php`; filter: `php artisan test --filter=ExampleTest`. There is no `composer test` or `npm test` script.
- Format PHP: `vendor\bin\pint` (add `--test` to check without rewriting).
- Frontend: `npm run dev` while editing; `npm run build` after CSS/JS changes. `public/build` is gitignored, so pages using `@vite` fail without a build.

## Environment
- Windows + XAMPP; project is `C:\xampp\htdocs\rekayasa-web`.
- Local `.env` (gitignored) uses MySQL database `rekayasa-web`; `.env.example` defaults to SQLite. Do not overwrite `.env` with `.env.example`.
- `phpunit.xml` leaves `DB_CONNECTION` commented out, so DB-backed tests would use the local MySQL database. Configure SQLite `:memory:` before adding `RefreshDatabase` tests.

## Architecture and gotchas
- The inventory routes/controllers/views are template scaffolding, not the eM-Kost architecture. They implement only `index/create/store/edit/update/destroy`; the registered `show` routes have no controller methods and will error.
- No `/` route; `tests/Feature/ExampleTest.php` expects 200 and fails with 404. Treat it as a stale baseline failure, not a regression.
- Template controllers use `$request->all()` plus model `$fillable` with no validation, auth middleware, or policies. Do not copy that pattern into eM-Kost; validate server-side and enforce role access per `agent/prd.md`.
- Template schema quirks (`id_products` FK, `stocks.type` enum `masuk|keluar`, boolean `transactions.status`) are not eM-Kost requirements; design the eM-Kost schema from the PRD instead.
- Template views extend `resources/views/layout.blade.php` with hand-written CSS in `resources/css/app.css`. `agent/design.md` requires Bootstrap 5, which is not installed—add it rather than assuming Bootstrap classes or scripts work.
- No CI, JS tests, TypeScript, or static analysis; Pint is the only formatter/linter installed.
