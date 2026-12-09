# MiniShop Backend API

REST API backend untuk aplikasi e-commerce **MiniShop** (Product Catalog, Cart Checkout, dan Admin Management) yang dibangun dengan Laravel 13 dan PostgreSQL 18.

## Tech Stack & Alasan Pemilihan

- **PHP 8.3 & Laravel 13**: Ekosistem matang untuk REST API JSON dengan Form Request validation, Eloquent ORM, API Resource, dan dukungan transaksi database yang bersih.
- **PostgreSQL 18 (`pgsql`)**: Dipilih karena dukungan transaksi ACID yang kuat, `CHECK` constraint di level database untuk menjaga integritas stok/harga, pencarian `ILIKE` case-insensitive bawaan, serta row-level locking (`SELECT ... FOR UPDATE`) yang andal saat proses checkout konkuren.
- **Laravel Pint & Larastan (PHPStan Level 8)**: Menjamin konsistensi gaya kode (`declare(strict_types=1)`) dan keamanan tipe statis tanpa baseline.
- **PHPUnit 12 & PCOV**: Pengujian unit dan feature langsung terhadap database PostgreSQL terpisah (`minishop_test`) dengan batas coverage minimum 90%.

## Prasyarat

- PHP >= 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl`, dan `pcov` (atau `xdebug` untuk coverage).
  - Pada Windows, pastikan baris `extension=pdo_pgsql` dan `extension=pgsql` aktif (tidak diawali `;`) di `php.ini`.
- Composer
- PostgreSQL 18 lokal **atau** Docker + Docker Compose

## Menyiapkan Database

### Opsi A: PostgreSQL 18 Lokal (Utama)

1. Pastikan layanan PostgreSQL 18 berjalan di `127.0.0.1:5432`.
2. Buat dua database:
   ```sql
   CREATE DATABASE minishop;
   CREATE DATABASE minishop_test;
   ```

### Opsi B: Docker Compose (Alternatif)

File `docker-compose.yml` tersedia untuk menjalankan PostgreSQL 18 dengan named volume pada `/var/lib/postgresql`:

```bash
docker compose up -d
docker compose exec postgres psql -U postgres -c "CREATE DATABASE minishop_test;"
```

## Cara Menjalankan Lokal

```bash
composer install
cp .env.example .env
cp .env.testing.example .env.testing
php artisan key:generate
```

Isi `DB_USERNAME` dan `DB_PASSWORD` di `.env` (database `minishop`) serta `.env.testing` (database `minishop_test` dan `APP_KEY` yang sama dengan `.env`).

Jalankan migrasi, seeder (4 kategori, 10 produk), dan server lokal:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API aktif di `http://localhost:8000/api` (health check di `http://localhost:8000/up`).

### Menjalankan Pemeriksaan Kualitas & Test

```bash
composer lint
composer analyse
composer test:coverage
```

## Variabel Environment

| Variabel | Default Contoh | Keterangan |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8000` | URL dasar aplikasi backend |
| `FRONTEND_URL` | `http://localhost:3000` | Origin frontend yang diizinkan oleh CORS |
| `DB_CONNECTION` | `pgsql` | Driver database wajib `pgsql` |
| `DB_HOST` | `127.0.0.1` | Host PostgreSQL |
| `DB_PORT` | `5432` | Port PostgreSQL |
| `DB_DATABASE` | `minishop` | Nama database (`minishop_test` untuk test) |
| `DB_USERNAME` | `your_postgres_username` | Username PostgreSQL |
| `DB_PASSWORD` | `your_postgres_password` | Password PostgreSQL |
| `DB_SSLMODE` | `prefer` | Mode SSL koneksi PostgreSQL |

## Struktur Folder

```text
app/
  Data/                 DTO readonly untuk payload input terketik
  Enums/                Backed enum status order (OrderStatus)
  Http/
    Controllers/        Controller publik & Admin/
    Requests/           Form Request validasi input
    Resources/          API Resource format JSON snake_case
  Models/               Eloquent model (Category, Product, Order, OrderItem)
  Services/             Logika bisnis (ProductService, CategoryService, OrderService)
database/
  factories/            Factory untuk testing
  migrations/           Skema tabel + CHECK constraints
  seeders/              CatalogSeeder idempotent (4 kategori, 10 produk)
docs/
  API.md                Dokumentasi lengkap seluruh endpoint
  ARCHITECTURE.md       Arsitektur lapisan dan strategi locking checkout
```

## Skema Database

- `categories`: `id`, `name`, `slug` (unique)
- `products`: `id`, `category_id` (FK, indexed), `name` (indexed), `description`, `price` (unsigned integer rupiah), `image_url`, `stock` (unsigned integer), `timestamps`. Constraint: `price >= 0`, `stock >= 0`.
- `orders`: `id`, `order_number` (unique, format `ORD-YYYYMMDD-XXXXXX`), `customer_name`, `customer_email`, `total` (unsigned integer), `status` (`pending` | `completed` | `cancelled`), `timestamps`. Constraint: `total >= 0`.
- `order_items`: `id`, `order_id` (FK cascade), `product_id` (FK `nullOnDelete`), `product_name`, `unit_price`, `quantity`, `subtotal`. Constraint: `quantity > 0`.

## Ringkasan Endpoint API

Detail contoh request & response tersedia di [docs/API.md](docs/API.md).

| Method | Path | Keterangan |
| --- | --- | --- |
| `GET` | `/api/categories` | Daftar kategori terurut alfabetis beserta `products_count` |
| `GET` | `/api/products?search=&category=` | Daftar produk terbaru dengan pencarian `ILIKE` dan filter slug kategori |
| `GET` | `/api/products/{product}` | Detail produk |
| `POST` | `/api/orders` | Checkout keranjang dan pengurangan stok atomik |
| `POST` | `/api/admin/categories` | Tambah kategori baru (slug otomatis dari nama jika kosong) |
| `PUT` | `/api/admin/categories/{category}` | Ubah kategori |
| `DELETE` | `/api/admin/categories/{category}` | Hapus kategori (ditolak `422` jika masih memiliki produk) |
| `POST` | `/api/admin/products` | Tambah produk baru |
| `PUT` | `/api/admin/products/{product}` | Perbarui produk |
| `DELETE` | `/api/admin/products/{product}` | Hapus produk (tetap mempertahankan snapshot order lama) |
| `POST` | `/api/admin/uploads/image` | Unggah gambar produk (`multipart/form-data`, maks 2 MB) |
| `GET` | `/api/admin/orders` | Daftar order terbaru beserta item |
| `GET` | `/api/admin/orders/{order}` | Detail order beserta item |

Contoh `POST /api/orders`:

```json
{
  "customer_name": "Budi Santoso",
  "customer_email": "budi@example.com",
  "items": [
    { "product_id": 1, "quantity": 2 }
  ]
}
```

## Alur Checkout & Penanganan Stok

Checkout dijalankan di dalam satu `DB::transaction` pada `OrderService`:

1. Mengurutkan ID produk secara menaik lalu mengunci baris produk dengan `SELECT ... FOR UPDATE` (`lockForUpdate`) untuk mencegah race condition dan deadlock.
2. Memvalidasi ketersediaan stok seluruh item. Jika ada item tidak mencukupi atau habis, transaksi melempar `ValidationException` (HTTP `422`) dengan pesan per item (`items.<index>.quantity`) dan seluruh perubahan dibatalkan (rollback).
3. Menghitung `subtotal` dan `total` murni dari `price` produk di database (nilai harga dari client diabaikan).
4. Mengurangi stok produk, membuat record `orders` dengan `order_number` unik `ORD-YYYYMMDD-XXXXXX`, serta menyimpan snapshot `product_name`, `unit_price`, `quantity`, dan `subtotal` pada `order_items`.

## Keputusan Desain

- **Controller tipis & DTO readonly**: Form Request menghasilkan DTO terketik (`ProductPayload`, `CheckoutPayload`) sehingga Service dan Larastan Level 8 bekerja dengan tipe yang ketat tanpa `mixed`.
- **Snapshot pada `order_items`**: Relasi `product_id` menggunakan `nullOnDelete`, sedangkan `product_name` dan `unit_price` disalin saat checkout sehingga penghapusan atau perubahan harga produk di admin tidak merusak riwayat order.
- **Wildcard escaping**: Pencarian `ILIKE` meng-escape karakter `\`, `%`, dan `_` agar input pengguna diperlakukan sebagai teks literal.

## Known Limitations

- Endpoint `/api/admin/*` belum memiliki lapisan autentikasi/otorisasi (sesuai ruang lingkup study case).
- Daftar produk dan daftar order belum menggunakan pagination karena skala katalog awal masih kecil.
- Checkout langsung menetapkan status order menjadi `completed` tanpa integrasi payment gateway.
- Pada deployment serverless/container Vercel, file yang diunggah lewat `POST /api/admin/uploads/image` ke disk `public` bersifat sementara (ephemeral); gunakan `image_url` eksternal atau object storage terpisah untuk produksi.

## Deployment (Vercel + Neon PostgreSQL)

Konfigurasi container Vercel disediakan melalui `Dockerfile.vercel` (FrankenPHP + Caddy), `Caddyfile`, `vercel.json`, dan `.dockerignore` dengan `trustProxies(at: '*')` pada [bootstrap/app.php](bootstrap/app.php).

1. Siapkan `.env.remote` berisi `DB_URL` direct Neon PostgreSQL (`DB_SSLMODE=require`), lalu jalankan migrasi & seeder dari lokal:
   ```bash
   php artisan migrate:fresh --seed --force --env=remote
   ```
2. Import repo ke Vercel dan set Environment Variables (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, `FRONTEND_URL`, `DB_CONNECTION=pgsql`, `DB_URL` pooled Neon, `DB_SSLMODE=require`, `LOG_CHANNEL=stderr`, `SESSION_DRIVER=array`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`).
3. Setelah frontend terdeploy di Vercel, perbarui `FRONTEND_URL` pada environment variable backend lalu redeploy agar header CORS sesuai origin produksi.
