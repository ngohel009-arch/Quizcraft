<?php
/**
 * QuizCraft - Database Connection (MySQLi)
 * ----------------------------------------
 * Default values match a standard XAMPP installation.
 * Change DB_USER / DB_PASS here if your MySQL uses different credentials.
 */

// Explicitly set default timezone for all application queries and operations
require_once __DIR__ . '/app.php';

define('DB_HOST', qc_env('QC_DB_HOST', 'localhost'));
define('DB_USER', qc_env('QC_DB_USER', 'root'));
define('DB_PASS', qc_env('QC_DB_PASS', ''));
define('DB_NAME', qc_env('QC_DB_NAME', 'quiz_db'));
define('DB_PORT', (int) qc_env('QC_DB_PORT', '3306'));

define('APP_NAME', 'QuizCraft');
define('APP_TAGLINE', 'Online Quiz Management System');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '" . date('P') . "'");
 } catch (mysqli_sql_exception $e) {
    throw new RuntimeException('Database connection failed. Check configuration and database import.', 0, $e);
}
