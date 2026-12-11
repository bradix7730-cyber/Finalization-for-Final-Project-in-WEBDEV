BUDGET WISE PH - PHP AUTHENTICATION FIX
======================================

Included:
- login.php
- register.php
- forgot-password.php
- reset-password.php (needed to complete the reset-link flow)
- logout.php
- config.php
- database.sql
- login.html (corrected forgot-password page link)

1) BACK UP YOUR EXISTING PROJECT FIRST.

2) Copy all PHP files and config.php into the SAME folder as:
   home.html, login.html, register.html, forgortpassword.html, dashboard.html.

3) Create/import the database:
   - Open phpMyAdmin.
   - Import database.sql.
   - It creates database "budgetwise_ph" and the users/password_resets tables.

4) Edit config.php:
   DB_HOST, DB_NAME, DB_USER, DB_PASS
   APP_BASE_URL (must point to the folder containing these files)
   MAIL_FROM (an email address on your domain)

5) Run through a PHP server:
   - XAMPP: put the project folder inside htdocs, start Apache + MySQL.
   - Open http://localhost/BudgetWisePH/login.html
   - Do not open the HTML files by double-clicking file://; PHP requires a server.

6) Test:
   - Register a new account.
   - Log in using the registered email and password.
   - Forgot Password requires the server to be configured to send email.
     PHP mail() is not automatically configured in many XAMPP installations.
     For production, configure authenticated SMTP through your hosting provider.
   - Open the reset link from the email and set a new password.

IMPORTANT NOTES:
- Passwords are stored using PHP password_hash(), never as plain text.
- SQL uses prepared statements.
- This package expects MySQL/MariaDB and PHP 7.4+ (PHP 8.1+ recommended).
- The existing dashboard.html uses browser localStorage for budget/transaction data.
  These authentication PHP files do not yet migrate dashboard data into MySQL
  or make the dashboard user-specific. That is a separate backend integration.
- To protect dashboard access, change dashboard.html to dashboard.php and add
  this at the very top before any HTML:
      <?php
      require_once __DIR__ . '/config.php';
      if (empty($_SESSION['user_id'])) { header('Location: login.html'); exit; }
      ?>
  Then update the successful login redirect in login.php to dashboard.php.
- Never publish real database passwords or mail credentials in a public repository.