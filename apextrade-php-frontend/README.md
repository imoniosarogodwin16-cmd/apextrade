# ApexTrade - Unified Application

A complete cryptocurrency trading platform with copy trading, portfolio management, and OKX API integration.

## 🚀 Quick Start

### Prerequisites
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx with mod_rewrite enabled

### Installation (Local Development)

1. **Clone or copy the files**
   ```bash
   cd apextrade-php-frontend
   ```

2. **Create `.env` file**
   ```bash
   cp .env.example .env
   ```

3. **Update `.env` with your database credentials**
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=apextrade
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

4. **Create database and import schema**
   ```bash
   mysql -u root -p -e "CREATE DATABASE apextrade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p apextrade < database/schema.sql
   ```

5. **Start PHP development server**
   ```bash
   cd public
   php -S localhost:8080
   ```

6. **Open browser**
   ```
   http://localhost:8080
   ```

## 📁 Project Structure

```
apextrade-php-frontend/
├── public/              # Web root (set as document root in production)
│   ├── index.php       # Main entry point
│   ├── assets/         # CSS, JavaScript, images
│   └── .htaccess       # Apache rewrite rules
├── src/
│   ├── Controllers/    # Page and API controllers
│   ├── Services/       # Business logic (OKX, Trader, Avatar)
│   ├── Core/           # Framework core (Router, Session, etc.)
│   ├── Middleware/     # Authentication, CSRF protection
│   └── Helpers/        # Helper functions
├── views/
│   ├── layouts/        # Layout templates
│   ├── pages/          # Page templates
│   └── components/     # Reusable components
├── database/
│   └── schema.sql      # Complete database schema
├── storage/
│   ├── cache/          # Application cache
│   └── logs/           # Application logs
├── sessions/           # PHP sessions
├── config/             # Configuration files
├── .env                # Environment configuration
└── DEPLOYMENT_GUIDE.md # Production deployment guide
```

## 🔑 Key Features

### User Features
- ✅ User registration and authentication
- ✅ Copy trading from top performers
- ✅ Portfolio management
- ✅ Real-time market data
- ✅ Wallet management (deposit/withdraw)
- ✅ KYC verification
- ✅ Two-factor authentication
- ✅ Investment products (staking, DCA)

### Trading Features
- ✅ Copy top traders (OKX integration)
- ✅ Smart and fixed copy modes
- ✅ Risk management tools
- ✅ Trade history tracking
- ✅ Performance analytics
- ✅ Real-time position monitoring

### Admin Features
- ✅ User management
- ✅ Deposit address management
- ✅ KYC review and approval
- ✅ Transaction monitoring
- ✅ System configuration

## 🔌 API Endpoints

### Internal API (No authentication required for traders list)
- `GET /api/v1/traders` - List all traders (OKX + database)
- `GET /api/v1/traders/{id}` - Get trader details

### Pages
- `GET /` - Landing page
- `GET /login` - Login page
- `GET /register` - Registration page
- `GET /dashboard` - User dashboard (auth required)
- `GET /traders` - Copy trading page (auth required)
- `GET /portfolio` - Portfolio management (auth required)
- `GET /markets` - Market overview (auth required)
- `GET /wallet` - Wallet management (auth required)
- `GET /kyc` - KYC verification (auth required)
- `GET /admin` - Admin panel (admin only)

## 🔧 Configuration

### Environment Variables (.env)

```env
# Application
APP_DEBUG=false              # Enable debug mode (false in production)
APP_NAME="ApexTrade"
APP_ENV=production
APP_URL=https://yourdomain.com

# Database
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=apextrade
DB_USERNAME=root
DB_PASSWORD=your_password

# Session
SESSION_LIFETIME=7200        # 2 hours
SESSION_SECURE=true          # Require HTTPS
SESSION_HTTPONLY=true
SESSION_SAMESITE=Strict

# Security
SSL_VERIFY=true
TOKEN_EXPIRES_DAYS=30

# OKX API (Optional)
OKX_API_KEY=                 # Leave empty to use database traders only
OKX_API_SECRET=
OKX_API_PASSPHRASE=
OKX_API_URL=https://www.okx.com
```

## 🗄️ Database Schema

The application uses 23 tables:

### Core Tables
- `users` - User accounts and profiles
- `traders` - Trader profiles and statistics
- `portfolios` - User portfolio information
- `copies` - Copy trading relationships

### Trading Tables
- `trade_history` - Historical trade records
- `open_positions` - Current open positions
- `performance_history` - Performance tracking
- `market_pairs` - Trading pair data

### Finance Tables
- `crypto_assets` - Supported cryptocurrencies
- `user_wallets` - User wallet balances
- `wallet_transactions` - Transaction history
- `deposit_addresses` - Deposit addresses

### Investment Tables
- `staking_plans` - Staking products
- `user_stakings` - User staking positions
- `dca_plans` - Dollar-cost averaging strategies
- `thematic_baskets` - Investment baskets

### Security & Admin
- `kyc_verifications` - KYC documents and status
- `user_security_settings` - Security preferences
- `personal_access_tokens` - API tokens
- `master_traders` - Master trader accounts
- `copy_followers` - Copy follower settings

## 🚀 Deployment

See **[DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)** for complete deployment instructions.

### Quick Deploy Checklist
1. ☑️ Upload all files to your hosting
2. ☑️ Set `public/` as document root
3. ☑️ Create database and import `database/schema.sql`
4. ☑️ Create `.env` from `.env.example`
5. ☑️ Update database credentials in `.env`
6. ☑️ Set file permissions (755 for storage/, sessions/)
7. ☑️ Enable SSL certificate
8. ☑️ Test the installation

## 🧪 Testing

### Test Database Connection
```php
php -r "
\$pdo = new PDO('mysql:host=localhost;dbname=apextrade', 'root', 'password');
echo 'Database connected successfully!';
"
```

### Test API Endpoint
```bash
curl http://localhost:8080/api/v1/traders
```

### Test Pages
- Landing: `http://localhost:8080/`
- Login: `http://localhost:8080/login`
- Traders: `http://localhost:8080/traders`

## 🔒 Security Features

- ✅ CSRF protection on all forms
- ✅ Password hashing (bcrypt)
- ✅ Session security (httponly, secure, samesite)
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ XSS protection (output escaping)
- ✅ Rate limiting on API endpoints
- ✅ Input validation and sanitization
- ✅ Content Security Policy headers
- ✅ **No default admin accounts** - secure setup required
- ✅ **No demo credentials** - production-ready

**Note**: Create admin accounts via registration page, then promote via database query. See DEPLOYMENT_GUIDE.md for details.

## 📊 Performance

- ✅ Response caching (5-minute TTL)
- ✅ Database query optimization
- ✅ Asset minification ready
- ✅ OPcache support
- ✅ Lazy loading images
- ✅ Efficient avatar generation

## 🎨 Frontend Technologies

- HTML5 / CSS3
- Vanilla JavaScript (no jQuery)
- Modern CSS Grid & Flexbox
- Responsive design (mobile-first)
- Custom components (modals, toasts, tables)
- TradingView charts integration
- **Realistic human profile photos** (Pravatar + UI Avatars)
- Font: Space Grotesk, Inter, JetBrains Mono

## 🛠️ Development

### File Permissions
```bash
chmod -R 755 storage/ sessions/
chmod 600 .env
chmod 644 public/.htaccess
```

### Clear Cache
```bash
rm -rf storage/cache/traders/*
```

### View Logs
```bash
# Application logs
tail -f storage/logs/traders.log
tail -f storage/logs/okx.log

# PHP error log
tail -f storage/logs/php-errors.log
```

### Enable Debug Mode
In `.env`:
```env
APP_DEBUG=true
```

**Note**: Never enable debug mode in production!

## 🐛 Troubleshooting

### "500 Internal Server Error"
- Check file permissions
- Verify `.htaccess` syntax
- Enable debug mode and check logs
- Ensure PHP 8.0+ is installed

### "Database connection failed"
- Verify credentials in `.env`
- Ensure database exists
- Check database user privileges
- Confirm database server is running

### "No traders showing"
- Import `database/schema.sql`
- Check API endpoint: `/api/v1/traders`
- Review logs: `storage/logs/traders.log`
- Add sample traders manually (see deployment guide)

### Session issues
- Verify `sessions/` directory is writable
- Check `SESSION_SECURE` setting (must match HTTP/HTTPS)
- Clear browser cookies
- Restart PHP server

## 📝 License

Proprietary - All rights reserved

## 🤝 Support

For deployment assistance or issues:
1. Check logs in `storage/logs/`
2. Review `DEPLOYMENT_GUIDE.md`
3. Verify `.env` configuration
4. Test database connection
5. Check file permissions

---

**Built with ❤️ for traders, by traders**
