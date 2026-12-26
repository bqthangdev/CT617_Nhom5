# Hệ Thống WebGIS Quản Lý Ngân Hàng – Phòng Giao Dịch – Trụ ATM TP. Cần Thơ (CT617)

Dự án Bài tập nhóm học phần **Hệ thống thông tin địa lý GIS (`CT617` – K32)**, Khoa Hệ thống Thông tin, Trường CNTT&TT – Đại học Cần Thơ.

Hệ thống vận hành theo mô hình **Cổng thông tin WebGIS liên ngân hàng (Cần Thơ BankMap)** cho phép quản lý tập trung mạng lưới Ngân hàng, Phòng giao dịch (PGD), Trụ ATM, thẻ chấp nhận & biểu phí ngoại mạng trên địa bàn **103 Xã/Phường TP. Cần Thơ** (địa giới hành chính 2 cấp `v5.2.0`), phục vụ 3 nhóm tác nhân với **29 Use Cases** (`UC01`–`UC14` và 15 Use Case chuyên biệt hóa):

- **Người dùng / Khách hàng (`USER` – không cần đăng nhập)**: Xem bản đồ PGD/ATM phân biệt theo bộ icon riêng của từng ngân hàng (`UC10`), lọc theo 3 tiêu chí (`UC11`), định vị GPS / chấm bản đồ / kéo thả chấm xanh (`UC13`), tìm kiếm theo phạm vi bán kính 3 chế độ (`UC12`), và xem chỉ đường tiếng Việt theo 3 phương tiện **Xe máy / Ô tô / Đi bộ** (`UC14`).
- **Đại diện Ngân hàng (`BANK`)**: Đăng ký hồ sơ Ngân hàng & bộ Icon riêng kèm tự động điền địa chỉ từ tọa độ (`UC04`, `UC09`); sau khi được duyệt sẽ đăng nhập (`UC01`) để cập nhật hồ sơ & biểu tượng (`UC05`), quản lý PGD (`UC06`), quản lý Trụ ATM hỗ trợ nhiều máy cùng tọa độ (`UC07`), quản lý Thẻ chấp nhận & Biểu phí ngoại mạng (`UC08`), xem thống kê biểu đồ cột + bản đồ mật độ Choropleth của đơn vị mình (`UC03`), và chuyển đổi trực tiếp sang Bản đồ công khai ngay trong phiên đăng nhập.
- **Quản trị viên hệ thống (`ADMIN`)**: Đăng nhập (`UC01`), kiểm duyệt phê duyệt/từ chối hồ sơ đăng ký Ngân hàng (`UC02`), xem thống kê biểu đồ cột + bản đồ mật độ Choropleth toàn TP. Cần Thơ (`UC03`), và chuyển đổi trực tiếp sang Bản đồ công khai.

---

## 1. Kiến Trúc & Công Nghệ Sử Dụng

| Thành phần | Công nghệ / Chi tiết |
| :--- | :--- |
| **Backend & Định tuyến** | **PHP 8.3+** (khuyến nghị 8.5) + **Laravel 13** theo mô hình **Laravel MPA** (`routes/web.php`, `TrangWebGISController`, xác thực `Laravel Session` qua `XacThucPhienWebMiddleware`) kết hợp **REST API nội trang** (`routes/api.php`, xác thực `JWT HS256` qua `XacThucJwtMiddleware`). |
| **CSDL Không gian** | **PostgreSQL 16 + PostGIS 3.4** (Docker Compose cổng `5433`), 8 bảng chuẩn 3NF, hệ quy chiếu `SRID = 4326`, chỉ mục không gian `GIST`. |
| **Dữ liệu hành chính GIS** | Gói dữ liệu 2 cấp `v5.2.0` (`thanglequoc/vietnamese-provinces-database`) gồm **103 Xã/Phường TP. Cần Thơ** (31 Phường, 72 Xã), đã đóng gói sẵn trong `webgis/database/seeders/data/`. |
| **Bản đồ & Trực quan hóa** | **Leaflet 1.9.4** (nền Google Maps Bản đồ / Vệ tinh), **Chart.js 4.4** (Biểu đồ cột), **Choropleth Map & Legend**, Tailwind CSS & Lucide Icons. |
| **Dịch vụ GIS & Chỉ đường** | *Point-in-Polygon* (`ST_Contains`) + **Nominatim / MapBox** đồng bộ địa chỉ 2 chiều (`UC09`: Pointer → Form và Forward Geocoding + `ST_PointOnSurface` Form → Pointer); định tuyến ưu tiên **Valhalla** (`Xe máy` / `Ô tô` / `Đi bộ`, đề xuất tối đa 3 tuyến gợi ý, giải mã Polyline6 & chỉ dẫn tiếng Việt) dự phòng **OSRM / MapBox** (`UC14`). |

---

## 2. Cấu Trúc Thư Mục Dự Án

```text
.
├── diagrams/                              # Hồ sơ thiết kế StarUML & ảnh sơ đồ chuẩn
│   ├── DeTai1_GIS_CanTho_StarUML.mdj      # Workspace StarUML hợp nhất (Use Case, ERD, Class)
│   ├── UseCase_DeTai1_GIS_CanTho.png      # Sơ đồ Hoạt vụ (29 UC + 2 kế thừa Actor)
│   ├── ERD_DeTai1_GIS_CanTho.png          # Sơ đồ ERD mức quan niệm
│   └── Class_DeTai1_GIS_CanTho.png        # Sơ đồ Lớp chi tiết (3 gói / 19 lớp)
├── docs/
│   ├── requirements/                      # Đề bài gốc học phần CT617
│   └── srs/                               # Bộ 3 báo cáo đặc tả Phần 1 (UC), Phần 2 (ERD), Phần 3 (Class)
├── webgis/                                # Mã nguồn ứng dụng Laravel 13 WebGIS
│   ├── app/
│   │   ├── Http/Controllers/Web/          # TrangWebGISController (14 route MPA)
│   │   ├── Http/Controllers/Api/          # 3 REST API Controllers (29 endpoints)
│   │   ├── Http/Middleware/               # XacThucPhienWebMiddleware (Session) & XacThucJwtMiddleware (JWT)
│   │   ├── Services/                      # 6 lớp Dịch vụ Nghiệp vụ, GIS & Chỉ đường
│   │   └── Models/                        # 9 lớp Thực thể Miền lõi (kế thừa DiaDiemNganHang)
│   ├── database/                          # Migrations 8 bảng 3NF & Seeders (103 Xã/Phường + dữ liệu mẫu)
│   ├── docker/                            # Script init-postgis.sql
│   ├── public/                            # CSS (webgis.css), JS (DieuKhienBanDoWebGIS.js), icons SVG
│   ├── resources/views/                   # 3 Blade Layouts & 10 trang MPA độc lập
│   ├── routes/                            # web.php (MPA) & api.php (REST API)
│   ├── docker-compose.yml                 # Container PostgreSQL 16 + PostGIS 3.4 (cổng 5433)
│   ├── php.ini                            # Mẫu cấu hình PHP bật pdo_pgsql & CA cert trên Windows
│   └── start_webgis.bat                   # Script khởi chạy nhanh trên Windows
└── README.md
```

---

## 3. Yêu Cầu Môi Trường Trước Khi Cài Đặt

Để cài đặt và chạy dự án sau khi clone, máy tính cần có:

1. **Git** để clone mã nguồn.
2. **PHP `>= 8.3`** (khuyến nghị PHP 8.3 – 8.5, cài qua XAMPP, Laragon, Homebrew hoặc gói hệ thống) có bật các extension:
   - Bắt buộc: `pdo_pgsql`, `pgsql`, `curl`, `openssl`, `mbstring`, `fileinfo`, `gd`, `intl`, `zip`.
3. **Composer `>= 2.x`** để cài đặt các gói PHP trong `webgis/vendor/`.
4. **Docker Desktop** (khuyến nghị — để chạy sẵn PostgreSQL 16 + PostGIS 3.4 chỉ bằng 1 lệnh).
   - *Hoặc cài trực tiếp PostgreSQL 16 kèm extension PostGIS 3.4 trên máy và chỉnh thông tin kết nối trong `.env`.*
5. **Kết nối Internet** để tải bản đồ nền Google Maps, gọi Nominatim (Reverse Geocoding) và Valhalla/OSRM (chỉ đường).

> **Lưu ý:** Không bắt buộc cài Node.js hay chạy `npm run build` vì giao diện sử dụng Tailwind CSS, Leaflet, Chart.js và Lucide qua CDN cùng tài nguyên tĩnh trong `webgis/public/`.

---

## 4. Hướng Dẫn Cài Đặt & Khởi Chạy Từ Đầu

### Bước 1: Clone dự án và mở thư mục `webgis`

```bash
git clone <URL_REPOSITORY_CUA_BAN>
cd <TEN_THU_MUC_DU_AN>/webgis
```

### Bước 2: Cài đặt thư viện phụ thuộc PHP (Composer)

```bash
composer install
```

### Bước 3: Cấu hình file môi trường `.env` và sinh khóa ứng dụng

Sao chép file mẫu `.env.example` thành `.env`:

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

Kiểm tra các thông số mặc định trong `webgis/.env` (đã khớp sẵn với `docker-compose.yml`):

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

> *(Tùy chọn)* Nếu muốn dùng MapBox cho Reverse Geocoding hoặc chỉ đường, chỉ cần điền `MAPBOX_ACCESS_TOKEN` và đổi `GIS_GEOCODING_PROVIDER=mapbox` / `GIS_ROUTING_PROVIDER=mapbox`.

### Bước 4: Cấu hình PHP Extensions & Chứng chỉ SSL (quan trọng trên Windows / XAMPP)

Kiểm tra xem PHP trên máy đã bật `pdo_pgsql` và `pgsql` chưa:

```bash
php -m
```

- Nếu **đã có** `pdo_pgsql`, `pgsql`, `curl`, `openssl` và cấu hình SSL hoạt động bình thường thì có thể bỏ qua bước này.
- Nếu dùng **XAMPP trên Windows** (thường mặc định tắt `pdo_pgsql` và thiếu CA bundle cho cURL HTTPS):
  1. Mở file `webgis/php.ini` có sẵn trong dự án.
  2. Cập nhật lại 3 đường dẫn cho đúng với máy của bạn:
     ```ini
     extension_dir = "C:\xampp\php\ext"
     curl.cainfo = "<DUONG_DAN_TUYET_DOI_TOI>\webgis\storage\certs\cacert.pem"
     openssl.cafile = "<DUONG_DAN_TUYET_DOI_TOI>\webgis\storage\certs\cacert.pem"
     ```
  3. Khi chạy các lệnh `php` bên dưới, truyền kèm cờ `-c php.ini` (ví dụ: `C:\xampp\php\php.exe -c php.ini artisan ...`).

### Bước 5: Khởi động Cơ sở dữ liệu PostgreSQL 16 + PostGIS 3.4

Mở **Docker Desktop**, sau đó chạy lệnh sau trong thư mục `webgis/`:

```bash
docker compose up -d --wait
```

Lệnh này sẽ tự động kéo ảnh `postgis/postgis:16-3.4`, tạo database `webgis_cantho` tại cổng **`5433`**, và kích hoạt sẵn extension `postgis`.

### Bước 6: Khởi tạo 8 bảng 3NF và nạp dữ liệu GIS mẫu

Chạy lệnh migration & seed (nạp 103 đa giác Xã/Phường TP. Cần Thơ `v5.2.0`, tài khoản `ADMIN`, 28 hồ sơ Ngân hàng [6 hoạt động, 12 chờ duyệt, 10 bị từ chối], toàn bộ PGD, Trụ ATM, thẻ liên minh & biểu phí ngoại mạng):

```bash
php artisan migrate:fresh --seed
```

*(Nếu dùng `php.ini` riêng trên Windows/XAMPP)*:
```powershell
C:\xampp\php\php.exe -c php.ini artisan migrate:fresh --seed
```

### Bước 7: Khởi chạy máy chủ WebGIS

Chọn một trong hai cách sau trong thư mục `webgis/`:

- **Cách A — Chạy bằng Laravel Artisan (macOS / Linux / Windows đã cấu hình PHP hệ thống)**:
  ```bash
  php artisan serve --host=127.0.0.1 --port=8000
  ```
- **Cách B — Chạy bằng PHP tích hợp kèm `php.ini` cục bộ (Windows / XAMPP)**:
  ```powershell
  C:\xampp\php\php.exe -c php.ini -S 127.0.0.1:8000 -t public
  ```
- **Cách C — Chạy nhanh cho các lần sau trên Windows**:
  Chỉnh đường dẫn `C:\xampp\php\php.exe` trong `webgis/start_webgis.bat` (nếu cài PHP ở thư mục khác) rồi nhấp đúp chạy `webgis/start_webgis.bat`.

Sau khi khởi chạy thành công theo Cách A/B/C, mở trình duyệt truy cập:
**`http://127.0.0.1:8000`**

---

### Cách D — Cấu hình VirtualHost (vhost) chạy local với Apache (tên miền ảo `http://cantho-bankmap.local`)

> Chạy bằng Apache thay vì chạy lệnh `php artisan serve`.

1. **Khai báo VirtualHost**:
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
   > **Lưu ý:** `AllowOverride All` là **bắt buộc** để Apache đọc file `webgis/public/.htaccess` (xử lý toàn bộ route MPA Laravel và chuyển tiếp header `Authorization: Bearer` cho API).

2. **Ánh xạ tên miền ảo trong file `hosts` của Windows**:
   Mở **Notepad bằng quyền Administrator** (`Run as administrator`), mở file `C:\Windows\System32\drivers\etc\hosts` và thêm dòng sau vào cuối file:
   ```text
   127.0.0.1    cantho-bankmap.local
   ```

3. **Cập nhật `APP_URL` trong `webgis/.env`**:
   ```ini
   APP_URL=http://cantho-bankmap.local
   ```

4. **Khởi động lại Apache** và đảm bảo Docker PostGIS đang chạy (`docker compose up -d`), sau đó mở trình duyệt tại:
   **`http://cantho-bankmap.local`**

## 5. Tài Khoản Mẫu Kiểm Thử & Các Đường Dẫn Chính

### Tài khoản mẫu (tạo sẵn sau khi chạy `--seed`)

| Vai trò | Tên đăng nhập | Mật khẩu | Trạng thái & Chức năng kiểm thử |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`ADMIN`)** | `admin` | `Admin@123` | Phê duyệt/từ chối hồ sơ Ngân hàng (`UC02`), thống kê & bản đồ mật độ toàn thành phố (`UC03`), chuyển sang bản đồ công khai. |
| **Đại diện Ngân hàng (`BANK`)** | `vcb_cantho`<br>`bidv_cantho`<br>`agribank_cantho`<br>`vietinbank_cantho`<br>`sacombank_cantho`<br>`techcombank_cantho` | `Bank@123` | **Đang hoạt động** — Cập nhật Ngân hàng & Icon (`UC05`), quản lý PGD (`UC06`), Trụ ATM (`UC07`), Thẻ & Biểu phí (`UC08`), Thống kê đơn vị (`UC03`). |
| **Ngân hàng chờ duyệt (`BANK`)** | `acb_cantho`<br>`vpbank_cantho` | `Bank@123` | **Chờ duyệt (`0`)** — Đăng nhập phiên giới hạn vào `/ngan-hang/thong-tin` theo dõi tiến độ/bổ sung hồ sơ (khóa PGD, ATM, Biểu phí, Thống kê) và kiểm thử phê duyệt ở `UC02`. |
| **Ngân hàng bị từ chối (`BANK`)** | `namabank_cantho`<br>`bacabank_cantho` | `Bank@123` | **Bị từ chối (`2`)** — Đăng nhập phiên giới hạn vào `/ngan-hang/thong-tin` xem lý do từ chối (`NH_LyDoTuChoi`), chỉnh sửa và nhấn **Cập nhật & Gửi duyệt lại** (`2 → 0`). |
| **Người dùng (`USER`)** | *(Không cần đăng nhập)* | — | Truy cập trực tiếp `/` để xem, lọc, tìm quanh đây và xem chỉ đường tiếng Việt (`UC10`–`UC14`). |

### Các đường dẫn MPA chính (`routes/web.php`)

- **Công khai & Xác thực**: `/` (Bản đồ WebGIS công khai), `/dang-nhap`, `/dang-ky`.
- **Cổng Đại diện Ngân hàng (`BANK`)**: `/ngan-hang/phong-giao-dich`, `/ngan-hang/tru-atm`, `/ngan-hang/the-va-bieu-phi`, `/ngan-hang/thong-tin`, `/ngan-hang/thong-ke`.
- **Cổng Quản trị viên (`ADMIN`)**: `/quan-tri/phe-duyet`, `/quan-tri/thong-ke`.

---

## 6. Xử Lý Nhanh Một Số Lỗi Thường Gặp

| Lỗi gặp phải | Nguyên nhân & Cách khắc phục |
| :--- | :--- |
| `could not find driver` khi chạy `migrate` | PHP chưa bật `pdo_pgsql` / `pgsql`. Bật 2 extension này trong `php.ini` của hệ thống hoặc truyền cờ `-c php.ini` khi chạy lệnh `php`. |
| `Connection refused` tới `127.0.0.1:5433` | Container PostGIS chưa chạy. Bật Docker Desktop và chạy `docker compose up -d --wait` trong `webgis/`. |
| Lỗi chứng chỉ SSL (`cURL error 60`) khi chấm tọa độ (`UC09`) hoặc chỉ đường (`UC14`) trên Windows | Đường dẫn `curl.cainfo` / `openssl.cafile` trong `webgis/php.ini` chưa trỏ đúng file `webgis/storage/certs/cacert.pem` trên máy bạn. Cập nhật lại đường dẫn tuyệt đối rồi khởi động lại server PHP. |
| Cổng `8000` hoặc `5433` đã bị ứng dụng khác chiếm | Đổi cổng web sang `--port=8001` (và sửa `APP_URL`), hoặc đổi ánh xạ cổng trong `docker-compose.yml` (`"5434:5432"`) và `DB_PORT=5434` trong `.env`. |
| Muốn khôi phục lại dữ liệu mẫu sạch như ban đầu | Chạy lại `php artisan migrate:fresh --seed` trong thư mục `webgis/`. |
| Muốn dừng CSDL Docker khi không sử dụng | Chạy `docker compose down` trong thư mục `webgis/` *(thêm `-v` nếu muốn xóa sạch volume dữ liệu)*. |
