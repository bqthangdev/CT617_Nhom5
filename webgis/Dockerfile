# =============================================================================
# WebGIS Ngân hàng – PGD – Trụ ATM TP. Cần Thơ (CT617 - Nhóm 5)
# Production Docker Image cho Render.com (Free Web Service) + PostGIS Cloud
# =============================================================================
FROM php:8.4-apache

# Cài đặt thư viện hệ thống và các PHP extensions cho PostgreSQL/PostGIS + Laravel 13
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        git \
        libpq-dev \
        libzip-dev \
        openssl \
        unzip \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pgsql zip bcmath opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Cấu hình Apache trỏ DocumentRoot về /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '%s\n' \
        '<Directory /var/www/html/public>' \
        '    Options -Indexes +FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Cấu hình PHP cho production (OPcache + giới hạn upload icon)
RUN printf '%s\n' \
        'memory_limit=256M' \
        'upload_max_filesize=8M' \
        'post_max_size=12M' \
        'max_execution_time=60' \
        'date.timezone=Asia/Ho_Chi_Minh' \
        'opcache.enable=1' \
        'opcache.memory_consumption=128' \
        'opcache.interned_strings_buffer=16' \
        'opcache.max_accelerated_files=10000' \
        'opcache.validate_timestamps=0' \
        > /usr/local/etc/php/conf.d/webgis-production.ini

# Cài Composer 2 từ image chính thức
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Cài đặt dependencies trước để tận dụng Docker layer cache
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# Sao chép toàn bộ mã nguồn ứng dụng WebGIS
COPY . .

# Hoàn tất tối ưu autoloader và phân quyền thư mục ghi động
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache public/uploads/icons \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && chmod -R 775 storage bootstrap/cache public/uploads

# Cài đặt entrypoint script (chuẩn hóa LF phòng trường hợp commit từ Windows)
COPY docker/render/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
