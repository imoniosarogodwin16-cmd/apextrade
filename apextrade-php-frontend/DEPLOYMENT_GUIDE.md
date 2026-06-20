# ApexTrade Deployment Guide

## Overview
This guide will walk you through deploying the ApexTrade application to a subdomain. The application is now a unified PHP application with built-in API endpoints and database integration.

## Pre-Deployment Checklist

### What You'll Need
- [ ] A hosting account with PHP 8.0+ support
- [ ] MySQL 5.7+ or MariaDB 10.3+ database
- [ ] FTP/SFTP access or cPanel File Manager
- [ ] SSH access (optional, but helpful)
- [ ] Your subdomain configured (e.g., `trade.yourdomain.com`)

### Files to Upload
All files from the `apextrade-php-frontend` directory:
```
apextrade-php-frontend/
├── public/              (This is your web root!)
├── src/
├── views/
├── config/
├── storage/
├── sessions/
├── database/
├── .env                 (Create from .env.example)
└── .htaccess           (If needed)
```

## Step-by-Step Deployment

### 1. Prepare Your Files

1. **Copy `.env.example` to `.env`** and edit it with your production settings:
   ```env
   APP_DEBUG=false
   APP_NAME="ApexTrade"
   APP_ENV=production
   APP_URL=https://trade.yourdomain.com
   
   # Database - Update these with your hosting provider's credentials
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=your_database_name
   DB_USERNAME=your_database_user
   DB_PASSWORD=your_secure_password
   
   # Session
   SESSION_LIFETIME=7200
   SESSION_SECURE=true
   SESSION_HTTPONLY=true
   SESSION_SAMESITE=Strict
   
   # Security
   SSL_VERIFY=true
   TOKEN_EXPIRES_DAYS=30
   
   # OKX API (Optional - leave empty to use database traders only)
   OKX_API_KEY=
   OKX_API_SECRET=
   OKX_API_PASSPHRASE=
   OKX_API_URL=https://www.okx.com
   ```

2. **IMPORTANT**: Never upload `.env` with sensitive data from your local machine. Always create it fresh on the server.

### 2. Create Database

1. Log into your hosting control panel (cPanel, Plesk, etc.)
2. Go to **MySQL Databases** or **phpMyAdmin**
3. Create a new database (e.g., `apextrade`)
4. Create a new database user with a strong password
5. Grant ALL privileges to the user on the database
6. Note down: database name, username, password, and host (usually `localhost`)

### 3. Import Database Schema

1. Open **phpMyAdmin**
2. Select your database
3. Click **Import** tab
4. Upload `database/schema.sql` from your local files
5. Click **Go** to execute
6. Verify all tables were created successfully

Expected tables:
- users
- traders
- portfolios
- copies
- trade_history
- open_positions
- performance_history
- market_pairs
- crypto_assets
- user_wallets
- wallet_transactions
- deposit_addresses
- kyc_verifications
- staking_plans
- user_stakings
- dca_plans
- thematic_baskets
- master_traders
- master_positions
- copy_followers
- user_security_settings
- personal_access_tokens

### 4. Upload Files

**Option A: Using FTP/SFTP**
1. Connect to your server
2. Navigate to your subdomain directory (e.g., `/public_html/trade/` or `/home/username/trade.yourdomain.com/`)
3. Upload ALL files from `apextrade-php-frontend/`
4. **IMPORTANT**: Set the `public/` folder as your document root (see step 5)

**Option B: Using cPanel File Manager**
1. Navigate to **File Manager**
2. Go to your subdomain directory
3. Upload a ZIP of `apextrade-php-frontend/`
4. Extract the ZIP file
5. Move all files one level up if needed

### 5. Configure Document Root

**The `public/` folder MUST be your web server's document root.**

**cPanel Configuration:**
1. Go to **Domains** or **Addon Domains**
2. Find your subdomain
3. Click **Manage** or **Settings**
4. Set **Document Root** to: `/home/username/trade.yourdomain.com/public`
   (Adjust path based on your hosting structure)
5. Save changes

**Alternative: If you can't change document root**
If your hosting doesn't allow changing the document root:
1. Upload everything to a folder OUTSIDE public_html (e.g., `/home/username/apextrade-app/`)
2. Make the `public` folder your document root: `/home/username/public_html/trade/` → symlink or move `public/*` here
3. Update paths in `public/index.php` to point to the correct `src/` directory

### 6. Set File Permissions

Set correct permissions via FTP or SSH:

```bash
# Make storage and sessions writable
chmod 755 storage/
chmod 755 storage/cache/
chmod 755 storage/logs/
chmod 755 sessions/

# Protect sensitive files
chmod 600 .env
chmod 644 public/.htaccess
```

**Via cPanel:**
1. Right-click each folder → **Change Permissions**
2. `storage/` and `sessions/`: 755
3. `.env`: 600
4. `public/.htaccess`: 644

### 7. Create .htaccess (if not exists)

If your `public/.htaccess` file is missing or you need to create one:

Create `public/.htaccess`:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Redirect to HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
    
    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
    
    # Redirect Trailing Slashes
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]
    
    # Handle Front Controller
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

# Disable directory listing
Options -Indexes

# Protect sensitive files
<FilesMatch "^\.">
    Order allow,deny
    Deny from all
</FilesMatch>
```

### 8. Configure PHP Settings

If you have access to `php.ini` or `.user.ini`, add:

```ini
display_errors = Off
log_errors = On
error_log = /path/to/your/storage/logs/php-errors.log
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 60
session.save_path = "/path/to/your/sessions"
```

### 9. Test Your Installation

1. Visit your subdomain: `https://trade.yourdomain.com`
2. You should see the ApexTrade landing page
3. Test these URLs:
   - `https://trade.yourdomain.com` → Landing page
   - `https://trade.yourdomain.com/login` → Login page
   - `https://trade.yourdomain.com/register` → Register page
   - `https://trade.yourdomain.com/api/v1/traders` → JSON trader list

### 10. Create Admin User (via Application)

After deployment, create your admin user through the registration page:

1. Visit `https://trade.yourdomain.com/register`
2. Create your account with a strong password
3. Manually set the user as admin via database:
   ```sql
   -- Find your user ID
   SELECT id, email FROM users WHERE email = 'your@email.com';
   
   -- Set as admin
   UPDATE users SET is_admin = 1 WHERE email = 'your@email.com';
   ```

**Security Best Practice**: Always use a strong, unique password for admin accounts.

### 11. Add Sample Traders (Optional)

If you want to populate the database with sample traders:

```sql
INSERT INTO traders (username, display_name, bio, risk_level, roi_30d, total_roi, pnl, win_rate, aum, copiers_count, created_at, updated_at) VALUES
('arielle60', 'Arielle Johnson', 'Experienced futures trader', 'Medium', 24.50, 145.20, 12500.00, 74.50, 4250000.00, 2847, NOW(), NOW()),
('walker.lang', 'Walker Lang', 'DeFi specialist', 'Low', 18.70, 112.80, 9800.00, 68.90, 3180000.00, 1923, NOW(), NOW()),
('brent_rodriguez', 'Brent Rodriguez', 'High-risk altcoin trader', 'High', 42.50, 198.40, 18500.00, 62.30, 2850000.00, 1456, NOW(), NOW());
```

## Troubleshooting

### Issue: "500 Internal Server Error"
**Solutions:**
1. Check `.htaccess` syntax
2. Verify file permissions (755 for directories, 644 for files)
3. Check PHP error logs: `storage/logs/php-errors.log`
4. Ensure PHP 8.0+ is installed: `php -v`
5. Check Apache error logs (usually in cPanel → Error Logs)

### Issue: "Database connection failed"
**Solutions:**
1. Verify database credentials in `.env`
2. Ensure database user has proper privileges
3. Test connection via phpMyAdmin
4. Check if database server is `localhost` or an IP address
5. Verify database port (usually 3306)

### Issue: "404 Not Found" for all pages
**Solutions:**
1. Verify document root points to `public/` folder
2. Check if `mod_rewrite` is enabled
3. Ensure `.htaccess` file exists in `public/`
4. Try adding `RewriteBase /` to `.htaccess`

### Issue: "Session not working"
**Solutions:**
1. Verify `sessions/` directory exists and is writable (755)
2. Check PHP session configuration
3. Ensure cookies are enabled in browser
4. Check `SESSION_SECURE` setting in `.env` (should be `true` for HTTPS)

### Issue: "No traders showing up"
**Solutions:**
1. Check if database has trader data: `SELECT * FROM traders;`
2. Import sample traders (see step 11)
3. Check API endpoint: `https://trade.yourdomain.com/api/v1/traders`
4. Verify OKX API credentials if using OKX integration
5. Check `storage/logs/traders.log` and `storage/logs/okx.log`

### Issue: "Permission denied" errors
**Solutions:**
1. Set correct permissions:
   ```bash
   chmod -R 755 storage/
   chmod -R 755 sessions/
   chmod 600 .env
   ```
2. Verify ownership (if SSH access):
   ```bash
   chown -R www-data:www-data /path/to/your/app
   ```
   (Replace `www-data` with your web server user)

### Issue: "Blank page" or "White screen"
**Solutions:**
1. Enable error display temporarily in `.env`: `APP_DEBUG=true`
2. Check PHP error logs
3. Verify all required PHP extensions are installed:
   - PDO
   - pdo_mysql
   - curl
   - json
   - mbstring

## Security Recommendations

1. **Change Default Passwords**: Update the admin user password immediately
2. **Keep .env Secure**: Never commit `.env` to version control
3. **Regular Backups**: 
   - Backup database weekly
   - Backup files monthly
4. **SSL Certificate**: Ensure HTTPS is working (Let's Encrypt is free!)
5. **Update Regularly**: Keep PHP and dependencies updated
6. **Monitor Logs**: Check `storage/logs/` regularly for suspicious activity
7. **Disable Debug Mode**: Set `APP_DEBUG=false` in production

## Optional: OKX API Integration

If you want to fetch live traders from OKX:

1. Create an OKX account: https://www.okx.com
2. Go to **Account** → **API**
3. Create a new API key with **Read** permissions only
4. Copy the API Key, Secret, and Passphrase
5. Update `.env`:
   ```env
   OKX_API_KEY=your_api_key_here
   OKX_API_SECRET=your_api_secret_here
   OKX_API_PASSPHRASE=your_passphrase_here
   OKX_API_URL=https://www.okx.com
   ```
6. OKX traders will automatically merge with your database traders

**Note**: The app works perfectly fine WITHOUT OKX API integration. It will just use your database traders.

## Performance Optimization

1. **Enable OPcache**: Add to `php.ini`:
   ```ini
   opcache.enable=1
   opcache.memory_consumption=128
   opcache.interned_strings_buffer=8
   opcache.max_accelerated_files=10000
   ```

2. **Enable Compression**: Add to `.htaccess`:
   ```apache
   <IfModule mod_deflate.c>
       AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
   </IfModule>
   ```

3. **Browser Caching**: Add to `.htaccess`:
   ```apache
   <IfModule mod_expires.c>
       ExpiresActive On
       ExpiresByType image/jpg "access plus 1 year"
       ExpiresByType image/jpeg "access plus 1 year"
       ExpiresByType image/gif "access plus 1 year"
       ExpiresByType image/png "access plus 1 year"
       ExpiresByType text/css "access plus 1 month"
       ExpiresByType application/javascript "access plus 1 month"
   </IfModule>
   ```

## Support

If you encounter issues not covered in this guide:
1. Check `storage/logs/` for error messages
2. Enable debug mode temporarily: `APP_DEBUG=true`
3. Test database connection via phpMyAdmin
4. Verify file permissions and document root settings
5. Check your hosting provider's documentation for PHP/MySQL configuration

## Summary

You now have a complete, self-contained ApexTrade application ready for deployment! The application includes:
- ✅ User authentication system
- ✅ Copy trading interface with OKX integration
- ✅ Dashboard and portfolio management
- ✅ Modern responsive UI
- ✅ Built-in API endpoints
- ✅ Database-driven trader system
- ✅ Sample trader data included
- ✅ Admin panel for management
- ✅ Cache system for performance
- ✅ Comprehensive error handling

Deploy with confidence! 🚀
