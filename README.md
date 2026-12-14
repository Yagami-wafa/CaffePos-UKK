<<<<<<< HEAD
# CafePOS

CafePOS adalah prototipe aplikasi pemesanan kafe berbasis Laravel 13 dengan tampilan yang dirancang untuk ponsel. Antarmuka dan alur pemesanan menggunakan bahasa Indonesia.

## Menjalankan aplikasi

Persyaratan: PHP 8.3+, Composer, Node.js, dan npm.

```powershell
composer install
npm install
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka alamat yang ditampilkan oleh Artisan, biasanya `http://127.0.0.1:8000`. Untuk mengembangkan asset di terminal lain, jalankan `npm run dev`. Untuk menghasilkan asset produksi, jalankan `npm run build`.

## Mengakses lewat ngrok

Jalankan Laravel di satu terminal:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Di terminal lain, buka tunnel:

```powershell
ngrok http 8000
```

Buka URL HTTPS `Forwarding` yang ditampilkan ngrok. Konfigurasi Laravel mempercayai header proxy hanya pada `APP_ENV=local`, agar URL dan asset tetap memakai HTTPS di balik tunnel. URL ngrok gratis dapat berubah setiap kali tunnel dimulai. Karena tunnel dapat diakses publik, jangan gunakan data pelanggan sungguhan dan matikan tunnel setelah selesai.

## Fitur

- Beranda kafe dan katalog menu dengan pencarian serta filter kategori.
- Keranjang dengan kontrol jumlah, catatan pesanan, subtotal, pajak, dan total.
- Checkout menyimpan pesanan di database dan mengurangi stok secara otomatis.
- Login bersama untuk pelanggan, admin, dan kasir; pelanggan dapat mendaftar melalui halaman daftar.
- Login mengarahkan setiap role ke halaman CafePOS, dashboard stok admin, atau dashboard pesanan kasir.
- Admin dapat menambahkan menu baru beserta kategori, harga, deskripsi, stok awal, dan foto.
- Admin dapat melakukan mutasi dan opname stok serta melihat riwayat audit stok, termasuk penjualan.
- Kasir dapat melihat stok yang tersisa, membuat pesanan pelanggan kafe, serta memverifikasi pembayaran dan mengonfirmasi pesanan online.
- Kasir memverifikasi pembayaran secara manual; pesanan pelanggan baru diproses setelah ditandai lunas.
- Pelanggan yang belum lunas ditahan di layar tunggu verifikasi pembayaran, lalu otomatis masuk kembali setelah kasir menandai lunas.
- Role pelanggan (`customer`) memiliki halaman riwayat pesanan sendiri di `/akun`.
- Status pesanan tiga tahap yang tampil seragam di semua halaman: **Belum bayar → Diproses → Selesai**.
- Kasir melihat pesanan sebagai kartu bergambar, bukan daftar teks, dan dapat menandai pesanan selesai.
- Admin (pemilik) dapat CRUD akun kasir dan pelanggan, termasuk menonaktifkan akun.
- Admin dapat mengubah dan menghapus menu; menu yang pernah terjual tidak dihapus agar riwayat pesanan tetap utuh.
- Admin punya halaman riwayat pesanan dengan filter status, jenis pemesan (tamu/berakun), pencarian, dan ringkasan pendapatan.
- Riwayat pesanan tamu tersimpan di perangkat pelanggan (localStorage) dan bisa dibuka lagi dari menu Riwayat.
- Pelanggan QRIS melihat contoh kode QR di layar tunggu pembayaran.
- Kasir memulai dan menutup **shift** dengan modal awal dan modal akhir; sistem menghitung penjualan, kas seharusnya
  di laci, dan selisih kas.
- Kasir tidak dapat melayani pesanan sebelum memulai shift, sehingga setiap transaksi teratribusi ke satu shift.
- Admin dapat melihat seluruh rekap shift kasir, termasuk penjualan dan selisih kas, serta membuka shift atas nama
  kasir yang lupa memulai shift.
- Semua halaman responsif untuk ponsel, tablet, dan desktop.

## Alur shift kasir

1. Kasir membuka `/cashier/shift` dan mengisi **modal awal** untuk memulai shift.
2. Semua pesanan yang dibuat atau diverifikasi kasir selama shift dikaitkan ke shift tersebut (`orders.shift_id`).
3. Saat menutup shift, kasir mengisi **modal akhir** (uang fisik yang dihitung di laci). Sistem menampilkan selisihnya.
4. Perhitungan:
   - **Penjualan** = total pesanan lunas pada shift tersebut (tunai + QRIS + kartu).
   - **Kas seharusnya di laci** = modal awal + pesanan lunas bertipe *Tunai* (QRIS/kartu tidak menambah uang fisik).
   - **Selisih kas** = modal akhir − kas seharusnya. `0` = pas, minus = uang laci kurang.
   - **Uang laci bertambah** = modal akhir − modal awal (hanya tunai). Ini bukan profit; modal awal adalah uang
     kembalian milik kafe, bukan pendapatan maupun biaya.

Pembayaran hanya simulasi dan belum terhubung ke penyedia pembayaran; verifikasi pembayaran dilakukan manual oleh kasir. Foto menu dimuat dari Unsplash sehingga perlu koneksi internet.

## Struktur proyek

```
app/Http/Controllers/
├── Admin/StockController.php        # CRUD menu + mutasi stok + audit
├── Admin/UserController.php         # CRUD akun kasir & pelanggan
├── Admin/OrderController.php        # riwayat pesanan + filter + ringkasan
├── Admin/ShiftController.php        # rekap shift + buka shift atas nama kasir
├── Cashier/OrderController.php      # verifikasi bayar, konfirmasi, tandai selesai
├── Cashier/ShiftController.php      # mulai/tutup shift + selisih kas
├── Customer/OrderController.php     # riwayat pesanan pelanggan
└── Storefront/                      # beranda, checkout, auth
app/Models/Shift.php                 # modal awal/akhir, penjualan, kas seharusnya
app/Http/Middleware/EnsureShiftIsOpen.php  # gate: kasir wajib start shift
resources/
├── css/app.css                      # Tailwind v4 + token + komponen .btn/.badge/.card
├── js/storefront.js                 # keranjang, checkout, gate pembayaran, riwayat lokal
├── js/pos.js                        # grid kasir ketuk-untuk-tambah
├── js/auth.js                       # toggle kata sandi
└── views/
    ├── layouts/                     # storefront, panel, guest
    ├── storefront/partials/         # satu file per layar
    ├── admin/, cashier/, customer/
    └── components/                  # qris, stage-badge, password-field
public/img/qris-sample.svg           # contoh QRIS; ganti dengan QRIS kafe
```

Build front-end memakai Vite dan keluar ke `public/assets` (`css/` dan `js/`), bukan `public/build`.

## Mengganti kode QRIS

Contoh QR ada di `public/img/qris-sample.svg` dan dipakai komponen
`resources/views/components/qris.blade.php`. Ganti isi file tersebut dengan QRIS statis milik kafe
(nama file tetap sama), atau arahkan prop `qr` pada komponen ke file lain.

## Akun staf demo

Setelah menjalankan migrasi dan seeder, buka `/login`. Akun pelanggan dapat dibuat melalui `/register`.

| Role | Email | Kata sandi |
|---|---|---|
| Admin / pemilik | `admin@cafepos.test` | `password` |
| Kasir | `kasir@cafepos.test` | `password` |

Pelanggan tidak memerlukan akun untuk memesan, tetapi akun `customer` bisa dibuat mandiri di `/register`.

Akun tersebut hanya untuk demo lokal. Ganti kata sandi dan jangan gunakan kredensial demo saat aplikasi dipasang di server publik.

Seeder juga memuat delapan menu dengan stok awal 20 item. Jalankan `php artisan migrate --seed` untuk menyiapkan database.

## Pemeriksaan

```powershell
php artisan test
npm run build
```
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
=======
# CaffePos-UKK
UKK
>>>>>>> aad4282e675ed8230757dd9b21934db2b1b5400a
