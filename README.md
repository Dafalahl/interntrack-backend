# InternTrack Backend API

Backend RESTful API untuk **InternTrack** (*Sistem Informasi Pencarian dan Rekomendasi Tempat Magang Mahasiswa Universitas Tidar*), dibangun menggunakan **Laravel 11** dan **Laravel Sanctum**.

Proyek ini dikembangkan oleh **Kelompok 2** pada mata kuliah **Sistem Web dan Seluler Lanjut (SWSL)**, Program Studi S1 Teknologi Informasi, Fakultas Teknik, Universitas Tidar.

---

## Anggota Kelompok 2

| Nama | NIM | Peran |
| :--- | :---: | :--- |
| Ahmad Syauqy Wardani | 2440506051 | Database Migrations, Seeder, & Sanctum Auth |
| Muhammad Dafa Falah Labib | 2420506048 | Core Business Logic (`ApplicationService`) & Alur Lamaran |
| Salwa Aurelia | 2420506045 | Jobs Endpoint, Form Request Validasi, & Policy RBAC |
| Falikha Sulfiyah | 2420506042 | Feature Tests, Pengujian Postman, & Dokumentasi |

---

## Teknologi Utama

- **PHP** 8.2+
- **Laravel** 11.x
- **Laravel Sanctum** (Bearer Token Authentication)
- **MySQL / SQLite** (Basis data relasional)
- **PHPUnit** (Feature Testing)

---

## Cara Menjalankan Proyek

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/Dafalahl/interntrack-backend.git
   cd interntrack-backend
   ```

2. **Install dependensi PHP:**
   ```bash
   composer install
   ```

3. **Salin konfigurasi environment dan generate application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi basis data di `.env`** (sesuaikan dengan MySQL lokal, atau gunakan SQLite bawaan Laravel), lalu jalankan migrasi beserta seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Jalankan pengujian otomatis (*Feature Tests*):**
   ```bash
   php artisan test
   ```

6. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   API dapat diakses melalui `http://127.0.0.1:8000/api/v1`.

---

## Akun Pengujian (Database Seeder)

Perintah `php artisan db:seed` (atau `migrate:fresh --seed`) otomatis membuat akun berikut:

| Peran | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Mahasiswa** | `mhs@untidar.ac.id` | `password123` | Akun mahasiswa terverifikasi (sudah memiliki `StudentProfile`) |
| **Penyedia / Mitra 1** | `mitra1@company.com` | `password123` | Akun mitra pertama |
| **Penyedia / Mitra 2** | `mitra2@company.com` | `password123` | Akun mitra kedua (untuk uji otorisasi Policy) |

---

## Daftar Endpoint API (`/api/v1`)

| Method | Endpoint | Akses | Fungsi |
| :---: | :--- | :--- | :--- |
| `POST` | `/api/v1/register` | Publik | Registrasi akun mahasiswa / penyedia |
| `POST` | `/api/v1/login` | Publik | Login dan mendapatkan Bearer Token Sanctum |
| `POST` | `/api/v1/logout` | Login | Mencabut token akses aktif |
| `GET` | `/api/v1/jobs` | Login | Menampilkan daftar lowongan magang |
| `GET` | `/api/v1/jobs/{id}` | Login | Menampilkan detail lowongan magang |
| `POST` | `/api/v1/jobs` | Penyedia | Membuat lowongan magang baru |
| `POST` | `/api/v1/jobs/{id}/applications` | Mahasiswa | Mengajukan lamaran magang |
| `GET` | `/api/v1/applications/me` | Mahasiswa | Melihat riwayat lamaran pribadi |
| `PATCH` | `/api/v1/applications/{id}/status` | Penyedia Pemilik | Mengubah status lamaran (`accepted` / `rejected`) |
