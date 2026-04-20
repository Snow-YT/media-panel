<?php
http_response_code(123);
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Token nicht gefunden - REALSNOW MEDIA</title>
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

        /* Füge diese Styles zum bestehenden CSS hinzu */

.media-player {
    width: 100%;
    max-width: 800px;
    margin: 0 auto;
    background: rgba(17, 24, 39, 0.8);
    border-radius: 16px;
    padding: 1.5rem;
    backdrop-filter: blur(20px);
    border: 1px solid rgba(75, 85, 99, 0.3);
}

.audio-player {
    width: 100%;
    height: 60px;
    border-radius: 12px;
    background: rgba(31, 41, 55, 0.6);
}

.audio-player::-webkit-media-controls-panel {
    background: rgba(31, 41, 55, 0.8);
    border-radius: 12px;
}

.video-player {
    width: 100%;
    max-height: 70vh;
    border-radius: 16px;
    background: #000;
}

.video-controls {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: rgba(0, 0, 0, 0.8);
    border-radius: 12px;
    margin-top: 1rem;
}

.video-controls button {
    background: #5865F2;
    border: none;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.video-controls button:hover {
    background: #4752c4;
}

.media-info {
    text-align: center;
    margin-top: 1rem;
    color: #f9fafb;
}

.media-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    color: #5865F2;
}

.download-btn {
    background: #5865F2;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-block;
    margin-top: 1rem;
}

.download-btn:hover {
    background: #4752c4;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(88, 101, 242, 0.3);
}
        
        .error-container {
            background: rgba(31, 41, 55, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(220, 38, 38, 0.3);
            border-radius: 24px;
            padding: 3rem;
            text-align: center;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
        }
        
        .error-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, rgba(220, 38, 38, 0.1), transparent);
            animation: rotate 20s linear infinite;
            z-index: -1;
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error-icon {
            font-size: 5rem;
            color: rgba(220, 38, 38, 0.7);
            margin-bottom: 1.5rem;
        }
        
        .error-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #f9fafb;
        }
        
        .error-message {
            font-size: 1.2rem;
            color: rgba(209, 213, 219, 0.9);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-primary {
            background: #5865F2;
            color: white;
        }
        
        .btn-primary:hover {
            background: #4752C4;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(88, 101, 242, 0.3);
        }
        
        .btn-secondary {
            background: rgba(75, 85, 99, 0.5);
            color: #f9fafb;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }
        
        .btn-secondary:hover {
            background: rgba(75, 85, 99, 0.7);
            transform: translateY(-2px);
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
        
        .copyright {
            color: rgba(156, 163, 175, 0.8);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .error-container {
                padding: 2rem 1.5rem;
            }
            
            .error-title {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1 class="header-title">REALSNOW MEDIA</h1>
    </header>
    
    <main>
        <div class="error-container">
            <div class="error-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
            </div>
            <h2 class="error-title">Fehler beim Token holen.</h2>
            <p class="error-message">
                Der angeforderte Token ist nicht mehr Verfügbar! Versuche es erneut!
            </p>
            <div class="action-buttons">
                <a href="/media/dashboard.php" class="btn btn-primary">Zum Dashboard</a>
                <a href="/media/login.php" class="btn btn-secondary">Zurück zur Startseite</a>
            </div>
        </div>
    </main>
    
    <footer>
        <p class="copyright">&copy; <?= date('Y') ?> REALSNOW MEDIA</p>
    </footer>
</body>
</html>