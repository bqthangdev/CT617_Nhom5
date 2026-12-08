# Mã Nguồn Ứng Dụng WebGIS — Cần Thơ BankMap (Laravel 13 + PostGIS)

Thư mục này chứa toàn bộ mã nguồn ứng dụng WebGIS cho **Đề tài 1: Quản lý Ngân hàng – Phòng giao dịch – Trụ ATM TP. Cần Thơ (CT617)**.

> Xem hướng dẫn tổng quan, cấu trúc toàn bộ dự án, xử lý lỗi thường gặp và danh sách tài khoản kiểm thử chi tiết tại tài liệu gốc: [`../README.md`](../README.md).

## Chạy nhanh (Quick Start)

```bash
# 1. Cài đặt phụ thuộc & khởi tạo cấu hình môi trường
composer install
cp .env.example .env
php artisan key:generate

# 2. Khởi chạy PostgreSQL 16 + PostGIS 3.4 (cổng 5433)
docker compose up -d --wait

# 3. Tạo 8 bảng 3NF & nạp dữ liệu 103 Xã/Phường TP. Cần Thơ (v5.2.0) + dữ liệu mẫu
php artisan migrate:fresh --seed

# 4. Khởi chạy máy chủ web tại http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
```

*(Trên Windows dùng XAMPP, cập nhật đường dẫn `cacert.pem` trong `php.ini`, dùng `C:\xampp\php\php.exe -c php.ini ...` hoặc chạy nhanh bằng `start_webgis.bat`.)*
