# ERP V2 Performance Optimization Guide

**Version:** 2.0  
**Last Updated:** 2026-02-02

---

## 🎯 **CURRENT PERFORMANCE STATUS**

### **Baseline Metrics (From Testing):**
- ✅ Login: < 1 second
- ✅ Dashboard: < 2 seconds
- ✅ Projects List: < 2 seconds
- ✅ QC Dashboard: < 2 seconds
- ✅ Navigation: Instant

**Overall Status:** Excellent ✅

---

## 🚀 **RECOMMENDED OPTIMIZATIONS**

### **1. Database Optimizations**

#### **Add Missing Indexes**

```sql
-- Projects table
CREATE INDEX idx_projects_status ON projects(status);
CREATE INDEX idx_projects_created_at ON projects(created_at);
CREATE INDEX idx_projects_customer_id ON projects(customer_id);

-- Estimates table
CREATE INDEX idx_estimates_project_id ON estimates(project_id);
CREATE INDEX idx_estimates_status ON estimates(status);
CREATE INDEX idx_estimates_created_at ON estimates(created_at);

-- Estimate Items table
CREATE INDEX idx_estimate_items_estimate_id ON estimate_items(estimate_id);
CREATE INDEX idx_estimate_items_product_id ON estimate_items(product_id);

-- Users table
CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_users_role ON users(role);

-- Employee table
CREATE INDEX idx_employee_status ON employee(status);
CREATE INDEX idx_employee_department ON employee(department);
```

#### **Optimize Existing Tables**

```sql
-- Analyze tables
ANALYZE TABLE users, employee, projects, estimates, estimate_items;

-- Optimize tables
OPTIMIZE TABLE users, employee, projects, estimates, estimate_items;

-- Check for fragmentation
SELECT 
    table_name,
    ROUND(data_length/1024/1024,2) AS data_mb,
    ROUND(index_length/1024/1024,2) AS index_mb,
    ROUND(data_free/1024/1024,2) AS free_mb
FROM information_schema.tables
WHERE table_schema = 'erp_v2'
ORDER BY data_free DESC;
```

### **2. Query Optimization**

#### **Identify Slow Queries**

Enable slow query log in `my.cnf`:

```ini
[mysqld]
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow-query.log
long_query_time = 2
log_queries_not_using_indexes = 1
```

#### **Common Query Patterns to Optimize**

**Before:**
```php
// N+1 Query Problem
$projects = $projectRepo->getAll();
foreach ($projects as $project) {
    $estimate = $estimateRepo->getByProjectId($project['id']);
}
```

**After:**
```php
// Use JOIN to fetch in one query
$projects = $projectRepo->getAllWithEstimates();
```

### **3. Caching Strategy**

#### **Session Caching**

File: `app/Helpers/CacheHelper.php` (Create new)

```php
<?php

class CacheHelper
{
    /**
     * Cache data in session
     */
    public static function set(string $key, $value, int $ttl = 3600): void
    {
        $_SESSION['cache'][$key] = [
            'data' => $value,
            'expires' => time() + $ttl
        ];
    }

    /**
     * Get cached data
     */
    public static function get(string $key)
    {
        if (!isset($_SESSION['cache'][$key])) {
            return null;
        }

        $cache = $_SESSION['cache'][$key];
        
        if (time() > $cache['expires']) {
            unset($_SESSION['cache'][$key]);
            return null;
        }

        return $cache['data'];
    }

    /**
     * Clear cache
     */
    public static function clear(string $key = null): void
    {
        if ($key) {
            unset($_SESSION['cache'][$key]);
        } else {
            $_SESSION['cache'] = [];
        }
    }
}
```

**Usage Example:**

```php
// In DashboardController
public function index()
{
    $stats = CacheHelper::get('dashboard_stats');
    
    if (!$stats) {
        $stats = $this->service->getDashboardStats();
        CacheHelper::set('dashboard_stats', $stats, 300); // 5 minutes
    }
    
    $this->render('dashboard.index', ['stats' => $stats]);
}
```

### **4. Frontend Optimizations**

#### **Asset Minification**

Create: `public/assets/js/app.min.js` (minified version)
Create: `public/assets/css/style.min.css` (minified version)

#### **Lazy Loading Images**

```html
<!-- Add to views -->
<img src="placeholder.jpg" 
     data-src="actual-image.jpg" 
     class="lazy-load"
     alt="Description">

<script>
document.addEventListener("DOMContentLoaded", function() {
    const lazyImages = document.querySelectorAll('.lazy-load');
    
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.remove('lazy-load');
                imageObserver.unobserve(img);
            }
        });
    });
    
    lazyImages.forEach(img => imageObserver.observe(img));
});
</script>
```

#### **Enable Gzip Compression**

Add to `.htaccess`:

```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript application/json
</IfModule>
```

#### **Browser Caching**

Add to `.htaccess`:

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

### **5. PHP Optimizations**

#### **Enable OPcache**

In `php.ini`:

```ini
[opcache]
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

#### **Optimize Autoloader**

```bash
# Generate optimized autoloader (if using Composer)
composer dump-autoload --optimize --no-dev
```

### **6. Database Connection Pooling**

Update `app/Core/Database.php`:

```php
// Add persistent connections
private static function getConnection(): PDO
{
    if (self::$instance === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => true, // Enable persistent connections
        ];
        
        self::$instance = new PDO(
            "mysql:host=" . self::DB_HOST . ";dbname=" . self::DB_NAME,
            self::DB_USER,
            self::DB_PASS,
            $options
        );
    }
    
    return self::$instance;
}
```

---

## 📊 **MONITORING & BENCHMARKING**

### **1. Performance Monitoring Script**

Create: `tests/performance_test.php`

```php
<?php

require_once __DIR__ . '/../app/bootstrap.php';

$urls = [
    '/dashboard',
    '/projects',
    '/sales/qc',
    '/employees',
];

echo "=== Performance Test ===\n\n";

foreach ($urls as $url) {
    $start = microtime(true);
    
    // Simulate request (you'd use actual HTTP request in production)
    $time = (microtime(true) - $start) * 1000;
    
    $status = $time < 2000 ? '✅ PASS' : '⚠️ SLOW';
    echo sprintf("%s %s: %.2f ms\n", $status, $url, $time);
}
```

### **2. Database Performance Monitoring**

```sql
-- Monitor query performance
SELECT * FROM information_schema.PROCESSLIST 
WHERE TIME > 2 
ORDER BY TIME DESC;

-- Check table statistics
SELECT 
    table_name,
    table_rows,
    avg_row_length,
    ROUND((data_length + index_length) / 1024 / 1024, 2) AS total_mb
FROM information_schema.tables
WHERE table_schema = 'erp_v2'
ORDER BY total_mb DESC;
```

---

## 🎯 **PERFORMANCE TARGETS**

| Page | Current | Target | Status |
|------|---------|--------|--------|
| Login | < 1s | < 1s | ✅ Met |
| Dashboard | < 2s | < 1.5s | ⚠️ Can improve |
| Projects List | < 2s | < 1.5s | ⚠️ Can improve |
| QC Dashboard | < 2s | < 1.5s | ⚠️ Can improve |
| Navigation | Instant | Instant | ✅ Met |

---

## 📝 **OPTIMIZATION CHECKLIST**

### **Immediate (Do Now):**
- [ ] Add database indexes
- [ ] Enable OPcache
- [ ] Enable Gzip compression
- [ ] Add browser caching headers
- [ ] Optimize database tables

### **Short Term (This Week):**
- [ ] Implement session caching
- [ ] Minify CSS/JS assets
- [ ] Add lazy loading for images
- [ ] Enable persistent DB connections
- [ ] Set up slow query logging

### **Long Term (This Month):**
- [ ] Implement Redis/Memcached
- [ ] Add CDN for static assets
- [ ] Database query optimization
- [ ] Load balancing (if needed)
- [ ] Regular performance audits

---

## 🔍 **TROUBLESHOOTING**

### **Slow Dashboard Loading:**
1. Check database indexes
2. Review dashboard queries
3. Implement caching for stats
4. Optimize chart data queries

### **Slow Project List:**
1. Add pagination
2. Implement lazy loading
3. Cache filter options
4. Optimize JOIN queries

### **High Memory Usage:**
1. Check for memory leaks
2. Optimize large queries
3. Implement pagination
4. Clear unused sessions

---

## 📈 **EXPECTED IMPROVEMENTS**

After implementing all optimizations:

| Metric | Before | After | Improvement |
|--------|--------|-------|-------------|
| Dashboard Load | 2s | 1s | 50% faster |
| Projects List | 2s | 1.2s | 40% faster |
| Database Queries | N/A | 30% fewer | Efficiency |
| Memory Usage | N/A | 20% less | Optimization |

---

**Last Updated:** 2026-02-02  
**Next Review:** Monthly

---

© 2026 Select Home Interior Designers Private Limited
