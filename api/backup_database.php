<?php
// api/backup_database.php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    die('Access denied');
}

try {
    // Database configuration
    $dbHost = 'localhost';
    $dbUser = 'root'; // Change to your DB username
    $dbPass = ''; // Change to your DB password
    $dbName = 'fittrack'; // Change to your DB name
    
    $timestamp = date('Y-m-d_H-i-s');
    $backupFile = sys_get_temp_dir() . '/FitTrack_Backup_' . $timestamp . '.sql';
    
    // mysqldump command
    $command = sprintf(
        'mysqldump --user=%s --password=%s --host=%s %s > %s',
        escapeshellarg($dbUser),
        escapeshellarg($dbPass),
        escapeshellarg($dbHost),
        escapeshellarg($dbName),
        escapeshellarg($backupFile)
    );
    
    // For Windows XAMPP, use full path
    $mysqldumpPath = 'C:\\xampp\\mysql\\bin\\mysqldump.exe'; // Adjust if needed
    
    if (file_exists($mysqldumpPath)) {
        $command = sprintf(
            '"%s" --user=%s --password=%s --host=%s %s > %s',
            $mysqldumpPath,
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbHost),
            escapeshellarg($dbName),
            escapeshellarg($backupFile)
        );
    }
    
    // Execute backup
    exec($command, $output, $result);
    
    if ($result !== 0 || !file_exists($backupFile) || filesize($backupFile) === 0) {
        // Fallback: PHP-based backup
        createPHPBackup($conn, $backupFile, $dbName);
    }
    
    // Check if backup was created
    if (!file_exists($backupFile)) {
        throw new Exception("Backup file could not be created");
    }
    
    // Send file to browser
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="FitTrack_Backup_' . $timestamp . '.sql"');
    header('Content-Length: ' . filesize($backupFile));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: public');
    
    readfile($backupFile);
    
    // Clean up
    unlink($backupFile);
    
    exit;
    
} catch (Exception $e) {
    error_log("Backup error: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Backup failed: ' . $e->getMessage()
    ]);
    exit;
}

// Fallback PHP-based backup function
function createPHPBackup($conn, $filename, $dbName) {
    $output = "-- FitTrack Database Backup\n";
    $output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $output .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $output .= "SET time_zone = \"+00:00\";\n\n";
    $output .= "CREATE DATABASE IF NOT EXISTS `$dbName`;\n";
    $output .= "USE `$dbName`;\n\n";
    
    // Get all tables
    $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        // Drop table statement
        $output .= "DROP TABLE IF EXISTS `$table`;\n";
        
        // Create table statement
        $createTable = $conn->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        $output .= $createTable['Create Table'] . ";\n\n";
        
        // Insert data
        $rows = $conn->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $values = array_map(function($value) use ($conn) {
                    return $value === null ? 'NULL' : $conn->quote($value);
                }, array_values($row));
                
                $output .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
            }
            $output .= "\n";
        }
    }
    
    file_put_contents($filename, $output);
}
?>