<?php
require 'includes/db.php';
require 'includes/auth.php';

// Nur Admins dürfen freigeben
if (!isAdmin()) {
    http_response_code(403);
    exit('Zugriff verweigert.');
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Keine ID angegeben.');
}

$id = (int)$_GET['id'];

// Datei freigeben
$stmt = $pdo->prepare("UPDATE images SET is_approved = TRUE WHERE id = ?");
$stmt->execute([$id]);

// Optional: Benachrichtigung an den User senden

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'admin.php'));
exit();