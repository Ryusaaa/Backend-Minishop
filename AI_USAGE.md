# AI Usage Documentation — MiniShop Backend

## Tools AI yang Dipakai

- **Google Antigravity** (AI coding assistant)
- **Model**: Gemini 4 Hydrogen (High)

## Contoh Prompt Nyata untuk Bagian Krusial

### 1. Perancangan Skema & Constraint PostgreSQL (kutipan bagian 5.3 Skema)

> - `categories`: id, name, slug (unique)
> - `products`: id, category_id (FK, index), name (index), description, price (unsigned integer, rupiah), image_url, stock (unsigned integer), timestamps
> - `orders`: id, order_number (unique), customer_name, customer_email, total (unsigned integer), status (backed enum), timestamps
> - `order_items`: id, order_id (FK cascade), product_id (FK nullOnDelete), product_name, unit_price, quantity, subtotal (snapshot nilai saat checkout)
> - Tambahkan CHECK constraint di migration: `products.price >= 0`, `products.stock >= 0`, `order_items.quantity > 0`.

### 2. Logika Transaksional Checkout & Pengurangan Stok (kutipan bagian 5.4 Checkout)

> Di `OrderService`, dalam satu DB transaction:
>
> 1. Kunci baris produk dengan `lockForUpdate` (`SELECT ... FOR UPDATE`) dengan urutan id yang konsisten agar tidak terjadi deadlock.
> 2. Validasi stok setiap item.
> 3. Kurangi stok.
> 4. Buat order dan order_items dengan snapshot nama dan harga.
> 5. Hitung subtotal dan total dari harga di database (jangan percaya harga dari client).
> 6. Kembalikan order beserta items.
>
> Aturan tambahan: `product_id` tidak boleh duplikat, `quantity` integer >= 1. Stok tidak cukup menghasilkan 422 dengan pesan per item dan tidak ada data yang berubah. `order_number` berformat `ORD-YYYYMMDD-XXXXXX` dan unik.

## Ringkasan Kontribusi AI vs Tinjauan Manual

### Bagian yang Dibantu AI
- Scaffolding struktur Laravel 13, konfigurasi PostgreSQL, Pint, Larastan Level 8, `docker-compose.yml`, dan GitHub Actions CI.
- Pembuatan migration, model Eloquent, DTO readonly, Form Request, Service (`ProductService`, `CategoryService`, `OrderService`), API Resource, dan seeder katalog.
- Penyusunan unit test dan feature test PostgreSQL untuk kasus batas checkout, rollback transaksi, wildcard escaping, dan constraint database.

### Bagian yang Ditinjau Manual
- Verifikasi konfigurasi PostgreSQL 18 lokal (`minishop`, `minishop_test`), aktivasi ekstensi PHP (`pdo_pgsql`, `pgsql`, `pcov`), dan memastikan tidak ada secret/kredensial lokal yang ikut ter-commit.
- Verifikasi setiap URL gambar produk pada `CatalogSeeder` mengembalikan HTTP `200` bertipe `image/webp`.
- Peninjauan seluruh pemeriksaan kualitas (Pint, Larastan Level 8, dan PHPUnit coverage `>= 90%`) serta pemindaian ulang kode agar bebas komentar.
