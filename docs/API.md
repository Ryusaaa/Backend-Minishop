# Dokumentasi API MiniShop

Base URL lokal: `http://localhost:8000/api`

Format respons standar:
- Sukses: `{ "data": ... }`
- Validasi gagal (`422`): `{ "message": "...", "errors": { "field": ["..."] } }`
- Tidak ditemukan (`404`): `{ "message": "..." }`
- Harga menggunakan integer rupiah, field `snake_case`, dan timestamp ISO 8601.

---

## 1. Daftar Kategori

`GET /api/categories`

### Response `200 OK`

```json
{
  "data": [
    {
      "id": 1,
      "name": "Elektronik",
      "slug": "elektronik"
    }
  ]
}
```

---

## 2. Daftar Produk

`GET /api/products?search=&category=`

### Query Parameters

| Parameter | Tipe | Keterangan |
| --- | --- | --- |
| `search` | string (opsional) | Pencarian nama produk (`ILIKE`, wildcard `%` dan `_` di-escape) |
| `category` | string (opsional) | Slug kategori (misal `elektronik`) |

### Response `200 OK`

```json
{
  "data": [
    {
      "id": 1,
      "category_id": 1,
      "category": {
        "id": 1,
        "name": "Elektronik",
        "slug": "elektronik"
      },
      "name": "Headphone Nirkabel Studio",
      "description": "Headphone over-ear dengan peredam bising aktif.",
      "price": 1450000,
      "image_url": "https://cdn.dummyjson.com/product-images/mobile-accessories/apple-airpods-max-silver/1.webp",
      "stock": 12,
      "created_at": "2026-12-09T08:00:00+00:00",
      "updated_at": "2026-12-09T08:00:00+00:00"
    }
  ]
}
```

---

## 3. Detail Produk

`GET /api/products/{product}`

### Response `200 OK`

```json
{
  "data": {
    "id": 1,
    "category_id": 1,
    "category": {
      "id": 1,
      "name": "Elektronik",
      "slug": "elektronik"
    },
    "name": "Headphone Nirkabel Studio",
    "description": "Headphone over-ear dengan peredam bising aktif.",
    "price": 1450000,
    "image_url": "https://cdn.dummyjson.com/product-images/mobile-accessories/apple-airpods-max-silver/1.webp",
    "stock": 12,
    "created_at": "2026-12-09T08:00:00+00:00",
    "updated_at": "2026-12-09T08:00:00+00:00"
  }
}
```

### Response `404 Not Found`

```json
{
  "message": "No query results for model [App\\Models\\Product] 999999"
}
```

---

## 4. Checkout (Buat Order)

`POST /api/orders`

### Request Body

```json
{
  "customer_name": "Budi Santoso",
  "customer_email": "budi@example.com",
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    }
  ]
}
```

### Response `201 Created`

```json
{
  "data": {
    "id": 1,
    "order_number": "ORD-20261209-A1B2C3",
    "customer_name": "Budi Santoso",
    "customer_email": "budi@example.com",
    "total": 2900000,
    "status": "completed",
    "items": [
      {
        "id": 1,
        "order_id": 1,
        "product_id": 1,
        "product_name": "Headphone Nirkabel Studio",
        "unit_price": 1450000,
        "quantity": 2,
        "subtotal": 2900000
      }
    ],
    "created_at": "2026-12-09T08:30:00+00:00",
    "updated_at": "2026-12-09T08:30:00+00:00"
  }
}
```

### Response `422 Unprocessable Entity` (Stok Tidak Cukup / Validasi)

```json
{
  "message": "Stok Headphone Nirkabel Studio tidak mencukupi (tersisa 1).",
  "errors": {
    "items.0.quantity": [
      "Stok Headphone Nirkabel Studio tidak mencukupi (tersisa 1)."
    ]
  }
}
```

---

## 5. Admin: Tambah Produk

`POST /api/admin/products`

### Request Body

```json
{
  "category_id": 1,
  "name": "Speaker Pintar Mini",
  "description": "Speaker ringkas bersuara 360 derajat.",
  "price": 1190000,
  "image_url": "https://cdn.dummyjson.com/product-images/mobile-accessories/apple-homepod-mini-cosmic-grey/1.webp",
  "stock": 8
}
```

### Response `201 Created`

Mengembalikan `{ "data": ProductResource }`.

### Response `422 Unprocessable Entity`

Mengembalikan `{ "message": "...", "errors": { ... } }`.

---

## 6. Admin: Ubah Produk

`PUT /api/admin/products/{product}`

### Request Body

Sama dengan `POST /api/admin/products`.

### Response `200 OK`

Mengembalikan `{ "data": ProductResource }`.

### Response `404 Not Found` / `422 Unprocessable Entity`

Mengembalikan JSON error standar.

---

## 7. Admin: Hapus Produk

`DELETE /api/admin/products/{product}`

### Response `200 OK`

```json
{
  "data": {
    "deleted": true
  }
}
```

### Response `404 Not Found`

Mengembalikan JSON error standar.

---

## 8. Admin: Kelola Kategori

- `POST /api/admin/categories` (`{ "name": "Audio Studio", "slug": "audio-studio" }`, `slug` opsional) -> `201 Created`
- `PUT /api/admin/categories/{category}` -> `200 OK` / `422` / `404`
- `DELETE /api/admin/categories/{category}` -> `200 OK` `{ "data": { "deleted": true } }`, atau `422` jika kategori masih digunakan oleh produk.

---

## 9. Admin: Unggah Gambar Produk

`POST /api/admin/uploads/image`

Content-Type: `multipart/form-data` dengan field `image` (`jpg`, `jpeg`, `png`, `webp`, maks 2048 KB).

### Response `201 Created`

```json
{
  "data": {
    "url": "http://localhost:8000/storage/products/example.webp"
  }
}
```

### Response `422 Unprocessable Entity`

Mengembalikan JSON validasi standar apabila file kosong atau bukan gambar valid.

---

## 9. Admin: Daftar Order

`GET /api/admin/orders`

### Response `200 OK`

Mengembalikan `{ "data": [ OrderResource, ... ] }` terurut dari order terbaru beserta array `items`.

---

## 10. Admin: Detail Order

`GET /api/admin/orders/{order}`

### Response `200 OK`

Mengembalikan `{ "data": OrderResource }` beserta array `items`.

### Response `404 Not Found`

Mengembalikan JSON error standar.
