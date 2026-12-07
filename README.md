# Tugas 1 & 2 Pemrograman Web Service
## REST API Wilayah: City dan District

### Identitas Mahasiswa
- **Nama:** M. Syarifudin
- **NIM:** 24010110078
- **Kelas:** B Ilmu Komputer
- **Program Studi:** Ilmu Komputer
- **Universitas:** Universitas Bumigora

### Provinsi yang Digunakan

Provinsi yang digunakan adalah **Sumatera Barat**.

Perhitungan berdasarkan dua digit terakhir NIM:

- NIM: 24010110078
- Dua digit terakhir: 78
- Rumus: (78 mod 38) + 1
- Hasil: 3
- Provinsi nomor 3: Sumatera Barat
- Kode Kemendagri: 13

### Teknologi
- Laravel 13
- PHP
- MySQL / MariaDB
- REST API
- Postman

### Daftar Endpoint API

#### 1. City

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/cities` | Menampilkan semua kota |
| GET | `/api/provinces/{province}/cities` | Menampilkan kota berdasarkan provinsi |
| GET | `/api/cities/{city}` | Detail kota |
| POST | `/api/cities` | Menambahkan kota |
| PUT/PATCH | `/api/cities/{city}` | Mengubah data kota |
| DELETE | `/api/cities/{city}` | Menghapus kota |

#### 2. District

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/districts` | Menampilkan semua kecamatan |
| GET | `/api/cities/{city}/districts` | Menampilkan kecamatan berdasarkan kota |
| GET | `/api/districts/{district}` | Detail kecamatan |
| POST | `/api/districts` | Menambahkan kecamatan |
| PUT/PATCH | `/api/districts/{district}` | Mengubah data kecamatan |
| DELETE | `/api/districts/{district}` | Menghapus kecamatan |

### Database

Nama database: `webservice-laravel`

### Keterangan

Repository ini dibuat untuk memenuhi Tugas 1 dan Tugas 2 mata kuliah Pemrograman Web Service, dengan implementasi REST API wilayah City dan District menggunakan Laravel.
