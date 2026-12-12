# AwasTipu

> **Cek dulu sebelum klik atau transfer.**

AwasTipu adalah situs anti-penipuan online untuk masyarakat Indonesia. Pengguna menempelkan pesan, link, nomor HP, atau nomor rekening yang mencurigakan. Sistem lalu memberi **tingkat risiko** (rendah / sedang / tinggi) beserta alasan dan langkah yang sebaiknya dilakukan.

## Fitur

- **Cek pesan.** Nomor HP, rekening, dan link diambil otomatis dari pesan, lalu dicocokkan dengan laporan yang **sudah diverifikasi admin**.
- **Analisis AI (opsional).** AI membaca pola penipuan, misalnya hadiah palsu, permintaan OTP, atau "biaya admin", pada pesan yang datanya belum pernah dilaporkan.
- **Hasil yang jelas.** Ada warna, label, dan ikon risiko, ditambah alasan, saran, dan sumber penilaian (database, AI, atau keduanya).
- **Lapor penipuan** dengan bukti tangkapan layar (perlu akun).
- **Panduan darurat** (`/darurat`) untuk yang sudah terlanjur transfer.
- **Dashboard admin** untuk memverifikasi laporan (setujui / tolak dengan alasan) dan melihat statistik.

### Aturan penting

1. **Database didahulukan sebelum AI.** Jika data cocok dengan laporan terverifikasi, hasilnya langsung **Risiko Tinggi**.
2. **Hanya laporan berstatus disetujui (`approved`) yang dipakai.** Laporan baru selalu `pending`, jadi laporan iseng tidak merugikan pihak yang tidak bersalah.
3. **AI tidak pernah memberi kepastian "pasti penipu".** AI hanya menilai pola. Jika AI mati atau error, aplikasi tetap jalan memakai hasil database saja.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Frontend | React 19 + Vite, Tailwind CSS v4, React Router |
| Backend | Laravel 13 (REST API), Laravel Sanctum (token) |
| Database | MySQL 8 (tes memakai SQLite in-memory) |
| AI | Claude API lewat `anthropic-ai/sdk`, **hanya dari backend** |

```
awastipu/
├── backend/    # Laravel API (app/Services berisi logika utama)
└── frontend/   # React + Vite + Tailwind (src/lib/api.js = satu-satunya pemanggil API)
```

## Prasyarat

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `zip` (untuk Composer)
- Composer 2
- MySQL 8 (misalnya lewat Laragon atau XAMPP)
- Node.js 20+ dan npm

## Instalasi

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong bernama `awastipu` di MySQL, lalu sesuaikan `DB_*` di `backend/.env` jika perlu. Setelah itu:

```bash
php artisan migrate --seed
php artisan serve              # http://localhost:8000
```

Cek: buka http://localhost:8000/api/health, hasilnya harus `"status": "ok"`.

### 2. Frontend

```bash
cd frontend
npm install
cp .env.example .env           # VITE_API_URL=http://localhost:8000
npm run dev                    # http://localhost:5173
```

### 3. (Opsional) Aktifkan analisis AI

Isi kunci API **langsung di `backend/.env`**. Jangan pernah menaruhnya di frontend atau meng-commit-nya.

```env
AI_API_KEY=isi-kunci-anda-di-sini
AI_MODEL=claude-opus-5-5
```

Tanpa `AI_API_KEY`, aplikasi tetap berjalan dan hanya memakai pencocokan database. Hasilnya menampilkan pemberitahuan bahwa analisis AI sedang tidak tersedia.

## Akun contoh (dari seeder)

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@awastipu.test` | `password` |
| Pengguna | `user@awastipu.test` | `password` |

Seeder juga membuat contoh laporan **terverifikasi**: rekening BRI `12345678` dengan modus "hadiah Rp10 juta, transfer biaya admin". Akun ini hanya untuk pengembangan. **Ganti atau hapus sebelum dipakai sungguhan.**

## Alur demo

1. Buka http://localhost:5173 dan tempel pesan:
   `Selamat! Anda menang undian Rp10 juta. Transfer biaya admin ke rek BRI 12345678.`
   Hasilnya **Risiko Tinggi** (sudah dilaporkan dan diverifikasi admin), lengkap dengan link ke panduan darurat.
2. Cek pesan dengan nomor yang belum pernah dilaporkan, misalnya `Transfer dulu ya ke WA 0857-1111-2222`. Hasilnya **Risiko Rendah** (tanpa AI).
3. Klik **Laporkan**, masuk sebagai `user@awastipu.test`, lampirkan gambar, lalu kirim. Status laporan: **Menunggu verifikasi**.
4. Keluar, lalu masuk sebagai `admin@awastipu.test` dan buka menu **Admin**. Buka laporan tadi, periksa bukti, lalu klik **Setujui**.
5. Cek ulang pesan di langkah 2. Hasilnya sekarang **Risiko Tinggi**.

Untuk mengulang demo dari awal: `php artisan migrate:fresh --seed`.

## Perintah pengembangan

```bash
# Backend
cd backend
php artisan test               # semua tes (AI selalu di-mock)

# Frontend
cd frontend
npm run lint
npm run build                  # hasil di frontend/dist
```

## Endpoint API

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/api/health` | publik |
| POST | `/api/checks` | publik, maks. 10/menit per IP |
| GET | `/api/checks/{id}` | publik (id acak, sulit ditebak) |
| POST | `/api/auth/register`, `/api/auth/login` | publik, maks. 5/menit |
| POST | `/api/auth/logout` · GET `/api/me` | login |
| POST | `/api/reports` | login, maks. 10/jam per pengguna |
| GET | `/api/me/reports` | login |
| GET | `/api/admin/reports?status=pending` | admin |
| GET | `/api/admin/reports/{id}` | admin |
| PATCH | `/api/admin/reports/{id}/approve` | admin |
| PATCH | `/api/admin/reports/{id}/reject` (body: `reason`) | admin |
| GET | `/api/admin/evidences/{id}` | admin (gambar bukti dari storage privat) |
| GET | `/api/admin/stats` | admin |

Format error selalu `{ "message": "...", "errors": { ... } }` dalam Bahasa Indonesia.

## Keamanan & privasi

- Kunci API AI hanya ada di `backend/.env`. File `.env` tidak pernah di-commit (lihat `.gitignore`).
- Isi pesan pengguna dibungkus pembatas (delimiter) di prompt AI dan diperlakukan sebagai data, bukan perintah. Ini mitigasi prompt injection.
- Kode OTP/PIN/kata sandi yang ikut tertempel **disamarkan** sebelum disimpan atau dikirim ke AI.
- Gambar bukti: hanya JPG/PNG/WEBP, maks. 5 MB, maks. 3 file. Disimpan di `storage/app/private` dan hanya bisa dibuka admin lewat API.
- Identitas pelapor tidak pernah tampil di halaman publik. Hasil cek hanya memakai laporan yang sudah disetujui.
- Peran admin tidak bisa didapat lewat pendaftaran; hanya bisa diatur langsung di database atau seeder.
- Rate limiting pada cek, login/daftar, dan kirim laporan. Token login berlaku 7 hari.

### Sebelum dipasang ke server sungguhan

- Set `APP_ENV=production` dan `APP_DEBUG=false` di `backend/.env`.
- Ganti `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, dan `VITE_API_URL` ke domain asli, dan pakai HTTPS.
- Ganti atau hapus akun contoh dari seeder (jalankan `php artisan db:seed` hanya di lokal).
- Atur server web agar semua alamat frontend (mis. `/hasil/...`, `/admin`) diarahkan ke `index.html` (SPA fallback).
- Pastikan batas unggah server (`upload_max_filesize`, `post_max_size`, `client_max_body_size`) minimal 16 MB.

## Catatan

AwasTipu membantu **menilai risiko**, bukan memberi kepastian hukum. Jika ragu, hubungi pihak resmi lewat nomor atau aplikasi resminya. Jika sudah terlanjur transfer, buka halaman **Panduan darurat** dan segera hubungi bank Anda.
