# Aplikasi-Teleram-Lapas (REMISI CALCULATOR)

Sistem Administrasi Perhitungan Masa Pidana, Remisi, Ekspirasi, Pembebasan Bersyarat (PB), Cuti Bersyarat (CB), dan Cuti Menjelang Bebas (CMB) berbasis **TELERAM** dan **Kalkulator Ekspirasi SDP**.

## Teknologi
- **Backend**: Laravel 12, PHP 8.2+, DomPDF, PhpSpreadsheet
- **Frontend**: React, TypeScript, Tailwind CSS, Lucide Icons
- **Database**: MySQL / TiDB Cloud / SQLite

## Deploy ke Vercel + TiDB Cloud

1. **Siapkan Cluster TiDB Cloud** (<https://tidbcloud.com/>):
   - Buat Serverless Cluster dan dapatkan `Host`, `Port` (`4000`), `Username`, `Password`, dan nama database.
2. **Jalankan Migrasi & Seeder ke TiDB Cloud** (dari terminal lokal):
   ```bash
   DB_CONNECTION=mysql DB_HOST=<host-tidb> DB_PORT=4000 DB_DATABASE=<nama-db> DB_USERNAME=<user> DB_PASSWORD=<pass> MYSQL_ATTR_SSL_CA=/path/to/isrgrootx1.pem php artisan migrate --force --seed
   ```
3. **Environment Variables di Vercel**:
   - `APP_KEY`: isi dengan key dari `php artisan key:generate --show`
   - `APP_URL`: `https://<domain-vercel-anda>.vercel.app`
   - `DB_CONNECTION`: `mysql`
   - `DB_HOST`: `<gateway-tidb-cloud>`
   - `DB_PORT`: `4000`
   - `DB_DATABASE`: `<nama-db>`
   - `DB_USERNAME`: `<username-tidb>`
   - `DB_PASSWORD`: `<password-tidb>`
   - `MYSQL_ATTR_SSL_CA`: `/etc/ssl/certs/ca-certificates.crt`
   - `ADMIN_INITIAL_PASSWORD`: `<password-awal-admin>`
4. **Deploy**: Hubungkan repository GitHub ke Vercel dan klik **Deploy**.
