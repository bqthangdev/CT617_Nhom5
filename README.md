# H? Th?ng WebGIS Qu?n Lý Ngân Hàng – Phòng Giao D?ch – Tr? ATM TP. C?n Tho (CT617)

D? án Bài t?p nhóm h?c ph?n **H? th?ng thông tin d?a lý GIS (`CT617` – K32)**, Khoa H? th?ng Thông tin, Tru?ng CNTT&TT – Ð?i h?c C?n Tho.

H? th?ng v?n hành theo mô hình **C?ng thông tin WebGIS liên ngân hàng (C?n Tho BankMap)** cho phép qu?n lý t?p trung m?ng lu?i Ngân hàng, Phòng giao d?ch (PGD), Tr? ATM, th? ch?p nh?n & bi?u phí ngo?i m?ng trên d?a bàn **103 Xã/Phu?ng TP. C?n Tho** (d?a gi?i hành chính 2 c?p `v5.2.0`), ph?c v? 3 nhóm tác nhân v?i **29 Use Cases** (`UC01`–`UC14` và 15 Use Case chuyên bi?t hóa):

- **Ngu?i dùng / Khách hàng (`USER` – không c?n dang nh?p)**: Xem b?n d? PGD/ATM phân bi?t theo b? icon riêng c?a t?ng ngân hàng (`UC10`), l?c theo 3 tiêu chí (`UC11`), d?nh v? GPS / ch?m b?n d? / kéo th? ch?m xanh (`UC13`), tìm ki?m theo ph?m vi bán kính 3 ch? d? (`UC12`), và xem ch? du?ng ti?ng Vi?t theo 3 phuong ti?n **Xe máy / Ô tô / Ði b?** (`UC14`).
- **Ð?i di?n Ngân hàng (`BANK`)**: Ðang ký h? so Ngân hàng & b? Icon riêng kèm t? d?ng di?n d?a ch? t? t?a d? (`UC04`, `UC09`); sau khi du?c duy?t s? dang nh?p (`UC01`) d? c?p nh?t h? so & bi?u tu?ng (`UC05`), qu?n lý PGD (`UC06`), qu?n lý Tr? ATM h? tr? nhi?u máy cùng t?a d? (`UC07`), qu?n lý Th? ch?p nh?n & Bi?u phí ngo?i m?ng (`UC08`), xem th?ng kê bi?u d? c?t + b?n d? m?t d? Choropleth c?a don v? mình (`UC03`), và chuy?n d?i tr?c ti?p sang B?n d? công khai ngay trong phiên dang nh?p.
- **Qu?n tr? viên h? th?ng (`ADMIN`)**: Ðang nh?p (`UC01`), ki?m duy?t phê duy?t/t? ch?i h? so dang ký Ngân hàng (`UC02`), xem th?ng kê bi?u d? c?t + b?n d? m?t d? Choropleth toàn TP. C?n Tho (`UC03`), và chuy?n d?i tr?c ti?p sang B?n d? công khai.

---

## 1. Ki?n Trúc & Công Ngh? S? D?ng

| Thành ph?n | Công ngh? / Chi ti?t |
| :--- | :--- |
| **Backend & Ð?nh tuy?n** | **PHP 8.3+** (khuy?n ngh? 8.5) + **Laravel 13** theo mô hình **Laravel MPA** (`routes/web.php`, `TrangWebGISController`, xác th?c `Laravel Session` qua `XacThucPhienWebMiddleware`) k?t h?p **REST API n?i trang** (`routes/api.php`, xác th?c `JWT HS256` qua `XacThucJwtMiddleware`). |
| **CSDL Không gian** | **PostgreSQL 16 + PostGIS 3.4** (Docker Compose c?ng `5433`), 8 b?ng chu?n 3NF, h? quy chi?u `SRID = 4326`, ch? m?c không gian `GIST`. |
| **D? li?u hành chính GIS** | Gói d? li?u 2 c?p `v5.2.0` (`thanglequoc/vietnamese-provinces-database`) g?m **103 Xã/Phu?ng TP. C?n Tho** (31 Phu?ng, 72 Xã), dã dóng gói s?n trong `webgis/database/seeders/data/`. |
| **B?n d? & Tr?c quan hóa** | **Leaflet 1.9.4** (n?n Google Maps B?n d? / V? tinh), **Chart.js 4.4** (Bi?u d? c?t), **Choropleth Map & Legend**, Tailwind CSS & Lucide Icons. |
| **D?ch v? GIS & Ch? du?ng** | *Point-in-Polygon* (`ST_Contains`) xác d?nh Xã/Phu?ng + **Nominatim / MapBox** Reverse Geocoding l?y tên du?ng (`UC09`); d?nh tuy?n uu tiên **Valhalla** (`Xe máy` / `Ô tô` / `Ði b?`, gi?i mã Polyline6 & ch? d?n ti?ng Vi?t) d? phòng **OSRM / MapBox** (`UC14`). |

---

## 2. C?u Trúc Thu M?c D? Án

```text
.
+-- diagrams/                              # H? so thi?t k? StarUML & ?nh so d? chu?n
¦   +-- DeTai1_GIS_CanTho_StarUML.mdj      # Workspace StarUML h?p nh?t (Use Case, ERD, Class)
¦   +-- UseCase_DeTai1_GIS_CanTho.png      # So d? Ho?t v? (29 UC + 2 k? th?a Actor)
¦   +-- ERD_DeTai1_GIS_CanTho.png          # So d? ERD m?c quan ni?m
¦   +-- Class_DeTai1_GIS_CanTho.png        # So d? L?p chi ti?t (3 gói / 19 l?p)
+-- docs/
¦   +-- requirements/                      # Ð? bài g?c h?c ph?n CT617
¦   +-- srs/                               # B? 3 báo cáo d?c t? Ph?n 1 (UC), Ph?n 2 (ERD), Ph?n 3 (Class)
+-- webgis/                                # Mã ngu?n ?ng d?ng Laravel 13 WebGIS
¦   +-- app/
¦   ¦   +-- Http/Controllers/Web/          # TrangWebGISController (14 route MPA)
¦   ¦   +-- Http/Controllers/Api/          # 3 REST API Controllers (28 endpoints)
¦   ¦   +-- Http/Middleware/               # XacThucPhienWebMiddleware (Session) & XacThucJwtMiddleware (JWT)
¦   ¦   +-- Services/                      # 6 l?p D?ch v? Nghi?p v?, GIS & Ch? du?ng
¦   ¦   +-- Models/                        # 9 l?p Th?c th? Mi?n lõi (k? th?a DiaDiemNganHang)
¦   +-- database/                          # Migrations 8 b?ng 3NF & Seeders (103 Xã/Phu?ng + d? li?u m?u)
¦   +-- docker/                            # Script init-postgis.sql
¦   +-- public/                            # CSS (webgis.css), JS (DieuKhienBanDoWebGIS.js), icons SVG
¦   +-- resources/views/                   # 3 Blade Layouts & 10 trang MPA d?c l?p
¦   +-- routes/                            # web.php (MPA) & api.php (REST API)
¦   +-- docker-compose.yml                 # Container PostgreSQL 16 + PostGIS 3.4 (c?ng 5433)
¦   +-- php.ini                            # M?u c?u hình PHP b?t pdo_pgsql & CA cert trên Windows
¦   +-- start_webgis.bat                   # Script kh?i ch?y nhanh trên Windows
+-- README.md
```

---

## 3. Yêu C?u Môi Tru?ng Tru?c Khi Cài Ð?t

Ð? cài d?t và ch?y d? án sau khi clone, máy tính c?n có:

1. **Git** d? clone mã ngu?n.
2. **PHP `>= 8.3`** (khuy?n ngh? PHP 8.3 – 8.5, cài qua XAMPP, Laragon, Homebrew ho?c gói h? th?ng) có b?t các extension:
   - B?t bu?c: `pdo_pgsql`, `pgsql`, `curl`, `openssl`, `mbstring`, `fileinfo`, `gd`, `intl`, `zip`.
3. **Composer `>= 2.x`** d? cài d?t các gói PHP trong `webgis/vendor/`.
4. **Docker Desktop** (khuy?n ngh? — d? ch?y s?n PostgreSQL 16 + PostGIS 3.4 ch? b?ng 1 l?nh).
   - *Ho?c cài tr?c ti?p PostgreSQL 16 kèm extension PostGIS 3.4 trên máy và ch?nh thông tin k?t n?i trong `.env`.*
5. **K?t n?i Internet** d? t?i b?n d? n?n Google Maps, g?i Nominatim (Reverse Geocoding) và Valhalla/OSRM (ch? du?ng).

> **Luu ý:** Không b?t bu?c cài Node.js hay ch?y `npm run build` vì giao di?n s? d?ng Tailwind CSS, Leaflet, Chart.js và Lucide qua CDN cùng tài nguyên tinh trong `webgis/public/`.

---

## 4. Hu?ng D?n Cài Ð?t & Kh?i Ch?y T? Ð?u

### Bu?c 1: Clone d? án và m? thu m?c `webgis`

```bash
git clone <URL_REPOSITORY_CUA_BAN>
cd <TEN_THU_MUC_DU_AN>/webgis
```

### Bu?c 2: Cài d?t thu vi?n ph? thu?c PHP (Composer)

```bash
composer install
```

### Bu?c 3: C?u hình file môi tru?ng `.env` và sinh khóa ?ng d?ng

Sao chép file m?u `.env.example` thành `.env`:

- **Windows (PowerShell / CMD)**:
  ```powershell
  Copy-Item .env.example .env
  ```
- **macOS / Linux**:
  ```bash
  cp .env.example .env
  ```

Sinh `APP_KEY` cho Laravel:

```bash
php artisan key:generate
```

Ki?m tra các thông s? m?c d?nh trong `webgis/.env` (dã kh?p s?n v?i `docker-compose.yml`):

```ini
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=webgis_cantho
DB_USERNAME=postgres
DB_PASSWORD=postgres_password

SESSION_DRIVER=file
JWT_SECRET_KEY="ct617_webgis_cantho_interbank_jwt_secret_2026_secure_key"
JWT_TTL_HOURS=24

GIS_GEOCODING_PROVIDER=nominatim
GIS_NOMINATIM_ENDPOINT=https://nominatim.openstreetmap.org
GIS_ROUTING_PROVIDER=valhalla
GIS_VALHALLA_ENDPOINT=https://valhalla1.openstreetmap.de/route
GIS_OSRM_ENDPOINT=https://router.project-osrm.org
MAPBOX_ACCESS_TOKEN=
```

> *(Tùy ch?n)* N?u mu?n dùng MapBox cho Reverse Geocoding ho?c ch? du?ng, ch? c?n di?n `MAPBOX_ACCESS_TOKEN` và d?i `GIS_GEOCODING_PROVIDER=mapbox` / `GIS_ROUTING_PROVIDER=mapbox`.

### Bu?c 4: C?u hình PHP Extensions & Ch?ng ch? SSL (quan tr?ng trên Windows / XAMPP)

Ki?m tra xem PHP trên máy dã b?t `pdo_pgsql` và `pgsql` chua:

```bash
php -m
```

- N?u **dã có** `pdo_pgsql`, `pgsql`, `curl`, `openssl` và c?u hình SSL ho?t d?ng bình thu?ng thì có th? b? qua bu?c này.
- N?u dùng **XAMPP trên Windows** (thu?ng m?c d?nh t?t `pdo_pgsql` và thi?u CA bundle cho cURL HTTPS):
  1. M? file `webgis/php.ini` có s?n trong d? án.
  2. C?p nh?t l?i 3 du?ng d?n cho dúng v?i máy c?a b?n:
     ```ini
     extension_dir = "C:\xampp\php\ext"
     curl.cainfo = "<DUONG_DAN_TUYET_DOI_TOI>\webgis\storage\certs\cacert.pem"
     openssl.cafile = "<DUONG_DAN_TUYET_DOI_TOI>\webgis\storage\certs\cacert.pem"
     ```
  3. Khi ch?y các l?nh `php` bên du?i, truy?n kèm c? `-c php.ini` (ví d?: `C:\xampp\php\php.exe -c php.ini artisan ...`).

### Bu?c 5: Kh?i d?ng Co s? d? li?u PostgreSQL 16 + PostGIS 3.4

M? **Docker Desktop**, sau dó ch?y l?nh sau trong thu m?c `webgis/`:

```bash
docker compose up -d --wait
```

L?nh này s? t? d?ng kéo ?nh `postgis/postgis:16-3.4`, t?o database `webgis_cantho` t?i c?ng **`5433`**, và kích ho?t s?n extension `postgis`.

### Bu?c 6: Kh?i t?o 8 b?ng 3NF và n?p d? li?u GIS m?u

Ch?y l?nh migration & seed (n?p 103 da giác Xã/Phu?ng TP. C?n Tho `v5.2.0`, tài kho?n `ADMIN`, 28 h? so Ngân hàng [6 ho?t d?ng, 12 ch? duy?t, 10 b? t? ch?i], toàn b? PGD, Tr? ATM, th? liên minh & bi?u phí ngo?i m?ng):

```bash
php artisan migrate:fresh --seed
```

*(N?u dùng `php.ini` riêng trên Windows/XAMPP)*:
```powershell
C:\xampp\php\php.exe -c php.ini artisan migrate:fresh --seed
```

### Bu?c 7: Kh?i ch?y máy ch? WebGIS

Ch?n m?t trong hai cách sau trong thu m?c `webgis/`:

- **Cách A — Ch?y b?ng Laravel Artisan (macOS / Linux / Windows dã c?u hình PHP h? th?ng)**:
  ```bash
  php artisan serve --host=127.0.0.1 --port=8000
  ```
- **Cách B — Ch?y b?ng PHP tích h?p kèm `php.ini` c?c b? (Windows / XAMPP)**:
  ```powershell
  C:\xampp\php\php.exe -c php.ini -S 127.0.0.1:8000 -t public
  ```
- **Cách C — Ch?y nhanh cho các l?n sau trên Windows**:
  Ch?nh du?ng d?n `C:\xampp\php\php.exe` trong `webgis/start_webgis.bat` (n?u cài PHP ? thu m?c khác) r?i nh?p dúp ch?y `webgis/start_webgis.bat`.

Sau khi kh?i ch?y thành công theo Cách A/B/C, m? trình duy?t truy c?p:
**`http://127.0.0.1:8000`**

---

### Cách D — C?u hình VirtualHost (vhost) ch?y local v?i Apache (tên mi?n ?o `http://cantho-bankmap.local`)

> Ch?y b?ng Apache thay vì ch?y l?nh `php artisan serve`.

1. **Khai báo VirtualHost:
   ```apache
   <VirtualHost *:80>
       ServerName cantho-bankmap.local
       DocumentRoot "D:/duong-dan-du-an/webgis/public"

       <Directory "D:/duong-dan-du-an/webgis/public">
           Options Indexes FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>

       ErrorLog "logs/cantho-bankmap-error.log"
       CustomLog "logs/cantho-bankmap-access.log" common
   </VirtualHost>
   ```
   > **Luu ý:** `AllowOverride All` là **b?t bu?c** d? Apache d?c file `webgis/public/.htaccess` (x? lý toàn b? route MPA Laravel và chuy?n ti?p header `Authorization: Bearer` cho API).

2. **Ánh x? tên mi?n ?o trong file `hosts` c?a Windows**:
   M? **Notepad b?ng quy?n Administrator** (`Run as administrator`), m? file `C:\Windows\System32\drivers\etc\hosts` và thêm dòng sau vào cu?i file:
   ```text
   127.0.0.1    cantho-bankmap.local
   ```

3. **C?p nh?t `APP_URL` trong `webgis/.env`**:
   ```ini
   APP_URL=http://cantho-bankmap.local
   ```

4. **Kh?i d?ng l?i Apache** và d?m b?o Docker PostGIS dang ch?y (`docker compose up -d`), sau dó m? trình duy?t t?i:
   **`http://cantho-bankmap.local`**

## 5. Tài Kho?n M?u Ki?m Th? & Các Ðu?ng D?n Chính

### Tài kho?n m?u (t?o s?n sau khi ch?y `--seed`)

| Vai trò | Tên dang nh?p | M?t kh?u | Tr?ng thái & Ch?c nang ki?m th? |
| :--- | :--- | :--- | :--- |
| **Qu?n tr? viên (`ADMIN`)** | `admin` | `Admin@123` | Phê duy?t/t? ch?i h? so Ngân hàng (`UC02`), th?ng kê & b?n d? m?t d? toàn thành ph? (`UC03`), chuy?n sang b?n d? công khai. |
| **Ð?i di?n Ngân hàng (`BANK`)** | `vcb_cantho`<br>`bidv_cantho`<br>`agribank_cantho`<br>`vietinbank_cantho`<br>`sacombank_cantho`<br>`techcombank_cantho` | `Bank@123` | **Ðang ho?t d?ng** — C?p nh?t Ngân hàng & Icon (`UC05`), qu?n lý PGD (`UC06`), Tr? ATM (`UC07`), Th? & Bi?u phí (`UC08`), Th?ng kê don v? (`UC03`). |
| **Ngân hàng ch? duy?t (`BANK`)** | `acb_cantho`<br>`vpbank_cantho` | `Bank@123` | **Ch? duy?t** — Dùng ki?m th? thông báo t? ch?i dang nh?p ? `UC01` và lu?ng phê duy?t/t? ch?i ? `UC02`. |
| **Ngu?i dùng (`USER`)** | *(Không c?n dang nh?p)* | — | Truy c?p tr?c ti?p `/` d? xem, l?c, tìm quanh dây và xem ch? du?ng ti?ng Vi?t (`UC10`–`UC14`). |

### Các du?ng d?n MPA chính (`routes/web.php`)

- **Công khai & Xác th?c**: `/` (B?n d? WebGIS công khai), `/dang-nhap`, `/dang-ky`.
- **C?ng Ð?i di?n Ngân hàng (`BANK`)**: `/ngan-hang/phong-giao-dich`, `/ngan-hang/tru-atm`, `/ngan-hang/the-va-bieu-phi`, `/ngan-hang/thong-tin`, `/ngan-hang/thong-ke`.
- **C?ng Qu?n tr? viên (`ADMIN`)**: `/quan-tri/phe-duyet`, `/quan-tri/thong-ke`.

---

## 6. X? Lý Nhanh M?t S? L?i Thu?ng G?p

| L?i g?p ph?i | Nguyên nhân & Cách kh?c ph?c |
| :--- | :--- |
| `could not find driver` khi ch?y `migrate` | PHP chua b?t `pdo_pgsql` / `pgsql`. B?t 2 extension này trong `php.ini` c?a h? th?ng ho?c truy?n c? `-c php.ini` khi ch?y l?nh `php`. |
| `Connection refused` t?i `127.0.0.1:5433` | Container PostGIS chua ch?y. B?t Docker Desktop và ch?y `docker compose up -d --wait` trong `webgis/`. |
| L?i ch?ng ch? SSL (`cURL error 60`) khi ch?m t?a d? (`UC09`) ho?c ch? du?ng (`UC14`) trên Windows | Ðu?ng d?n `curl.cainfo` / `openssl.cafile` trong `webgis/php.ini` chua tr? dúng file `webgis/storage/certs/cacert.pem` trên máy b?n. C?p nh?t l?i du?ng d?n tuy?t d?i r?i kh?i d?ng l?i server PHP. |
| C?ng `8000` ho?c `5433` dã b? ?ng d?ng khác chi?m | Ð?i c?ng web sang `--port=8001` (và s?a `APP_URL`), ho?c d?i ánh x? c?ng trong `docker-compose.yml` (`"5434:5432"`) và `DB_PORT=5434` trong `.env`. |
| Mu?n khôi ph?c l?i d? li?u m?u s?ch nhu ban d?u | Ch?y l?i `php artisan migrate:fresh --seed` trong thu m?c `webgis/`. |
| Mu?n d?ng CSDL Docker khi không s? d?ng | Ch?y `docker compose down` trong thu m?c `webgis/` *(thêm `-v` n?u mu?n xóa s?ch volume d? li?u)*. |
