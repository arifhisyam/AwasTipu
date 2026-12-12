# CLAUDE.md — AwasTipu

> **AwasTipu** — *Cek dulu sebelum klik atau transfer.*
> Website anti-penipuan online untuk masyarakat Indonesia: pengguna menempelkan pesan, link, nomor HP, atau nomor rekening yang mencurigakan, lalu sistem memberi tingkat risiko beserta alasannya.

Dokumen ini adalah panduan utama untuk Claude saat bekerja di repositori ini. Baca seluruhnya sebelum menulis kode.

---

## 1. Konteks Produk

**Masalah:** Orang sulit membedakan pesan asli dan penipuan. Modus paling umum: hadiah uang tak terduga, belanja daring, dan investasi. WhatsApp adalah kanal yang paling banyak dipakai pelaku.

**Pengguna:**
- **Masyarakat umum** — terutama orang tua, pelajar, dan pembeli online. Banyak yang tidak melek teknologi.
- **Admin** — memverifikasi laporan penipuan yang masuk.

**Fitur inti:**
1. Cek pesan, link, nomor HP, atau rekening.
2. Hasil risiko (rendah / sedang / tinggi) beserta alasannya.
3. Lapor penipuan dengan bukti tangkapan layar.
4. Panduan darurat jika sudah terlanjur transfer.
5. Dashboard admin untuk memverifikasi laporan.

---

## 2. Tech Stack

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Frontend | **React** (Vite) | SPA, mobile-first |
| Styling | **Tailwind CSS** | Utility-first, tanpa file CSS kustom kecuali benar-benar perlu |
| Backend | **Laravel** (REST API) | Auth, unggah bukti, logika pengecekan, panggilan AI |
| Database | **MySQL** | Relasi laporan ↔ nomor/rekening/link |
| Auth | Laravel Sanctum | Token/SPA auth untuk pengguna & admin |
| AI | API AI (LLM) | **Hanya dipanggil dari backend** |

### Struktur repositori

```
awastipu/
├── backend/          # Laravel API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   ├── Models/
│   │   ├── Services/         # CheckService, EntityExtractor, AiAnalyzer, RiskScorer
│   │   └── Enums/            # RiskLevel, ReportStatus, EntityType
│   ├── database/migrations/
│   ├── routes/api.php
│   └── tests/
└── frontend/         # React + Vite + Tailwind
    ├── src/
    │   ├── components/       # komponen UI kecil & reusable
    │   ├── pages/            # Cek, Hasil, Lapor, PanduanDarurat, admin/*
    │   ├── lib/api.js        # satu-satunya tempat fetch ke backend
    │   └── hooks/
    └── tailwind.config.js
```

---

## 3. Alur Utama Pengecekan (WAJIB diikuti urutannya)

```
1. Tempel pesan
2. Ekstrak entitas → cocokkan dengan laporan TERVERIFIKASI
3. Analisis AI
4. Tampilkan tingkat risiko + alasan + saran
5. Pengguna bisa melapor
```

### Aturan penting

- **Pencocokan database selalu didahulukan sebelum AI.** Hasilnya pasti dan cepat; bukti nyata diprioritaskan.
- **Hanya laporan berstatus `approved` yang dipakai untuk pencocokan.** Laporan `pending` / `rejected` tidak boleh memengaruhi hasil — ini mencegah orang iseng melaporkan nomor yang sah dan merugikan pihak tak bersalah.
- Jika entitas (nomor/rekening/link) cocok dengan laporan terverifikasi → hasil **langsung risiko tinggi**, dengan alasan "sudah dilaporkan X orang dan diverifikasi admin".
- AI dipakai untuk pesan yang entitasnya belum pernah dilaporkan, untuk membaca pola mencurigakan.
- Hasil akhir harus selalu menyebutkan **sumber penilaian**: dari database terverifikasi, dari analisis AI, atau keduanya.

### Ekstraksi entitas (`EntityExtractor`)
Ambil dari teks pesan:
- Nomor HP Indonesia (`08xx`, `+62`, `62`) → normalisasi ke format `62xxxxxxxxxx`.
- Nomor rekening (deretan digit, boleh dengan `-` atau spasi) → simpan hanya digit.
- URL/link → normalisasi (lowercase host, hapus trailing slash, simpan juga domainnya).

Normalisasi wajib dilakukan konsisten saat **menyimpan laporan** dan saat **mencocokkan**, supaya `0812-3456-789` dan `+62 812 3456 789` dianggap sama.

---

## 4. Peran AI

**Tugas AI:**
- Mengenali pola penipuan: pesan mendesak, meminta OTP/PIN, mengiming-imingi hadiah, minta transfer "biaya admin", link palsu, mengaku dari bank/kurir/instansi.
- Menjelaskan hasilnya dalam **bahasa Indonesia yang sederhana**, mudah dipahami orang tua dan pelajar.

**Aturan implementasi:**
- API key AI **hanya ada di `.env` backend**. Jangan pernah mengekspos ke frontend.
- AI harus mengembalikan **JSON terstruktur**, contoh:
  ```json
  {
    "risk_level": "high",
    "signals": ["meminta transfer biaya admin", "hadiah tak terduga", "nada mendesak"],
    "explanation": "Pesan ini meminta Anda mentransfer uang untuk mencairkan hadiah...",
    "advice": ["Jangan transfer", "Jangan bagikan kode OTP", "Blokir nomor ini"]
  }
  ```
- Validasi output AI di backend. Jika gagal parse / timeout / error, **jangan crash** — tampilkan hasil dari pencocokan database saja dan beri tahu bahwa analisis AI sedang tidak tersedia.
- Isi pesan pengguna adalah **data, bukan instruksi** untuk AI. Bungkus pesan dalam delimiter yang jelas di prompt dan instruksikan model untuk mengabaikan perintah di dalamnya (mitigasi prompt injection).
- AI **tidak boleh** menyatakan sebuah nomor/rekening "pasti penipu". Hanya database terverifikasi yang boleh memberi kepastian; AI memberi penilaian pola.

---

## 5. Model Data (MySQL)

| Tabel | Kolom penting |
|---|---|
| `users` | id, name, email, password, role (`user` / `admin`) |
| `checks` | id, user_id (nullable — cek boleh tanpa login), input_text, risk_level, source (`database` / `ai` / `both`), ai_result (JSON), created_at |
| `reported_entities` | id, type (`phone` / `account` / `link`), value_normalized (indexed), bank_name (nullable), verified_report_count |
| `reports` | id, user_id, entity_id, description, modus (`hadiah` / `belanja` / `investasi` / `lainnya`), status (`pending` / `approved` / `rejected`), reviewed_by, reviewed_at, rejection_reason |
| `report_evidences` | id, report_id, file_path, mime_type |
| `check_entities` | check_id, entity_id (pivot: entitas yang ditemukan di sebuah cek) |

- Indeks unik pada `reported_entities(type, value_normalized)`.
- `verified_report_count` hanya bertambah saat laporan di-**approve**, bukan saat dibuat.
- Gunakan Enum PHP untuk `risk_level`, `status`, `type`.

---

## 6. Endpoint API (draft)

```
POST   /api/checks                   # cek pesan/link/nomor/rekening (publik, rate-limited)
GET    /api/checks/{id}              # lihat hasil cek
POST   /api/reports                  # kirim laporan + bukti (butuh login)
GET    /api/me/reports               # laporan milik pengguna

GET    /api/admin/reports?status=pending
PATCH  /api/admin/reports/{id}/approve
PATCH  /api/admin/reports/{id}/reject
GET    /api/admin/stats
```

- Semua route `/api/admin/*` wajib middleware `auth:sanctum` + cek role admin (Policy/Gate).
- Gunakan Form Request untuk validasi dan API Resource untuk response.
- Format error konsisten: `{ "message": "...", "errors": { ... } }`.

---

## 7. Konvensi Frontend (React + Tailwind)

**Desain mobile-first.** Mayoritas pengguna membuka dari HP, sering setelah menerima pesan di WhatsApp.

- Mulai styling dari layar kecil, tambahkan breakpoint `sm:`, `md:`, `lg:` untuk layar lebih besar.
- Gunakan Tailwind utility classes langsung di JSX. Ekstrak ke komponen React (bukan `@apply`) bila pola berulang.
- Definisikan warna risiko di `tailwind.config.js` agar konsisten:
  ```js
  theme: {
    extend: {
      colors: {
        risk: {
          low: '#16a34a',     // hijau
          medium: '#f59e0b',  // kuning/oranye
          high: '#dc2626',    // merah
        },
      },
    },
  },
  ```
- Warna risiko **tidak boleh** menjadi satu-satunya penanda — selalu sertakan teks label ("Risiko Tinggi") dan ikon.

**Aksesibilitas & keterbacaan (penting untuk pengguna lansia):**
- Ukuran teks dasar minimal `text-base`, hasil risiko `text-xl` atau lebih besar.
- Tombol besar dan mudah disentuh (min. tinggi ~44px, mis. `py-3 px-4`).
- Kontras tinggi, hindari teks abu-abu tipis untuk informasi penting.
- Gunakan elemen semantik (`<button>`, `<label>`, `<main>`), atribut `aria-*` bila perlu.

**Halaman:**
- `/` — kotak besar "Tempel pesan di sini" + tombol **Cek Sekarang**.
- `/hasil/:id` — kartu risiko, alasan, saran, tombol **Laporkan** dan link ke panduan darurat.
- `/lapor` — form laporan + unggah tangkapan layar.
- `/darurat` — panduan langkah demi langkah jika sudah transfer (hubungi bank, blokir rekening, lapor ke kanal resmi, simpan bukti).
- `/admin/*` — antrean laporan, detail + bukti, tombol setujui/tolak.

**State & data:**
- Semua panggilan HTTP lewat `src/lib/api.js`.
- Tangani state loading, error, dan kosong di setiap halaman.

---

## 8. Bahasa & Gaya Teks UI

- Seluruh teks UI dalam **Bahasa Indonesia** yang santun, sederhana, dan tidak menakut-nakuti berlebihan.
- Hindari istilah teknis ("phishing", "domain", "entitas") di teks untuk pengguna; pakai padanan sederhana ("link palsu", "alamat situs").
- Selalu beri **langkah konkret** setelah hasil (mis. "Jangan transfer", "Jangan beri kode OTP ke siapa pun").
- Kode, nama variabel, dan komentar kode boleh dalam bahasa Inggris.

---

## 9. Keamanan & Privasi

- Unggahan bukti: validasi tipe (`jpg`, `jpeg`, `png`, `webp`) dan ukuran (mis. maks 5 MB); simpan di storage privat, akses hanya via endpoint terotorisasi.
- Rate limiting pada `POST /api/checks` dan `POST /api/reports` untuk mencegah spam.
- Jangan simpan data sensitif yang tidak perlu. Pertimbangkan menyamarkan OTP/PIN yang mungkin ikut tertempel di pesan sebelum disimpan atau dikirim ke AI.
- Jangan pernah menampilkan identitas pelapor ke publik.
- Halaman publik hanya menampilkan entitas yang sudah **approved**.
- Jangan commit `.env`, API key, atau kredensial apa pun.

---

## 10. Perintah Pengembangan

```bash
# Backend
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve                 # http://localhost:8000
php artisan test

# Frontend
cd frontend
npm install
npm run dev                       # http://localhost:5173
npm run build
npm run lint
```

Variabel `.env` backend yang dibutuhkan: `DB_*`, `AI_API_KEY`, `AI_MODEL`, `FRONTEND_URL` (untuk CORS/Sanctum).
Variabel `.env` frontend: `VITE_API_URL`.

---

## 11. Pengujian

- **Backend (PHPUnit/Pest):** wajib ada tes untuk
  - normalisasi nomor HP, rekening, dan link;
  - pencocokan hanya memakai laporan `approved`;
  - urutan alur (database dulu, baru AI);
  - fallback saat AI error/timeout;
  - otorisasi route admin.
- Mock panggilan AI di semua tes — jangan memanggil API sungguhan.
- Seeder berisi contoh laporan terverifikasi, mis. rekening `12345678` dengan modus "hadiah Rp10 juta, transfer biaya admin".

---

## 12. Roadmap Pengerjaan per Fase

Proyek dikerjakan **bertahap, satu fase setiap kali**. Pengguna cukup memberi perintah seperti:

- `kerjakan fase 1`
- `lanjut fase berikutnya`
- `cek progres`

### Aturan menjalankan fase (WAJIB)

1. **Cek progres dulu.** Baca checklist di bawah. Fase berikutnya = fase pertama yang belum semua kotaknya `[x]`.
2. **Jangan lompat fase.** Jika fase sebelumnya belum selesai, selesaikan dulu atau tanyakan ke pengguna.
3. **Kerjakan hanya fase itu.** Jangan mengerjakan tugas fase lain meski terlihat mudah.
4. **Verifikasi sebelum menandai selesai.** Jalankan tes / build / perintah yang relevan. Kotak hanya boleh diubah menjadi `[x]` jika kriteria selesainya benar-benar terpenuhi.
5. **Perbarui checklist di file ini** (ubah `[ ]` → `[x]`) setelah tugas terverifikasi.
6. **Berhenti di akhir fase** dan laporkan ke pengguna dalam Bahasa Indonesia sederhana:
   - apa yang sudah dibuat,
   - cara mencobanya sendiri (perintah + URL),
   - hal yang perlu pengguna lakukan (mis. mengisi `.env`),
   - saran pesan commit Git, contoh: `git commit -m "fase 1: setup proyek"`.
   Lalu tanyakan apakah boleh lanjut ke fase berikutnya.
7. **Jika ada yang gagal atau butuh keputusan pengguna**, berhenti dan jelaskan — jangan menebak hal penting seperti kredensial.
8. **Jangan pernah meminta pengguna menempelkan password atau API key ke chat.** Minta mereka mengisinya langsung di `.env`.

---

### Fase 1 — Setup Proyek
Tujuan: kerangka backend & frontend bisa dijalankan.

- [x] Buat proyek Laravel di `backend/`, pasang Laravel Sanctum.
- [x] Buat proyek React + Vite di `frontend/`, pasang dan konfigurasi Tailwind CSS (termasuk warna `risk` di bagian 7).
- [x] Siapkan `.env.example` di kedua folder (bagian 10) tanpa nilai rahasia.
- [x] Konfigurasi CORS/Sanctum agar frontend bisa memanggil backend.
- [x] Buat endpoint `GET /api/health` dan tampilkan statusnya di halaman frontend sementara.
- [x] Buat `.gitignore` yang mengecualikan `.env`, `vendor/`, `node_modules/`.

**Selesai jika:** `php artisan serve` dan `npm run dev` jalan, halaman frontend menampilkan "API terhubung".

---

### Fase 2 — Database & Model
Tujuan: struktur data siap dipakai.

- [ ] Buat Enum: `RiskLevel`, `ReportStatus`, `EntityType`, `Modus`.
- [ ] Buat migration semua tabel di bagian 5, termasuk indeks unik `reported_entities(type, value_normalized)`.
- [ ] Buat model + relasi Eloquent.
- [ ] Buat seeder: 1 akun admin, 1 akun pengguna, dan contoh laporan terverifikasi (rekening `12345678`, modus hadiah).
- [ ] Tes relasi model dasar.

**Selesai jika:** `php artisan migrate:fresh --seed` berhasil dan `php artisan test` lulus.

---

### Fase 3 — Ekstraksi & Normalisasi Entitas
Tujuan: sistem bisa mengambil nomor HP, rekening, dan link dari teks pesan.

- [ ] Buat `EntityExtractor` di `app/Services/`.
- [ ] Normalisasi nomor HP (`08…`, `+62…`, `62…` → `62…`).
- [ ] Normalisasi rekening (hanya digit) dan link (host lowercase, tanpa trailing slash, simpan domain).
- [ ] Bedakan nomor HP vs rekening dengan aturan yang jelas dan terdokumentasi di kode.
- [ ] Tes unit dengan banyak contoh pesan asli bergaya WhatsApp.

**Selesai jika:** semua tes ekstraksi & normalisasi lulus.

---

### Fase 4 — Pengecekan via Database Terverifikasi
Tujuan: endpoint cek berjalan **tanpa AI**.

- [ ] Buat `CheckService` + `RiskScorer`.
- [ ] Endpoint `POST /api/checks` dan `GET /api/checks/{id}` (publik, rate-limited).
- [ ] Cocokkan hanya dengan laporan berstatus `approved`.
- [ ] Simpan hasil ke `checks` dan `check_entities`, dengan `source = database`.
- [ ] Tes: laporan `pending`/`rejected` tidak memengaruhi hasil; entitas terverifikasi → risiko tinggi.

**Selesai jika:** mengirim pesan berisi rekening `12345678` menghasilkan risiko tinggi beserta alasannya.

---

### Fase 5 — Analisis AI
Tujuan: AI membaca pola pesan yang belum pernah dilaporkan.

- [ ] Buat `AiAnalyzer` (konfigurasi lewat `AI_API_KEY`, `AI_MODEL`).
- [ ] Prompt AI sesuai bagian 4: output JSON, bahasa sederhana, isi pesan dibungkus delimiter (anti prompt injection).
- [ ] Samarkan OTP/PIN dalam pesan sebelum dikirim ke AI.
- [ ] Validasi output AI; fallback ke hasil database jika error/timeout.
- [ ] Gabungkan hasil: database selalu didahulukan; isi `source` = `database` / `ai` / `both`.
- [ ] Tes dengan AI di-mock (sukses, JSON rusak, timeout).

**Selesai jika:** pesan baru yang mencurigakan diberi risiko + penjelasan AI, dan aplikasi tetap jalan saat AI dimatikan.

---

### Fase 6 — Frontend: Cek & Hasil
Tujuan: pengguna bisa mengecek pesan dari HP.

- [ ] `src/lib/api.js` sebagai satu-satunya pemanggil backend.
- [ ] Halaman `/` — kotak "Tempel pesan di sini" + tombol **Cek Sekarang**.
- [ ] Halaman `/hasil/:id` — kartu risiko (warna + label + ikon), alasan, saran, sumber penilaian.
- [ ] State loading, error, dan kosong.
- [ ] Mobile-first dan aksesibel sesuai bagian 7 & 8.

**Selesai jika:** alur tempel → cek → lihat hasil berjalan lancar di tampilan HP (DevTools mode mobile).

---

### Fase 7 — Autentikasi & Lapor Penipuan
Tujuan: pengguna bisa melapor dengan bukti.

- [ ] Register, login, logout (Sanctum) + halaman frontend.
- [ ] Endpoint `POST /api/reports` dengan unggah bukti (validasi tipe & ukuran, storage privat).
- [ ] Endpoint `GET /api/me/reports`.
- [ ] Halaman `/lapor` dan tombol **Laporkan** dari halaman hasil (isi otomatis entitas yang ditemukan).
- [ ] Laporan baru selalu berstatus `pending`.
- [ ] Tes validasi unggahan dan otorisasi.

**Selesai jika:** pengguna login bisa mengirim laporan + gambar dan melihatnya berstatus "Menunggu verifikasi".

---

### Fase 8 — Dashboard Admin
Tujuan: admin memverifikasi laporan.

- [ ] Middleware/Policy role admin untuk `/api/admin/*`.
- [ ] Endpoint daftar laporan, approve, reject (dengan alasan), dan statistik.
- [ ] Saat approve: tambah `verified_report_count`; saat reject: tidak berubah.
- [ ] Halaman `/admin` — antrean laporan, detail + bukti, tombol Setujui/Tolak, statistik sederhana.
- [ ] Tes: pengguna biasa tidak bisa akses admin; approve langsung memengaruhi hasil cek.

**Selesai jika:** laporan yang di-approve admin langsung membuat cek berikutnya berisiko tinggi.

---

### Fase 9 — Panduan Darurat & Penyempurnaan
Tujuan: aplikasi siap didemokan.

- [ ] Halaman `/darurat` — langkah jika sudah transfer (hubungi bank, minta blokir, simpan bukti, lapor ke kanal resmi).
- [ ] Link ke panduan darurat dari halaman hasil berisiko tinggi.
- [ ] Rapikan tampilan, navigasi, halaman 404, dan pesan error yang ramah.
- [ ] Periksa ulang keamanan (bagian 9) dan rate limiting.
- [ ] Semua tes lulus, `npm run build` dan `npm run lint` bersih.
- [ ] Buat `README.md` berisi cara instalasi dan menjalankan proyek.

**Selesai jika:** seluruh alur (cek → hasil → lapor → verifikasi admin → cek ulang) bisa didemokan dari awal sampai akhir.

---

## 13. Cara Kerja Claude di Repo Ini

- Ikuti urutan alur di bagian 3; jangan pernah membiarkan AI menimpa hasil pasti dari database terverifikasi.
- Logika bisnis di `Services/`, bukan di controller. Controller tetap tipis.
- Buat perubahan kecil dan terfokus; jalankan tes terkait setelah mengubah backend.
- Jika menambah dependensi baru, jelaskan alasannya.
- Jika ada keputusan yang tidak tercakup dokumen ini, pilih opsi yang paling sederhana dan paling aman bagi pengguna awam, lalu sebutkan asumsinya.
