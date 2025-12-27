<?php
/**
 * UMS - File Upload Handler
 * Handles secure file uploads for notes, assignments, etc.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Auth.php';

class FileUploader {
    private $uploadDir;
    private $allowedTypes;
    private $maxSize;
    private $errors = [];
    
    public function __construct($type = 'notes') {
        $basePath = __DIR__ . '/../uploads/';
        
        switch ($type) {
            case 'notes':
                $this->uploadDir = $basePath . 'notes/';
                $this->allowedTypes = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'];
                $this->maxSize = 10 * 1024 * 1024; // 10MB
                break;
            case 'assignments':
                $this->uploadDir = $basePath . 'assignments/';
                $this->allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'zip', 'rar', 'java', 'py', 'cpp', 'c'];
                $this->maxSize = 5 * 1024 * 1024; // 5MB
                break;
            case 'images':
                $this->uploadDir = $basePath . 'images/';
                $this->allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $this->maxSize = 2 * 1024 * 1024; // 2MB
                break;
            default:
                $this->uploadDir = $basePath . 'misc/';
                $this->allowedTypes = ['pdf', 'doc', 'docx', 'txt'];
                $this->maxSize = 5 * 1024 * 1024;
        }
        
        // Create directory if it doesn't exist
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }
    
    public function upload($file) {
        // Reset errors
        $this->errors = [];
        
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            $this->errors[] = 'No file uploaded';
            return false;
        }
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->getUploadErrorMessage($file['error']);
            return false;
        }
        
        // Validate file size
        if ($file['size'] > $this->maxSize) {
            $this->errors[] = 'File size exceeds maximum allowed (' . ($this->maxSize / 1024 / 1024) . 'MB)';
            return false;
        }
        
        // Validate file type
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedTypes)) {
            $this->errors[] = 'File type not allowed. Allowed types: ' . implode(', ', $this->allowedTypes);
            return false;
        }
        
        // Generate unique filename
        $newFilename = $this->generateFilename($file['name'], $extension);
        $destination = $this->uploadDir . $newFilename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $this->errors[] = 'Failed to save file';
            return false;
        }
        
        return [
            'filename' => $newFilename,
            'original_name' => $file['name'],
            'path' => $destination,
            'url' => SITE_URL . '/uploads/' . basename(dirname($destination)) . '/' . $newFilename,
            'size' => $file['size'],
            'extension' => $extension
        ];
    }
    
    private function generateFilename($originalName, $extension) {
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '', $baseName);
        $baseName = substr($baseName, 0, 50);
        
        return $baseName . '_' . uniqid() . '_' . time() . '.' . $extension;
    }
    
    private function getUploadErrorMessage($errorCode) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        
        return $errors[$errorCode] ?? 'Unknown upload error';
    }
    
    public function delete($filename) {
        $filepath = $this->uploadDir . $filename;
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }
    
    public function getErrors() {
        return $this->errors;
    }
    
    public function formatFileSize($bytes) {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
}
