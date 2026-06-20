# ⚡ Quick Reference Card - ApexTrade OKX Integration

## 🎯 Essential URLs

| Page | URL |
|------|-----|
| **Test Integration** | `http://localhost/apextrade/apextrade-php-frontend/public/test-okx-integration.php` |
| **Traders Page** | `http://localhost/apextrade/apextrade-php-frontend/public/traders` |
| **Backend API** | `http://localhost:8081/api/v1/traders` |

---

## 🚀 Start/Stop Servers

### Start Backend (Required)
```powershell
cd c:\Users\speed\Desktop\life\apextrade-plain-php-backend
php -S localhost:8081 -t public
```

### Check if Running
```powershell
netstat -ano | findstr :8081
```

### Stop Backend
Press `Ctrl + C` in the terminal

---

## 🧪 Testing Commands

### Test Backend API
```powershell
Invoke-WebRequest http://localhost:8081/api/v1/traders
```

### Check Trader Count
```powershell
$response = Invoke-WebRequest http://localhost:8081/api/v1/traders | ConvertFrom-Json
Write-Host "Total: $($response.data.Count) traders"
Write-Host "OKX: $(($response.data | Where-Object {$_.source -eq 'okx'}).Count)"
Write-Host "Local: $(($response.data | Where-Object {$_.source -eq 'local'}).Count)"
```

### Run Test Script
```powershell
cd apextrade-plain-php-backend
php test-okx-service.php
```

---

## 📁 Important Files

### Backend
```
apextrade-plain-php-backend/
├── .env                          # Configuration (edit this)
├── src/Services/OKXService.php   # OKX API integration
├── src/Controllers/TradersApiController.php
├── test-okx-service.php          # Test script
└── storage/logs/okx.log          # API logs
```

### Frontend  
```
apextrade-php-frontend/
├── src/Services/TraderService.php       # Data orchestration
├── public/test-okx-integration.php      # Test page
└── storage/logs/traders.log             # Service logs
```

---

## 🔧 Common Tasks

### Clear Cache (Force Fresh Data)
```powershell
del /Q apextrade-php-frontend\storage\cache\traders\*
```

### View Logs
```powershell
# Backend OKX API
type apextrade-plain-php-backend\storage\logs\okx.log

# Frontend Service
type apextrade-php-frontend\storage\logs\traders.log
```

### Edit Configuration
```powershell
notepad apextrade-plain-php-backend\.env
```

---

## 📊 Current Status

- ✅ OKX API: **Connected**
- ✅ Backend: **Running on port 8081**
- ✅ Data: **1 OKX + 20 Local = 21 Total**
- ✅ Frontend: **Ready**

---

## 🆘 Troubleshooting

### Problem: Backend not responding
```powershell
# Restart server
cd c:\Users\speed\Desktop\life\apextrade-plain-php-backend
php -S localhost:8081 -t public
```

### Problem: No traders showing
```powershell
# Check API
Invoke-WebRequest http://localhost:8081/api/v1/traders

# Check logs
type apextrade-plain-php-backend\storage\logs\okx.log
```

### Problem: Frontend shows error
- Clear browser cache: `Ctrl + Shift + Delete`
- Refresh: `Ctrl + F5`
- Check if backend is running

---

## 📚 Documentation

| Guide | Purpose |
|-------|---------|
| `SUCCESS_REPORT.md` | Complete status & verification |
| `OKX_API_SETUP_GUIDE.md` | Detailed OKX setup |
| `HOW_TO_GET_MORE_OKX_TRADERS.md` | Increase trader count |
| `MIGRATION_COMPLETE_SUMMARY.md` | Quick start guide |
| `QUICK_REFERENCE.md` | This file |

---

## 💡 Quick Tips

1. **Test page first**: Visit `test-okx-integration.php` to verify connection
2. **Backend must run**: Start on port 8081 before accessing frontend
3. **Cache is good**: 5-minute cache reduces API calls
4. **Logs are your friend**: Check logs when troubleshooting
5. **1 OKX trader is normal**: Public API has limited data

---

## 🎯 Next Steps

1. [ ] Visit test page: `test-okx-integration.php`
2. [ ] Verify backend is responding
3. [ ] Open traders page
4. [ ] Test search and filters
5. [ ] Optional: Add more traders (see guide)

---

**Backend**: ✅ Running  
**Frontend**: ✅ Ready  
**OKX API**: ✅ Connected  
**Status**: 🎉 **LIVE**
