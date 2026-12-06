# Carely - Sistem Pendaftaran Pasien Rumah Sakit

**Carely** adalah aplikasi berbasis web untuk mengelola proses pendaftaran pasien rumah sakit, baik secara online maupun melalui loket pendaftaran. Sistem ini dirancang untuk mempermudah pasien dalam melakukan pendaftaran, membantu petugas mengelola antrean, serta meningkatkan efisiensi administrasi rumah sakit.

> _"Daftar berobat jadi lebih mudah."_

## Tentang Proyek

Proses pendaftaran pasien secara manual sering menimbulkan berbagai kendala, seperti antrean panjang, pencatatan data berulang, risiko duplikasi nomor rekam medis, serta kesulitan dalam mengelola jadwal dokter dan kuota pelayanan.

Carely dikembangkan sebagai solusi digital untuk menyederhanakan proses tersebut melalui sistem pendaftaran terintegrasi dengan pengelolaan data pasien, jadwal dokter, nomor antrean, dan laporan kunjungan.

### Tujuan Pengembangan

- Mempermudah proses pendaftaran pasien secara online maupun langsung di rumah sakit.
- Mengurangi antrean dan waktu tunggu pada loket pendaftaran.
- Menghindari duplikasi data pasien dan nomor rekam medis.
- Mempermudah pengelolaan jadwal dokter, klinik, dan kuota pelayanan.
- Menghasilkan nomor antrean dan kode booking secara otomatis.
- Meningkatkan efisiensi pengelolaan administrasi dan laporan kunjungan.

## Fitur Utama

Fitur aplikasi dikembangkan secara bertahap berdasarkan prioritas kebutuhan sistem.

| Modul                 | Deskripsi                                                                          |
| --------------------- | ---------------------------------------------------------------------------------- |
| Manajemen Akun        | Pengelolaan akun, autentikasi, dan hak akses berdasarkan peran pengguna.           |
| Data Pasien           | Pendaftaran pasien baru, pencarian data, dan pengelolaan informasi pasien.         |
| Nomor Rekam Medis     | Pembuatan nomor rekam medis unik dan pemeriksaan NIK untuk mencegah duplikasi.     |
| Pendaftaran Kunjungan | Pemilihan klinik, dokter, tanggal, waktu kunjungan, dan metode pembayaran.         |
| Manajemen Antrean     | Pembuatan kode booking dan nomor antrean secara otomatis.                          |
| Pendaftaran Loket     | Fasilitas pendaftaran pasien secara langsung melalui petugas rumah sakit.          |
| Data Master           | Pengelolaan klinik, dokter, jadwal praktik, dan kuota pelayanan.                   |
| Dokumen Pendaftaran   | Pembuatan dan pencetakan bukti pendaftaran serta kartu pasien.                     |
| Laporan Kunjungan     | Rekapitulasi kunjungan berdasarkan periode, klinik, dokter, dan metode pembayaran. |
| Notifikasi            | Pengiriman konfirmasi pendaftaran dan pengingat jadwal kunjungan.                  |

**Catatan:** Tidak seluruh fitur telah diimplementasikan. Pengembangan mengikuti tahapan yang dijelaskan pada bagian roadmap.

## Pengguna Sistem

Carely dirancang untuk beberapa kategori pengguna dengan hak akses dan kebutuhan yang berbeda.

| Pengguna                 | Hak Akses dan Tanggung Jawab                                                         |
| ------------------------ | ------------------------------------------------------------------------------------ |
| Pasien                   | Mengelola informasi akun, melakukan pendaftaran, dan melihat informasi kunjungan.    |
| Petugas Pendaftaran      | Mencari data pasien, mendaftarkan pasien di loket, dan mencetak dokumen pendaftaran. |
| Petugas Klinik / Perawat | Melihat daftar pasien dan mengelola pemanggilan antrean.                             |
| Administrator            | Mengelola data klinik, dokter, jadwal, kuota, akun petugas, dan hak akses.           |
| Manajemen                | Memantau laporan kunjungan dan informasi operasional pendaftaran.                    |

## Teknologi yang Digunakan

Carely menggunakan arsitektur **Modular Monolith** berbasis Laravel dengan pemisahan tanggung jawab antara frontend, backend, dan pengelolaan data.

| Komponen                | Teknologi                   |
| ----------------------- | --------------------------- |
| Backend                 | PHP 8.3+, Laravel 13        |
| Frontend                | Vue 3, TypeScript           |
| Frontend Integration    | Inertia.js                  |
| CSS Framework           | Tailwind CSS                |
| UI Components           | shadcn-vue                  |
| Icons                   | Lucide                      |
| Database                | MySQL 8 / MariaDB           |
| ORM                     | Laravel Eloquent            |
| Authentication          | Laravel Starter Kit         |
| Role & Permission       | Spatie Laravel Permission   |
| Testing                 | Pest                        |
| PHP Formatter           | Laravel Pint                |
| Development Environment | Laragon, Visual Studio Code |
| Build Tool              | Vite                        |

## Arsitektur Sistem

Carely menggunakan pendekatan modular monolith agar pengembangan dan pemeliharaan aplikasi tetap terstruktur tanpa memerlukan pemisahan menjadi beberapa layanan atau microservices.

Alur komunikasi aplikasi:

1. **Frontend:** Vue 3 menampilkan halaman dan menerima input pengguna.
2. **Routing:** Laravel mengatur permintaan melalui route dan middleware.
3. **Controller:** Memvalidasi permintaan, memeriksa otorisasi, dan meneruskan proses.
4. **Service:** Menangani aturan bisnis dan proses transaksi.
5. **Model:** Mengelola akses serta relasi data melalui Eloquent ORM.
6. **Database:** MySQL atau MariaDB menyimpan data aplikasi.

Dokumentasi arsitektur lebih lengkap tersedia pada [`ARCHITECTURE.md`](ARCHITECTURE.md).

## Persyaratan Sistem

Sebelum menjalankan Carely, pastikan perangkat telah memiliki:

- PHP 8.3 atau lebih baru.
- Composer.
- Node.js dan npm.
- MySQL 8 atau MariaDB.
- Git.
- Laragon atau lingkungan pengembangan Laravel lainnya.

## Instalasi dan Konfigurasi

Ikuti langkah berikut untuk menjalankan Carely pada lingkungan pengembangan lokal.

### 1. Clone Repository

```bash
git clone https://github.com/nielskibidi/carely.git
```

Masuk ke direktori proyek:

```bash
cd carely
```

### 2. Instalasi Dependency

Instal dependency PHP:

```bash
composer install
```

Instal dependency frontend:

```bash
npm install
```

### 3. Konfigurasi Environment

Salin file konfigurasi:

```powershell
Copy-Item .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

Buka file `.env`, kemudian sesuaikan konfigurasi aplikasi dan database.

```env
APP_NAME=Carely
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_TIMEZONE=Asia/Pontianak

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carely
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan nama database, username, dan password berdasarkan konfigurasi MySQL lokal.

### 4. Persiapkan Database

Buat database bernama `carely` melalui HeidiSQL, phpMyAdmin, atau MySQL.

Kemudian jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

### 5. Jalankan Aplikasi

Untuk menjalankan server Laravel dan Vite secara bersamaan:

```bash
composer run dev
```

Akses aplikasi melalui alamat lokal yang ditampilkan oleh server.

## Perintah Pengembangan

Beberapa perintah yang digunakan selama proses pengembangan:

| Perintah                           | Fungsi                                                    |
| ---------------------------------- | --------------------------------------------------------- |
| `php artisan serve`                | Menjalankan server Laravel.                               |
| `npm run dev`                      | Menjalankan Vite development server.                      |
| `composer run dev`                 | Menjalankan proses pengembangan secara bersamaan.         |
| `php artisan migrate`              | Menjalankan migrasi database.                             |
| `php artisan migrate:fresh --seed` | Menghapus dan membangun ulang database beserta data awal. |
| `php artisan test`                 | Menjalankan pengujian aplikasi.                           |
| `./vendor/bin/pint`                | Memformat kode PHP.                                       |
| `npm run check`                    | Memeriksa format dan kualitas kode frontend.              |
| `npm run build`                    | Membuat build frontend untuk produksi.                    |

**Perhatian:** `migrate:fresh` akan menghapus seluruh tabel beserta datanya. Gunakan hanya pada database pengembangan yang aman.

## Struktur Direktori

Berikut gambaran struktur utama proyek:

```text
carely/
├── .github/              # Konfigurasi GitHub dan CI
├── .agents/              # Skills dan konfigurasi AI agent
├── app/
│   ├── Enums/             # Enumerasi aplikasi
│   ├── Http/              # Controller, middleware, requests
│   ├── Models/            # Model Eloquent
│   ├── Policies/          # Otorisasi akses data
│   └── Services/          # Logika bisnis aplikasi
├── bootstrap/             # Bootstrap aplikasi Laravel
├── config/                # Konfigurasi Laravel
├── database/
│   ├── factories/         # Factory data pengujian
│   ├── migrations/        # Struktur database
│   └── seeders/           # Data awal aplikasi
├── public/                # File publik
├── resources/
│   ├── css/               # Styling aplikasi
│   └── js/
│       ├── components/    # Komponen Vue
│       ├── layouts/       # Layout aplikasi
│       ├── pages/         # Halaman aplikasi
│       └── types/         # Definisi tipe TypeScript
├── routes/                # Routing aplikasi
├── storage/               # File penyimpanan dan log
├── tests/                 # Pengujian aplikasi
├── ARCHITECTURE.md        # Dokumentasi arsitektur
├── AGENTS.md              # Panduan AI coding agent
├── DESIGN.md              # Panduan desain antarmuka
├── PRD.md                 # Dokumen kebutuhan sistem
├── artisan                # Laravel CLI
├── composer.json          # Dependency PHP
├── package.json           # Dependency frontend
└── README.md              # Dokumentasi utama proyek
```

## Roadmap Pengembangan

Pengembangan Carely dibagi menjadi tiga fase berdasarkan prioritas kebutuhan.

| Fase   | Fokus Pengembangan                                                                                                         | Prioritas |
| ------ | -------------------------------------------------------------------------------------------------------------------------- | --------- |
| Fase 1 | Pengelolaan data pasien, nomor rekam medis, pendaftaran loket, antrean, data master, akun petugas, dan pencetakan dokumen. | P1        |
| Fase 2 | Pendaftaran online, pembatalan dan perubahan jadwal, QR check-in, pemanggilan antrean, notifikasi, laporan, dan audit log. | P2        |
| Fase 3 | Riwayat kunjungan pasien dan integrasi verifikasi BPJS.                                                                    | P3        |

Implementasi dilakukan secara bertahap, dimulai dari pengujian pada satu atau dua klinik sebelum diperluas ke seluruh klinik rumah sakit.

## Keamanan dan Privasi Data

Karena Carely mengelola informasi identitas dan data pasien, keamanan menjadi salah satu aspek penting dalam pengembangan sistem.

Beberapa prinsip yang diterapkan:

- Hak akses dibedakan berdasarkan peran pengguna.
- Password disimpan menggunakan mekanisme hashing.
- Validasi data dilakukan pada sisi server.
- Informasi pasien hanya dapat diakses oleh pengguna yang berwenang.
- Perubahan data penting dicatat melalui audit log.
- Komunikasi pada lingkungan produksi harus menggunakan HTTPS.
- Data pengujian menggunakan informasi fiktif, bukan data pasien sebenarnya.
- File `.env`, kredensial, dan informasi rahasia tidak boleh dimasukkan ke repository.

Carely masih dalam tahap pengembangan. Aplikasi ini belum boleh digunakan untuk mengelola data pasien nyata sebelum keamanan, pengujian, dan persyaratan perlindungan data yang berlaku dipenuhi.

## Dokumentasi Proyek

Untuk memahami proyek secara lebih mendalam, silakan lihat dokumentasi berikut:

| Dokumentasi                        | Keterangan                                                     |
| ---------------------------------- | -------------------------------------------------------------- |
| [PRD.md](PRD.md)                   | Kebutuhan fungsional, nonfungsional, dan aturan bisnis sistem. |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Arsitektur aplikasi, struktur modul, dan rancangan database.   |
| [DESIGN.md](DESIGN.md)             | Panduan desain UI/UX, warna, komponen, dan aksesibilitas.      |
| [AGENTS.md](AGENTS.md)             | Pedoman pengembangan dan instruksi untuk AI coding agent.      |

## Kontribusi

Pengembangan Carely mengikuti standar Conventional Commits untuk menjaga konsistensi riwayat perubahan.

Contoh format commit:

```bash
feat(patients): add patient registration
fix(queue): prevent duplicate queue numbers
docs: update project documentation
style: apply project formatting standards
test(registration): add registration validation tests
chore: update development dependencies
```

Setiap perubahan sebaiknya mengikuti kebutuhan pada PRD, arsitektur, dan panduan desain yang telah ditetapkan.

## Lisensi

Lisensi proyek belum ditetapkan. Hak penggunaan, distribusi, dan modifikasi mengikuti ketentuan pemilik repository sampai lisensi resmi ditambahkan.

---

**Carely - Daftar berobat jadi lebih mudah.**
