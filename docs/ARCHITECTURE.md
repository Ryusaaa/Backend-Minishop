# Arsitektur Backend MiniShop

## Lapisan Aplikasi

1. **Routes (`routes/api.php`)**: Memetakan endpoint REST `/api/*` tanpa autentikasi ke controller publik maupun controller admin.
2. **Form Request (`app/Http/Requests/`)**: Memvalidasi input HTTP (aturan tipe, batas minimum, email, keunikan `product_id` pada keranjang) dan mengonversinya menjadi DTO readonly (`app/Data/`).
3. **Controller (`app/Http/Controllers/`)**: Tetap tipis; hanya menerima Form Request / route model binding, memanggil Service, lalu membungkus hasil dengan API Resource.
4. **Service (`app/Services/`)**: Menyimpan seluruh logika bisnis dan orkestrasi transaksi database:
   - `CategoryService`: daftar kategori terurut alfabetis.
   - `ProductService`: pencarian `ILIKE` dengan escaping wildcard (`\`, `%`, `_`), filter slug kategori, eager loading `category`, serta CRUD produk.
   - `OrderService`: kalkulasi subtotal/total/stok, pembuatan `order_number`, eksekusi checkout transaksional, dan daftar order admin.
5. **Model & Enum (`app/Models/`, `app/Enums/`)**: Definisi relasi Eloquent, casting tipe ketat, dan backed enum `OrderStatus`.
6. **API Resource (`app/Http/Resources/`)**: Menyeragamkan payload JSON `snake_case` dengan pembungkus `data` dan tanggal ISO 8601.

## Alur Checkout (Teks)

1. `StoreOrderRequest` memvalidasi `customer_name`, `customer_email`, dan `items` (minimal 1 item, `product_id` unik dan ada di `products`, `quantity >= 1`). Harga apa pun dari client tidak ikut diambil ke `CheckoutPayload`.
2. `OrderService::checkout()` membuka `DB::transaction`.
3. Daftar `product_id` diurutkan menaik (`sort`) sebelum menjalankan `Product::query()->whereIn(...)->orderBy('id')->lockForUpdate()->get()`.
4. Setiap item diverifikasi terhadap stok baris produk yang sudah dikunci. Jika ada produk yang stoknya habis (`<= 0`) atau kurang dari `quantity`, seluruh error dikumpulkan per indeks (`items.<index>.quantity`) dan dilempar sebagai `ValidationException` sehingga transaksi otomatis di-rollback.
5. Jika semua item valid, sistem menghitung `subtotal = product.price * quantity` dan `total = sum(subtotal)` menggunakan harga di database, membuat `Order` dengan `order_number` unik (`ORD-YYYYMMDD-XXXXXX`), mengurangi stok produk, dan menyimpan snapshot `OrderItem`.
6. Order beserta relasi `items` dikembalikan ke controller dan diformat via `OrderResource` (HTTP `201`).

## Strategi Locking & CHECK Constraint

- **Pencegahan Race Condition**: `SELECT ... FOR UPDATE` (`lockForUpdate()`) menahan transaksi lain yang mencoba membaca/mengubah baris produk yang sama hingga checkout selesai, sehingga dua checkout paralel tidak dapat membuat stok menjadi negatif.
- **Pencegahan Deadlock**: Penguncian selalu dilakukan dalam urutan `id` menaik sehingga dua transaksi dengan pasangan produk yang sama tidak saling menunggu secara melingkar.
- **Lapisan Pertahanan Database (`CHECK` Constraints)**:
  - `products_price_check`: `price >= 0`
  - `products_stock_check`: `stock >= 0`
  - `orders_total_check`: `total >= 0`
  - `order_items_quantity_check`: `quantity > 0`
  Constraint ini menjaga integritas data di level PostgreSQL bahkan jika ada penulisan di luar Eloquent.

## Keputusan Desain

- **DTO Readonly (`ProductPayload`, `CheckoutPayload`, `CheckoutItemData`)**: Menghindari array asosiatif tidak terketik antara Controller dan Service serta menjaga kompatibilitas penuh dengan Larastan Level 8 tanpa `mixed`.
- **Snapshot Order Item + `nullOnDelete`**: Menyimpan `product_name` dan `unit_price` saat checkout agar penghapusan produk oleh admin tidak menghilangkan rincian order historis.
- **Error JSON Konsisten**: Konfigurasi `shouldRenderJsonWhen` di `bootstrap/app.php` memastikan seluruh error validasi (`422`) maupun resource tidak ditemukan (`404`) selalu dikembalikan sebagai JSON pada `/api/*`.
