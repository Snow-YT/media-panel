<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user']) || !isset($_POST['id'])) {
    header("Location: dashboard.php");
    exit();
}

$user = $_SESSION['user'];
$imageId = (int)$_POST['id'];

// Transaktion starten
$pdo->beginTransaction();

try {
    // Bilddaten holen inkl. Größe
    $stmt = $pdo->prepare("SELECT filename, size FROM images WHERE id = ? AND user_id = (SELECT id FROM users WHERE discord_id = ?)");
    $stmt->execute([$imageId, $user['discord_id']]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($image) {
        // Bilddatei löschen
        $filePath = __DIR__ . '/img/' . $image['filename'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Datenbankeintrag löschen
        $stmt = $pdo->prepare("DELETE FROM images WHERE id = ? AND user_id = (SELECT id FROM users WHERE discord_id = ?)");
        $stmt->execute([$imageId, $user['discord_id']]);

        // Speicherverbrauch aktualisieren
        $stmt = $pdo->prepare("UPDATE users SET storage_used = storage_used - ? WHERE discord_id = ?");
        $stmt->execute([$image['size'], $user['discord_id']]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    exit("Fehler beim Löschen: " . $e->getMessage());
}

header("Location: dashboard.php");
exit();