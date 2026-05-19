# NOXARA — Platform Member Digital

Website platform member modern dengan sistem saldo Rupiah, NX Coin, deposit QRIS, mining harian, withdraw, referral 3 level, dan admin panel lengkap.

## 🚀 Setup Cepat

### 1. Konfigurasi Database
Edit `config/config.php` atau set environment variables:
```
NOXARA_DB_HOST=localhost
NOXARA_DB_NAME=noxara
NOXARA_DB_USER=root
NOXARA_DB_PASS=password_kamu
```

### 2. Jalankan fix_db.php
Buka di browser: `http://domain-kamu/fix_db.php`  
**Setelah selesai, hapus file ini!**

### 3. Login Admin
URL: `/nx_vault_admin_99/`  
Username: `admin`  
Password: `Admin@123` ← **Ganti segera!**

### 4. Setup Cron (opsional tapi direkomendasikan)
```
* * * * * php /path/to/Jaka877/cron_system.php >> /tmp/noxara_cron.log 2>&1
```

### 5. Upload APK (opsional)
Letakkan file APK di `/uploads/apk/Noxara.apk`

## 📱 Fitur User
- Register/Login dengan captcha & CSRF
- Dashboard dengan saldo IDR + NX
- Deposit via QRIS Cashify
- Convert IDR ↔ NX
- Investasi/Toko produk (Basic, Pro, Hard)
- Mining 3 sesi/hari dengan countdown 3 jam
- Withdraw dengan validasi VIP & PIN
- Voucher (bonus NX, diskon deposit/produk)
- Referral 3 level + rabat otomatis
- Chat live dengan admin
- Daily bonus harian
- Download aplikasi

## 🔧 Admin Panel (`/nx_vault_admin_99/`)
- Dashboard statistik
- Kelola deposit (ACC manual/Cashify)
- Kelola withdraw (upload bukti transfer)
- Kelola member (saldo manual, blokir, reset PIN)
- Chat dengan member
- Setting website, kurs NX, VIP
- Popup welcome konfigurasi
- Kelola produk & voucher
- Kirim notifikasi
- Log aktivitas admin

## ⚠️ Peringatan Penting
Platform ini mengandung fitur investasi digital. Pastikan mematuhi regulasi yang berlaku di wilayah kamu (OJK, Kominfo, dll) sebelum digunakan untuk tujuan komersial.

## 🔒 Keamanan
- CSRF token di semua form
- Password & PIN di-hash bcrypt
- Rate limit login attempts
- Session aman (httponly, samesite)
- Upload validation
- .htaccess protection
- API key tidak tampil di frontend

## 📁 Struktur
```
/
├── index.php, login.php, register.php, logout.php
├── dashboard.php, deposit.php, deposit_pay.php
├── convert.php, investasi.php, kerja.php
├── withdraw.php, withdraw_confirm.php
├── profil.php, bank.php, ubah_password.php, ubah_pin.php
├── voucher.php, tim.php, chat.php, riwayat.php
├── informasi.php, daily_bonus.php, download.php
├── kontak_admin.php, faq.php, kebijakan.php
├── syarat_ketentuan.php, privasi.php, peringatan_risiko.php
├── fix_db.php (hapus setelah setup!)
├── cron_system.php
├── config/config.php
├── includes/functions.php, layout.php
├── assets/css/style.css, js/app.js
├── uploads/ (apk, chat, popup, proofs)
├── api/chat_poll.php
└── nx_vault_admin_99/ (admin panel)
    ├── index.php, dashboard.php, logout.php
    ├── settings.php, popup.php, vip.php
    ├── produk.php, voucher.php, informasi.php
    ├── deposits.php, withdrawals.php, members.php
    ├── chat.php, notifikasi.php, logs.php
    └── includes/admin_layout.php
```
