<?php
// Database configuration for Home Fix
// Make sure XAMPP (Apache + MySQL) is running before using this file

date_default_timezone_set('Africa/Cairo');

$host = "localhost";
$username = "root";
$password = "";           // Default XAMPP MySQL password is empty
$database = "homefix_db";

// Create connection with safe exception handling for PHP 8.1+
try {
    $conn = mysqli_connect($host, $username, $password, $database);
} catch (mysqli_sql_exception $e) {
    die("<div style='font-family: system-ui, -apple-system, sans-serif; padding: 32px; max-width: 580px; margin: 50px auto; background: #ffffff; border: 1px solid #E2EAF2; border-radius: 16px; box-shadow: 0 10px 30px rgba(18,59,101,0.08); text-align: center;'>
            <div style='width: 48px; height: 48px; background: #fee2e2; color: #dc2626; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 24px;'>⚠️</div>
            <h2 style='color: #123B65; font-size: 22px; margin-bottom: 8px;'>Database Offline or Not Found</h2>
            <p style='color: #5A6D85; font-size: 14px; line-height: 1.6; margin-bottom: 16px;'>HomeFix could not connect to MySQL database <strong>{$database}</strong>. Please make sure MySQL is started in your XAMPP Control Panel and the setup script in <code>sql/setup.sql</code> has been imported.</p>
            <div style='background: #f8fafc; border: 1px solid #e2eaf2; border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #dc2626; text-align: left; word-break: break-all;'>
                " . htmlspecialchars($e->getMessage()) . "
            </div>
            <div style='margin-top: 24px;'>
                <a href='../index.php' style='display: inline-block; padding: 10px 20px; background: #123B65; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600;'>&larr; Return to Homepage</a>
            </div>
         </div>");
}

// Fallback check
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set connection charset
mysqli_set_charset($conn, 'utf8mb4');
?>