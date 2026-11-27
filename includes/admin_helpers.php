<?php
/**
 * File with helper functions for the admin-side of the printing services
 */

/**
 * Check if current user has admin rights
 * 
 * @param string $role Required role (default: 'staff')
 * @return bool True if user has required role or higher
 */
function isAuthorized($role = 'staff') {
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    
    // If checking for staff rights, any admin has access
    if ($role == 'staff') {
        return true;
    }
    
    // If checking for admin rights, only admins have access
    if ($role == 'admin' && $_SESSION['admin_role'] == 'admin') {
        return true;
    }
    
    return false;
}

/**
 * Log admin actions to database
 * 
 * @param PDO $pdo Database connection
 * @param int $admin_id Admin ID
 * @param string $action Action performed
 * @param string $details Additional details
 * @return bool True on success, false on failure
 */
function logAdminAction($pdo, $admin_id, $action, $details = '') {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_logs (admin_id, action, details, ip_address) 
            VALUES (:admin_id, :action, :details, :ip)
        ");
        $ip = $_SERVER['REMOTE_ADDR'];
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        $stmt->bindParam(':ip', $ip);
        return $stmt->execute();
    } catch(PDOException $e) {
        // Silent failure, just return false
        return false;
    }
}

/**
 * Get dashboard statistics
 * 
 * @param PDO $pdo Database connection
 * @return array Statistics data
 */
function getDashboardStats($pdo) {
    $stats = [
        'total_orders' => 0,
        'pending_orders' => 0,
        'total_revenue' => 0,
        'total_users' => 0,
        'active_jobs' => 0
    ];
    
    try {
        // Total Orders
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
        $stats['total_orders'] = $stmt->fetch()['total'];
        
        // Pending Orders
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE order_status = 'pending'");
        $stats['pending_orders'] = $stmt->fetch()['total'];
        
        // Total Revenue
        $stmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'");
        $stats['total_revenue'] = $stmt->fetch()['total'] ?: 0;
        
        // Total Users
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = $stmt->fetch()['total'];
        
        // Active Print Jobs
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM print_jobs WHERE status = 'processing'");
        $stats['active_jobs'] = $stmt->fetch()['total'];
    } catch(PDOException $e) {
        // Silent failure, return default values
    }
    
    return $stats;
}

/**
 * Generate order status dropdown with selected option
 * 
 * @param string $currentStatus Currently selected status
 * @return string HTML dropdown
 */
function generateStatusDropdown($currentStatus) {
    $statuses = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled'
    ];
    
    $html = '<select name="order_status" style="padding: 5px; margin-right: 10px;">';
    
    foreach ($statuses as $value => $label) {
        $selected = ($currentStatus == $value) ? 'selected' : '';
        $html .= '<option value="' . $value . '" ' . $selected . '>' . $label . '</option>';
    }
    
    $html .= '</select>';
    
    return $html;
}

/**
 * Generate CSV export of data
 * 
 * @param array $data Array of data rows
 * @param array $headers Column headers
 * @param string $filename Output filename
 */
function exportCSV($data, $headers, $filename) {
    // Set headers for file download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    // Close output stream
    fclose($output);
    exit;
}

/**
 * Generate a date range filter for reports
 * 
 * @param string $startDate Start date (YYYY-MM-DD format)
 * @param string $endDate End date (YYYY-MM-DD format)
 * @return string SQL WHERE clause for date filtering
 */
function generateDateFilter($startDate, $endDate, $dateField = 'created_at') {
    if (empty($startDate) && empty($endDate)) {
        return '';
    }
    
    if (!empty($startDate) && empty($endDate)) {
        return "$dateField >= '$startDate'";
    }
    
    if (empty($startDate) && !empty($endDate)) {
        return "$dateField <= '$endDate 23:59:59'";
    }
    
    return "$dateField BETWEEN '$startDate' AND '$endDate 23:59:59'";
}

/**
 * Build SQL query with filters
 * 
 * @param string $baseQuery Base SQL query
 * @param array $filters Array of filter conditions
 * @return string Complete SQL query
 */
function buildFilteredQuery($baseQuery, $filters) {
    $query = $baseQuery;
    $whereAdded = false;
    
    if (strpos(strtolower($baseQuery), 'where') !== false) {
        $whereAdded = true;
    }
    
    foreach ($filters as $filter) {
        if (empty($filter)) {
            continue;
        }
        
        if (!$whereAdded) {
            $query .= ' WHERE ' . $filter;
            $whereAdded = true;
        } else {
            $query .= ' AND ' . $filter;
        }
    }
    
    return $query;
}

/**
 * Create an audit trail for data changes
 * 
 * @param PDO $pdo Database connection
 * @param string $table Table name
 * @param int $recordId Record ID
 * @param string $action Action performed (insert, update, delete)
 * @param array $oldData Old data (before change)
 * @param array $newData New data (after change)
 */
function createAuditTrail($pdo, $table, $recordId, $action, $oldData = [], $newData = []) {
    $admin_id = $_SESSION['admin_id'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_trail (admin_id, table_name, record_id, action, old_data, new_data) 
            VALUES (:admin_id, :table, :record_id, :action, :old_data, :new_data)
        ");
        
        $old = json_encode($oldData);
        $new = json_encode($newData);
        
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':table', $table);
        $stmt->bindParam(':record_id', $recordId);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':old_data', $old);
        $stmt->bindParam(':new_data', $new);
        $stmt->execute();
    } catch(PDOException $e) {
        // Silent failure
    }
}

/**
 * Generate SQL for inserting or updating a record
 * 
 * @param string $table Table name
 * @param array $data Associative array of column => value pairs
 * @param string $action 'insert' or 'update'
 * @param string $idColumn Primary key column name (for updates)
 * @param int $id Primary key value (for updates)
 * @return string SQL query
 */
function generateSQL($table, $data, $action = 'insert', $idColumn = '', $id = 0) {
    if ($action == 'insert') {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        return "INSERT INTO $table ($columns) VALUES ($placeholders)";
    } else {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "$column = :$column";
        }
        
        $setClause = implode(', ', $sets);
        
        return "UPDATE $table SET $setClause WHERE $idColumn = :id";
    }
}