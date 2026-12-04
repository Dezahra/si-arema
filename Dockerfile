FROM alpine:latest

# 1. Install pre-built PHP 8.3 + all required extensions, Nginx, Supervisor, and MySQL client (zero compiling)
RUN apk add --no-cache \
    bash \
    curl \
    git \
    mysql-client \
    nginx \
    openssl \
    php83 \
    php83-bcmath \
    php83-ctype \
    php83-curl \
    php83-dom \
    php83-fileinfo \
    php83-fpm \
    php83-gd \
    php83-iconv \
    php83-intl \
    php83-mbstring \
    php83-opcache \
    php83-openssl \
    php83-pdo \
    php83-pdo_mysql \
    php83-phar \
    php83-posix \
    php83-session \
    php83-simplexml \
    php83-tokenizer \
    php83-xml \
    php83-xmlreader \
    php83-xmlwriter \
    php83-zip \
    supervisor \
    unzip \
    && ln -sf /usr/bin/php83 /usr/bin/php \
    && ln -sf /usr/sbin/php-fpm83 /usr/sbin/php-fpm

# 2. PHP runtime limits tuned for 50MB PDF uploads and bulk Excel import/export
RUN { \
        echo "upload_max_filesize = 64M"; \
        echo "post_max_size = 64M"; \
        echo "memory_limit = 512M"; \
        echo "max_execution_time = 300"; \
    } > /etc/php83/conf.d/99-si-arema.ini \
    && sed -i 's/^user = .*/user = nginx/' /etc/php83/php-fpm.d/www.conf \
    && sed -i 's/^group = .*/group = nginx/' /etc/php83/php-fpm.d/www.conf \
    && sed -i 's/^listen = .*/listen = 127.0.0.1:9000/' /etc/php83/php-fpm.d/www.conf \
    && sed -i 's/^;clear_env = no/clear_env = no/' /etc/php83/php-fpm.d/www.conf

# 3. Generate self-signed SSL certificate for mobile camera LAN access over HTTPS
RUN mkdir -p /etc/ssl/private /etc/ssl/certs /run/nginx \
    && openssl req -x509 -nodes -days 3650 -newkey rsa:2048 \
        -subj "/C=ID/ST=Jawa Timur/L=Malang/O=BPS Kota Malang/CN=si-arema.local" \
        -keyout /etc/ssl/private/si-arema.key \
        -out /etc/ssl/certs/si-arema.crt

# 4. Configure Nginx (HTTP port 80 & HTTPS port 443 -> PHP-FPM)
RUN { \
        echo 'server {'; \
        echo '    listen 80 default_server;'; \
        echo '    listen 443 ssl default_server;'; \
        echo '    ssl_certificate /etc/ssl/certs/si-arema.crt;'; \
        echo '    ssl_certificate_key /etc/ssl/private/si-arema.key;'; \
        echo '    root /var/www/html/public;'; \
        echo '    index index.php index.html;'; \
        echo '    client_max_body_size 64M;'; \
        echo ''; \
        echo '    location / {'; \
        echo '        try_files $uri $uri/ /index.php?$query_string;'; \
        echo '    }'; \
        echo ''; \
        echo '    location ~ \.php$ {'; \
        echo '        fastcgi_pass 127.0.0.1:9000;'; \
        echo '        fastcgi_index index.php;'; \
        echo '        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;'; \
        echo '        fastcgi_read_timeout 300;'; \
        echo '        include fastcgi_params;'; \
        echo '    }'; \
        echo ''; \
        echo '    location ~ /\.(?!well-known).* {'; \
        echo '        deny all;'; \
        echo '    }'; \
        echo '}'; \
    } > /etc/nginx/http.d/default.conf

# 5. Configure Supervisord to run PHP-FPM and Nginx together
RUN { \
        echo '[supervisord]'; \
        echo 'nodaemon=true'; \
        echo 'user=root'; \
        echo ''; \
        echo '[program:php-fpm]'; \
        echo 'command=php-fpm -F'; \
        echo 'autorestart=true'; \
        echo 'stdout_logfile=/dev/stdout'; \
        echo 'stdout_logfile_maxbytes=0'; \
        echo 'stderr_logfile=/dev/stderr'; \
        echo 'stderr_logfile_maxbytes=0'; \
        echo ''; \
        echo '[program:nginx]'; \
        echo 'command=nginx -g "daemon off;"'; \
        echo 'autorestart=true'; \
        echo 'stdout_logfile=/dev/stdout'; \
        echo 'stdout_logfile_maxbytes=0'; \
        echo 'stderr_logfile=/dev/stderr'; \
        echo 'stderr_logfile_maxbytes=0'; \
    } > /etc/supervisord.conf

WORKDIR /var/www/html

# 6. Install Composer and PHP production dependencies
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# 7. Copy application source
COPY . .

RUN composer dump-autoload --optimize \
    && mkdir -p storage/app/backups storage/app/private/archive-files storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R nginx:nginx storage bootstrap/cache

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80 443

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
