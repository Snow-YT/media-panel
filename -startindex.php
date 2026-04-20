<?php
require 'includes/db.php';
session_start();

// Kategorien aus der Datenbank holen
$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);


// Aktuelle Kategorie aus GET-Parameter
$current_category = $_GET['category'] ?? 'all';
$search_query = $_GET['q'] ?? '';

// Query für öffentliche Dateien
$query = "SELECT images.*, users.username 
          FROM images 
          JOIN users ON images.user_id = users.id 
          WHERE images.is_public = 1";

$params = [];

if ($current_category !== 'all') {
    $query .= " AND images.category = ?";
    $params[] = $current_category;
}

if (!empty($search_query)) {
    $query .= " AND (images.filename LIKE ? OR users.username LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
}

$query .= " ORDER BY images.uploaded_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$public_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Angenommen du hast Discord-ID und Avatar-Hash in $_SESSION['user']
$discordId = $_SESSION['user']['discord_id'] ?? null;
$discordAvatar = $_SESSION['user']['avatar'] ?? null;
$avatarUrl = $discordId && $discordAvatar 
             ? "https://cdn.discordapp.com/avatars/$discordId/$discordAvatar.png" 
             : null;

// Dateien nach Kategorie gruppieren für die Statistik
$stats_stmt = $pdo->query("
    SELECT 
        CASE 
            WHEN category IN ('Bilder', 'Videos', 'Audio', 'Archive') THEN category
            ELSE 'Sonstige'
        END as category_group,
        COUNT(*) as count 
    FROM images 
    WHERE is_public = 1 
    GROUP BY category_group
");
$category_stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Startseite - REALSNOW MEDIA</title>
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
            user-select: none;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        /* Header Styles */
        .gallery-header {
            background: rgba(31, 41, 55, 0.8);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .logo {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #f9fafb 0%, #5865F2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(17, 24, 39, 0.6);
            padding: 0.5rem 1rem;
            border-radius: 12px;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #5865F2 0%, #4752c4 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .user-name {
            font-weight: 500;
            color: #f9fafb;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-primary {
            background: #5865F2;
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background: #4752c4;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
            border: none;
        }
        
        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        .search-bar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }
        
        .search-input {
            flex: 1;
            padding: 1rem;
            border-radius: 12px;
            border: 2px solid rgba(88, 101, 242, 0.3);
            background: rgba(17, 24, 39, 0.6);
            color: #f9fafb;
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #5865F2;
        }
        
        .search-btn {
            background: #5865F2;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }
        
        /* Category Navigation */
        .category-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }
        
        .category-btn {
            background: rgba(31, 41, 55, 0.6);
            border: 1px solid rgba(75, 85, 99, 0.3);
            color: #f9fafb;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .category-btn:hover,
        .category-btn.active {
            background: #5865F2;
            border-color: #5865F2;
            transform: translateY(-2px);
        }
        
        /* Gallery Grid */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .gallery-item {
            background: rgba(31, 41, 55, 0.8);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }
        
        .gallery-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border-color: rgba(88, 101, 242, 0.3);
        }
        
        .item-thumbnail {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: rgba(17, 24, 39, 0.6);
        }
        
        .audio-thumbnail {
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
        
        .video-thumbnail {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
        
        .zip-thumbnail {
            background: linear-gradient(135deg, #5865F2 0%, #4752c4 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
        
        .item-info {
            padding: 1.5rem;
        }
        
        .item-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #f9fafb;
            word-break: break-word;
        }
        
        .item-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.9rem;
        }
        
        .item-author {
            color: #5865F2;
            font-weight: 500;
        }
        
        .item-category {
            background: rgba(88, 101, 242, 0.2);
            color: #5865F2;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: rgba(31, 41, 55, 0.8);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #5865F2;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.9rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(156, 163, 175, 0.8);
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .header-top {
                flex-direction: column;
                text-align: center;
            }
            
            .gallery-grid {
                grid-template-columns: 1fr;
            }
            
            .category-nav {
                justify-content: center;
            }
            
            .user-menu {
                flex-direction: column;
                width: 100%;
            }
            
            .user-info {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="gallery-header">
            <div class="header-top">
                <h1 class="logo">REALSNOW MEDIA</h1>
                <div class="user-menu">
                    <?php if (isset($_SESSION['user'])): ?>
                        <div class="user-info">
<div class="user-avatar">
    <?php if ($avatarUrl): ?>
        <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" style="width:32px;height:32px;border-radius:50%;">
    <?php else: ?>
        <?= strtoupper(substr(htmlspecialchars(strstr($_SESSION['user']['username'], '#', true) ?: $_SESSION['user']['username']), 0, 1)) ?>
    <?php endif; ?>
</div>

                            <span class="user-name"><?= htmlspecialchars(strstr($_SESSION['user']['username'], '#', true) ?: $_SESSION['user']['username']) ?></span>
                        </div>
                        <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                        <a href="logout.php" class="btn btn-danger">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">Login</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <form method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Dateien durchsuchen..." 
                       value="<?= htmlspecialchars($search_query) ?>" class="search-input">
                <button type="submit" class="search-btn">Suchen</button>
            </form>
            
            <nav class="category-nav">
                <a href="index.php" class="category-btn <?= $current_category === 'all' ? 'active' : '' ?>">
                    Alle Dateien
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?= urlencode($cat['name']) ?>" 
                       class="category-btn <?= $current_category === $cat['name'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </header>

        <?php if (count($public_files) > 0): ?>
            <div class="gallery-grid">
                <?php foreach ($public_files as $file): ?>
                    <?php
                    $ext = strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION));
                    $isZip = ($ext === 'zip');
                    $isAudio = in_array($ext, ['mp3', 'wav', 'ogg', 'm4a']);
                    $isVideo = in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv']);
                    $cleanUsername = strstr($file['username'], '#', true) ?: $file['username'];
                    ?>
                    
                    <a href="data.php?img=<?= $file['token'] ?>" class="gallery-item">
                        <?php if ($isZip): ?>
                            <div class="item-thumbnail zip-thumbnail">📦</div>
                        <?php elseif ($isAudio): ?>
                            <div class="item-thumbnail audio-thumbnail">🎵</div>
                        <?php elseif ($isVideo): ?>
                            <div class="item-thumbnail video-thumbnail">🎬</div>
                        <?php else: ?>
                            <img src="img/<?= htmlspecialchars($file['filename']) ?>" 
                                 alt="<?= htmlspecialchars($file['filename']) ?>" 
                                 class="item-thumbnail">
                        <?php endif; ?>
                        
                        <div class="item-info">
                            <h3 class="item-title"><?= htmlspecialchars($file['filename']) ?></h3>
                            <div class="item-meta">
                                <span class="item-author"><?= htmlspecialchars($cleanUsername) ?></span>
                                <span class="item-category"><?= htmlspecialchars($file['category']) ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📁</div>
                <h2>Keine öffentlichen Dateien gefunden</h2>
                <p><?= !empty($search_query) ? 'Versuche einen anderen Suchbegriff' : 'Es wurden noch keine Dateien öffentlich geteilt' ?></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>