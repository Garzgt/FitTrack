<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? 0;
$download = isset($_GET['download']);

try {
    $stmt = $conn->prepare("SELECT qr_image, mime_type, image_name FROM qr_codes WHERE id = ?");
    $stmt->execute([$id]);
    $qr = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$qr) {
        header('HTTP/1.0 404 Not Found');
        exit('QR code not found');
    }
    
    header('Content-Type: ' . $qr['mime_type']);
    
    if ($download) {
        header('Content-Disposition: attachment; filename="' . $qr['image_name'] . '"');
    } else {
        header('Content-Disposition: inline');
    }
    
    echo $qr['qr_image'];
    
} catch (Exception $e) {
    header('HTTP/1.0 500 Internal Server Error');
    exit('Error retrieving QR code');
}