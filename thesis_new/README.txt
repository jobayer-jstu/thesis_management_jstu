==========================================
  THESIS HUB - PHP Version
  Academic Thesis Management System
==========================================

REQUIREMENTS
------------
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache or Nginx with mod_rewrite (for XAMPP/cPanel)

SETUP INSTRUCTIONS
------------------

STEP 1 — Create the database
  a) Open phpMyAdmin (or MySQL CLI)
  b) Run the contents of: db/schema.sql
     This creates all tables and inserts demo data.

STEP 2 — Configure database connection
  a) Open config.php
  b) Update these constants:
       define('DB_HOST', 'localhost');
       define('DB_NAME', 'thesis_hub');
       define('DB_USER', 'root');      ← your MySQL username
       define('DB_PASS', '');          ← your MySQL password

STEP 3 — Upload files
  Upload ALL files to your web server's root folder (e.g. public_html/ on cPanel,
  or htdocs/ on XAMPP).

STEP 4 — Open in browser
  Navigate to: http://localhost/  (or your domain)

DEMO ACCOUNTS
-------------
All passwords are:  password

  Admin   → admin@thesis.edu
  Teacher → teacher@thesis.edu
  Student → student@thesis.edu

FILE STRUCTURE
--------------
  index.php          Login page
  logout.php         Logout
  dashboard.php      Dashboard (all roles)
  theses.php         Thesis list + create
  thesis_detail.php  Thesis detail with submissions and source code
  my_theses.php      Student's own theses
  submit_thesis.php  Student thesis submission form
  submissions.php    Submission review (teacher/admin)
  deadlines.php      Deadline management (teacher/admin creates; all view)
  sourcecode.php     Source code repository (all roles upload)
  research.php       Research materials (video links, notes, datasets)
  publications.php   Publications (admin adds; all view)
  users.php          User management (admin only)
  config.php         Database config + helper functions
  style.css          Custom styles
  includes/
    header.php       Navigation bar
    footer.php       Footer + scripts
  db/
    schema.sql       Database schema + seed data

ROLE PERMISSIONS
----------------
  Admin:   Everything + Add publications + User management
  Teacher: Manage deadlines + Review submissions + Upload research/code
  Student: Submit theses + Upload research/code + View all

NOTE
----
  This system stores passwords using PHP's password_hash() with bcrypt.
  All SQL queries use PDO prepared statements to prevent SQL injection.
