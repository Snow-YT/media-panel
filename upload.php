<?php
require 'includes/db.php';
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];

$stmt = $pdo->prepare("SELECT id, storage_limit, storage_used FROM users WHERE discord_id = ?");
$stmt->execute([$user['discord_id']]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    exit("Benutzer nicht gefunden.");
}

$user_id = $userData['id'];
$storage_limit = $userData['storage_limit'];
$storage_used = $userData['storage_used'];

// Kategorien aus der Datenbank holen
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_FILES['image'])) {
    $file = $_FILES['image'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 
            'application/zip',
            'application/java-archive',
            'application/x-java-archive',
            'audio/mpeg', 'audio/mp3', 'audio/wav',
            'video/mp4', 'video/mpeg', 'video/quicktime', 'video/webm'
        ];

        $fileType = mime_content_type($file['tmp_name']);
        $originalExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Debug-Ausgabe (kann später entfernt werden)
        error_log("Upload-Debug: Dateiname: " . $file['name'] . ", MIME-Type: " . $fileType . ", Extension: " . $originalExt);
        
        // Zusätzliche Prüfung basierend auf Dateiendung für Java-Archive
        $isJavaByExt = ($originalExt === 'jar');
        
        if (!in_array($fileType, $allowedTypes) && !$isJavaByExt) {
            $_SESSION['error'] = "Nur Bilder, Audio, Video und ZIP-Dateien sind erlaubt! Erhalten: " . $fileType;
            header("Location: dashboard.php");
            exit();
        }
        
        // Prüfe Speicherlimit
        if ($storage_used + $file['size'] > $storage_limit) {
            $_SESSION['error'] = "Upload fehlgeschlagen: Speicherlimit erreicht!";
            header("Location: dashboard.php");
            exit();
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $isZip = ($fileType === 'application/zip');
        $isJava = ($fileType === 'application/java-archive' || $fileType === 'application/x-java-archive' || $originalExt === 'jar');
        $isAudio = strpos($fileType, 'audio/') === 0;
        $isVideo = strpos($fileType, 'video/') === 0;

        // Für ZIP und Java-Archive: Originalname + Random-String
        if ($isZip || $isJava) {
            $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
            
            // Generiere zufällige Kombination aus Zahlen (inkl. 6) und Buchstaben
            $randomString = '';
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
            $charactersLength = strlen($characters);
            
            // Füge 8 zufällige Zeichen hinzu
            for ($i = 0; $i < 8; $i++) {
                $randomString .= $characters[rand(0, $charactersLength - 1)];
            }
            
            $filename = $originalName . '_' . $randomString . '.' . $ext;
            
            // Sicherstellen, dass der Dateiname eindeutig ist
            while (file_exists(__DIR__ . '/img/' . $filename)) {
                $randomString = '';
                for ($i = 0; $i < 8; $i++) {
                    $randomString .= $characters[rand(0, $charactersLength - 1)];
                }
                $filename = $originalName . '_' . $randomString . '.' . $ext;
            }
        } else {
            // Für andere Dateien: Zufälliger Dateiname
            $filename = uniqid() . '.' . $ext;
        }

        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/img/' . $filename)) {
            exit("Fehler beim Verschieben der Datei.");
        }

        try {
            $token = bin2hex(random_bytes(16));
        } catch (Exception $e) {
            $token = uniqid();
        }

        // Formular-Daten lesen
        $comments_enabled = isset($_POST['comments_enabled']) ? 1 : 0;
        $is_public = isset($_POST['is_public']) && $_POST['is_public'] == '1' ? 1 : 0;
        
        // Kategorie automatisch basierend auf Dateityp bestimmen
        $category = 'Sonstige'; // Standardwert

        if (strpos($fileType, 'image/') === 0) {
            $category = 'Bilder';
        } elseif (strpos($fileType, 'video/') === 0) {
            $category = 'Videos';
        } elseif (strpos($fileType, 'audio/') === 0) {
            $category = 'Audio';
        } elseif ($isZip || $isJava) {
            $category = 'Archive';
        }

        // Falls der Benutzer eine andere Kategorie ausgewählt hat, diese verwenden
        if (isset($_POST['category']) && !empty($_POST['category'])) {
            $selected_category = $_POST['category'];
            // Prüfen, ob die ausgewählte Kategorie in der Datenbank existiert
            $category_exists = false;
            foreach ($categories as $cat) {
                if ($cat['name'] === $selected_category) {
                    $category_exists = true;
                    break;
                }
            }
            
            if ($category_exists) {
                $category = $selected_category;
            }
        }

        // Transaktion starten für Datenkonsistenz
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("INSERT INTO images (user_id, filename, token, size, comments_enabled, is_public, category) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $filename, $token, $file['size'], $comments_enabled, $is_public, $category]);
            
            // Speicherverbrauch aktualisieren
            $stmt = $pdo->prepare("UPDATE users SET storage_used = storage_used + ? WHERE id = ?");
            $stmt->execute([$file['size'], $user_id]);
            
            $pdo->commit();
            
            $_SESSION['success'] = "Datei erfolgreich hochgeladen!" . ($is_public ? " Die Datei ist jetzt öffentlich sichtbar." : "");
        } catch (Exception $e) {
            $pdo->rollBack();
            // Datei wieder löschen falls Datenbankfehler
            if (file_exists(__DIR__ . '/img/' . $filename)) {
                unlink(__DIR__ . '/img/' . $filename);
            }
            exit("Datenbankfehler: " . $e->getMessage());
        }
    } else {
        exit("Upload-Fehler: " . $file['error']);
    }
}

// Wenn es eine AJAX-Anfrage ist, geben wir eine JSON-Antwort zurück
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    if (isset($filename) && isset($token)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Upload fehlgeschlagen']);
    }
    exit();
}

header("Location: dashboard.php");
exit();