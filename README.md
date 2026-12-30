# SummitGear

[![CI/CD](https://github.com/mirnanodes/uts-pl-24-534245-SV-24017/actions/workflows/ci.yml/badge.svg)](https://github.com/mirnanodes/uts-pl-24-534245-SV-24017/actions/workflows/ci.yml)
[![Trivy](https://github.com/mirnanodes/uts-pl-24-534245-SV-24017/actions/workflows/trivy.yml/badge.svg)](https://github.com/mirnanodes/uts-pl-24-534245-SV-24017/actions/workflows/trivy.yml)

Aplikasi katalog dan reservasi untuk rental alat pendakian. Owner bisa melihat
berapa unit yang benar-benar tersedia pada waktu tertentu, sehingga satu alat
tidak dijanjikan ke dua penyewa.

**Stack:** Laravel 12, Vue 3, MySQL 8.4, FrankenPHP, Nginx, Docker Compose,
GitHub Actions, Prometheus, Grafana

## Fitur

- Kelola katalog alat dengan pencarian, filter kategori, dan paginasi
- Reservasi dengan cek sisa stok pada rentang waktu yang dipilih
- Jadwal reservasi 14 hari ke depan per alat
- Catatan pembersihan: alat siap disewa lagi 1 jam setelah perkiraan selesai
- Pembatalan paling lambat 12 jam sebelum waktu ambil
- Login berbasis token dengan Laravel Sanctum

## Keputusan teknis

- **Mencegah pemesanan ganda.** Reservasi disimpan dalam transaksi dengan
  `lockForUpdate()`, jadi dua permintaan bersamaan tidak bisa mengambil unit
  terakhir yang sama.
- **Stok dihitung dari titik tersibuk.** Dua sewa pendek yang berurutan bisa
  memakai unit yang sama, bukan dihitung sebagai dua unit.
- **Waktu disimpan dalam UTC**, walaupun browser mengirim zona waktu lain.
- **Log tanpa data login.** Log berformat JSON, dan ada test yang memastikan
  email dan password tidak tercatat saat login gagal.

Aturan bisnis lengkap ada di [PRD](docs/reservasi/PRD.md), dengan
[ERD](docs/reservasi/erd.md) dan [OpenAPI](docs/reservasi/openapi.yaml).

## Arsitektur

```mermaid
flowchart LR
    B[Browser] --> F[Nginx + Vue]
    F -->|"/api"| A[Laravel + FrankenPHP]
    A --> D[(MySQL)]
    P[Prometheus] -->|metrics| A
    G[Grafana] --> P
```

## Menjalankan

Butuh Docker dengan Docker Compose.

```bash
git clone https://github.com/mirnanodes/uts-pl-24-534245-SV-24017.git
cd uts-pl-24-534245-SV-24017
cp .env.example .env
echo "base64:$(openssl rand -base64 32)"   # salin hasilnya ke APP_KEY
```

Isi `APP_KEY`, `DB_PASSWORD`, `ADMIN_PASSWORD`, dan `GRAFANA_ADMIN_PASSWORD`
di `.env`, lalu jalankan:

```bash
docker compose up -d --build
```

| Layanan | URL |
|---|---|
| Aplikasi | http://localhost:8080 |
| Grafana | http://localhost:3000 |
| Prometheus | http://localhost:9090 |

Login aplikasi memakai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` dari `.env`.

## API

Semua endpoint di bawah ini membutuhkan Bearer token, kecuali health dan login.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/health` | Status API dan dependensinya |
| POST | `/api/login` | Login |
| POST | `/api/logout` | Mencabut token aktif |
| GET | `/api/me` | Profil pengguna |
| GET | `/api/gear-options` | Pilihan kategori dan kondisi |
| GET, POST | `/api/gears` | Daftar dan tambah alat |
| GET, PUT, DELETE | `/api/gears/{id}` | Detail, ubah, hapus alat |
| PUT | `/api/gears/{id}/cleaning` | Catat pembersihan |
| GET, POST | `/api/reservations` | Daftar dan buat reservasi |
| PATCH | `/api/reservations/{id}/cancel` | Batalkan reservasi |

Collection Postman tersedia di `backend/postman/`.

## Pengujian

Ada 41 test untuk autentikasi, katalog, reservasi, health check, metrik, dan log.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

## CI/CD dan monitoring

- Setiap push menjalankan test backend, build frontend, dan pemindaian image
  dengan Trivy.
- Push ke `main` mengirim image ke GHCR, lalu menjalankannya di runner GitHub
  Actions untuk smoke test health check dan login.
- Dashboard Grafana menampilkan status layanan, error, trafik, latensi p95,
  CPU, dan memori.
- Prometheus punya alert untuk API mati dan error 5xx di atas 5%.

---

Dibuat untuk tugas UTS Konstruksi dan Evolusi Perangkat Lunak, Semester 5.
