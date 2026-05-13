# 🛠️ Installation Guide

> Complete step-by-step guide for installers/developers deploying KYC Platform.

## Table of Contents
- [Pre-Flight Checklist](#pre-flight-checklist)
- [Option A: Shared Hosting (cPanel)](#option-a-shared-hosting-cpanel)
- [Option B: VPS (Ubuntu/Debian)](#option-b-vps-ubuntudebian)
- [Option C: Docker](#option-c-docker)
- [Option D: Local Development](#option-d-local-development)
- [Post-Installation Steps](#post-installation-steps)
- [Production Hardening](#production-hardening)
- [Troubleshooting](#troubleshooting)

---

## Pre-Flight Checklist

Before installing, confirm:

```
☐ PHP 8.1 or higher installed
☐ MySQL 5.7+ / MariaDB 10.4+ database available
☐ mod_rewrite enabled (Apache) OR try_files configured (Nginx)
☐ SSL certificate ready (Let's Encrypt = free)
☐ Composer installed
☐ SMTP credentials for sending emails (Gmail App Password works)
☐ Stripe account created (stripe.com) — even test keys work
```

Check PHP version:
```bash
php -v
# Must show PHP 8.1.x or higher
```

Check required PHP extensions:
```bash
php -m | grep -E "pdo|pdo_mysql|json|curl|mbstring|fileinfo|openssl"
# All must appear in output
```

---

## Option A: Shared Hosting (cPanel)

### 1. Upload Files

**Via FTP (FileZilla):**
```
Host:     ftp.yourdomain.com
Username: your_cpanel_username
Password: your_cpanel_password
Port:     21

Upload entire kyc-platform/ folder to:
/home/youraccount/public_html/kyc/
```

**Via cPanel File Manager:**
1. Login to cPanel → File Manager
2. Navigate to `public_html`
3. Upload `kyc-platform.zip`
4. Right-click → Extract

### 2. Set Document Root

**If using subdomain** (kyc.yourdomain.com):
1. cPanel → Subdomains
2. Subdomain: `kyc`
3. Document Root: `public_html/kyc-platform/public`

**If using subfolder** (yourdomain.com/kyc):
This is harder — you'll need to adjust the router. Better to use a subdomain.

### 3. Create Database
1. cPanel → MySQL Databases
2. **Create Database:** `youraccount_kyc`
3. **Create User:** `youraccount_kycuser` with strong password
4. **Add User to Database** — grant ALL PRIVILEGES
5. cPanel → phpMyAdmin → select `youraccount_kyc`
6. Click **Import** → select `database/schema.sql` → Go

### 4. Set Environment
```bash
# Via File Manager or FTP, create .env in project root:
cp .env.example .env
```
Edit `.env`:
```env
DB_HOST=localhost
DB_NAME=youraccount_kyc
DB_USER=youraccount_kycuser
DB_PASS=YourStrongPassword123!
APP_DEBUG=false
```

### 5. Install Composer Dependencies
```bash
# Via cPanel Terminal (if available):
cd ~/public_html/kyc-platform
composer install --no-dev --optimize-autoloader

# OR: Run locally and upload the vendor/ folder via FTP
# (slower but works if no terminal access)
```

### 6. Set Permissions
```bash
chmod 755 uploads/
chmod 755 logs/
chmod 644 .env
```

---

## Option B: VPS (Ubuntu/Debian)

### 1. Server Preparation
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install LAMP stack
sudo apt install -y apache2 mysql-server php8.1 php8.1-fpm \
    php8.1-mysql php8.1-curl php8.1-mbstring php8.1-json \
    php8.1-fileinfo php8.1-openssl php8.1-xml \
    composer git unzip

# Enable Apache modules
sudo a2enmod rewrite headers ssl
sudo systemctl restart apache2
```

### 2. MySQL Setup
```bash
sudo mysql_secure_installation
# Answer: Y, set root password, Y, Y, Y, Y

# Create database
sudo mysql -u root -p
```
```sql
CREATE DATABASE kyc_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kycuser'@'localhost' IDENTIFIED BY 'YourStrongPassword!23';
GRANT ALL PRIVILEGES ON kyc_platform.* TO 'kycuser'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Clone and Setup
```bash
cd /var/www
sudo git clone https://github.com/yourusername/kyc-platform.git
cd kyc-platform
sudo composer install --no-dev --optimize-autoloader
sudo mysql -u kycuser -p kyc_platform < database/schema.sql
sudo cp .env.example .env
sudo nano .env
```

Set in `.env`:
```env
DB_HOST=localhost
DB_NAME=kyc_platform
DB_USER=kycuser
DB_PASS=YourStrongPassword!23
APP_DEBUG=false
```

### 4. Apache VirtualHost
```bash
sudo nano /etc/apache2/sites-available/kyc.conf
```
```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    Redirect permanent / https://yourdomain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName yourdomain.com
    DocumentRoot /var/www/kyc-platform/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/yourdomain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/yourdomain.com/privkey.pem

    <Directory /var/www/kyc-platform/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/kyc_error.log
    CustomLog ${APACHE_LOG_DIR}/kyc_access.log combined
</VirtualHost>
```
```bash
sudo a2ensite kyc.conf
sudo systemctl reload apache2
```

### 5. SSL with Let's Encrypt (Free)
```bash
sudo apt install certbot python3-certbot-apache -y
sudo certbot --apache -d yourdomain.com
# Follow prompts — fully automated
```

### 6. File Permissions
```bash
sudo chown -R www-data:www-data /var/www/kyc-platform
sudo chmod -R 755 /var/www/kyc-platform
sudo chmod -R 775 /var/www/kyc-platform/uploads
sudo chmod -R 775 /var/www/kyc-platform/logs
```

### 7. Move Uploads Outside Web Root (Security)
```bash
sudo mkdir -p /var/secure/kyc-uploads
sudo chown www-data:www-data /var/secure/kyc-uploads
sudo chmod 750 /var/secure/kyc-uploads
```
Update `.env`:
```env
UPLOAD_PATH=/var/secure/kyc-uploads/
```

---

## Option C: Docker

```bash
# Coming soon — Dockerfile and docker-compose.yml
# For now: use Option B on any Docker-based PHP image
```

---

## Option D: Local Development

```bash
# Using PHP's built-in server (quickest)
git clone https://github.com/yourusername/kyc-platform.git
cd kyc-platform
composer install
cp .env.example .env

# Start MySQL locally and create database
mysql -u root < database/schema.sql

# Edit .env with local DB credentials
# Then:
php -S localhost:8000 -t public/

# Visit: http://localhost:8000/admin
```

---

## Post-Installation Steps

### 1. Change Admin Password
```
Login: http://yourdomain.com/admin
Email: admin@kycplatform.com
Password: Admin@1234

→ Create a new admin user with your email
→ Delete or deactivate the default admin
```

### 2. Configure Email
Admin → Settings → Email tab:
```
Driver:   smtp
Host:     smtp.gmail.com
Port:     587
Username: yourname@gmail.com
Password: (Gmail App Password — NOT your regular password)
```

**Get Gmail App Password:**
1. Google Account → Security → 2-Step Verification → App passwords
2. Select: Mail → Other → name it "KYC Platform"
3. Copy the 16-char password

### 3. Configure Payment Gateway
Admin → Settings → Payment tab:
- Paste Stripe keys (test keys first, go live when ready)
- Enable/disable PayPal

### 4. Test the Full Flow
1. Register a new user account
2. Choose a plan and complete payment (use Stripe test card: `4242 4242 4242 4242`)
3. Complete all 4 KYC steps
4. Login to admin → review and approve
5. Check user received email

### 5. Set Up Stripe Webhook
```
Stripe Dashboard → Webhooks → Add endpoint
URL: https://yourdomain.com/payment/webhook
Events: payment_intent.succeeded, payment_intent.payment_failed
Copy webhook secret → Admin → Settings → Payment → Stripe Webhook Secret
```

---

## Production Hardening

```bash
# 1. Disable debug mode
echo "APP_DEBUG=false" >> .env

# 2. Set PHP to production settings
# In php.ini:
display_errors = Off
expose_php = Off
error_reporting = E_ALL & ~E_DEPRECATED

# 3. Set up log rotation
sudo nano /etc/logrotate.d/kyc-platform
```
```
/var/www/kyc-platform/logs/*.log {
    daily
    rotate 30
    compress
    missingok
    notifempty
}
```
```bash
# 4. Set up automated backups
sudo crontab -e
# Add:
0 2 * * * mysqldump -u kycuser -pYourPass kyc_platform > /backups/kyc-$(date +%Y%m%d).sql
0 3 * * * tar -czf /backups/uploads-$(date +%Y%m%d).tar.gz /var/secure/kyc-uploads/

# 5. Keep PHP & system updated
sudo apt update && sudo apt upgrade -y
```

---

## Troubleshooting

| Problem | Cause | Fix |
|---------|-------|-----|
| Blank page | PHP error hidden | Set `APP_DEBUG=true` temporarily |
| 404 on all pages | mod_rewrite not enabled | `sudo a2enmod rewrite && sudo service apache2 restart` |
| "Database connection failed" | Wrong .env credentials | Double-check DB_HOST, DB_USER, DB_PASS |
| File upload fails | Permissions | `chmod 775 uploads/` |
| Emails not sending | SMTP config | Check mail settings in admin, use Gmail App Password |
| Stripe not working | Wrong keys | Use test keys first, check webhook secret |
| Session errors | Sessions dir | `chmod 777 /var/lib/php/sessions` (Linux) |
| Composer error | PHP version | `php -v` — must be 8.1+ |

**Enable debug mode temporarily:**
```env
APP_DEBUG=true
```
Check PHP error log:
```bash
sudo tail -f /var/log/apache2/kyc_error.log
# or
sudo tail -f /var/log/php8.1-fpm.log
```
