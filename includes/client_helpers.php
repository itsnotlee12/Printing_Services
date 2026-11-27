<?php
/**
 * File with helper functions for the client-side of the printing services
 */

/**
 * Format price with currency symbol
 * 
 * @param float $price The price to format
 * @return string Formatted price with currency symbol
 */
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

/**
 * Get human-readable file size
 * 
 * @param int $size Size in bytes
 * @return string Human-readable size
 */
function formatFileSize($size) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $i = 0;
    while ($size >= 1024 && $i < 4) {
        $size /= 1024;
        $i++;
    }
    return round($size, 2) . ' ' . $units[$i];
}

/**
 * Generate a truncated version of text with ellipsis
 * 
 * @param string $text The text to truncate
 * @param int $length The maximum length
 * @return string Truncated text
 */
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . '...';
}

/**
 * Generate CSS class for order status
 * 
 * @param string $status The order status
 * @return string CSS class name
 */
function getStatusClass($status) {
    switch (strtolower($status)) {
        case 'pending':
            return 'status-pending';
        case 'processing':
            return 'status-processing';
        case 'completed':
            return 'status-completed';
        case 'cancelled':
            return 'status-cancelled';
        default:
            return '';
    }
}

/**
 * Check if a file type is allowed for upload
 * 
 * @param string $fileType MIME type of the file
 * @return bool True if allowed, false otherwise
 */
function isAllowedFileType($fileType) {
    $allowedTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    return in_array($fileType, $allowedTypes);
}

/**
 * Generate a secure random filename
 * 
 * @param string $originalName Original filename
 * @param int $userId User ID
 * @return string New secure filename
 */
function generateSecureFilename($originalName, $userId) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    return uniqid() . '_' . $userId . '.' . $extension;
}

/**
 * Get time elapsed string (e.g., "2 days ago")
 *
 * @param string $datetime Date/time string
 * @return string Time elapsed string
 */
function timeElapsed($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$string) {
        return 'just now';
    }
    
    $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

/**
 * Generate pagination links
 * 
 * @param int $totalItems Total number of items
 * @param int $itemsPerPage Number of items per page
 * @param int $currentPage Current page number
 * @param string $url Base URL for pagination links
 * @return string HTML pagination links
 */
function generatePagination($totalItems, $itemsPerPage, $currentPage, $url) {
    if ($totalItems <= $itemsPerPage) {
        return '';
    }
    
    $totalPages = ceil($totalItems / $itemsPerPage);
    
    $html = '<div class="pagination" style="text-align: center; margin: 20px 0;">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="' . $url . '?page=' . ($currentPage - 1) . '" class="pagination-link">&laquo; Previous</a>';
    } else {
        $html .= '<span class="pagination-link disabled">&laquo; Previous</span>';
    }
    
    // Page numbers
    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);
    
    if ($startPage > 1) {
        $html .= '<a href="' . $url . '?page=1" class="pagination-link">1</a>';
        if ($startPage > 2) {
            $html .= '<span class="pagination-ellipsis">...</span>';
        }
    }
    
    for ($i = $startPage; $i <= $endPage; $i++) {
        if ($i == $currentPage) {
            $html .= '<span class="pagination-link current">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $url . '?page=' . $i . '" class="pagination-link">' . $i . '</a>';
        }
    }
    
    if ($endPage < $totalPages) {
        if ($endPage < $totalPages - 1) {
            $html .= '<span class="pagination-ellipsis">...</span>';
        }
        $html .= '<a href="' . $url . '?page=' . $totalPages . '" class="pagination-link">' . $totalPages . '</a>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $url . '?page=' . ($currentPage + 1) . '" class="pagination-link">Next &raquo;</a>';
    } else {
        $html .= '<span class="pagination-link disabled">Next &raquo;</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Sanitize user input
 * 
 * @param string $input User input to sanitize
 * @return string Sanitized input
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}