FROM php:8.2-apache

# Cài extension cần thiết
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Bật mod_rewrite cho Apache
RUN a2enmod rewrite

# Copy toàn bộ source vào Apache web root
COPY . /var/www/html/

# Cấu hình Apache cho phép .htaccess
RUN echo '<Directory /var/www/html>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/allow-override.conf \
    && a2enconf allow-override

# Tạo thư mục uploads và phân quyền
RUN mkdir -p /var/www/html/uploads/assignments /var/www/html/uploads/homework \
    && chown -R www-data:www-data /var/www/html/uploads

# Expose port 80
EXPOSE 80
