# Laravel 13 Boilerplate — JWT Auth + Stateful Refresh Sessions

Boilerplate Laravel 13 ini menyediakan implementasi autentikasi berbasis JWT dengan access token short-lived dan refresh token stateful yang disimpan di database melalui tabel `sessions`.

Access token dan refresh token dikirim melalui **HttpOnly cookies**, sehingga frontend tidak perlu menyimpan token secara manual di `localStorage` atau `sessionStorage`.

## Fitur Utama

- **Auth endpoints**
    - Login
    - Refresh token
    - Logout current session
    - Logout all devices
    - Logout specific session
    - Me endpoint

- **JWT Auth**
    - JWT access token menggunakan HS256.
    - Access token short-lived.
    - Refresh token long-lived dan disimpan secara stateful di database.
    - Refresh token rotation setiap refresh.
    - Session revocation melalui kolom `revoked_at`.

- **Session-based Refresh Token**
    - Refresh token mentah hanya dikirim ke client via HttpOnly cookie.
    - Database hanya menyimpan hash refresh token.
    - Session ID digunakan sebagai `jti` pada access token.
    - Middleware memvalidasi session aktif, expiry, revocation, dan user ownership.

- **Cookie-only Auth**
    - Access token dibaca dari HttpOnly cookie.
    - Refresh token dibaca dari HttpOnly cookie.
    - Tidak perlu Authorization Bearer header.
    - Cookie otomatis di-clear saat logout.

- **Security**
    - Refresh token disimpan dalam bentuk hash.
    - Access token divalidasi terhadap session database.
    - Logout/revoke langsung membuat access token tidak valid.
    - Refresh token rotation menggunakan database transaction dan row locking.
    - Support `Secure`, `HttpOnly`, dan `SameSite` cookie config.
    - Session revocation untuk current device, specific device, atau semua device.

## Persyaratan

- PHP ^8.3
- Composer
- Node.js
- pnpm / npm / yarn
- Database yang didukung Laravel:
    - MySQL
    - PostgreSQL
    - SQLite
    - MariaDB

## Instalasi Cepat

### 1. Clone Repository

```bash
git clone https://github.com/zuLmeister/laravel-13-boilerplate.git
cd laravel-13-boilerplate
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Install JS Dependencies

```bash
pnpm install
pnpm dev
```

Atau jika menggunakan npm:

```bash
npm install
npm run dev
```

### 4. Copy Environment File

```bash
cp .env.example .env
```

### 5. Generate App Key

```bash
php artisan key:generate
```

### 6. Konfigurasi Database

Sesuaikan konfigurasi database di `.env`.

Contoh SQLite:

```env
DB_CONNECTION=sqlite
```

Contoh MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_boilerplate
DB_USERNAME=root
DB_PASSWORD=
```

### 7. Konfigurasi JWT

Set `JWT_SECRET` di `.env`.

```env
JWT_SECRET=change_this_to_a_secure_random_secret_minimum_32_characters
JWT_ALGORITHM=HS256

JWT_TTL=15
JWT_REFRESH_TTL=10080
```

Catatan:

- `JWT_TTL` menggunakan satuan menit.
- `JWT_REFRESH_TTL` menggunakan satuan menit.
- Contoh `JWT_TTL=15` berarti access token berlaku 15 menit.
- Contoh `JWT_REFRESH_TTL=10080` berarti refresh token berlaku 7 hari.
- `JWT_SECRET` wajib minimal 32 karakter.

### 8. Konfigurasi Cookie

```env
JWT_ACCESS_COOKIE=access_token
JWT_REFRESH_COOKIE=refresh_token

JWT_COOKIE_PATH=/
JWT_COOKIE_DOMAIN=null
JWT_COOKIE_SECURE=true
JWT_COOKIE_HTTP_ONLY=true
JWT_COOKIE_SAME_SITE=Strict
```

Untuk local development tanpa HTTPS, bisa set:

```env
JWT_COOKIE_SECURE=false
```

Untuk production, gunakan:

```env
JWT_COOKIE_SECURE=true
JWT_COOKIE_HTTP_ONLY=true
JWT_COOKIE_SAME_SITE=Strict
```

### 9. Jalankan Migration dan Seeder

```bash
php artisan migrate --seed
```

### 10. Jalankan Server Lokal

```bash
php artisan serve
pnpm dev
```

## Endpoint API

Semua endpoint berada di bawah prefix:

```txt
/api/auth
```

### Public Endpoints

| Method | Endpoint            | Deskripsi                                       | Rate Limit      |
| ------ | ------------------- | ----------------------------------------------- | --------------- |
| POST   | `/api/auth/login`   | Login dan set access + refresh cookie           | `throttle:10,1` |
| POST   | `/api/auth/refresh` | Refresh access token menggunakan refresh cookie | `throttle:10,1` |

### Protected Endpoints

Endpoint berikut membutuhkan access token cookie yang valid.

| Method | Endpoint                   | Deskripsi                                      | Rate Limit      |
| ------ | -------------------------- | ---------------------------------------------- | --------------- |
| GET    | `/api/auth/me`             | Ambil data user yang sedang login              | `throttle:60,1` |
| POST   | `/api/auth/logout`         | Logout current session dan clear cookies       | `throttle:60,1` |
| POST   | `/api/auth/logout-all`     | Revoke semua session user                      | `throttle:60,1` |
| POST   | `/api/auth/logout-session` | Revoke session tertentu berdasarkan session ID | `throttle:60,1` |

### Contoh Route

```php
<?php

use App\Http\Controllers\Auth\JwtAuthController;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware(['throttle:10,1'])->group(function () {
        Route::post('login', [JwtAuthController::class, 'login']);
        Route::post('refresh', [JwtAuthController::class, 'refresh']);
    });

    Route::middleware([AuthenticateJwt::class, 'throttle:60,1'])->group(function () {
        Route::get('me', [JwtAuthController::class, 'me']);
        Route::post('logout', [JwtAuthController::class, 'logout']);
        Route::post('logout-all', [JwtAuthController::class, 'logoutAll']);
        Route::post('logout-session', [JwtAuthController::class, 'logoutSession']);
    });
});
```

### Optional Endpoint

| Method | Endpoint             | Deskripsi                                    |
| ------ | -------------------- | -------------------------------------------- |
| GET    | `/api/auth/sessions` | Menampilkan daftar session/device aktif user |

Endpoint ini bisa ditambahkan jika ingin menampilkan fitur device/session management di frontend.

## Auth Flow

### Login

1. User mengirim email dan password.
2. Server memvalidasi credential.
3. Server membuat:
    - access token JWT
    - refresh token random
    - session record di database
4. Refresh token disimpan di database dalam bentuk hash.
5. Access token dan refresh token dikirim ke browser sebagai HttpOnly cookies.

### Refresh

1. Browser mengirim refresh cookie secara otomatis.
2. Server mencari session berdasarkan hash refresh token.
3. Server memastikan session:
    - belum expired
    - belum revoked
    - masih terhubung dengan user yang valid
4. Refresh token lama direvoke.
5. Server menerbitkan access token dan refresh token baru.
6. Cookie lama diganti dengan cookie baru.

### Logout

1. Server membaca refresh token dari cookie.
2. Session yang sesuai direvoke.
3. Access cookie dan refresh cookie dihapus.
4. Jika refresh token tidak tersedia, server dapat revoke current JWT session dari request attribute middleware.

### Logout All Devices

1. Server membaca user yang sedang login.
2. Semua session aktif milik user direvoke.
3. Cookie current device dihapus.

### Logout Specific Session

1. User mengirim `session_id`.
2. Server memastikan session tersebut milik user.
3. Session direvoke.
4. Jika session yang direvoke adalah current session, cookie ikut dihapus.

## Struktur Keamanan

### Refresh Token

Refresh token tidak disimpan secara mentah di database.

Yang disimpan:

```php
hash('sha256', $refreshToken)
```

Disarankan untuk production:

```php
hash_hmac('sha256', $refreshToken, config('app.key'))
```

### Session Revocation

Setiap session memiliki kolom:

```txt
revoked_at
```

Jika `revoked_at` tidak null, session dianggap tidak valid.

Middleware akan menolak request jika:

- session tidak ditemukan
- session sudah expired
- session sudah revoked
- session tidak cocok dengan user pada JWT
- user tidak ditemukan

### Access Token

Access token berisi claim utama seperti:

```txt
iss
aud
iat
nbf
exp
sub
jti
```

`jti` berisi session ID, sehingga setiap access token tetap bisa divalidasi terhadap database session.

Dengan desain ini, logout bisa langsung membuat access token tidak valid karena middleware selalu mengecek status session di database.

### Cookie

Access dan refresh token dikirim sebagai cookie dengan konfigurasi:

- `HttpOnly`
- `Secure`
- `SameSite`
- path/domain sesuai config

Saat logout, cookie dihapus menggunakan path dan domain yang sama agar browser benar-benar menghapus cookie yang benar.

## Catatan CSRF

Karena auth menggunakan cookie, browser akan otomatis mengirim cookie ke server.

Untuk production, pastikan endpoint state-changing dilindungi dari CSRF.

Endpoint yang perlu diperhatikan:

```txt
POST /api/auth/login
POST /api/auth/refresh
POST /api/auth/logout
POST /api/auth/logout-all
POST /api/auth/logout-session
```

Rekomendasi:

- Gunakan `SameSite=Strict` atau `SameSite=Lax`.
- Gunakan HTTPS.
- Gunakan `Secure=true`.
- Validasi `Origin` / `Referer` jika endpoint berada di API middleware tanpa CSRF bawaan Laravel.
- Jika SPA berada di same-domain, pertimbangkan menggunakan CSRF protection Laravel.
- Hindari `SameSite=None` kecuali benar-benar membutuhkan cross-site cookie dan sudah memahami konsekuensinya.

## Konfigurasi Production

Rekomendasi minimum untuk production:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

JWT_COOKIE_SECURE=true
JWT_COOKIE_HTTP_ONLY=true
JWT_COOKIE_SAME_SITE=Strict
```

Pastikan juga:

- Menggunakan HTTPS.
- `JWT_SECRET` tidak pernah di-commit.
- `.env` tidak masuk repository.
- Database memiliki index yang tepat.
- Scheduler Laravel berjalan.
- Rate limit aktif pada endpoint auth.
- Error response tidak membocorkan detail internal.

## Rekomendasi Index Database

Untuk performa production, pastikan tabel `sessions` memiliki index yang sesuai.

Rekomendasi:

```php
$table->string('refresh_token_hash', 64)->unique();
$table->index('user_id');
$table->index('revoked_at');
$table->index('last_activity');
$table->index(['user_id', 'revoked_at']);
```

Jika menggunakan kolom `expires_at` sebagai pengganti `last_activity`, gunakan:

```php
$table->index('expires_at');
```

## Catatan Nama Kolom `last_activity`

Boilerplate ini dapat memakai kolom `last_activity` untuk menyimpan expiry timestamp refresh session.

Namun untuk project production, disarankan mengganti nama kolom menjadi:

```txt
expires_at
```

Contoh method yang lebih eksplisit:

```php
public function isExpired(): bool
{
    return $this->expires_at->isPast();
}
```

Jika tetap menggunakan `last_activity` sebagai expiry timestamp, pastikan logic `isExpired()` membandingkan nilai tersebut dengan waktu saat ini.

## Rate Limiting

Boilerplate ini sudah menggunakan rate limiting pada route auth.

Contoh konfigurasi:

```php
Route::middleware(['throttle:10,1'])->group(function () {
    Route::post('login', [JwtAuthController::class, 'login']);
    Route::post('refresh', [JwtAuthController::class, 'refresh']);
});

Route::middleware([AuthenticateJwt::class, 'throttle:60,1'])->group(function () {
    Route::get('me', [JwtAuthController::class, 'me']);
    Route::post('logout', [JwtAuthController::class, 'logout']);
    Route::post('logout-all', [JwtAuthController::class, 'logoutAll']);
    Route::post('logout-session', [JwtAuthController::class, 'logoutSession']);
});
```

Default bawaan:

- Login: maksimal 10 request per menit.
- Refresh: maksimal 10 request per menit.
- Protected auth endpoints: maksimal 60 request per menit.

Untuk production dengan traffic tinggi, pertimbangkan custom rate limiter berdasarkan kombinasi email dan IP pada endpoint login.

Contoh improvement konseptual:

```txt
login: email + IP
refresh: IP + session
logout: user/session
```

## Scheduled Session Purge

Jika tersedia command seperti:

```bash
php artisan session:purge
```

Jalankan melalui Laravel Scheduler untuk menghapus session lama.

Contoh cron:

```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

Session yang bisa dibersihkan:

- session expired
- session revoked lama
- session orphaned tanpa user valid

## Testing yang Disarankan

Sebelum dipakai production, tambahkan automated tests untuk:

- Login berhasil.
- Login gagal dengan password salah.
- Login terkena rate limit.
- Refresh berhasil.
- Refresh token lama tidak bisa dipakai ulang.
- Refresh token yang sudah revoked ditolak.
- Logout merevoke current session.
- Logout menghapus cookie.
- Logout all merevoke semua session user.
- Logout specific session hanya bisa untuk session milik user.
- Access token ditolak setelah session direvoke.
- Access token expired ditolak.
- Cookie clear menggunakan path/domain yang benar.

## Improvement yang Disarankan

Jika ingin memakai boilerplate ini sebagai starter production, pertimbangkan improvement berikut.

### 1. Endpoint Active Sessions

Tambahkan endpoint:

```txt
GET /api/auth/sessions
```

Untuk menampilkan daftar device/session aktif.

Data yang aman ditampilkan:

```txt
session_id
ip_address
user_agent
created_at
last_used_at
expires_at
is_current
```

Jangan tampilkan:

```txt
refresh_token_hash
payload sensitif
raw token
```

### 2. Audit Logging

Tambahkan audit log untuk event auth:

```txt
login_success
login_failed
refresh_success
refresh_failed
logout
logout_all
session_revoked
ip_mismatch
token_reuse_detected
```

Data audit yang berguna:

```txt
user_id
session_id
ip_address
user_agent
event_type
created_at
metadata
```

### 3. Refresh Token Reuse Detection

Jika refresh token lama yang sudah revoked dipakai ulang, itu bisa menjadi indikasi token theft.

Rekomendasi:

- revoke semua session user
- catat audit log
- minta user login ulang
- kirim notifikasi keamanan jika diperlukan

### 4. Account Lockout Policy

Tambahkan kebijakan lockout setelah percobaan login gagal berulang.

Contoh:

```txt
5 kali gagal dalam 1 menit => throttle
10 kali gagal dalam 10 menit => temporary lock
```

### 5. Email Verification

Jika project membutuhkan user registration, aktifkan email verification Laravel.

### 6. Two-Factor Authentication

Jika menggunakan Fortify, aktifkan 2FA untuk keamanan tambahan.

### 7. Passkeys

Jika menggunakan Laravel Fortify Passkeys, pastikan flow passkey diuji di browser modern dan device nyata.

### 8. Secret Rotation

Untuk production besar, pertimbangkan mekanisme rotasi `JWT_SECRET`.

Opsi:

- gunakan `kid` pada header JWT
- simpan beberapa signing keys aktif
- gunakan beberapa active signing keys selama masa transisi
- gunakan KMS/Vault
- lakukan rotation bertahap

### 9. Monitoring dan Alerting

Tambahkan monitoring untuk:

```txt
login failed spike
refresh failed spike
token reuse
IP mismatch
banyak session per user
banyak refresh dari IP yang sama
```

### 10. CORS dan Cookie Credentials

Jika frontend dan backend berbeda origin, pastikan:

- CORS mengizinkan origin spesifik, bukan wildcard
- `supports_credentials` aktif
- frontend mengirim request dengan credentials
- cookie memakai `SameSite=None; Secure`
- CSRF/origin protection tetap diterapkan

Contoh frontend:

```js
fetch('/api/auth/me', {
    credentials: 'include',
});
```

## Troubleshooting

### Token invalid

Cek:

- `JWT_SECRET`
- `JWT_ALGORITHM`
- apakah session masih ada
- apakah session sudah `revoked_at`
- apakah access token sudah expired
- apakah cookie terkirim oleh browser

### Cookie tidak tersimpan

Cek:

- `JWT_COOKIE_SECURE`
- HTTPS aktif atau tidak
- `SameSite`
- domain cookie
- path cookie
- CORS credentials jika beda origin

### Cookie tidak terhapus saat logout

Cek:

- nama cookie sama
- path cookie sama
- domain cookie sama
- response logout benar-benar mengirim `Set-Cookie` expired

### Refresh selalu gagal

Cek:

- refresh cookie terkirim
- hash refresh token cocok
- session belum expired
- session belum revoked
- refresh token lama tidak dipakai ulang setelah rotation

### User sering logout sendiri

Cek:

- lifetime access token terlalu pendek
- refresh token gagal karena cookie tidak terkirim
- IP binding terlalu ketat
- trusted proxy belum dikonfigurasi
- HTTPS/cookie secure mismatch di local development

## Kontribusi

Pull request dan issue dipersilakan.

Sertakan:

- deskripsi perubahan
- langkah reproduksi jika bug
- test case jika memungkinkan
- catatan breaking changes jika ada

## License

MIT
