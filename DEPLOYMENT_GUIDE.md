# ERP V2 Production Deployment Guide

**Version:** 2.0  
**Last Updated:** 2026-02-02  
**Status:** Ready for Production Deployment

---

## 📋 **PRE-DEPLOYMENT CHECKLIST**

### **1. Code & Testing** ✅
- [x] All automated tests passing (149/149)
- [x] Browser testing complete
- [x] No critical bugs
- [x] Code follows architecture guidelines
- [x] All dependencies resolved via DI

### **2. Database** ✅
- [x] Data integrity verified
- [x] No duplicate records
- [x] No orphaned data
- [x] UNIQUE constraints added
- [x] All relationships intact

### **3. Security** ✅
- [x] Session-based authentication working
- [x] Password hashing (bcrypt)
- [x] Prepared statements for SQL
- [x] Input validation in place
- [x] Error messages don't leak sensitive info

### **4. Performance** ✅
- [x] Page load times < 2 seconds
- [x] Database queries optimized
- [x] No N+1 query issues observed
- [x] Assets loading correctly

---

## 🔧 **DEPLOYMENT STEPS**

### **Phase 1: Backup Current System**

```bash
# 1. Backup database
mysqldump -u root -p erp_v2 > backup_erp_v2_$(date +%Y%m%d_%H%M%S).sql

# 2. Backup files
tar -czf erp_v2_backup_$(date +%Y%m%d_%H%M%S).tar.gz /path/to/erp_v2/

# 3. Store backups securely
# Move backups to secure location
```

### **Phase 2: Environment Configuration**

#### **1. Update Database Configuration**

File: `app/Core/Database.php`

```php
// Production settings
private const DB_HOST = 'your_production_host';
private const DB_NAME = 'erp_v2_production';
private const DB_USER = 'erp_production_user';
private const DB_PASS = 'STRONG_PASSWORD_HERE';
```

#### **2. Update Base Path**

File: `public/index.php`

```php
// Update BASE_PATH for production
define('BASE_PATH', '/erp'); // or your production path
```

#### **3. PHP Configuration**

Update `php.ini` for production:

```ini
# Error Reporting (Production)
display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
log_errors = On
error_log = /var/log/php/error.log

# Performance
memory_limit = 256M
max_execution_time = 60
upload_max_filesize = 20M
post_max_size = 25M

# Session Security
session.cookie_httponly = 1
session.cookie_secure = 1  # If using HTTPS
session.use_strict_mode = 1
```

### **Phase 3: Server Setup**

#### **1. Apache Configuration**

Create VirtualHost: `/etc/apache2/sites-available/erp.conf`

```apache
<VirtualHost *:80>
    ServerName erp.yourdomain.com
    DocumentRoot /var/www/erp_v2/public
    
    <Directory /var/www/erp_v2/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    # Logging
    ErrorLog ${APACHE_LOG_DIR}/erp_error.log
    CustomLog ${APACHE_LOG_DIR}/erp_access.log combined
    
    # Security Headers
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-XSS-Protection "1; mode=block"
</VirtualHost>
```

#### **2. Enable Required Modules**

```bash
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2ensite erp.conf
sudo systemctl restart apache2
```

#### **3. Set Permissions**

```bash
# Set ownership
sudo chown -R www-data:www-data /var/www/erp_v2

# Set directory permissions
sudo find /var/www/erp_v2 -type d -exec chmod 755 {} \;

# Set file permissions
sudo find /var/www/erp_v2 -type f -exec chmod 644 {} \;

# Make uploads writable
sudo chmod -R 775 /var/www/erp_v2/public/uploads
```

### **Phase 4: Database Migration**

```bash
# 1. Create production database
mysql -u root -p -e "CREATE DATABASE erp_v2_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Create production user
mysql -u root -p -e "CREATE USER 'erp_prod'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';"
mysql -u root -p -e "GRANT ALL PRIVILEGES ON erp_v2_production.* TO 'erp_prod'@'localhost';"
mysql -u root -p -e "FLUSH PRIVILEGES;"

# 3. Import database
mysql -u erp_prod -p erp_v2_production < backup_erp_v2_YYYYMMDD.sql

# 4. Verify data integrity
mysql -u erp_prod -p erp_v2_production -e "SELECT COUNT(*) FROM users;"
mysql -u erp_prod -p erp_v2_production -e "SELECT COUNT(*) FROM projects;"
```

### **Phase 5: SSL/HTTPS Setup (Recommended)**

```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache

# Get SSL certificate
sudo certbot --apache -d erp.yourdomain.com

# Auto-renewal
sudo certbot renew --dry-run
```

### **Phase 6: Deploy Application**

```bash
# 1. Upload files to server
rsync -avz --exclude 'node_modules' \
           --exclude '.git' \
           /local/path/erp_v2/ \
           user@server:/var/www/erp_v2/

# 2. Set correct permissions
sudo chown -R www-data:www-data /var/www/erp_v2

# 3. Clear any cache
# (if applicable)
```

---

## ✅ **POST-DEPLOYMENT VERIFICATION**

### **1. Functional Testing**

- [ ] Login with test account
- [ ] Access dashboard
- [ ] View projects list
- [ ] Access QC dashboard
- [ ] Test navigation
- [ ] Verify all widgets load
- [ ] Check database connectivity

### **2. Performance Testing**

```bash
# Test page load times
curl -w "@curl-format.txt" -o /dev/null -s https://erp.yourdomain.com/

# Monitor server resources
htop
```

### **3. Security Verification**

- [ ] HTTPS working (if configured)
- [ ] Security headers present
- [ ] Session cookies secure
- [ ] Error messages don't leak info
- [ ] File permissions correct

### **4. Database Verification**

```sql
-- Check user count
SELECT COUNT(*) FROM users WHERE status = 'Active';

-- Check data integrity
SELECT COUNT(*) FROM estimate_items WHERE estimate_id NOT IN (SELECT id FROM estimates);

-- Verify no duplicates
SELECT email, COUNT(*) FROM users GROUP BY email HAVING COUNT(*) > 1;
```

---

## 📊 **MONITORING & MAINTENANCE**

### **1. Set Up Monitoring**

**Log Monitoring:**
```bash
# Watch error logs
tail -f /var/log/apache2/erp_error.log

# Watch PHP errors
tail -f /var/log/php/error.log
```

**Database Monitoring:**
```sql
-- Monitor slow queries
SHOW PROCESSLIST;

-- Check table sizes
SELECT 
    table_name AS 'Table',
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = 'erp_v2_production'
ORDER BY (data_length + index_length) DESC;
```

### **2. Backup Schedule**

**Daily Database Backup:**
```bash
# Add to crontab
0 2 * * * mysqldump -u erp_prod -pPASSWORD erp_v2_production | gzip > /backups/erp_$(date +\%Y\%m\%d).sql.gz
```

**Weekly Full Backup:**
```bash
# Add to crontab
0 3 * * 0 tar -czf /backups/erp_full_$(date +\%Y\%m\%d).tar.gz /var/www/erp_v2/
```

### **3. Regular Maintenance**

**Weekly:**
- Review error logs
- Check disk space
- Verify backups

**Monthly:**
- Update dependencies
- Review performance metrics
- Database optimization

**Quarterly:**
- Security audit
- Performance review
- User feedback review

---

## 🔄 **ROLLBACK PROCEDURE**

If issues occur after deployment:

```bash
# 1. Restore database
mysql -u erp_prod -p erp_v2_production < /backups/erp_YYYYMMDD.sql

# 2. Restore files
tar -xzf /backups/erp_full_YYYYMMDD.tar.gz -C /var/www/

# 3. Restart services
sudo systemctl restart apache2
sudo systemctl restart mysql
```

---

## 📞 **SUPPORT CONTACTS**

**Technical Issues:**
- Database: DBA Team
- Server: DevOps Team
- Application: Development Team

**Emergency Contacts:**
- On-call: [Phone Number]
- Email: support@yourdomain.com

---

## 📝 **DEPLOYMENT HISTORY**

| Date | Version | Deployed By | Notes |
|------|---------|-------------|-------|
| 2026-02-02 | 2.0 | [Name] | Initial production deployment |

---

## ✅ **FINAL CHECKLIST**

Before going live:

- [ ] All backups completed
- [ ] Database migrated and verified
- [ ] Environment variables configured
- [ ] SSL certificate installed (if applicable)
- [ ] Permissions set correctly
- [ ] Functional testing passed
- [ ] Performance acceptable
- [ ] Monitoring configured
- [ ] Backup schedule active
- [ ] Team notified
- [ ] Documentation updated
- [ ] Rollback plan tested

---

**Deployment Status:** Ready  
**Last Verified:** 2026-02-02  
**Next Review:** [Set date]

---

© 2026 Select Home Interior Designers Private Limited
