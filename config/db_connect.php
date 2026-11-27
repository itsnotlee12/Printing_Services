<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load environment variables from .env file if it exists
$envFile = file_exists(__DIR__ . '/.env') ? __DIR__ . '/.env' : (file_exists(__DIR__ . '/../.env') ? __DIR__ . '/../.env' : null);
if ($envFile !== null) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue; // Skip comments and malformed lines
        }
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

// Database connection configuration
$host = $_ENV['DB_HOST'] ?? "localhost";
$dbname = $_ENV['DB_NAME'] ?? "printing_services";
$user = $_ENV['DB_USER'] ?? "postgres";
$password = $_ENV['DB_PASSWORD'] ?? ""; // Set DB_PASSWORD in config/.env or .env

// Email configuration - loaded from environment variables (.env)
$_ENV['SMTP_HOST'] = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
$_ENV['SMTP_PORT'] = $_ENV['SMTP_PORT'] ?? '587';
$_ENV['SMTP_USERNAME'] = $_ENV['SMTP_USERNAME'] ?? ''; // Set SMTP_USERNAME in config/.env or .env
$_ENV['SMTP_PASSWORD'] = $_ENV['SMTP_PASSWORD'] ?? ''; // Set SMTP_PASSWORD in config/.env or .env
$_ENV['SMTP_FROM_EMAIL'] = $_ENV['SMTP_FROM_EMAIL'] ?? 'noreply@yourstore.com';
$_ENV['SMTP_FROM_NAME'] = $_ENV['SMTP_FROM_NAME'] ?? 'Printing Services';
$_ENV['SMTP_REPLY_TO'] = $_ENV['SMTP_REPLY_TO'] ?? 'printingservices@yourstore.com';

// Establish database connection
try {
    $pdo = new PDO("pgsql:host=$host;dbname=$dbname", $user, $password);
    
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Set timezone for database operations
    $pdo->exec("SET timezone = 'Asia/Manila'");
    
} catch(PDOException $e) {
    // Log the error instead of displaying it to users
    error_log("Database connection failed: " . $e->getMessage());
    
    // Display a user-friendly message
    if (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') {
        die("Database connection failed: " . $e->getMessage());
    } else {
        die("Sorry, we're experiencing technical difficulties. Please try again later.");
    }
}

// Helper function to get environment variable with fallback
function env($key, $default = null) {
    return $_ENV[$key] ?? $default;
}

// Helper function for secure email configuration
function getEmailConfig() {
    return [
        'host' => env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => env('SMTP_PORT', 587),
        'username' => env('SMTP_USERNAME'),
        'password' => env('SMTP_PASSWORD'),
        'from_email' => env('SMTP_FROM_EMAIL', 'noreply@yourstore.com'),
        'from_name' => env('SMTP_FROM_NAME', 'Your Store Name'),
        'reply_to' => env('SMTP_REPLY_TO', 'info@yourstore.com'),
        'encryption' => env('SMTP_ENCRYPTION', 'tls')
    ];
}
?>