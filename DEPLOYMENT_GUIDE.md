# ApexTrade - Single Application Deployment Guide

This guide explains how to deploy the merged ApexTrade application to a subdomain.

## Overview

The application has been designed to work as a single unified PHP application with:
- **Frontend**: User interface (views, assets, controllers)
- **Backend API**: RESTful API endpoints for data
- **Single Database**: MySQL database with all tables
- **One Codebase**: Everything in `apextrade-php-frontend`

## Prerequisites

- Web hosting with PHP 8.0+ and MySQL 5.7+
- Access to cPanel or similar control panel
- FTP/SFTP access
- Domain or subdomain configured

## Step 1: Prepare the Database

1. **Create MySQL Database** via cPanel:
   - Database name: `your_user_apextrade`
   - Database user: `your_user_apex`
   - Password: `(generate strong password)`
   - Grant ALL privileges to the user

2. **Import Schema**:
   - Open phpMyAdmin
   - Select your database
   - Click "Import"
   - Upload: `apextrade-plain-php-backend/database/schema.sql`
   - Click "Go"

3. **Add Sample Traders** (optional for testing):
   ```sql
   INSERT INTO traders (username, avatar, bio, roi_30d, total_roi, pnl, win_rate, aum, copiers_count, sharpe_ratio, max_drawdown, avg_trade_duration, total_trades, risk_level, copy_fee, profit_share) VALUES
   ('arielle60', 'https://via.placeholder.com/200', 'Sample trader', '20.0000', '50.0000', '10000.00', '30.00', '100000.00', 55, '0.5000', '20.00', '24.00', 2033, 'medium', '0.0000', '0.10'),
   ('walker.lang', 'https://via.placeholder.com/200', 'Sample trader', '20.0000', '50.0000', '5000.00', '45.00', '10000.00', 938, '0.5000', '15.00', '24.00', 8169, 'medium', '0.0000', '0.10');
   ```

## Step 2: Configure Environment

1. **Copy `.env.example` to `.env`** in `apextrade-php-frontend/`:
   ```bash
   cp .env.example .env
   ```

2. **Edit `.env`** with production settings:
   ```ini
   # Application
   APP_DEBUG=false
   APP_NAME="ApexTrade"
   APP_URL=https://your-subdomain.yourdomain.com

   # Database (from Step 1)
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=your_user_apextrade
   DB_USERNAME=your_user_apex
   DB_PASSWORD=your_strong_password

   # API Configuration
   # Important: Use same domain for API calls (no separate backend server needed)
   API_BASE_URL=https://your-subdomain.yourdomain.com

   # Session
   SESSION_LIFETIME=7200
   SESSION_SECURE=true
   SESSION_HTTPONLY=true
   SESSION_SAMESITE=Strict

   # Security
   SSL_VERIFY=true

   # OKX API (Optional - for live trading data)
   OKX_API_KEY=your_okx_api_key
   OKX_API_SECRET=your_okx_api_secret
   OKX_PASSPHRASE=your_okx_passphrase
   OKX_API_URL=https://www.okx.com
   ```

## Step 3: Merge Backend into Frontend

Since the backend API routes need to be accessible from the same domain, we need to add them to the frontend:

### Option A: Manual Merge (Recommended)

1. **Copy Backend Services** to Frontend:
   ```bash
   # Copy OKX Service
   cp apextrade-plain-php-backend/src/Services/OKXService.php apextrade-php-frontend/src/Services/
   
   # Copy Backend Controllers
   cp apextrade-plain-php-backend/src/Controllers/TradersApiController.php apextrade-php-frontend/src/Controllers/Api/
   ```

2. **Add API Routes** to `apextrade-php-frontend/public/index.php`:

   Add these routes BEFORE the existing routes:
   ```php
   // API Routes (JSON responses)
   $router->get('/api/v1/traders', function() use ($api) {
       $controller = new \App\Controllers\Api\TradersApiController($api);
       return $controller->index();
   });

   $router->get('/api/v1/traders/{id}', function($id) use ($api) {
       $controller = new \App\Controllers\Api\TradersApiController($api);
       return $controller->show($id);
   });
   ```

3. **Update Namespaces** in copied files:
   - Change `namespace ApexTrade\` to `namespace App\`
   - Update class imports accordingly

### Option B: Proxy to Backend (Alternative)

Keep backend separate but configure web server to proxy `/api/` requests to backend.

## Step 4: Upload Files

1. **Connect via FTP/SFTP** to your hosting

2. **Upload `apextrade-php-frontend` folder** to your subdomain's root:
   ```
   /home/your_user/public_html/subdomain/
   ```

3. **Set Document Root** in cPanel to point to the `public` folder:
   ```
   /home/your_user/public_html/subdomain/public
   ```

4. **Set Folder Permissions**:
   ```
   chmod 755 public
   chmod 755 storage
   chmod 777 storage/cache
   chmod 777 storage/cache/traders
   chmod 777 storage/logs
   chmod 777 sessions
   ```

## Step 5: Configure Web Server

### For Apache (.htaccess already included):

The `public/.htaccess` file handles routing automatically. Ensure:
1. `mod_rewrite` is enabled
2. `AllowOverride All` is set for the directory

### For Nginx:

Add this to your server block:
```nginx
server {
    listen 80;
    server_name your-subdomain.yourdomain.com;
    root /home/your_user/public_html/subdomain/public;

    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

## Step 6: Test the Deployment

1. **Test Homepage**:
   ```
   https://your-subdomain.yourdomain.com
   ```

2. **Test API**:
   ```
   https://your-subdomain.yourdomain.com/api/v1/traders
   ```
   Should return JSON with traders list

3. **Test Login**:
   ```
   https://your-subdomain.yourdomain.com/login
   ```
   Use credentials from database

4. **Test Traders Page**:
   ```
   https://your-subdomain.yourdomain.com/traders
   ```
   Should show traders with OKX integration

## Step 7: Create Admin User

Run this SQL in phpMyAdmin to create an admin account:

```sql
INSERT INTO users (first_name, last_name, email, username, password, is_admin, created_at, updated_at) 
VALUES (
    'Admin',
    'User',
    'admin@yourdomain.com',
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    1,
    UTC_TIMESTAMP(),
    UTC_TIMESTAMP()
);
```

**Login with**:
- Email: `admin@yourdomain.com`
- Password: `password`

**IMPORTANT**: Change this password immediately after first login!

## Troubleshooting

### Issue: 404 Errors on All Pages

**Solution**: Check that:
1. Document root points to `public` folder
2. `.htaccess` file exists in `public/`
3. `mod_rewrite` is enabled
4. `AllowOverride All` is set

### Issue: Database Connection Failed

**Solution**: Verify:
1. Database credentials in `.env` are correct
2. Database user has ALL privileges
3. Database host is `localhost` (not `127.0.0.1` on some hosts)

### Issue: No Traders Showing

**Solution**:
1. Check API endpoint: `/api/v1/traders` returns data
2. Clear cache: Delete files in `storage/cache/traders/`
3. Check PHP error logs in `storage/logs/`

### Issue: CSS/JS Not Loading

**Solution**:
1. Check file permissions (755 for folders, 644 for files)
2. Verify paths in browser Dev Tools (F12) Network tab
3. Check `.htaccess` isn't blocking static files

### Issue: White Screen / 500 Error

**Solution**:
1. Enable error reporting: Set `APP_DEBUG=true` in `.env` temporarily
2. Check PHP error logs
3. Verify PHP version is 8.0+
4. Check all required PHP extensions are installed

## Security Checklist

Before going live:

- [ ] Set `APP_DEBUG=false` in production
- [ ] Use strong database password
- [ ] Change default admin password
- [ ] Set `SESSION_SECURE=true` for HTTPS
- [ ] Review and restrict file permissions
- [ ] Enable HTTPS/SSL certificate
- [ ] Set up regular database backups
- [ ] Review Content Security Policy headers

## Maintenance

### Clear Cache
```bash
rm -rf storage/cache/traders/*
```

### View Logs
```bash
tail -f storage/logs/traders.log
```

### Update Traders Data
The system automatically:
- Fetches OKX traders every 5 minutes (via cache TTL)
- Merges with local database traders
- Assigns avatars to all traders

## Support

For issues or questions:
1. Check `storage/logs/` for error messages
2. Review this deployment guide
3. Check browser console (F12) for JavaScript errors
4. Verify database schema is complete

---

## Quick Reference

### File Structure
```
subdomain/
├── public/              # Document root (publicly accessible)
│   ├── index.php       # Entry point
│   ├── .htaccess       # Apache routing rules
│   └── assets/         # CSS, JS, images
├── src/                # Application code
│   ├── Controllers/    # Request handlers
│   ├── Services/       # Business logic
│   └── Core/          # Framework components
├── views/             # HTML templates
├── storage/           # Cache, logs, uploads
├── sessions/          # PHP sessions
└── .env              # Configuration (SECRET!)
```

### Important URLs
- Homepage: `/`
- Login: `/login`
- Dashboard: `/dashboard`
- Traders: `/traders`
- API: `/api/v1/traders`

### Database Tables
- `users` - User accounts
- `traders` - Local traders database
- `portfolios` - User portfolios
- `copies` - Copy trading relationships
- All tables listed in `schema.sql`

---

**Deployment Complete!** 🎉

Your ApexTrade platform should now be live at your subdomain.
