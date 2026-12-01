# Progress — LamanCamp

Rekod setiap langkah pembangunan. Format: `[YYYY-MM-DD HH:MM] status — ringkasan`.

---

## 2026-12-01

### [04:02] info — Semak workspace asal
- Root: `D:\laragon\www\camp`.
- Kandungan asal ialah fail/artifact harness (`craft.json`, `feed.json`, `usage.json`, `build-activity.log`, folder `app`, `capture`, `inbox`, `investigation.cany`, `reference`). Tiada projek Laravel wujud.
- `craft.json` menyatakan matlamat asal: sistem campsite Laravel, alias `camp.test`, payment ToyyibPay.

### [04:03] info — Cadanganfungsi tambahan
- Cadangan diserahkan kepada user: enjin booking + availability, ToyyibPay server-side verification, impersonation + audit, revoke access per-campsite, map draft/publish, landing page dwibahasa, check-in QR, review, notifikasi, commission/payout, promo, maintenance, PDPA/2FA, laporan.
- Assumptions untuk MVP (dinyatakan): instant confirm booking, satu owner boleh banyak campsite, commission configurable default 0.

### [04:04] done — Pasang browse untuk Chrome user
- Jalankan `irm https://opencode.ai/browse/install.ps1 | iex`.
- `browse 0.1.5` dipasang ke `~/.local/bin`, ditambah ke PATH user dan config OpenCode.
- Chrome extension connected: `chrome-this-computer` (default), pairingState = `connected`.
- Status disahkan melalui `tools.browse.status()`.

### [04:04] info — Semak repo GitHub user
- `https://github.com/cryogenic/lamancamp.git` wujud, public, default branch `main`, size 0 (repo kosong, baru dicipta 2026-12-01).
- `git` tidak ada dalam PATH; ditemui di `D:\laragon\bin\git\cmd\git.exe`.
- Git repo di-init di root dengan branch `main`; remote `origin` = URL repo di atas.

### [04:04] info — Pilih stack
- PHP laluan PATH = 8.0.30 (XAMPP) — tidak sesuai untuk Laravel 12.
- Laragon ada PHP 8.3.33 di `D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` → guna ini untuk Composer/Artisan.
- Laravel 12.12.2 / framework v12.74.0 dipilih.
- Composer dijalankan dengan PHP 8.3 secara eksplisit: `composer.phar create-project laravel/laravel:^12 _scaffold`.
- Scaffold siap di `_scaffold` (artisan wujud, 112 package terpasang).

### [04:05] done — Terima arahan baru user
- User mahu **UI/UX premium**.
- User mahu **setiap langkah direkod dalam `progress.md`** — fail ini diwujudkan sebagai rekod rasmi.

### [04:06] done — Pindah scaffold Laravel ke root
- Semua fail dari `_scaffold` (termasuk `vendor`, `.env`, `artisan`, `composer.json`, folder app/config/database/resources/routes/storage) disalin ke `D:\laragon\www\camp`.
- Folder sementara `_scaffold` dipadam.
- `progress.md` dikekalkan (tidak ditimpa oleh scaffold).

### [04:06] done — Baiki autoload Composer
- `create-project` sebenarnya tamat dengan exit code 1: `ClassMapGenerator.php` gagal resolve `Faker\Provider\pt_PT\Company.php` (isu path Windows semasa autoload dump).
- Struktur fail vendor disahkan OK; jalankan semula `composer dump-autoload -o` dengan PHP 8.3 → berjaya, 6581 classes, package discovery DONE.
- Laravel kini boleh dijalankan.

### [04:07] done — Konfigurasi `.env`
- `APP_NAME=LamanCamp`, `APP_URL=http://127.0.0.1:8000`, `APP_LOCALE=en`, `APP_FALLBACK_LOCALE=en`.
- DB guna SQLite (`database/database.sqlite` diwujudkan) untuk development.
- Session/cache guna `file`, queue guna `sync` → tak perlu migration sessions/cache/jobs untuk MVP.
- Tambah setting ToyyibPay: `TOYYIBPAY_MODE=sandbox`, key/category kosong, URL sandbox `https://dev.toyyibpay.com/index.php/api/`, URL live `https://toyyibpay.com/index.php/api/`.
- `php artisan key:generate --force` berjaya. Laravel 12.74.0 disahkan.

### [04:08] done — Reka bentuk & jalankan migrasi
- 10 migration baru: `users` (ditambah `role`, `phone`, `locale`, `is_active`), `campsites`, `campsite_memberships`, `camp_lot_categories`, `facilities`, `camp_lots`, `camp_lot_facility`, `bookings`, `payments`, `audit_logs`, `app_settings`.
- `campsite_memberships` = pusat kawalan akses owner per-campsite (`active`/`revoked`, revoked_by, reason).
- `camp_lots.coordinates` JSON untuk overlay peta; `plan_path`, `plan_width`, `plan_height`, `plan_version` untuk pelan tapak.
- `bookings` simpan harga, status, payment_status, bill code & refno ToyyibPay.
- `php artisan migrate --force` berjaya — semua 13 migration DONE.

### [04:09] done — Model, relationships & akses bilingual
- Trait `App\Models\Concerns\HasLocalizedFields`: `localized()` ambil nilai ikut locale aktif, fallback ke `_en`.
- Model diwujudkan: `User`, `Campsite`, `CampsiteMembership`, `CampLotCategory`, `Facility`, `CampLot`, `Booking`, `Payment`, `AuditLog`, `AppSetting`.
- `Campsite::getRouteKeyName()` = `slug`; accessor `name`, `tagline`, `description`, `policies` dwibahasa.
- `User::canAccessCampsite()` semak membership `active`; super admin selalu benar.
- `CampLot::scopeAvailableBetween()` semak pertindihan booking (status pending_payment/confirmed/checked_in).
- `AppSetting::get()/set()` sokong nilai encrypted (Crypt) untuk key ToyyibPay.

### [04:10] info — Brand LamanCamp & theme warna
- Nama rasmi sistem: **LamanCamp** (dah set `APP_NAME=LamanCamp`).
- Logo user disalin ke `public/assets/brand/logo.jfif` (2048x1639, 42.5 KB).
- Analisis warna dominan guna GD:
  - Background/off-white: `#F0F0F0`
  - Navy gelap (utama): `#204060` / `#203060`
  - Emas/amber (aksen premium): `#C09030` / `#C09020`
- Theme akan guna: navy sebagai primary, gold sebagai accent, off-white sebagai surface, dengan tipografi moden & card berombak lembut.

### [04:11] done — Auth, role gates, middleware, impersonation & revoke access
- Middleware `SetLocale` (session locale, fallback en), `EnsureRole` (alias `role`), `EnsureCampsiteAccess` (alias `campsite.access`) didaftarkan dalam `bootstrap/app.php`.
- `EnsureCampsiteAccess` guna `?campsite=slug` atau session, sekat akses jika membership `revoked`, dan audit setiap aksi bukan-GET ketika impersonasi (boleh ditutup readonly).
- `AuthController`: login/register customer/register owner (auto cipta campsite draf + membership aktif + audit).
- `LocaleController`: tukar locale via POST, simpan ke session & `users.locale`.
- `OwnerController`: impersonate per-campsite, readonly option, exit impersonation; `toggle()` aktif/inactive owner; semua aksi diaudit.
- `MembershipController`: revoke/reactivate per-campsite dengan sebab & audit.

### [04:12] done — UI/UX premium & design system
- `public/assets/css/app.css`: token warna dari logo (navy `#204060`, gold `#C09030`, off-white), font Plus Jakarta Sans, butang, card, glass, badge, chip, form, table, sidebar dashboard, animasi ringan, responsive 980px/680px.
- Layout: `layouts/app.blade.php` (public), `layouts/dashboard.blade.php` (owner/admin), `layouts/auth.blade.php`, partial `flash` & `lang-switch`.
- Logo rasmi digunakan di nav, footer, sidebar, auth dan favicon.

### [04:13] done — Public frontend
- `HomeController` + `home.blade.php`: hero, statistik langsung, kad campsite published, bahagian “how it works”.
- `CampsiteController` + `campsites/show.blade.php`: landing per-campsite dengan peta overlay, senarai lot + kategori + kemudahan + polisi, CTA booking.
- `partials/map-view.blade.php`: overlay lot berbentuk segi empat/polygon atas pelan tapak; klik lot scroll ke kad lot.
- Booking: `BookingController` (pilih tarikh, semak availability pertindihan, kira subtotal/deposit/fee, cipta booking rujukan `LC-XXXXXXXX`), view create & show.

### [04:14] done — ToyyibPay service (sandbox)
- `config/toyyibpay.php` + `App\Services\ToyyibPayService`: mode sandbox/live dari DB setting, `createBill`, `paymentUrl`, `verifyCallback` (MD5 secret+status+order_id+refno+ok), `getBillTransactions`, `isPaid`.
- `PaymentController`: return URL, callback (hash validation + audit jika invalid), butang “Check payment status” sebagai fallback kerana callback tak boleh localhost.
- Admin `SettingController` + view: tukar mode, key/category (encrypted dalam DB), fee peratus/tetap; status gateway dipaparkan.

### [04:15] done — Owner & admin dashboard
- Owner: dashboard stats + peta + booking terbaru, edit profil campsite (draft/publish), CRUD kategori & lot (dwibahasa, kemudahan), editor peta (upload plan + lukis rect/polygon + simpan JSON), senarai booking + tukar status.
- Admin: dashboard statistik, senarai owner + impersonate, access control revoke/reactivate, senarai booking, facilities, audit log, settings.

### [04:16] info — Permintaan baru: gambar tambahan campsite
- User mahu owner campsite boleh memuat naik gambar tambahan (galeri) selain pelan tapak.
- Reka bentuk: jadual `campsite_images` (campsite_id, path, caption, alt, sort_order), multi-upload oleh owner, paparan galeri + lightbox di laman awam.

### [04:17] done — Galeri gambar campsite
- Migration `campsite_images` (path, caption, alt, sort_order) + model `CampsiteImage::url()` + relasi `Campsite::images()`.
- Routes owner: `POST /owner/campsite/images` (multi-upload max 12 sekali, max 20 per tapak) dan `DELETE /owner/campsite/images/{image}`.
- `Owner\CampsiteController`: storeImages (simpan ke `storage/app/public/campsites/{id}/gallery`, audit) & destroyImage (padam fail + rekod, audit).
- UI owner: borang muat naik berganda + kapsyen + grid galeri dengan butang padam di halaman profil tapak.
- UI awam: galeri foto di landing campsite dengan lightbox (klik/ESC), dan kad home guna foto pertama sebagai cover.
- Terjemahan EN/MS untuk semua label galeri ditambah.

### [04:18] done — Seeder demo data & aset visual
- `DatabaseSeeder` (idempotent): 1 super admin, 2 owner, 1 customer, 8 kemudahan, 3 campsite (2 published + 1 draft), 6 lot dengan koordinat peta, 2 galeri foto, 2 booking demo, setting sandbox/fee=0.
- Aset demo SVG dicipta: `public/assets/demo/site-plan.svg`, `gallery-sunrise.svg`, `gallery-riverside.svg`.
- Semua akaun demo guna password `password`; panel demo dipaparkan pada halaman login apabila `APP_ENV=local`.
- Jalankan `php artisan migrate --force` (tambahan `campsite_images` DONE) dan `php artisan storage:link` (symlink public/storage berjaya).
- Audit terjemahan: 230 static key, tiada yang missing kecuali prefix dinamik yang sah; EN/MS JSON valid.

### [12:20] done — Ujian browser menyeluruh
- Log masuk owner, admin dan guest; semua halaman awam, owner dan admin dimuat tanpa ralat konsol.
- Galeri: muat naik gambar ujian, papar 3 foto di owner + landing awam, uji lightbox buka/tutup, kemudian padam foto ujian (fail fizikal turut dipadam).
- Admin: impersonate dashboard owner (banner + exit), revoke akses per-campsite (owner dapat 403), reactivate akses (pulih).
- Booking: cipta booking baharu, papar ringkasan, uji butang bayar tanpa kredential ToyyibPay (ralat mesra dipaparkan), uji tarikh bertindih (tidak tersedia).
- Dwibahasa: tukar EN ↔ MS pada landing campsite; tajuk, kandungan dan flash bertukar dengan betul.
- Semua halaman owner (overview, profil, peta, lot, kategori, booking) dan admin (overview, owner, akses, kemudahan, booking, audit, setting) disemak.

### [12:24] done — Kemas bug & dokumentasi repo
- Buang paparan flash berganda pada halaman butiran booking (layout awam sudah memaparkan flash).
- Tulis semula `README.md` untuk LamanCamp: ciri, setup, akaun demo, ToyyibPay dan galeri.
- Kemas kini `.env.example` untuk LamanCamp + ToyyibPay; tambah artifact harness asal ke `.gitignore`.

### [12:30] done — Test suite & pemeriksaan akhir
- Ganti feature test default dengan `tests/Feature/LamanCampTest.php`: halaman awam/galeri, muat naik/padam galeri, revoke akses, booking bertindih dan tukar locale.
- `php artisan test`: **6 passed, 25 assertions**.
- `php -l` untuk semua PHP app/config/database/routes/tests: tiada ralat.
- `php artisan view:cache`: semua Blade berjaya dikompil; `route:list` berjaya.

### [12:31] done — Reset data demo bersih
- `php artisan migrate:fresh --seed --force` dijalankan; 14 migration + seeder demo selesai.
- `public/storage` symlink disahkan; fail ujian dibuang dan sesi dev dibersihkan.

### [12:33] done — Guna virtual host `camp.test`
- Betulkan `D:\laragon\etc\apache2\sites-enabled\auto.camp.test.conf`: `DocumentRoot` dan `<Directory>` kini menghala ke `D:/laragon/www/camp/public`, kemudian restart Apache.
- Kemas kini `APP_URL=http://camp.test` dalam `.env` dan `.env.example`, serta arahan setup dalam `README.md`.
- Semakan HTTP: `camp.test` pulang 200 dengan tajuk LamanCamp; CSS, logo dan symlink `storage` pulang 200; `.env` dilindungi (404).
- Ujian browser penuh di `camp.test`: halaman awam, 6 halaman owner, 7 halaman admin, impersonation + exit, booking guest baharu, mesej ToyyibPay tidak dikonfigurasi, dan tukar bahasa EN ↔ MS — semua lulus tanpa ralat konsol.
- Betulkan lightbox galeri yang memuat semula halaman kerana `src=""`; kini atribut `src` hanya ditambah apabila foto dibuka dan dibuang semula apabila ditutup.
- Betulkan petunjuk URL pada profil owner supaya memaparkan URL sebenar (`/campsites/{slug}`) dan bukan `lamancamp.test/c/...` yang tidak wujud.
- Kemas kini metadata `composer.json` kepada `lamancamp/platform` dan segarkan `composer.lock`; `composer validate` lulus.

### [12:36] done — Pemeriksaan akhir selepas reset
- `php artisan migrate:fresh --seed --force`: 14 migration + demo seeder berjaya; sesi dev dibersihkan.
- `php artisan test`: **6 passed, 25 assertions**.
- `php -l` semua PHP dalam `app`, `bootstrap`, `config`, `database`, `routes`, `tests`: tiada ralat.
- `php artisan view:cache`: semua Blade dikompil; `php artisan route:list --except-vendor` berjaya.
- Smoke test akhir `camp.test`: home, landing campsite dan login pulang 200, tiada imej rosak atau ralat konsol; panel akaun demo muncul pada halaman login.

### [12:37] done — Commit & push ke `cryogenic/lamancamp`
- Commit awal `4d74347` — “Build LamanCamp campsite booking platform” (137 fail, 16,011 baris).
- Push ke `origin/main` berjaya; branch `main` kini menjejak `origin/main`.
- Disahkan remote `refs/heads/main` = `4d743477151f41a8efe35aecb67af54b107ee52b`.
- Artifact harness asal (`craft.json`, `feed.json`, `usage.json`, `capture/`, `inbox/`, `investigation.cany/`, `reference/`) dan `.env`/SQLite tidak dimasukkan ke repo.

### [14:29] done — Shortcut akaun demo pada halaman login
- Panel demo kini memaparkan 4 butang satu klik: admin, owner pertama, owner kedua dan guest. Klik butang mengisi emel + kata laluan dan terus menghantar borang log masuk.
- Label peranan diterjemahkan sepenuhnya (EN/MS): System admin / Pentadbir sistem, Campsite owner / Pemilik tapak, Second owner / Pemilik kedua, Guest / Tetamu.
- Tambah `@stack('scripts')` pada layout auth, gaya butang demo (hover/focus/mobile) dalam `app.css`, dan `id` pada medan borang login.
- Ujian browser: keempat-empat shortcut berjaya log masuk ke destinasi betul (`/admin`, owner overview, `/owner/select`, home) tanpa ralat konsol; label EN/MS disahkan.
- Tambah feature test untuk shortcut; `php artisan test` kini **7 passed, 30 assertions**.
- `README.md` dikemas kini.

### [14:38] done — Baiki ralat “The lots field must be an array” pada editor peta
- Screenshot daripada user menunjukkan ralat tersebut semasa menekan **Save overlays** di `Owner → Site map`.
- Punca: JS menghantar hidden input `lots` sebagai string JSON, tetapi `MapController::saveLots()` terus memvalidasinya dengan peraturan `array` tanpa mengekod semula (decode).
- Controller kini menerima array atau string JSON, `json_decode` sebelum `merge` ke request, membenarkan array kosong (untuk mengosongkan semua overlay), dan memaparkan mesej khusus `map.invalid_lots` jika data tidak sah.
- Terjemahan EN/MS untuk `map.invalid_lots` ditambah.
- Feature test baharu: `owner can save drawn lot overlays from json`. `php artisan test`: **8 passed, 34 assertions**.
- Ujian browser sebenar: pilih lot A02, lukis segi empat pada pelan, tekan **Save overlays** → flash “Lot overlays saved.” muncul, tiada ralat validasi/konsol, dan koordinat berjaya disimpan ke database.
- Database di-reset semula ke data demo bersih.
