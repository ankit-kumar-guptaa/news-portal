<?php
/**
 * Site Configuration
 * All settings without environment variables
 */

// Site Settings
define('SITE_NAME', 'NewsPortal');
define('SITE_DESCRIPTION', 'Your trusted source for latest news and updates');
define('SITE_URL', 'http://localhost/news-portal');
define('ADMIN_EMAIL', 'admin@newsportal.com');

// Database Settings (Direct Configuration)
define('DB_HOST', 'localhost');
define('DB_NAME', 'newsportal');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default - empty password

// Upload Settings
define('UPLOAD_PATH', 'assets/images/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// Pagination Settings
define('NEWS_PER_PAGE', 12);
define('ADMIN_RECORDS_PER_PAGE', 20);

// Session Settings
define('SESSION_TIMEOUT', 3600); // 1 hour

// Security Settings
define('ADMIN_SESSION_NAME', 'admin_session');
define('CSRF_TOKEN_NAME', 'csrf_token');

// Email Settings (Optional - for contact forms)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-password');

// Social Media Links
define('FACEBOOK_URL', '#');
define('TWITTER_URL', '#');
define('INSTAGRAM_URL', '#');
define('YOUTUBE_URL', '#');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Auto-load required files
require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

// Test database connection on config load
try {
    $testDb = new Database();
    $testConn = $testDb->connect();
    // Connection successful - no action needed
} catch(Exception $e) {
    // Show user-friendly error message
    $dbConfig = $testDb->getConfig();
    echo '<div style="background: #f8d7da; color: #721c24; padding: 20px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px; font-family: Arial;">
            <h3>Database Connection Error</h3>
            <p><strong>Please check your database configuration:</strong></p>
            <ul>
                <li>Host: ' . $dbConfig['host'] . '</li>
                <li>Database: ' . $dbConfig['database'] . '</li>
                <li>Username: ' . $dbConfig['username'] . '</li>
            </ul>
            <p><strong>Make sure:</strong></p>
            <ol>
                <li>XAMPP is running (Apache + MySQL)</li>
                <li>Database "newsportal" exists in phpMyAdmin</li>
                <li>SQL file has been imported</li>
            </ol>
            <p><em>Error: ' . $e->getMessage() . '</em></p>
          </div>';
}
?>
