<?php
require 'includes/db.php';
session_start();

// Erfolgs- und Fehlermeldungen anzeigen
if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_SESSION['error']) . '</div>';
    unset($_SESSION['error']);
}

if (isset($_SESSION['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success']) . '</div>';
    unset($_SESSION['success']);
}


if (!isset($_GET['img'])) {
    http_response_code(400);
    header("Location: /media/404.php");
    exit();
}

$token = $_GET['img'];

try {
    $stmt = $pdo->prepare("
        SELECT images.filename, users.username, images.size 
        FROM images 
        JOIN users ON images.user_id = users.id 
        WHERE images.token = ?
    ");
    $stmt->execute([$token]);
    $img = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Datenbankfehler.');
}

if (!$img) {
    http_response_code(404);
    header("Location: /media/404.php");
    exit();
}

$username = $img['username'];
$cleanUsername = strstr($username, '#0', true) ?: $username;
$authorName = htmlspecialchars($cleanUsername);
$path = __DIR__ . '/img/' . $img['filename'];

if (!file_exists($path)) {
    http_response_code(404);
    header("Location: /media/404.php");
    exit();
}

$fileExtension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$isZip = $fileExtension === 'zip';
$isJar = $fileExtension === 'jar'; // DIESE ZEILE HINZUFÜGEN
$isAudio = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp3', 'wav', 'ogg', 'm4a']);
$isVideo = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'avi', 'webm', 'mkv']);
$fileUrl = 'https://' . $_SERVER['HTTP_HOST'] . '/media/img/' . rawurlencode($img['filename']);
$pageUrl = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// Für Download-Anfragen
if (isset($_GET['download'])) {
    if ($isZip) {
        header('Content-Type: application/zip');
    } elseif ($isJar) {
        header('Content-Type: application/java-archive');
    } else {
        header('Content-Type: ' . mime_content_type($path));
    }
    header('Content-Disposition: attachment; filename="' . basename($path) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit();
}

// Für Social Media Crawler
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isSocialCrawler = stripos($userAgent, 'Discordbot') !== false || 
                  stripos($userAgent, 'Twitterbot') !== false || 
                  stripos($userAgent, 'facebookexternalhit') !== false;

if ($isSocialCrawler) {
    $fileInfo = [
        'type' => $isZip ? 'ZIP-Archiv' : ($isJar ? 'JAR-Archiv' : mime_content_type($path)),
        'size' => round(filesize($path) / 1024, 2) . ' KB'
    ];
    ?>
    <!DOCTYPE html>
    <html lang="de">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($authorName) ?> - REALSNOW MEDIA</title>
        <meta property="og:title" content="<?= htmlspecialchars($img['filename']) ?>">
        <meta property="og:type" content="website">
        <meta property="og:url" content="<?= htmlspecialchars($pageUrl) ?>">
        <?php if (!$isZip): ?>
        <meta property="og:image" content="<?= htmlspecialchars($fileUrl) ?>">
        <meta property="og:image:type" content="<?= mime_content_type($path) ?>">
        <?php endif; ?>
        <meta property="og:description" content="Dateityp: <?= $fileInfo['type'] ?> | Größe: <?= $fileInfo['size'] ?>">
        <meta property="og:site_name" content="REALSNOW MEDIA">
        <meta property="article:author" content="<?= $authorName ?>">
        <meta name="twitter:card" content="<?= $isZip ? 'summary' : 'summary_large_image' ?>">
    </head>
    <body></body>
    </html>
    <?php
    exit();
}

// Normale Ansicht
$fileInfo = [
    'type' => $isZip ? 'ZIP-Archiv' : mime_content_type($path),
    'size' => round(filesize($path) / 1024, 2) . ' KB',
    'name' => $img['filename'],
    'uploader' => $cleanUsername
];

if (!$isZip) {
    $imageInfo = getimagesize($path);
    $fileInfo['dimensions'] = $imageInfo[0] . ' × ' . $imageInfo[1];
}

// Kommentare für dieses Bild abrufen
try {
    $stmt = $pdo->prepare("
        SELECT comments.*, users.username 
        FROM comments 
        JOIN users ON comments.user_id = users.id 
        WHERE comments.image_id = (SELECT id FROM images WHERE token = ?) 
        ORDER BY comments.created_at DESC
    ");
    $stmt->execute([$token]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $comments = [];
}

// Prüfen ob Kommentare für dieses Bild aktiviert sind
try {
    $stmt = $pdo->prepare("SELECT comments_enabled FROM images WHERE token = ?");
    $stmt->execute([$token]);
    $imageSettings = $stmt->fetch(PDO::FETCH_ASSOC);
    $comments_enabled = $imageSettings ? (bool)$imageSettings['comments_enabled'] : false;
} catch (PDOException $e) {
    $comments_enabled = false;
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>REALSNOW MEDIA - Datei: <?= htmlspecialchars($img['filename']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            font-family: 'Inter', sans-serif;
            color: #f9fafb;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="15" height="15" patternUnits="userSpaceOnUse"><path d="M 15 0 L 0 0 0 15" fill="none" stroke="rgba(156,163,175,0.03)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            pointer-events: none;
            z-index: 0;
            animation: float 30s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        header {
            background: rgba(31, 41, 55, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(75, 85, 99, 0.2);
            padding: 1.5rem 2rem;
            text-align: center;
            position: relative;
            z-index: 10;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .header-title {
            font-size: 2.5rem;
            font-weight: 800;
            letter-spacing: 2px;
            background: linear-gradient(135deg, #f9fafb 0%, #5865F2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            user-select: none;
        }
        
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            position: relative;
            z-index: 1;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 500;
            max-width: 600px;
            margin: 1rem auto;
        }

        .alert-error {
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid rgba(220, 38, 38, 0.3);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #86efac;
        }

        .image-showcase {
            background: rgba(31, 41, 55, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(75, 85, 99, 0.3);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            max-width: 95vw;
            max-height: 80vh;
            overflow: hidden;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .image-showcase::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, rgba(88, 101, 242, 0.1), transparent);
            animation: rotate 20s linear infinite;
            z-index: -1;
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .image-container {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            max-width: 100%;
        }
        
        .image-container img {
            width: 100%;
            height: auto;
            max-height: 60vh;
            object-fit: contain;
            display: block;
            transition: all 0.4s ease;
            border-radius: 16px;
        }
        
        .image-container:hover img {
            transform: scale(1.02);
            filter: brightness(1.1) saturate(1.1);
        }
        
        /* ZIP-Datei Styling */
        .file-preview {
            text-align: center;
            padding: 2rem;
            color: #f9fafb;
        }
        
        .zip-icon {
            margin-bottom: 1rem;
            color: #5865F2;
        }
        
        .file-preview h2 {
            margin-bottom: 1.5rem;
            word-break: break-word;
        }
        
        /* Audio-Player Styling */
        .media-player {
            width: 100%;
            max-width: 600px;
            text-align: center;
        }
        
        .media-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #5865F2;
        }
        
        .audio-player {
            width: 100%;
            margin-bottom: 1.5rem;
            border-radius: 8px;
            background: rgba(17, 24, 39, 0.7);
            height: 40px;
        }
        
        .media-info {
            margin-top: 1rem;
        }
        
        .media-info h3 {
            color: #f9fafb;
            margin-bottom: 1rem;
            word-break: break-word;
        }
        
        /* Video-Player Styling - NEU */
        .video-player-container {
            position: relative;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .video-player {
            width: 100%;
            max-height: 60vh;
            border-radius: 12px;
            background: #000;
            display: block;
        }
        
        .video-controls {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            opacity: 0;
            transition: opacity 0.3s ease;
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
        }
        
        .video-player-container:hover .video-controls {
            opacity: 1;
        }
        
        .video-controls button {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: white;
            font-size: 1.1rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 4px;
            transition: all 0.2s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .video-controls button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }
        
        .progress-container {
            flex: 1;
            position: relative;
            height: 6px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
            cursor: pointer;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: #5865F2;
            border-radius: 3px;
            width: 0%;
            transition: width 0.2s ease;
        }
        
        .time-display {
            color: white;
            font-size: 0.9rem;
            font-family: 'Inter', monospace;
            min-width: 100px;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        
        .volume-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .volume-slider {
            width: 80px;
            height: 6px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
            outline: none;
            cursor: pointer;
            -webkit-appearance: none;
        }
        
        .volume-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #5865F2;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .volume-slider::-webkit-slider-thumb:hover {
            background: #4752C4;
            transform: scale(1.2);
        }
        
        /* Download-Button Styling */
        .download-btn {
            background: #5865F2;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            border: 2px solid transparent;
            margin-top: 1rem;
        }
        
        .download-btn:hover {
            background: #4752C4;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(88, 101, 242, 0.3);
            border-color: rgba(255, 255, 255, 0.1);
        }
        
        .info-panel {
            background: rgba(17, 24, 39, 0.8);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(75, 85, 99, 0.2);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            max-width: 600px;
            width: 100%;
            margin-bottom: 2rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .info-item {
            background: rgba(31, 41, 55, 0.5);
            border: 1px solid rgba(75, 85, 99, 0.2);
            border-radius: 12px;
            padding: 1.25rem;
            transition: all 0.3s ease;
        }
        
        .info-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(88, 101, 242, 0.1);
            border-color: rgba(88, 101, 242, 0.3);
        }
        
        .info-label {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }
        
        .info-value {
            color: #f9fafb;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .author-highlight {
            color: #5865F2;
            font-weight: 700;
        }
        
        footer {
            background: rgba(17, 24, 39, 0.95);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(75, 85, 99, 0.2);
            text-align: center;
            padding: 2rem;
            position: relative;
            z-index: 10;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .footer-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .footer-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #f9fafb;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .footer-link {
            color: #5865F2;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: 1px solid transparent;
        }
        
        .footer-link:hover {
            color: #f9fafb;
            background: rgba(88, 101, 242, 0.2);
            border-color: rgba(88, 101, 242, 0.3);
            transform: translateY(-2px);
        }
        
        .copyright {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .comments-section {
            background: rgba(17, 24, 39, 0.8);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(75, 85, 99, 0.2);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            max-width: 600px;
            width: 100%;
            margin: 2rem auto;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }

        .comments-section h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #f9fafb;
        }

        .comment-form {
            margin-bottom: 2rem;
        }

        .comment-form textarea {
            width: 100%;
            padding: 1rem;
            border-radius: 12px;
            background: rgba(31, 41, 55, 0.6);
            border: 1px solid rgba(75, 85, 99, 0.3);
            color: #f9fafb;
            resize: vertical;
            min-height: 100px;
            margin-bottom: 1rem;
            font-family: 'Inter', sans-serif;
        }

        .comment-form textarea:focus {
            outline: none;
            border-color: #5865F2;
            box-shadow: 0 0 0 3px rgba(88, 101, 242, 0.1);
        }

        .comments-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .comment {
            background: rgba(31, 41, 55, 0.6);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid rgba(75, 85, 99, 0.2);
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .comment-header strong {
            color: #5865F2;
        }

        .comment-header span {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.8rem;
        }

        .comment-body {
            color: #f9fafb;
            line-height: 1.5;
        }

        .coming-soon {
            color: #9CA3AF;
            font-size: 1.1rem;
            font-weight: 600;
            padding: 1rem;
            border: 1px dashed rgba(88, 101, 242, 0.4);
            border-radius: 12px;
            background: rgba(31, 41, 55, 0.5);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(17, 24, 39, 0.9);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 1;
            transition: opacity 0.5s ease;
        }
        
        .loading-overlay.hidden {
            opacity: 0;
            pointer-events: none;
        }
        
        .loader {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(88, 101, 242, 0.3);
            border-top: 3px solid #5865F2;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .header-title {
                font-size: 2rem;
            }
            
            main {
                padding: 2rem 1rem;
            }
            
            .image-showcase {
                padding: 1rem;
                margin-bottom: 1.5rem;
            }
            
            .info-panel {
                padding: 1.5rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .footer-links {
                flex-direction: column;
                gap: 1rem;
            }
            
            .image-container img {
                max-height: 50vh;
            }
            
            .video-controls {
                flex-wrap: wrap;
                padding: 0.5rem;
            }
            
            .time-display {
                font-size: 0.8rem;
                min-width: 80px;
            }
            
            .video-controls button {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
        }
        
        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .zoom-button {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(31, 41, 55, 0.9);
            border: 1px solid rgba(75, 85, 99, 0.3);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #f9fafb;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .zoom-button:hover {
            background: rgba(88, 101, 242, 0.9);
            transform: scale(1.1);
        }
        
        .fullscreen-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(20px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            cursor: pointer;
        }
        
        .fullscreen-modal.active {
            display: flex;
        }
        
        .fullscreen-modal img {
            max-width: 95%;
            max-height: 95%;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 0 50px rgba(0, 0, 0, 0.8);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn-download {
            background: #5865F2;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-block;
        }

        .btn-download:hover {
            background: #4752C4;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(88, 101, 242, 0.3);
        }
    </style>
</head>
<body>
    <div class="loading-overlay">
        <div class="loader"></div>
    </div>
    
<header>
    <h1 class="header-title">REALSNOW MEDIA</h1>
    <nav style="margin-top: 1rem;">
        <a href="index.php" class="footer-link">Startseite</a>
        <?php if (isset($_SESSION['user'])): ?>
            <a href="dashboard.php" class="footer-link">Dashboard</a>
            <a href="logout.php" class="footer-link">Logout</a>
        <?php else: ?>
            <a href="login.php" class="footer-link">Login</a>
        <?php endif; ?>
    </nav>
</header>
    
    <main>
        <div class="image-showcase">
            <?php if ($isZip): ?>
                <div class="file-preview">
                    <div class="zip-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            <path d="M17 8h.01"/>
                            <path d="M13 8h.01"/>
                            <path d="M9 8h.01"/>
                        </svg>
                    </div>
                    <h2><?= htmlspecialchars($fileInfo['name']) ?></h2>
                </div>
<?php elseif ($isJar): ?>
    <div class="file-preview">
        <div class="zip-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10 20v-6m4 6v-6m4 6v-6M5 8h14a1 1 0 0 1 1 1v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9a1 1 0 0 1 1-1z"/>
                <path d="M8 8V6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
            </svg>
        </div>
        <h2><?= htmlspecialchars($fileInfo['name']) ?></h2>
        <p style="color: #9CA3AF; margin-top: 1rem;">Java Archive Datei</p>
    </div>
<?php elseif ($isAudio): ?>
                <div class="media-player">
                    <div class="media-icon">🎵</div>
                    <audio controls class="audio-player">
                        <source src="<?= htmlspecialchars($fileUrl) ?>" type="audio/mpeg">
                        Ihr Browser unterstützt das Audio-Element nicht.
                    </audio>
                    <div class="media-info">
                        <h3><?= htmlspecialchars($fileInfo['name']) ?></h3>
                    </div>
                </div>
            <?php elseif ($isVideo): ?>
                <div class="video-player-container">
                    <video class="video-player" id="mainVideoPlayer">
                        <source src="<?= htmlspecialchars($fileUrl) ?>" type="video/mp4">
                        Ihr Browser unterstützt das Video-Element nicht.
                    </video>
                    
                    <div class="video-controls">
                        <button id="playPauseBtn" title="Play/Pause">▶</button>
                        <div class="progress-container" id="progressContainer">
                            <div class="progress-bar" id="progressBar"></div>
                        </div>
                        <div class="time-display">
                            <span id="currentTime">0:00</span> / <span id="duration">0:00</span>
                        </div>
                        <div class="volume-container">
                            <button id="muteBtn" title="Stummschalten">🔊</button>
                            <input type="range" class="volume-slider" id="volumeSlider" min="0" max="1" step="0.1" value="1" title="Lautstärke">
                        </div>
                        <button id="fullscreenBtn" title="Vollbild">⛶</button>
                    </div>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const video = document.getElementById('mainVideoPlayer');
                    const playPauseBtn = document.getElementById('playPauseBtn');
                    const progressBar = document.getElementById('progressBar');
                    const progressContainer = document.getElementById('progressContainer');
                    const currentTime = document.getElementById('currentTime');
                    const duration = document.getElementById('duration');
                    const muteBtn = document.getElementById('muteBtn');
                    const volumeSlider = document.getElementById('volumeSlider');
                    const fullscreenBtn = document.getElementById('fullscreenBtn');
                    
                    // Automatische Wiedergabe deaktivieren
                    video.autoplay = false;
                    
                    // Play/Pause
                    playPauseBtn.addEventListener('click', function() {
                        if (video.paused) {
                            video.play();
                            playPauseBtn.innerHTML = '⏸';
                        } else {
                            video.pause();
                            playPauseBtn.innerHTML = '▶';
                        }
                    });
                    
                    // Progress Bar
                    video.addEventListener('timeupdate', function() {
                        const percent = (video.currentTime / video.duration) * 100;
                        progressBar.style.width = percent + '%';
                        currentTime.textContent = formatTime(video.currentTime);
                    });
                    
                    progressContainer.addEventListener('click', function(e) {
                        const rect = progressContainer.getBoundingClientRect();
                        const percent = (e.clientX - rect.left) / rect.width;
                        video.currentTime = percent * video.duration;
                    });
                    
                    // Volume
                    muteBtn.addEventListener('click', function() {
                        video.muted = !video.muted;
                        muteBtn.innerHTML = video.muted ? '🔇' : '🔊';
                        volumeSlider.value = video.muted ? 0 : video.volume;
                    });
                    
                    volumeSlider.addEventListener('input', function() {
                        video.volume = volumeSlider.value;
                        video.muted = (volumeSlider.value === 0);
                        muteBtn.innerHTML = (volumeSlider.value === 0) ? '🔇' : '🔊';
                    });
                    
                    // Fullscreen
                    fullscreenBtn.addEventListener('click', function() {
                        if (!document.fullscreenElement) {
                            if (video.requestFullscreen) {
                                video.requestFullscreen();
                            } else if (video.webkitRequestFullscreen) {
                                video.webkitRequestFullscreen();
                            } else if (video.msRequestFullscreen) {
                                video.msRequestFullscreen();
                            }
                        } else {
                            if (document.exitFullscreen) {
                                document.exitFullscreen();
                            } else if (document.webkitExitFullscreen) {
                                document.webkitExitFullscreen();
                            } else if (document.msExitFullscreen) {
                                document.msExitFullscreen();
                            }
                        }
                    });
                    
                    // Format time
                    function formatTime(seconds) {
                        const mins = Math.floor(seconds / 60);
                        const secs = Math.floor(seconds % 60);
                        return `${mins}:${secs.toString().padStart(2, '0')}`;
                    }
                    
                    // Set duration when metadata is loaded
                    video.addEventListener('loadedmetadata', function() {
                        duration.textContent = formatTime(video.duration);
                    });
                    
                    // Video-Ended-Event
                    video.addEventListener('ended', function() {
                        playPauseBtn.innerHTML = '▶';
                        video.currentTime = 0;
                    });
                    
                    // Tastatursteuerung
                    document.addEventListener('keydown', function(e) {
                        if (e.target.tagName.toLowerCase() === 'input') return;
                        
                        switch(e.key) {
                            case ' ':
                                e.preventDefault();
                                if (video.paused) {
                                    video.play();
                                    playPauseBtn.innerHTML = '⏸';
                                } else {
                                    video.pause();
                                    playPauseBtn.innerHTML = '▶';
                                }
                                break;
                            case 'f':
                                fullscreenBtn.click();
                                break;
                            case 'm':
                                muteBtn.click();
                                break;
                            case 'ArrowRight':
                                video.currentTime += 5;
                                break;
                            case 'ArrowLeft':
                                video.currentTime -= 5;
                                break;
                        }
                    });
                });
                </script>
            <?php else: ?>
                <div class="image-container">
                    <img src="<?= htmlspecialchars($fileUrl) ?>" alt="<?= htmlspecialchars($fileInfo['name']) ?>">
                    <button class="zoom-button" title="Vollbild anzeigen">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/>
                        </svg>
                    </button>
                </div>
            <?php endif; ?>
        </div>
                
        <div class="info-panel">
            <h2>Dateiinformationen</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Dateityp</div>
                    <div class="info-value"><?= $fileInfo['type'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Dateigröße</div>
                    <div class="info-value"><?= $fileInfo['size'] ?></div>
                </div>
                <?php if (!$isZip): ?>
                <div class="info-item">
                    <div class="info-label">Auflösung</div>
                    <div class="info-value"><?= $fileInfo['dimensions'] ?></div>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <div class="info-label">Autor</div>
                    <div class="info-value author-highlight"><?= $fileInfo['uploader'] ?></div>
                </div>
            </div>

<div class="action-buttons">
    <?php if ($isZip): ?>
        <a href="data.php?img=<?= $token ?>&download=1" class="btn-download">
            ZIP herunterladen
        </a>
    <?php elseif ($isJar): ?>
        <a href="data.php?img=<?= $token ?>&download=1" class="btn-download">
            JAR herunterladen
        </a>
    <?php elseif ($isVideo): ?>
        <a href="data.php?img=<?= $token ?>&download=1" class="btn-download">
            Video herunterladen
        </a>
    <?php elseif ($isAudio): ?>
        <a href="data.php?img=<?= $token ?>&download=1" class="btn-download">
            Audio herunterladen
        </a>
    <?php else: ?>
        <!-- Für normale Bilder auch einen Download-Button anzeigen -->
        <a href="data.php?img=<?= $token ?>&download=1" class="btn-download">
            Bild herunterladen
        </a>
    <?php endif; ?>
</div>
        <div class="comments-section">
            <h2>Kommentare</h2>
            
            <?php if ($comments_enabled): ?>
                <?php if (isset($_SESSION['user'])): ?>
                    <form action="add_comment.php" method="post" class="comment-form">
                        <input type="hidden" name="image_token" value="<?= $token ?>">
                        <textarea name="comment" placeholder="Schreibe einen Kommentar..." required maxlength="500"></textarea>
                        <button type="submit" class="btn-download">Kommentar absenden</button>
                    </form>
                <?php else: ?>
                    <p style="color: #9CA3AF; margin-bottom: 1rem;">
                        <a href="/media/login.php" style="color: #5865F2;">Melde dich an</a> um einen Kommentar zu schreiben.
                    </p>
                <?php endif; ?>
                
                <div class="comments-list">
                    <?php if (count($comments) > 0): ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment">
                                <div class="comment-header">
                                    <strong><?= htmlspecialchars($comment['username']) ?></strong>
                                    <span><?= date('d.m.Y H:i', strtotime($comment['created_at'])) ?></span>
                                </div>
                                <div class="comment-body">
                                    <?= nl2br(htmlspecialchars($comment['comment'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #9CA3AF; text-align: center; padding: 1rem;">
                            Noch keine Kommentare. Sei der Erste!
                        </p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="coming-soon">
                    Kommentare wurden vom Autor <span class="author-highlight"><?= $authorName ?></span> deaktiviert.
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <footer>
        <div class="footer-content">
            <h3 class="footer-title">REALSNOW MEDIA</h3>
            <div class="footer-links">
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="/media/logout.php" class="footer-link">Logout</a>
                    <a href="/media/dashboard.php" class="footer-link">Dashboard</a>
                <?php else: ?>
                    <a href="/media/login.php" class="footer-link">Login</a>
                <?php endif; ?>
            </div>
            <p class="copyright">&copy; <?= date('Y') ?> REALSNOW MEDIA</p>
        </div>
    </footer>
    
    <div class="fullscreen-modal">
        <img src="<?= htmlspecialchars($fileUrl) ?>" alt="Vollbild" />
    </div>

    <script>
        // Lade-Overlay ausblenden
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.querySelector('.loading-overlay').classList.add('hidden');
            }, 500);
        });

        // Vollbild-Funktionalität
        document.addEventListener('DOMContentLoaded', function() {
            const zoomButton = document.querySelector('.zoom-button');
            const fullscreenModal = document.querySelector('.fullscreen-modal');
            const fullscreenImg = fullscreenModal.querySelector('img');
            
            if (zoomButton && fullscreenModal) {
                zoomButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    fullscreenModal.classList.add('active');
                });
                
                fullscreenModal.addEventListener('click', function() {
                    this.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>