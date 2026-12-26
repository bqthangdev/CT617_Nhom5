#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# 1. Cấu hình Apache lắng nghe đúng cổng $PORT do nền tảng cloud (Render) cấp
PORT="${PORT:-10000}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# 2. Hỗ trợ linh hoạt cả DB_URL và DATABASE_URL (Neon / Supabase / Render)
if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

# Tự động suy ra APP_URL từ RENDER_EXTERNAL_URL nếu người dùng chưa khai báo APP_URL
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

# 3. Chuẩn hóa APP_KEY hợp lệ 32-byte base64 cho Laravel 13 (tương thích generateValue của Render)
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(openssl rand -base64 32)"
    echo "[WebGIS] WARNING: APP_KEY chưa được cấu hình, đã sinh tạm cho phiên này."
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    DERIVED_KEY="$(printf '%s' "${APP_KEY}" | openssl dgst -sha256 -binary | base64)"
    export APP_KEY="base64:${DERIVED_KEY}"
fi

# 4. Đảm bảo thư mục lưu trữ và quyền ghi của Apache (www-data)
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache public/uploads/icons
chown -R www-data:www-data storage bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads

# Xóa cache cấu hình cũ trước khi khởi chạy
php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true

# 5. Chờ CSDL PostgreSQL/PostGIS sẵn sàng (hỗ trợ Neon cold-start tự động đánh thức)
echo "[WebGIS] Kiểm tra kết nối PostgreSQL/PostGIS..."
DB_READY=0
for i in $(seq 1 20); do
    if php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        Illuminate\Support\Facades\DB::select("SELECT 1");
    ' >/dev/null 2>&1; then
        DB_READY=1
        echo "[WebGIS] Kết nối PostgreSQL thành công (lần thử ${i})."
        break
    fi
    echo "[WebGIS] Đang chờ PostgreSQL sẵn sàng (${i}/20)..."
    sleep 2
done

if [ "${DB_READY}" -eq 1 ]; then
    echo "[WebGIS] Chạy migration CSDL không gian PostGIS..."
    php artisan migrate --force

    if [ "${AUTO_SEED_ON_BOOT:-true}" = "true" ]; then
        WARD_COUNT=$(php -r '
            require "vendor/autoload.php";
            $app = require "bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            echo (int) Illuminate\Support\Facades\DB::table("XA_PHUONG")->count();
        ' 2>/dev/null || echo "0")

        if [ "${WARD_COUNT}" -eq 0 ]; then
            echo "[WebGIS] Bảng XA_PHUONG đang trống — tiến hành nạp 103 xã/phường và dữ liệu mẫu TP. Cần Thơ..."
            php artisan db:seed --force
            echo "[WebGIS] Hoàn tất nạp dữ liệu mẫu ban đầu."
        else
            echo "[WebGIS] Đã có ${WARD_COUNT} xã/phường trong CSDL — bỏ qua seed để giữ nguyên dữ liệu hiện tại."
        fi
    fi
else
    echo "[WebGIS] WARNING: Không thể kết nối CSDL lúc khởi động. Vui lòng kiểm tra biến DB_URL / DB_SSLMODE."
fi

# 6. Tối ưu cấu hình và Blade view (không dùng route:cache vì routes/web.php có Closure)
php artisan config:cache
php artisan view:cache

echo "[WebGIS] Khởi chạy Apache trên cổng ${PORT}..."
exec apache2-foreground
