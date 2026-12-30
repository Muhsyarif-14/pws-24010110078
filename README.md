# Tugas 1, 2, 3, dan 4 Pemrograman Web Service
## REST API Wilayah: Province, City, dan District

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
- Hasil perhitungan: 3
- Provinsi yang digunakan: Sumatera Barat
- Kode Kemendagri: 13

### Teknologi
- Laravel 13
- PHP
- MySQL / MariaDB
- REST API
- JWT Authentication
- Postman

## Daftar Endpoint API

### 1. Authentication

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/login` | Login dan mendapatkan token JWT |
| POST | `/api/auth/logout` | Logout |
| GET | `/api/auth/me` | Melihat data pengguna yang login |
| POST | `/api/auth/refresh` | Memperbarui token JWT |

### 2. Province

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/provinces` | Menampilkan semua provinsi |
| GET | `/api/provinces/{province}` | Detail provinsi |
| POST | `/api/provinces` | Menambahkan provinsi |
| PUT/PATCH | `/api/provinces/{province}` | Mengubah data provinsi |
| DELETE | `/api/provinces/{province}` | Menghapus provinsi |

### 3. City

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/cities` | Menampilkan semua kota |
| GET | `/api/provinces/{province}/cities` | Menampilkan kota berdasarkan provinsi |
| GET | `/api/cities/{city}` | Detail kota |
| POST | `/api/cities` | Menambahkan kota |
| PUT/PATCH | `/api/cities/{city}` | Mengubah data kota |
| DELETE | `/api/cities/{city}` | Menghapus kota |
| POST | `/api/cities/{id}/restore` | Memulihkan kota yang dihapus |

### 4. District

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/districts` | Menampilkan semua kecamatan |
| GET | `/api/cities/{city}/districts` | Menampilkan kecamatan berdasarkan kota |
| GET | `/api/districts/{district}` | Detail kecamatan |
| POST | `/api/districts` | Menambahkan kecamatan |
| PUT/PATCH | `/api/districts/{district}` | Mengubah data kecamatan |
| DELETE | `/api/districts/{district}` | Menghapus kecamatan |
| POST | `/api/districts/{id}/restore` | Memulihkan kecamatan yang dihapus |

## Tugas 3 – JWT Authentication dan Hak Akses

### 1. Autentikasi JWT

Semua endpoint wilayah (Province, City, dan District) wajib menggunakan token JWT untuk mengakses API.

Jika pengguna belum login atau token tidak valid, API akan memberikan respons:

**HTTP Status: 401 Unauthorized**

```json
{
    "message": "Unauthenticated."
}
```

### 2. Akun Pengguna

Terdapat tiga akun dengan hak akses berbeda:

| Email | Password | Role |
|---|---|---|
| admin@example.com | admin123 | admin |
| operator@example.com | operator123 | operator |
| user@example.com | user123 | user |

### 3. Hak Akses Pengguna

| Aktivitas | Admin | Operator | User |
|---|---|---|---|
| Melihat Province | Ya | Ya | Ya |
| Melihat City | Ya | Ya | Ya |
| Melihat District | Ya | Ya | Ya |
| Mengelola Province | Ya | Tidak | Tidak |
| Mengelola City | Ya | Ya | Tidak |
| Mengelola District | Ya | Ya | Tidak |
| Restore City | Ya | Tidak | Tidak |
| Restore District | Ya | Tidak | Tidak |

### 4. Fitur Restore

Fitur restore digunakan untuk memulihkan data City dan District yang sebelumnya dihapus menggunakan Soft Deletes.

Endpoint restore:

- `POST /api/cities/{id}/restore`
- `POST /api/districts/{id}/restore`

Ketentuan restore:
- Hanya admin yang dapat melakukan restore.
- Data yang belum dihapus tidak dapat di-restore.
- City tidak dapat dipulihkan jika Province induknya sudah dihapus.
- District tidak dapat dipulihkan jika City induknya sudah dihapus.

### 5. Contoh Respons Restore Berhasil

**HTTP Status: 200 OK**

```json
{
    "data": {
        "id": 1,
        "province_id": 6,
        "code": "1371",
        "name": "Kota Padang",
        "deleted_at": null
    }
}
```

### 6. Contoh Respons Restore Gagal

Jika City induk sudah dihapus, District tidak dapat dipulihkan.

**HTTP Status: 409 Conflict**

```json
{
    "message": "City is deleted."
}
```

Jika Province induk sudah dihapus, City tidak dapat dipulihkan.

**HTTP Status: 409 Conflict**

```json
{
    "message": "Province is deleted."
}
```

### 7. Hasil Pengujian Postman

Pengujian dilakukan menggunakan Postman dengan hasil sebagai berikut:

| No. | Pengujian | Hasil |
|---|---|---|
| 1 | Akses API tanpa token | 401 Unauthorized |
| 2 | User melihat data District | 200 OK |
| 3 | User menambahkan City | 403 Forbidden


 

## Tugas 4 – Audit Log, Dokumentasi, dan Pengujian Otomatis

### 1. Audit Log

Audit Log digunakan untuk mencatat aktivitas perubahan data pada Province, City, dan District.

Aktivitas yang dicatat meliputi:

- **Created:** pencatatan ketika data baru dibuat.
- **Updated:** pencatatan ketika data diperbarui.
- **Deleted:** pencatatan ketika data dihapus.
- **Restored:** pencatatan ketika data dipulihkan.

Audit Log disimpan dalam format JSON melalui channel `audit` dengan konfigurasi daily logging.

Informasi yang dicatat meliputi:
- `user_id`: ID pengguna yang melakukan aktivitas.
- `id`: ID data yang mengalami perubahan.
- `changes`: daftar perubahan nilai lama dan nilai baru.

Kolom sistem seperti `id`, `created_at`, `updated_at`, dan `deleted_at` tidak dimasukkan ke dalam detail perubahan.

### 2. Contoh Hasil Audit Log

Berikut contoh pencatatan aktivitas pembaruan City yang diperoleh dari pengujian:

```json
{
    "message": "city.updated",
    "context": {
        "user_id": 1,
        "id": 1,
        "changes": {
            "name": {
                "old": "Nama Kota Lama",
                "new": "Nama Kota Baru"
            }
        }
    }
}
```

### 3. Dokumentasi API dengan Scramble

Dokumentasi API dibuat menggunakan Laravel Scramble dengan format OpenAPI.

Dokumentasi dapat diakses melalui:

`http://127.0.0.1:8000/docs/api`

File spesifikasi OpenAPI hasil ekspor tersedia pada `api.json` di folder utama proyek.

### 4. Pengujian Otomatis API

Pengujian otomatis dilakukan menggunakan Pest pada Laravel.

Perintah untuk menjalankan seluruh pengujian:

```bash
php artisan test
```

Hasil pengujian terakhir:

| Keterangan | Hasil |
|---|---:|
| Total pengujian | 43 |
| Berhasil | 43 |
| Gagal | 0 |
| Assertions | 110 |
| Status | PASS |

### 5. Mutation Testing

Mutation Testing dilakukan untuk memastikan pengujian otomatis dapat mendeteksi kesalahan pada sistem.

| Mutasi | Perubahan yang Diuji | Hasil |
|---|---|---|
| M1 | Penghapusan middleware `can:manage-regions` | Killed |
| M2 | Penghapusan middleware `can:restore-regions` | Killed |
| M3 | Perubahan HTTP 409 menjadi 400 | Killed |
| M4 | Penghapusan middleware `auth:api` | Killed |
| M5 | Perubahan channel audit menjadi null | Killed |

Seluruh lima mutasi berhasil dideteksi oleh pengujian otomatis.

### 6. Bukti Pengujian

Bukti hasil pengujian otomatis menggunakan perintah `php artisan test`.

![Bukti Pengujian 1](bukti-pengujian/Pengujian-1.png)

![Bukti Pengujian 2](bukti-pengujian/Pengujian-2.png)Bukti pengujian berupa screenshot hasil perintah `php artisan test` dengan seluruh pengujian berstatus PASS disiapkan sebagai lampiran pengumpulan Tugas 4.