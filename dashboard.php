<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

$user = $_SESSION['user'];

// User-Daten mit Speicherinfo holen
$stmt = $pdo->prepare("SELECT * FROM users WHERE discord_id = ?");
$stmt->execute([$user['discord_id']]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    exit("Benutzerdaten nicht gefunden.");
}

$cleanUsername = strstr($user['username'], '#', true) ?: $user['username'];

// Bilder des Users holen
$stmt = $pdo->prepare("SELECT * FROM images WHERE user_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$userData['id']]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard - Galerie</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            color: #f9fafb;
            font-family: 'Inter', sans-serif;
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
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(156,163,175,0.05)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            pointer-events: none;
            z-index: 0;
        }
        
        .main-container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .dashboard-header {
            background: rgba(31, 41, 55, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(75, 85, 99, 0.3);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .welcome-text {
            flex: 1;
        }
        
        .welcome-text h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #f9fafb 0%, #d1d5db 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .welcome-text p {
            color: rgba(209, 213, 219, 0.8);
            font-size: 1rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 120px;
        }
        
        .btn-danger {
            background: #dc2626;
            color: #fff;
        }
        
        .btn-danger:hover {
            background: #b91c1c;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(220, 38, 38, 0.3);
            color: #fff;
        }
        
        .btn-primary {
            background: #5865F2;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #4752c4;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(88, 101, 242, 0.3);
            color: #fff;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            min-width: 80px;
        }
        
        .alert {
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid rgba(220, 38, 38, 0.3);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 2rem;
            color: #fca5a5;
            backdrop-filter: blur(10px);
        }
        
        .card {
            background: rgba(31, 41, 55, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(75, 85, 99, 0.3);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
        }
        
        .card h2, .card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #f9fafb;
        }
        
        .storage-info {
            margin-bottom: 1rem;
        }
        
        .progress-container {
            background: rgba(17, 24, 39, 0.6);
            border-radius: 12px;
            height: 24px;
            overflow: hidden;
            margin-bottom: 1rem;
            border: 1px solid rgba(75, 85, 99, 0.2);
        }
        
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #5865F2 0%, #4752c4 100%);
            border-radius: 12px;
            transition: width 0.6s ease;
            position: relative;
            overflow: hidden;
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }
        
        .storage-text {
            color: rgba(209, 213, 219, 0.9);
            font-size: 0.95rem;
        }
        
        .upload-form {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }
        
        .file-input {
            background: rgba(17, 24, 39, 0.6);
            border: 2px solid rgba(88, 101, 242, 0.3);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            color: #f9fafb;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            flex: 1;
            min-width: 200px;
        }
        
        .file-input:focus {
            outline: none;
            border-color: #5865F2;
            box-shadow: 0 0 0 3px rgba(88, 101, 242, 0.1);
        }
        
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .image-card {
            background: rgba(17, 24, 39, 0.6);
            border: 1px solid rgba(75, 85, 99, 0.2);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .image-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            border-color: rgba(88, 101, 242, 0.3);
        }
        
        .image-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .image-card img:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(88, 101, 242, 0.2);
        }
        
        .image-link {
            color: #5865F2;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .image-link:hover {
            color: #4752c4;
            text-decoration: underline;
        }
        
        .image-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            align-items: center;
        }
        
        .image-size {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .no-images {
            text-align: center;
            color: rgba(156, 163, 175, 0.8);
            font-size: 1.1rem;
            padding: 3rem;
            background: rgba(17, 24, 39, 0.3);
            border-radius: 16px;
            border: 2px dashed rgba(75, 85, 99, 0.3);
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(17, 24, 39, 0.6);
            border: 1px solid rgba(75, 85, 99, 0.2);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #5865F2;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }
            
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .welcome-text h1 {
                font-size: 1.75rem;
            }
            
            .upload-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .images-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="dashboard-header fade-in">
            <div class="header-content">
                <div class="welcome-text">
                    <h1>Willkommen, <?= htmlspecialchars($cleanUsername) ?>!</h1>
                    <p>Verwalten Sie Ihre Datein und überwachen Sie Ihren Speicherplatz</p>
                </div>
                <a href="logout.php" class="btn btn-danger">Abmelden</a>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert fade-in">
                <?= htmlspecialchars($_SESSION['error']) ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="stats-container fade-in">
            <div class="stat-card">
                <div class="stat-number"><?= count($images) ?></div>
                <div class="stat-label">Datein</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= round($userData['storage_used'] / 1024 / 1024, 1) ?></div>
                <div class="stat-label">MB Verwendet</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= round(($userData['storage_used'] / $userData['storage_limit']) * 100, 1) ?>%</div>
                <div class="stat-label">Speicher</div>
            </div>
        </div>

        <div class="card fade-in">
            <h3>Speichernutzung</h3>
            <div class="storage-info">
                <div class="progress-container">
                    <div class="progress-bar" 
                         style="width: <?= min(100, ($userData['storage_used'] / $userData['storage_limit']) * 100) ?>%">
                    </div>
                </div>
                <p class="storage-text">
                    <?= round($userData['storage_used'] / 1024 / 1024, 2) ?> MB von 
                    <?= round($userData['storage_limit'] / 1024 / 1024, 2) ?> MB verwendet
                    (<?= round(($userData['storage_used'] / $userData['storage_limit']) * 100, 2) ?>%)
                </p>
            </div>
        </div>

<!-- Ersetze das Upload-Formular mit diesem Code: -->
<div class="card fade-in">
    <h2>Datei hochladen</h2>
    <form id="uploadForm" action="upload.php" method="post" enctype="multipart/form-data" class="upload-form">
<input type="file" name="image" accept="image/*,.zip,.jar,audio/*,video/*" required class="file-input" id="fileInput">

        
        <div style="display: flex; flex-direction: column; gap: 1rem; margin: 1rem 0;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="comments_enabled" id="comments_enabled" checked>
                <label for="comments_enabled" style="color: #f9fafb;">Kommentare für diese Datei erlauben</label>
            </div>
            
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="is_public" id="is_public">
                <label for="is_public" style="color: #f9fafb;">Öffentlich sichtbar machen</label>
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary" id="uploadButton">Hochladen</button>
    </form>
    <div id="progressContainer" style="display: none; margin-top: 1rem;">
        <div class="progress-container">
            <div id="progressBar" class="progress-bar" style="width: 0%"></div>
        </div>
        <p id="progressText" class="storage-text">0% hochgeladen (0 KB von 0 KB)</p>
    </div>
</div>

        <div class="card fade-in">
            <h2>Ihre Datein</h2>
            <div class="images-grid">
                <?php if (count($images) === 0): ?>
                    <div class="no-images">
                        <p>Sie haben noch keine Datein hochgeladen.</p>
                        <p>Laden Sie Ihre erste Datei hoch, um loszulegen!</p>
                    </div>
                <?php else: ?>
<?php foreach ($images as $img): ?>
    <div class="image-card">
        <?php
        $ext = strtolower(pathinfo($img['filename'], PATHINFO_EXTENSION));
        $isZip = ($ext === 'zip');
        $isJar = ($ext === 'jar');
        $isAudio = in_array($ext, ['mp3', 'wav', 'ogg', 'm4a']);
        $isVideo = in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv']);
        ?>
        
        <?php if ($isZip): ?>
            <?php
            $originalName = preg_replace('/\(\d+\)$/', '', pathinfo($img['filename'], PATHINFO_FILENAME));
            ?>
            <div style="width: 100%; height: 180px; background: rgba(88, 101, 242, 0.1); border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; margin-bottom: 1rem;">
                <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="#5865F2" stroke-width="2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    <path d="M17 8h.01"/>
                    <path d="M13 8h.01"/>
                    <path d="M9 8h.01"/>
                </svg>
                <h3 style="margin-top: 1rem; color: #f9fafb; font-size: 1rem; text-align: center;"><?= htmlspecialchars($originalName) ?></h3>
            </div>
        <?php elseif ($isJar): ?>
    <?php
    $originalName = preg_replace('/\(\d+\)$/', '', pathinfo($img['filename'], PATHINFO_FILENAME));
    ?>
    <div style="width: 100%; height: 180px; background: rgba(34,197,94,0.1); border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; margin-bottom: 1rem;">
        <div style="font-size: 3rem; color: #22c55e;">☕</div>
        <h3 style="margin-top: 1rem; color: #f9fafb; font-size: 1rem; text-align: center;"><?= htmlspecialchars($originalName) ?></h3>
    </div>
        <?php elseif ($isAudio): ?>
            <?php
            $originalName = preg_replace('/\(\d+\)$/', '', pathinfo($img['filename'], PATHINFO_FILENAME));
            ?>
            <div style="width: 100%; height: 180px; background: rgba(239, 68, 68, 0.1); border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; margin-bottom: 1rem;">
                <div style="font-size: 3rem; color: #ef4444;">🎵</div>
                <h3 style="margin-top: 1rem; color: #f9fafb; font-size: 1rem; text-align: center;"><?= htmlspecialchars($originalName) ?></h3>
            </div>
        <?php elseif ($isVideo): ?>
            <?php
            $originalName = preg_replace('/\(\d+\)$/', '', pathinfo($img['filename'], PATHINFO_FILENAME));
            ?>
            <div style="width: 100%; height: 180px; background: rgba(139, 92, 246, 0.1); border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; margin-bottom: 1rem;">
                <div style="font-size: 3rem; color: #8b5cf6;">🎬</div>
                <h3 style="margin-top: 1rem; color: #f9fafb; font-size: 1rem; text-align: center;"><?= htmlspecialchars($originalName) ?></h3>
            </div>
        <?php else: ?>
            <img src="img/<?= htmlspecialchars($img['filename']) ?>" alt="Bild" loading="lazy">
        <?php endif; ?>
        
        <div class="image-actions">
            <a href="data.php?img=<?= htmlspecialchars($img['token']) ?>" 
               target="_blank" 
               rel="noopener noreferrer" 
               class="image-link">Öffentlicher Link</a>
            <form action="delete.php" method="post" onsubmit="return confirm('Datei wirklich löschen?');">
                <input type="hidden" name="id" value="<?= $img['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Löschen</button>
            </form>
            <div class="image-size"><?= round($img['size'] / 1024, 2) ?> KB</div>
        </div>
    </div>
<?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const fileInput = document.getElementById('fileInput');
    const commentsEnabled = document.getElementById('comments_enabled');
    const isPublic = document.getElementById('is_public'); // Neues Feld
    //const category = document.getElementById('category'); // Kategorie-Feld
    const uploadButton = document.getElementById('uploadButton');
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    
    if (fileInput.files.length === 0) return;
    
    const file = fileInput.files[0];
    const formData = new FormData();
    formData.append('image', file);
    formData.append('comments_enabled', commentsEnabled.checked ? '1' : '0');
    formData.append('is_public', isPublic.checked ? '1' : '0'); // Hinzugefügt
    //formData.append('category', category.value); // Hinzugefügt
    
    // UI vorbereiten
    uploadButton.disabled = true;
    uploadButton.textContent = 'Wird hochgeladen...';
    progressContainer.style.display = 'block';
    
    const xhr = new XMLHttpRequest();
    
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percent = Math.round((e.loaded / e.total) * 100);
            progressBar.style.width = percent + '%';
            
            const loadedMB = (e.loaded / 1024 / 1024).toFixed(2);
            const totalMB = (e.total / 1024 / 1024).toFixed(2);
            progressText.textContent = `${percent}% hochgeladen (${loadedMB} MB von ${totalMB} MB)`;
        }
    });
    
    xhr.addEventListener('load', function() {
        if (xhr.status === 200) {
            // Erfolg - Seite neu laden
            window.location.reload();
        } else {
            // Fehler anzeigen
            alert('Upload fehlgeschlagen: ' + xhr.responseText);
            uploadButton.disabled = false;
            uploadButton.textContent = 'Hochladen';
            progressContainer.style.display = 'none';
        }
    });
    
    xhr.addEventListener('error', function() {
        alert('Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.');
        uploadButton.disabled = false;
        uploadButton.textContent = 'Hochladen';
        progressContainer.style.display = 'none';
    });
    
    xhr.open('POST', 'upload.php', true);
    xhr.send(formData);
});
</script>
</body>
</html>