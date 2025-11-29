# CORS Configuration Setup Guide

## ✅ CORS telah dikonfigurasi dengan benar!

### Perubahan yang telah dilakukan:

1. **File `config/cors.php`** - Updated untuk development:
   - `allowed_origins` diset ke `['*']` untuk mengizinkan semua origin selama development
   - `supports_credentials` diset ke `true` untuk mendukung cookies/credentials
   - Path tetap `['api/*', 'sanctum/csrf-cookie']`

2. **File `bootstrap/app.php`** - Middleware registration:
   - Menambahkan `$middleware->statefulApi()` untuk memastikan CORS middleware aktif

3. **Cache telah dibersihkan:**
   - Config cache cleared
   - Route cache cleared

### Cara menjalankan backend:

```bash
# Di terminal 1 - Jalankan Backend Laravel
cd D:\Haris\FileTitip\poslynk\pos-be
php artisan serve --port=8000
```

### Cara menjalankan frontend:

```bash
# Di terminal 2 - Jalankan Frontend Next.js
cd D:\Haris\FileTitip\poslynk\pos-lynk
npm run dev
```

### API Endpoints:

Backend berjalan di: `http://localhost:8000`
API Base URL: `http://localhost:8000/api/v1`

Contoh endpoints:
- GET `http://localhost:8000/api/v1/categories`
- POST `http://localhost:8000/api/v1/categories`
- PUT `http://localhost:8000/api/v1/categories/{id}`
- DELETE `http://localhost:8000/api/v1/categories/{id}`

### Troubleshooting:

1. **Jika masih ada error CORS:**
   ```bash
   # Clear all caches
   php artisan config:clear
   php artisan route:clear
   php artisan cache:clear
   php artisan view:clear
   ```

2. **Untuk production:**
   - Edit `config/cors.php`
   - Uncomment baris untuk production dan comment baris development:
   ```php
   // 'allowed_origins' => ['*'], // Comment ini untuk production
   'allowed_origins' => array_filter(array_map('trim', explode(',', env('FRONTEND_APP_URLS', 'http://localhost:3000,http://127.0.0.1:3000')))),
   ```
   - Update `.env` file dengan domain production:
   ```
   FRONTEND_APP_URLS=https://yourdomain.com,https://www.yourdomain.com
   ```

3. **Pastikan frontend menggunakan URL yang benar:**
   - API URL harus: `http://localhost:8000/api/v1`
   - Bukan: `http://localhost:8000/api` (tanpa v1)

### Testing CORS:

Untuk test apakah CORS sudah benar, jalankan di browser console:

```javascript
fetch('http://localhost:8000/api/v1/categories', {
  method: 'GET',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
  credentials: 'include'
})
.then(res => res.json())
.then(data => console.log('Success:', data))
.catch(err => console.error('Error:', err));
```

Jika berhasil, akan muncul data categories tanpa error CORS.
