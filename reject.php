<?php
require 'includes/db.php';
require 'includes/auth.php';

// Nur Admins dürfen ablehnen
if (!isAdmin()) {
    http_response_code(403);
    exit('Zugriff verweigert.');
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Keine ID angegeben.');
}

$id = (int)$_GET['id'];

// Dateiinformationen holen
$stmt = $pdo->prepare("SELECT filename FROM images WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();

if ($file) {
    // Datei löschen
    $path = __DIR__ . '/img/' . $file['filename'];
    if (file_exists($path)) {
        unlink($path);
    }
    
    // Datenbankeintrag löschen
    $stmt = $pdo->prepare("DELETE FROM images WHERE id = ?");
    $stmt->execute([$id]);
}

// Optional: Benachrichtigung an den User senden

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'admin.php'));
exit();