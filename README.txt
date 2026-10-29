BIZPERMIT KENYA - Licensing and Compliance Management System
============================================================
Stack: HTML, CSS, JavaScript, PHP (7.4 or newer), MySQL/MariaDB, XAMPP

HOW TO RUN (Windows XAMPP)
1. Copy the whole "bizpermit" folder into  C:\xampp\htdocs\
2. Open the XAMPP Control Panel and START "Apache" and "MySQL".
3. Open http://localhost/phpmyadmin  ->  "Import" tab  ->  choose database.sql  ->  Go.
   (optional) Import sample_data.sql the same way to get demo records.
4. Open  http://localhost/bizpermit/

LOGINS
  Administrator (Admin Login tab):  admin@bizpermit.co.ke   /  Admin@123
  Demo business owner (only if you imported sample_data.sql):  owner@example.com  /  Owner@123
  Or click "Create an account" to register a new business owner.

If your MySQL root user has a password, or you used another database name, edit the
DB_ lines at the top of config.php.

FOLDER GUIDE
  index.php               login page (Business / Admin tabs)
  register.php            business owner registration
  account.php             change name / password (both roles)
  config.php              settings + database connection
  database.sql            tables + starter data (admin, authorities, licence types)
  sample_data.sql         optional demo data
  style.css, script.js    your original design/JS (extended)   app.js = helpers for inner pages
  owner/                  business owner pages
  admin/                  administrator pages
  includes/               shared header, footer, helper functions
  uploads/                stored documents (blocked from direct browsing)
