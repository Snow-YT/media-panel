<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user'])) {
    // Speichere die Ziel-URL für die Rückkehr nach der Anmeldung
    $_SESSION['return_to_comment'] = $_SERVER['HTTP_REFERER'] ?? 'login.php';
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['image_token']) && isset($_POST['comment'])) {
    $user = $_SESSION['user'];
    $image_token = $_POST['image_token'];
    $comment = trim($_POST['comment']);
    
    if (empty($comment)) {
        $_SESSION['error'] = "Kommentar darf nicht leer sein.";
        header("Location: data.php?img=" . $image_token);
        exit();
    }
    
    if (strlen($comment) > 500) {
        $_SESSION['error'] = "Kommentar darf maximal 500 Zeichen lang sein.";
        header("Location: data.php?img=" . $image_token);
        exit();
    }
    
    try {
        // Prüfen ob Kommentare für dieses Bild aktiviert sind
        $stmt = $pdo->prepare("SELECT id, comments_enabled FROM images WHERE token = ?");
        $stmt->execute([$image_token]);
        $image = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$image) {
            $_SESSION['error'] = "Bild nicht gefunden.";
            header("Location: data.php?img=" . $image_token);
            exit();
        }
        
        if (!$image['comments_enabled']) {
            $_SESSION['error'] = "Kommentare sind für dieses Bild deaktiviert.";
            header("Location: data.php?img=" . $image_token);
            exit();
        }
        
        // User-ID holen
        $stmt = $pdo->prepare("SELECT id FROM users WHERE discord_id = ?");
        $stmt->execute([$user['discord_id']]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userData) {
            $_SESSION['error'] = "Benutzer nicht gefunden.";
            header("Location: data.php?img=" . $image_token);
            exit();
        }
        
        // Kommentar speichern
        $stmt = $pdo->prepare("INSERT INTO comments (image_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$image['id'], $userData['id'], $comment]);
        
        $_SESSION['success'] = "Kommentar erfolgreich hinzugefügt.";
        header("Location: data.php?img=" . $image_token);
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Datenbankfehler: " . $e->getMessage();
        header("Location: data.php?img=" . $image_token);
        exit();
    }
} else {
    header("Location: login.php");
    exit();
}