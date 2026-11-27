<?php
/**
 * Configuration settings for the printing services system
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'printing_services');
define('DB_USER', 'postgres');
define('DB_PASSWORD', '123'); // Change this to your PostgreSQL password

// Application settings
define('APP_NAME', 'PrintHub');
define('APP_URL', 'http://localhost/printing_services');
define('ADMIN_EMAIL', 'admin@printhub.com');

// File upload settings
define('UPLOAD_DIR', '../uploads/files/');
define('MAX_FILE_SIZE', 10485760); // 10MB
define('ALLOWED_FILE_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/gif',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);

// Payment settings (for demo purposes)
define('PAYMENT_METHODS', [
    'credit_card' => 'Credit Card',
    'paypal' => 'PayPal',
    'bank_transfer' => 'Bank Transfer'
]);

// Order statuses
define('ORDER_STATUSES', [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled'
]);

// Print job statuses
define('JOB_STATUSES', [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled'
]);

// Session timeout in seconds (30 minutes)
define('SESSION_TIMEOUT', 1800);

// Error reporting
// In development: E_ALL
// In production: 0
define('ERROR_REPORTING', E_ALL);

// Set error reporting level
error_reporting(ERROR_REPORTING);

// Set default timezone
date_default_timezone_set('UTC');

// Include helper functions
require_once 'helpers.php';