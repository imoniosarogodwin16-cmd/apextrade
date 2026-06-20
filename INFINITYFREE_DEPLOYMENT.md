# ApexTrade InfinityFree Deployment Guide

## Quick Start

Your ApexTrade application has been prepared for deployment to InfinityFree hosting. Follow these steps:

## Step 1: Upload Files to InfinityFree

1. Log into InfinityFree File Manager
2. Navigate to `htdocs` directory
3. Create a folder called `life` (if it doesn't exist)
4. Upload the entire `apextrade-php-frontend` folder into `htdocs/life/`

**Final structure should be:**
```
htdocs/
└── life/
    └── apextrade-php-frontend/
        ├── .env                 ← CRITICAL: Must be here
        ├── public/
        │   ├── index.php        ← Main entry point
        │   ├── entry.php        ← Fallback entry point
        │   ├── setup.php        ← Diagnostic tool
        │   ├── diagnose.php     ← Diagnostic tool
        │   └── index.html       ← Landing page
        ├── src/
        │   └── autoload.php
        ├── config/
        │   └── config.php
        ├── views/
        └── database/
            └── schema.sql
```

## Step 2: Upload Database Schema

1. In InfinityFree, go to Databases → phpMyAdmin
2. Select your database: `if0_42225296_osas`
3. Go to Import → Choose File
4. Select `apextrade-php-frontend/database/schema.sql`
5. Click Import

**Note:** The SQL file will create tables. If you get an error about "CREATE DATABASE", that's normal - just proceed.

## Step 3: Verify Deployment

### Option A: Use Setup Diagnostic Page (Recommended)

Visit: `https://osas.infinityfree.me/life/apextrade-php-frontend/public/setup.php`

This page will check:
- ✅ .env file is present and readable
- ✅ Database connection works
- ✅ All required files exist
- ✅ Environment variables are properly loaded

### Option B: Access the Main Application

Try: `https://osas.infinityfree.me/life/apextrade-php-frontend/public/index.php`

### Option C: Use Fallback Entry Point

If the main entry point doesn't work, use the fallback:
`https://osas.infinityfree.me/life/apextrade-php-frontend/public/entry.php`

## Troubleshooting

### Issue: 403 Forbidden or 404 Not Found

**Causes:**
1. `.env` file not uploaded
2. `.htaccess` not working (common on shared hosting)
3. File permissions issues

**Solutions:**
- Verify `.env` is in `htdocs/life/apextrade-php-frontend/` directory
- Try accessing via `entry.php` instead of `index.php`
- Check file permissions (should be 644 for files, 755 for directories)

### Issue: "Database connection failed"

**Check:**
1. Database credentials in `.env` are correct:
   - Host: `sql312.infinityfree.com`
   - Database: `if0_42225296_osas`
   - Username: `if0_42225296`
   - Password: `Igo6XMdVPRwYI3`

2. Database schema has been imported
3. MySQL service is running

### Issue: `.env` file parsing error

**Solution:**
- The `entry.php` file has hardcoded database credentials as a fallback
- It will work even if `.env` has issues
- Use `https://osas.infinityfree.me/life/apextrade-php-frontend/public/entry.php`

## File Descriptions

| File | Purpose |
|------|---------|
| `index.php` | Main entry point - uses .env file |
| `entry.php` | Fallback entry point - hardcoded fallback config |
| `setup.php` | Diagnostic tool - checks configuration |
| `diagnose.php` | Server diagnostics - checks mod_rewrite, file perms |

## Important Notes

1. **Security:** The `.env` file contains database credentials. Make sure:
   - It's NOT in the `public/` folder
   - File permissions are set to 600 or 644
   - It's not committed to version control

2. **mod_rewrite:** InfinityFree may not have `.htaccess` support enabled. If you see "404 Not Found" errors:
   - Use `entry.php` directly with `?path=/your-page`
   - Or use the fallback entry point

3. **Database:** The schema will be imported to the shared database. Multiple tables will be created:
   - users
   - traders
   - copy_trading_positions
   - investments
   - transactions
   - admin_activities
   - etc.

## Access Points After Deployment

After successful deployment, you can access:

- **Landing Page:** `https://osas.infinityfree.me/life/apextrade-php-frontend/public/`
- **Login:** `https://osas.infinityfree.me/life/apextrade-php-frontend/public/login`
- **Admin Panel:** `https://osas.infinityfree.me/life/apextrade-php-frontend/public/admin`
- **Diagnostics:** `https://osas.infinityfree.me/life/apextrade-php-frontend/public/setup.php`

## Next Steps

1. ✅ Upload the files to InfinityFree
2. ✅ Import the database schema
3. ✅ Visit setup.php to verify everything is working
4. ✅ Create a test admin account (through the application)
5. ✅ Test the admin panel

## Support

If you encounter issues:

1. Check `setup.php` output for specific errors
2. Verify file permissions in InfinityFree File Manager
3. Check InfinityFree system status page
4. Review InfinityFree knowledge base for PHP configuration

## Configuration Files Modified for InfinityFree

The following files have been pre-configured for InfinityFree:

- `.env` - Database credentials and API URLs
- `.htaccess` - URL rewriting (may not work on InfinityFree)
- `public/index.php` - Environment loading
- `public/entry.php` - Fallback with hardcoded config

**Note:** If moving to a different hosting provider, update the `.env` file with the appropriate credentials.
