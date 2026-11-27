<?php
/**
 * File Upload Handler Class
 * 
 * Handles file uploads, validation, and storage for the printing services
 */
class FileUploader {
    private $allowedTypes;
    private $maxFileSize;
    private $uploadDir;
    private $errors = [];
    
    /**
     * Constructor
     * 
     * @param string $uploadDir Directory to store uploaded files
     * @param array $allowedTypes Array of allowed MIME types
     * @param int $maxFileSize Maximum file size in bytes (default: 10MB)
     */
    public function __construct($uploadDir = '../uploads/files/', $allowedTypes = [], $maxFileSize = 10485760) {
        // Set default allowed types if not provided
        if (empty($allowedTypes)) {
            $this->allowedTypes = [
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/gif',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];
        } else {
            $this->allowedTypes = $allowedTypes;
        }
        
        $this->maxFileSize = $maxFileSize;
        $this->uploadDir = $uploadDir;
        
        // Create upload directory if it doesn't exist
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }
    
    /**
     * Upload a file
     * 
     * @param array $file File from $_FILES array
     * @param int $userId User ID for filename generation
     * @return array|bool Array with file info on success, false on failure
     */
    public function upload($file, $userId) {
        // Check for errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->setErrorByCode($file['error']);
            return false;
        }
        
        // Validate file size
        if ($file['size'] > $this->maxFileSize) {
            $this->errors[] = "File size exceeds the maximum allowed size (" . $this->formatSize($this->maxFileSize) . ").";
            return false;
        }
        
        // Validate file type
        if (!in_array($file['type'], $this->allowedTypes)) {
            $this->errors[] = "Invalid file type. Allowed types: PDF, JPEG, PNG, GIF, DOC, DOCX";
            return false;
        }
        
        // Generate secure filename
        $fileName = $file['name'];
        $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);
        $uniqueName = uniqid() . '_' . $userId . '.' . $fileExt;
        $uploadPath = $this->uploadDir . $uniqueName;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return [
                'original_name' => $fileName,
                'file_path' => $uploadPath,
                'file_type' => $file['type'],
                'file_size' => $file['size'],
                'unique_name' => $uniqueName
            ];
        } else {
            $this->errors[] = "Failed to move uploaded file.";
            return false;
        }
    }
    
    /**
     * Get upload errors
     * 
     * @return array Array of error messages
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Format file size to human readable
     * 
     * @param int $size Size in bytes
     * @return string Human-readable size
     */
    private function formatSize($size) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($size >= 1024 && $i < 4) {
            $size /= 1024;
            $i++;
        }
        return round($size, 2) . ' ' . $units[$i];
    }
    
    /**
     * Set error message based on PHP upload error code
     * 
     * @param int $code PHP upload error code
     */
    private function setErrorByCode($code) {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $this->errors[] = "The file is too large.";
                break;
            case UPLOAD_ERR_PARTIAL:
                $this->errors[] = "The file was only partially uploaded.";
                break;
            case UPLOAD_ERR_NO_FILE:
                $this->errors[] = "No file was uploaded.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $this->errors[] = "Missing a temporary folder.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $this->errors[] = "Failed to write file to disk.";
                break;
            case UPLOAD_ERR_EXTENSION:
                $this->errors[] = "A PHP extension stopped the file upload.";
                break;
            default:
                $this->errors[] = "Unknown upload error.";
        }
    }
    
    /**
     * Delete a file
     * 
     * @param string $filePath Path to the file
     * @return bool True on success, false on failure
     */
    public function deleteFile($filePath) {
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        return false;
    }
    
    /**
     * Check if file exists
     * 
     * @param string $filePath Path to the file
     * @return bool True if file exists, false otherwise
     */
    public function fileExists($filePath) {
        return file_exists($filePath);
    }
    
    /**
     * Get file extension
     * 
     * @param string $fileName Filename
     * @return string File extension
     */
    public function getFileExtension($fileName) {
        return strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    }
    
    /**
     * Check if file is an image
     * 
     * @param string $fileType MIME type
     * @return bool True if file is an image, false otherwise
     */
    public function isImage($fileType) {
        return in_array($fileType, ['image/jpeg', 'image/png', 'image/gif']);
    }
}