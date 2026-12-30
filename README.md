# Tugas 1 & 2 Pemrograman Web Service

Nama: Muhammad Irham Fahrodzi Ashar
NIM: 24010110090

## Perhitungan Nomor Provinsi

90 mod 38 = 14, lalu 14 + 1 = 15, jadi provinsi saya Jawa Timur.

## Endpoint City

- GET /api/cities
- GET /api/provinces/{id_province}/cities
- GET /api/cities/{id_city}
- POST /api/cities
- PUT/PATCH /api/cities/{id_city}
- DELETE /api/cities/{id_city}

## Endpoint District

- GET /api/districts
- GET /api/cities/{id_city}/districts
- GET /api/districts/{id_district}
- POST /api/districts
- PUT/PATCH /api/districts/{id_district}
- DELETE /api/districts/{id_district}

## Tugas 3: Hak Akses

| Endpoint | Tanpa token | user | operator | admin |
|---|---|---|---|---|
| GET provinces, cities, districts | 401 | 200 | 200 | 200 |
| POST, PUT, PATCH, DELETE provinces | 401 | 403 | 403 | ✓ |
| POST, PUT, PATCH, DELETE cities dan districts | 401 | 403 | ✓ | ✓ |
| POST restore cities dan districts | 401 | 403 | 403 | ✓ |

## Contoh Respons Restore

### Berhasil (200)

`POST /api/cities/5/restore` dengan token admin

```json
{"data":{"id":5,"province_id":3,"code":"99.99","name":"Kota Uji","created_at":"2026-12-22T18:23:29.000000Z","updated_at":"2026-12-22T18:28:58.000000Z"}}
```

### Ditolak (409)

`POST /api/cities/6/restore` saat provinsinya masih terhapus

```json
{ "message": "Province is deleted." }
```
## Tugas 4

### Audit Log :
```json
{"message":"city.updated","context":{"user_id":1,"id":3,"changes":{"code":{"old":"35.15","new":"52.71"},"name":{"old":"Kabupaten Sidoarjo","new":"Kabipaten Lombok Barat"}}},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-12-30T10:36:20.373290+00:00","extra":{"request_id":"d206ad3f-cd6d-453b-b0b1-411ec7022c26"}}
```

### Screenshot output php artisan test
![alt text](image-1.png)