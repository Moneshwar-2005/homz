# 🚀 Quick Start - Production Deployment

**ERP V2 - Select Home Interior Designers**  
**Quick Reference Guide**

---

## ⚡ **FASTEST PATH TO PRODUCTION**

### **Prerequisites Checklist:**
- [ ] Production server ready (PHP 7.4+, MySQL 5.7+, Apache 2.4+)
- [ ] Database credentials ready
- [ ] SSL certificate (optional but recommended)
- [ ] Backup of current system (if upgrading)

---

## 📦 **5-MINUTE DEPLOYMENT**

### **Step 1: Backup Current System** (2 minutes)

```bash
# Backup database
mysqldump -u root -p current_db > backup_$(date +%Y%m%d).sql

# Backup files
tar -czf backup_files_$(date +%Y%m%d).tar.gz /path/to/current/
```

### **Step 2: Upload Files** (1 minute)

```bash
# Upload to server
scp -r erp_v2/ user@server:/var/www/

# Or use FTP/SFTP client
```

### **Step 3: Configure Database** (1 minute)

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE erp_v2_prod;"

# Create user
mysql -u root -p -e "CREATE USER 'erp_user'@'localhost' IDENTIFIED BY 'PASSWORD';"
mysql -u root -p -e "GRANT ALL ON erp_v2_prod.* TO 'erp_user'@'localhost';"

# Import data
mysql -u erp_user -p erp_v2_prod < your_database_backup.sql
```

### **Step 4: Update Configuration** (30 seconds)

Edit `app/Core/Database.php`:

```php
private const DB_HOST = 'localhost';
private const DB_NAME = 'erp_v2_prod';
private const DB_USER = 'erp_user';
private const DB_PASS = 'YOUR_PASSWORD';
```

Edit `public/index.php`:

```php
define('BASE_PATH', '/erp'); // Your production path
```

### **Step 5: Set Permissions** (30 seconds)

```bash
sudo chown -R www-data:www-data /var/www/erp_v2
sudo chmod -R 755 /var/www/erp_v2
sudo chmod -R 775 /var/www/erp_v2/public/uploads
```

### **Step 6: Test** (30 seconds)

1. Open browser: `http://your-domain.com/erp`
2. Login with: `superadmin@homzinterio.in`
3. Verify dashboard loads
4. Check projects list
5. Done! ✅

---

## 🔥 **COMMON ISSUES & QUICK FIXES**

### **Issue: "Database connection failed"**
```bash
# Check credentials in app/Core/Database.php
# Verify MySQL is running
sudo systemctl status mysql
```

### **Issue: "404 Not Found"**
```bash
# Enable mod_rewrite
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### **Issue: "Permission denied"**
```bash
# Fix permissions
sudo chown -R www-data:www-data /var/www/erp_v2
```

---

## 📋 **POST-DEPLOYMENT CHECKLIST**

- [ ] Login works
- [ ] Dashboard displays data
- [ ] Projects list loads
- [ ] QC dashboard accessible
- [ ] No errors in logs
- [ ] Performance acceptable

---

## 📚 **DETAILED GUIDES**

For complete instructions, see:
- **`DEPLOYMENT_GUIDE.md`** - Full deployment process
- **`PERFORMANCE_OPTIMIZATION.md`** - Performance tuning
- **`USER_GUIDE.md`** - End-user documentation
- **`PRODUCTION_READINESS_REPORT.md`** - Complete system status

---

## 📞 **NEED HELP?**

**Quick Support:**
- Check `DEPLOYMENT_GUIDE.md` for detailed steps
- Review `PRODUCTION_READINESS_REPORT.md` for system status
- Contact: support@selecthome.com

---

**Deployment Time:** ~5 minutes  
**Difficulty:** Easy  
**Status:** ✅ Ready

---

© 2026 Select Home Interior Designers Private Limited
