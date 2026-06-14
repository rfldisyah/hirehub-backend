# HireHub Backend Deployment Guide

## Development Setup

### Prerequisites
```bash
# Check versions
php --version    # Should be 8.3+
composer --version
psql --version   # PostgreSQL 13+
```

### Quick Start
```bash
# 1. Install dependencies
composer install

# 2. Setup environment
cp .env.example .env
php artisan key:generate

# 3. Configure database in .env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hirehub_db
DB_USERNAME=postgres
DB_PASSWORD=your_password

# 4. Run migrations and seed
php artisan migrate
php artisan db:seed

# 5. Create storage link
php artisan storage:link

# 6. Start server
php artisan serve
```

API available at: http://localhost:8000

## Production Deployment

### 1. Server Requirements

**Minimum Specifications:**
- 2 CPU cores
- 4GB RAM
- 20GB SSD storage
- Ubuntu 20.04 LTS or newer

**Required Software:**
- Nginx or Apache
- PHP 8.3+ with extensions: 
  - pdo_pgsql
  - mbstring
  - xml
  - bcmath
  - curl
  - gd
- PostgreSQL 13+
- Composer
- Supervisor (for queue workers)

### 2. Server Setup (Ubuntu)

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP 8.3
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring \
  php8.3-xml php8.3-bcmath php8.3-curl php8.3-gd php8.3-zip -y

# Install PostgreSQL
sudo apt install postgresql postgresql-contrib -y

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Nginx
sudo apt install nginx -y

# Install Supervisor
sudo apt install supervisor -y
```

### 3. Database Setup

```bash
# Create database and user
sudo -u postgres psql

postgres=# CREATE DATABASE hirehub_production;
postgres=# CREATE USER hirehub_user WITH PASSWORD 'secure_password';
postgres=# GRANT ALL PRIVILEGES ON DATABASE hirehub_production TO hirehub_user;
postgres=# \q
```

### 4. Application Deployment

```bash
# Create application directory
sudo mkdir -p /var/www/hirehub-backend
cd /var/www/hirehub-backend

# Clone repository (or upload files)
git clone <your-repo-url> .

# Set permissions
sudo chown -R www-data:www-data /var/www/hirehub-backend
sudo chmod -R 755 /var/www/hirehub-backend
sudo chmod -R 775 storage bootstrap/cache

# Install dependencies
composer install --optimize-autoloader --no-dev

# Setup environment
cp .env.example .env
nano .env  # Edit configuration
```

### 5. Environment Configuration (.env)

```env
APP_NAME="HireHub"
APP_ENV=production
APP_KEY=  # Generate with: php artisan key:generate
APP_DEBUG=false
APP_URL=https://api.yourdomain.com

# Database
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=hirehub_production
DB_USERNAME=hirehub_user
DB_PASSWORD=secure_password

# Frontend URL for CORS
FRONTEND_URL=https://yourdomain.com

# Session & Cache
SESSION_DRIVER=database
CACHE_STORE=database

# File Storage (Use S3 in production)
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=hirehub-files
```

### 6. Run Migrations

```bash
php artisan migrate --force
php artisan storage:link
```

### 7. Optimize Application

```bash
# Cache configurations
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Optimize autoloader
composer dump-autoload --optimize
```

### 8. Nginx Configuration

Create: `/etc/nginx/sites-available/hirehub-backend`

```nginx
server {
    listen 80;
    server_name api.yourdomain.com;
    root /var/www/hirehub-backend/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Increase upload size for resumes
    client_max_body_size 2M;
}
```

Enable site:
```bash
sudo ln -s /etc/nginx/sites-available/hirehub-backend /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### 9. SSL Certificate (Let's Encrypt)

```bash
# Install Certbot
sudo apt install certbot python3-certbot-nginx -y

# Get certificate
sudo certbot --nginx -d api.yourdomain.com

# Auto-renewal is configured automatically
sudo certbot renew --dry-run
```

### 10. Queue Worker Setup (Supervisor)

Create: `/etc/supervisor/conf.d/hirehub-worker.conf`

```ini
[program:hirehub-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hirehub-backend/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/hirehub-backend/storage/logs/worker.log
stopwaitsecs=3600
```

Start worker:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start hirehub-worker:*
```

### 11. Cron Job Setup

Add to crontab:
```bash
sudo crontab -e -u www-data
```

Add line:
```
* * * * * cd /var/www/hirehub-backend && php artisan schedule:run >> /dev/null 2>&1
```

## Alternative Hosting Platforms

### Option 1: Laravel Forge

**Steps:**
1. Connect Forge to your server (DigitalOcean, AWS, etc.)
2. Create new site for `api.yourdomain.com`
3. Deploy repository from GitHub/GitLab
4. Configure environment variables
5. Run migrations
6. Enable Quick Deploy

**Benefits:**
- Zero-downtime deployments
- Automatic SSL
- Built-in queue management
- One-click optimization

### Option 2: Laravel Vapor (AWS Serverless)

**Steps:**
1. Install Vapor CLI: `composer global require laravel/vapor-cli`
2. Configure `vapor.yml`
3. Deploy: `vapor deploy production`

**Benefits:**
- Auto-scaling
- Pay-per-request pricing
- Built-in CloudFront CDN
- Managed PostgreSQL (RDS)

### Option 3: Platform.sh

**Steps:**
1. Create `.platform.app.yaml`
2. Configure PostgreSQL service
3. Push to Platform.sh git remote

**Benefits:**
- Git-based deployments
- Preview environments
- Built-in CDN
- Automatic backups

### Option 4: Heroku

```bash
# Install Heroku CLI
heroku login

# Create app
heroku create hirehub-api

# Add PostgreSQL
heroku addons:create heroku-postgresql:mini

# Configure environment
heroku config:set APP_KEY=$(php artisan --no-ansi key:generate --show)
heroku config:set APP_ENV=production
heroku config:set APP_DEBUG=false

# Deploy
git push heroku main

# Run migrations
heroku run php artisan migrate --force
```

## Docker Deployment

### Dockerfile

```dockerfile
FROM php:8.3-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    zip \
    unzip

# Install PHP extensions
RUN docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy application
COPY . .

# Install dependencies
RUN composer install --optimize-autoloader --no-dev

# Set permissions
RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
```

### docker-compose.yml

```yaml
version: '3.8'

services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: hirehub-app
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
    networks:
      - hirehub-network
    environment:
      - DB_CONNECTION=pgsql
      - DB_HOST=db
      - DB_PORT=5432
      - DB_DATABASE=hirehub
      - DB_USERNAME=hirehub
      - DB_PASSWORD=secret

  nginx:
    image: nginx:alpine
    container_name: hirehub-nginx
    restart: unless-stopped
    ports:
      - "8000:80"
    volumes:
      - ./:/var/www
      - ./docker/nginx:/etc/nginx/conf.d
    networks:
      - hirehub-network

  db:
    image: postgres:15-alpine
    container_name: hirehub-db
    restart: unless-stopped
    environment:
      POSTGRES_DB: hirehub
      POSTGRES_USER: hirehub
      POSTGRES_PASSWORD: secret
    volumes:
      - db-data:/var/lib/postgresql/data
    ports:
      - "5432:5432"
    networks:
      - hirehub-network

networks:
  hirehub-network:
    driver: bridge

volumes:
  db-data:
```

**Deploy:**
```bash
docker-compose up -d
docker-compose exec app php artisan migrate --force
```

## Monitoring & Maintenance

### Log Monitoring

```bash
# Application logs
tail -f storage/logs/laravel.log

# Nginx access logs
tail -f /var/log/nginx/access.log

# Nginx error logs
tail -f /var/log/nginx/error.log
```

### Health Checks

Built-in Laravel health endpoint:
```
GET /up
```

Returns 200 OK if application is healthy.

### Database Backups

**Automated Backup Script:**

Create: `/usr/local/bin/backup-hirehub-db.sh`

```bash
#!/bin/bash
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/hirehub"
DB_NAME="hirehub_production"
DB_USER="hirehub_user"

mkdir -p $BACKUP_DIR

pg_dump -U $DB_USER $DB_NAME | gzip > $BACKUP_DIR/backup_$TIMESTAMP.sql.gz

# Keep only last 7 days
find $BACKUP_DIR -name "backup_*.sql.gz" -mtime +7 -delete

echo "Backup completed: backup_$TIMESTAMP.sql.gz"
```

Add to crontab:
```bash
0 2 * * * /usr/local/bin/backup-hirehub-db.sh
```

### Application Monitoring

**Recommended Tools:**
- **New Relic**: APM monitoring
- **Sentry**: Error tracking
- **Laravel Telescope**: Development debugging
- **Laravel Horizon**: Queue monitoring

## Performance Optimization

### 1. OPcache Configuration

Edit: `/etc/php/8.3/fpm/php.ini`

```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
```

### 2. PostgreSQL Tuning

Edit: `/etc/postgresql/15/main/postgresql.conf`

```conf
shared_buffers = 1GB
effective_cache_size = 3GB
maintenance_work_mem = 256MB
checkpoint_completion_target = 0.9
wal_buffers = 16MB
default_statistics_target = 100
random_page_cost = 1.1
work_mem = 32MB
max_worker_processes = 4
max_parallel_workers_per_gather = 2
max_parallel_workers = 4
```

### 3. Redis Cache (Optional)

```bash
# Install Redis
sudo apt install redis-server -y

# Update .env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

## Rollback Strategy

### Quick Rollback

```bash
# Stop application
sudo supervisorctl stop hirehub-worker:*

# Restore previous code
git reset --hard <previous-commit>
composer install --no-dev

# Clear caches
php artisan cache:clear
php artisan config:cache
php artisan route:cache

# Restart services
sudo systemctl restart php8.3-fpm
sudo supervisorctl start hirehub-worker:*
```

### Database Rollback

```bash
# Rollback last migration batch
php artisan migrate:rollback --step=1

# Or restore from backup
gunzip < /var/backups/hirehub/backup_TIMESTAMP.sql.gz | psql -U hirehub_user hirehub_production
```

## Security Checklist

- [ ] Change all default passwords
- [ ] Set `APP_DEBUG=false` in production
- [ ] Configure proper CORS origins
- [ ] Enable HTTPS/SSL
- [ ] Set up firewall (UFW)
- [ ] Restrict database access to localhost
- [ ] Regular security updates
- [ ] Enable fail2ban for SSH
- [ ] Set proper file permissions (755/644)
- [ ] Disable directory listing
- [ ] Configure rate limiting
- [ ] Regular backup verification

## Troubleshooting

### Issue: 500 Internal Server Error

```bash
# Check logs
tail -f storage/logs/laravel.log
tail -f /var/log/nginx/error.log

# Clear caches
php artisan cache:clear
php artisan config:clear

# Check permissions
sudo chown -R www-data:www-data storage bootstrap/cache
```

### Issue: Database Connection Failed

```bash
# Test connection
sudo -u postgres psql -d hirehub_production

# Check credentials in .env
cat .env | grep DB_

# Restart PostgreSQL
sudo systemctl restart postgresql
```

### Issue: Queue Not Processing

```bash
# Check supervisor
sudo supervisorctl status

# Restart workers
sudo supervisorctl restart hirehub-worker:*

# Check logs
tail -f storage/logs/worker.log
```

## Support & Resources

- [Laravel Documentation](https://laravel.com/docs)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)
- [Nginx Documentation](https://nginx.org/en/docs/)
- [Laravel Forge](https://forge.laravel.com/)
- [DigitalOcean Laravel Guide](https://www.digitalocean.com/community/tutorials/how-to-deploy-laravel-applications)
