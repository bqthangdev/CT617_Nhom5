# HƯỚNG DẪN PUBLISH HỆ THỐNG WEBGIS LÊN INTERNET MIỄN PHÍ (PHƯƠNG ÁN 1)

Mô hình triển khai **100% miễn phí (không cần thẻ tín dụng)**, hoạt động online 24/7 cho cả thành viên nhóm kiểm thử và giảng viên chấm điểm demo:

* **Web App (PHP 8.4 + Laravel 13 Docker):** [Render.com](https://render.com) — Free Web Service (tự cấp HTTPS, khu vực Singapore tốc độ nhanh về Việt Nam).
* **CSDL Không gian (PostgreSQL + PostGIS):** [Neon.tech](https://neon.tech) — Free Tier 500 MB (khuyên dùng nhất vì tự thức dậy trong ~1 giây khi có truy vấn, hỗ trợ sẵn PostGIS, không tự tạm dừng sau 7 ngày) hoặc [Supabase](https://supabase.com).

---

## BƯỚC 1: ĐẨY MÃ NGUỒN MỚI NHẤT LÊN GITHUB

Mở PowerShell tại thư mục gốc dự án (`d:\gs\CT617_GIS\BTNhom`) và commit/push các thay đổi mới nhất lên GitHub:

```powershell
git status
git add .
git commit -m "Cau hinh deploy mien phi Render Docker + PostGIS Cloud va cap nhat bao cao"
git push origin main
```

*(Nếu nhánh mặc định của repo là `master`, thay `main` bằng `master`.)*

---

## BƯỚC 2: TẠO CƠ SỞ DỮ LIỆU POSTGRESQL + POSTGIS MIỄN PHÍ

### Cách A (Khuyên dùng): Dùng Neon.tech (2 phút)
1. Truy cập https://console.neon.tech và đăng nhập miễn phí bằng tài khoản **GitHub** (không yêu cầu thẻ tín dụng).
2. Nhấn **New Project**:
   * **Project name:** `webgis-cantho-ct617`
   * **Postgres version:** `16` (hoặc `17`)
   * **Region:** chọn **AWS Asia Pacific (Singapore) `ap-southeast-1`** cho độ trễ thấp nhất.
3. Sau khi tạo xong, nhấn nút **Connect** và sao chép **Connection string** (dạng `postgresql://neondb_owner:...@ep-...-pooler.ap-southeast-1.aws.neon.tech/neondb?sslmode=require`).
   * *Mẹo:* Nếu chuỗi sao chép có thêm `&channel_binding=require` ở cuối mà kết nối gặp lỗi, chỉ cần bỏ đoạn `&channel_binding=require`, giữ lại `?sslmode=require`.
4. *(Tùy chọn)* Extension `postgis` sẽ được ứng dụng tự kích hoạt (`CREATE EXTENSION IF NOT EXISTS postgis;`) ngay khi Render chạy migration lần đầu. Bạn cũng có thể mở **SQL Editor** trên Neon chạy trước `CREATE EXTENSION IF NOT EXISTS postgis;` để xác nhận.

### Cách B (Thay thế): Dùng Supabase
1. Đăng nhập https://supabase.com bằng GitHub → **New Project** (Region: **Singapore**).
2. Vào **Database → Extensions**, tìm **`postgis`** và bật **Enable**.
3. Vào **Connect → Connection String → Session Pooler (IPv4 compatible)**, sao chép chuỗi `postgresql://postgres.[ref]:[PASSWORD]@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres` và thêm `?sslmode=require` ở cuối. *(Đã cấu hình sẵn `DB_SEARCH_PATH=public,extensions` nên tương thích ngay với Supabase).*

---

## BƯỚC 3: DEPLOY WEBGIS LÊN RENDER.COM BẰNG BLUEPRINT (3 PHÚT)

Dự án đã có sẵn tệp [render.yaml](file:///d:/gs/CT617_GIS/BTNhom/render.yaml) và [webgis/Dockerfile](file:///d:/gs/CT617_GIS/BTNhom/webgis/Dockerfile) nên không cần nhập tay từng biến môi trường:

1. Truy cập https://dashboard.render.com và đăng nhập miễn phí bằng tài khoản **GitHub**.
2. Nhấn **New +** → chọn **Blueprint**.
3. Chọn repository **`CT617_Nhom5`** của bạn và nhấn **Connect**.
4. Render sẽ tự đọc tệp `render.yaml` và hiển thị sẵn dịch vụ `webgis-cantho-ct617` (plan `Free`, region `Singapore`, runtime `Docker`, `rootDir: webgis`).
5. Tại ô yêu cầu nhập biến môi trường **`DB_URL`**, dán chuỗi kết nối PostgreSQL vừa sao chép ở Bước 2.
6. Nhấn **Apply** để Render tự build Docker image và khởi chạy (~3–5 phút cho lần đầu).
7. Trong lần khởi động đầu tiên, script `docker-entrypoint.sh` sẽ tự động:
   * Bật PostGIS và chạy `php artisan migrate --force` tạo đủ 8 bảng 3NF + chỉ mục không gian GIST.
   * Tự động chạy `DatabaseSeeder` nạp **103 xã/phường TP. Cần Thơ (v5.2.0)**, **28 hồ sơ ngân hàng**, **35 PGD**, **48 trụ ATM (5 cụm đa trụ)**, **30 liên kết thẻ** và **120 mức phí**.
8. Khi trạng thái chuyển sang **Live**, bạn sẽ nhận đường link HTTPS công khai dạng:
   `https://webgis-cantho-ct617.onrender.com`

---

## BƯỚC 4 (TÙY CHỌN): GIỮ TRANG LUÔN THỨC TRONG TUẦN CHẤM BÀI

Ở gói miễn phí của Render, web server tự ngủ sau **15 phút** không có truy cập (lần mở tiếp theo cần ~30–50 giây để đánh thức). Để giảng viên mở link lên là thấy ngay không phải chờ:

1. Đăng ký tài khoản miễn phí tại https://console.cron-job.org (hoặc https://uptimerobot.com).
2. Tạo 1 lịch ping **GET** tới đường dẫn health-check có sẵn của Laravel:
   `https://webgis-cantho-ct617.onrender.com/up`
3. Đặt chu kỳ **10 phút / lần** trong thời gian nhóm kiểm thử và giảng viên chấm bài (sau khi chấm xong có thể tắt).

---

## DANH SÁCH TÀI KHOẢN DEMO (GỬI THÀNH VIÊN NHÓM & GIẢNG VIÊN)

| Vai trò | Tên đăng nhập | Mật khẩu | Chức năng kiểm thử |
|---|---|---|---|
| **Khách hàng (`USER`)** | *(Không cần đăng nhập)* | — | Bản đồ công khai, lọc 3 tiêu chí, tìm bán kính + thẻ + biểu phí, định vị GPS, chỉ đường tiếng Việt |
| **Quản trị viên (`ADMIN`)** | `admin` | `Admin@123` | Phê duyệt / từ chối 12 hồ sơ ngân hàng chờ duyệt (`UC02`), thống kê biểu đồ cột + Choropleth toàn TP (`UC03`) |
| **Đại diện Ngân hàng (`BANK` – Đã duyệt)** | `vcb_cantho` | `Bank@123` | Quản lý PGD (`UC06`), Trụ ATM trùng tọa độ (`UC07`), Thẻ & Biểu phí (`UC08`), Cập nhật hồ sơ & Icon (`UC05`), Thống kê (`UC03`) |
| **Các ngân hàng đang hoạt động khác** | `bidv_cantho`, `agribank_cantho`, `vietinbank_cantho`, `sacombank_cantho`, `techcombank_cantho` | `Bank@123` | Kiểm thử đa ngân hàng độc lập |

*(Mẹo: Bạn cũng có thể đăng ký mới một ngân hàng bất kỳ tại `/dang-ky` với tọa độ trong địa bàn Cần Thơ để kiểm thử trọn vòng đời `UC04 → UC09 → UC02 → UC05`.)*
