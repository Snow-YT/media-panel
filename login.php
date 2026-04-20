<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$client_id = '1401691903665373365';
$client_secret = '16wF_C2cNuXYwLLn5fN9ugVoUanZUyB2';
$redirect_uri = 'https://realsnow.de/media/login.php';

require 'includes/db.php';

// Whitelist aktivieren und erlaubte Discord IDs definieren
$whitelist_enabled = true;
$allowed_discord_ids = [
    '474143158394159115',
    '1056880134075994192',
];

// Funktion für schicke Zugriffsverweigerung
function showAccessDenied() {
    ?>
    <!DOCTYPE html>
    <html lang="de">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Zugriff verweigert</title>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
                height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                font-family: 'Inter', sans-serif;
                color: #fff;
                text-align: center;
                padding: 1rem;
                position: relative;
                overflow: hidden;
            }
            
            body::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
                animation: float 20s ease-in-out infinite;
            }
            
            @keyframes float {
                0%, 100% { transform: translateY(0px); }
                50% { transform: translateY(-20px); }
            }
            
            .container {
                background: rgba(31, 41, 55, 0.8);
                backdrop-filter: blur(20px);
                border: 1px solid rgba(75, 85, 99, 0.3);
                padding: 3rem 2.5rem;
                border-radius: 24px;
                box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
                max-width: 480px;
                width: 100%;
                position: relative;
                z-index: 1;
                transform: translateY(0);
                transition: transform 0.3s ease;
            }
            
            .container:hover {
                transform: translateY(-5px);
            }
            
            .icon-container {
                background: rgba(75, 85, 99, 0.3);
                width: 80px;
                height: 80px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 2rem;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(107, 114, 128, 0.2);
            }
            
            .emoji {
                font-size: 2.5rem;
                animation: pulse 2s infinite;
            }
            
            @keyframes pulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.1); }
            }
            
            h1 {
                font-size: 2.25rem;
                font-weight: 700;
                margin-bottom: 1rem;
                letter-spacing: -0.02em;
                background: linear-gradient(135deg, #f9fafb 0%, #d1d5db 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }
            
            p {
                font-size: 1.1rem;
                line-height: 1.7;
                margin-bottom: 2.5rem;
                opacity: 0.9;
                font-weight: 400;
            }
            
            .btn-home {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: rgba(75, 85, 99, 0.5);
                color: #f9fafb;
                text-decoration: none;
                padding: 1rem 2rem;
                border-radius: 12px;
                font-weight: 600;
                font-size: 1rem;
                border: 1px solid rgba(107, 114, 128, 0.3);
                backdrop-filter: blur(10px);
                transition: all 0.3s ease;
                min-width: 200px;
            }
            
            .btn-home:hover {
                background: rgba(107, 114, 128, 0.7);
                color: #fff;
                transform: translateY(-2px);
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            }
            
            .btn-home::before {
                content: '←';
                margin-right: 8px;
                font-size: 1.2rem;
            }
            
            @media (max-width: 768px) {
                .container {
                    padding: 2rem 1.5rem;
                    margin: 1rem;
                }
                
                h1 {
                    font-size: 2rem;
                }
                
                p {
                    font-size: 1rem;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="icon-container">
                <div class="emoji">🚧</div>
            </div>
            <h1>Zugriff eingeschränkt</h1>
            <p>Diese Anwendung befindet sich in einer geschlossenen Beta-Phase und ist nur für ausgewählte Nutzer verfügbar. Falls Sie glauben, dass dies ein Fehler ist, wenden Sie sich bitte an den Administrator.</p>
            <a href="/media/login.php" class="btn-home">Zur Startseite</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// OAuth Callback
if (isset($_GET['code'])) {
    $code = $_GET['code'];

    // Token holen
    $token_url = 'https://discord.com/api/oauth2/token';
    $data = [
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $redirect_uri,
        'scope' => 'identify',
    ];

    $curl = curl_init($token_url);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    $response = curl_exec($curl);
    curl_close($curl);

    $token = json_decode($response, true);

    if (isset($token['access_token'])) {
        // Userinfo holen
        $curl = curl_init('https://discord.com/api/users/@me');
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token['access_token'],
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        $userData = curl_exec($curl);
        curl_close($curl);

        $user = json_decode($userData, true);

        if (isset($user['id'])) {
            // Whitelist prüfen
            if ($whitelist_enabled && !in_array($user['id'], $allowed_discord_ids)) {
                showAccessDenied();
            }

            // User in DB speichern, wenn nicht vorhanden
            $stmt = $pdo->prepare("SELECT id FROM users WHERE discord_id = ?");
            $stmt->execute([$user['id']]);
            $userId = $stmt->fetchColumn();

            if (!$userId) {
                $insert = $pdo->prepare("INSERT INTO users (discord_id, username, avatar) VALUES (?, ?, ?)");
                $insert->execute([
                    $user['id'],
                    $user['username'] . '#' . $user['discriminator'],
                    $user['avatar'] ?? null
                ]);
                $userId = $pdo->lastInsertId();
            }

            // Session speichern
            $_SESSION['user'] = [
                'id' => $userId,
                'discord_id' => $user['id'],
                'username' => $user['username'] . '#' . $user['discriminator'],
                'avatar' => $user['avatar'] ?? null
            ];

            // Prüfen, ob der Benutzer von einer Dateiseite kam (für Kommentare)
            if (isset($_SESSION['return_to_comment'])) {
                $return_url = $_SESSION['return_to_comment'];
                unset($_SESSION['return_to_comment']);
                header('Location: ' . $return_url);
                exit();
            }

            // Standardmäßig zum Dashboard weiterleiten
            header('Location: dashboard.php');
            exit();
        }
    } else {
        header("Location: /media/token.php");
        exit();
    }
}

// Bereits eingeloggt?
if (isset($_SESSION['user'])) {
    // Prüfen, ob der Benutzer von einer Dateiseite kam (für Kommentare)
    if (isset($_SESSION['return_to_comment'])) {
        $return_url = $_SESSION['return_to_comment'];
        unset($_SESSION['return_to_comment']);
        header('Location: ' . $return_url);
        exit();
    }
    
    header('Location: dashboard.php');
    exit();
}

// OAuth URL bauen
$scope = 'identify';
$oauth_url = "https://discord.com/api/oauth2/authorize?client_id=$client_id&redirect_uri=" . urlencode($redirect_uri) . "&response_type=code&scope=$scope";

// Prüfen, ob der Benutzer von einer Dateiseite kommt (Referer-Header oder GET-Parameter)
// Prüfen, ob der Benutzer von einer Dateiseite kommt (Referer-Header oder GET-Parameter)
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Referer ermitteln (falls vorhanden)
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Falls ein "return_to"-Parameter gesetzt ist, hat er Vorrang
if (isset($_GET['return_to']) && !empty($_GET['return_to'])) {
    $_SESSION['return_to_comment'] = $_GET['return_to'];
} elseif (!empty($referer)) {
    // Ansonsten nutze den Referer
    $_SESSION['return_to_comment'] = $referer;
} else {
    // Fallback: Hauptseite
    $_SESSION['return_to_comment'] = 'https://realsnow.de/media';
}


?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Anmeldung - Discord Integration</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Inter', sans-serif;
            padding: 1rem;
            position: relative;
            overflow: hidden;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(156,163,175,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .login-container {
            background: rgba(31, 41, 55, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(75, 85, 99, 0.3);
            padding: 3rem 2.5rem;
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            width: 100%;
            max-width: 420px;
            text-align: center;
            position: relative;
            z-index: 1;
            transform: translateY(0);
            transition: transform 0.3s ease;
        }
        
        .login-container:hover {
            transform: translateY(-5px);
        }
        
        .logo-container {
            background: rgba(75, 85, 99, 0.3);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(107, 114, 128, 0.2);
        }
        
        .discord-icon {
            width: 40px;
            height: 40px;
            filter: brightness(0) invert(1);
        }
        
        h1 {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
            color: #f9fafb;
            background: linear-gradient(135deg, #f9fafb 0%, #d1d5db 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .subtitle {
            color: rgba(209, 213, 219, 0.8);
            font-size: 1rem;
            margin-bottom: 2.5rem;
            font-weight: 400;
        }
        
        .btn-discord {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #5865F2;
            color: #fff;
            text-decoration: none;
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-discord::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-discord:hover::before {
            left: 100%;
        }
        
        .btn-discord:hover {
            background: #4752c4;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(88, 101, 242, 0.4);
        }
        
        .btn-discord:active {
            transform: translateY(0);
        }
        
        .btn-icon {
            width: 24px;
            height: 24px;
            margin-right: 12px;
            filter: brightness(0) invert(1);
        }
        
        .features {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .feature-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            text-align: left;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }
        
        .feature-icon {
            width: 16px;
            height: 16px;
            margin-right: 12px;
            color: #10b981;
        }
        
        .security-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-top: 1.5rem;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .security-icon {
            width: 16px;
            height: 16px;
            margin-right: 6px;
        }
        
        @media (max-width: 768px) {
            .login-container {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .btn-discord {
                font-size: 1rem;
                padding: 0.875rem 1.5rem;
            }
        }

        .btn-guest {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(75, 85, 99, 0.5);
    color: #f9fafb;
    text-decoration: none;
    padding: 0.9rem 2rem;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    width: 100%;
    margin-top: 1rem;
    border: 1px solid rgba(107, 114, 128, 0.3);
    transition: all 0.3s ease;
}

.btn-guest:hover {
    background: rgba(107, 114, 128, 0.7);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.25);
}

        
        @keyframes shimmer {
            0% { background-position: -200px 0; }
            100% { background-position: calc(200px + 100%) 0; }
        }
        
        .loading-shimmer {
            background: linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.1) 50%, transparent 100%);
            background-size: 200px 100%;
            animation: shimmer 2s infinite;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-container">
            <svg class="discord-icon" viewBox="0 0 71 55" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0)">
                    <path d="M60.1045 4.8978C55.5792 2.8214 50.7265 1.2916 45.6527 0.41542C45.5603 0.39851 45.468 0.440769 45.4204 0.525289C44.7963 1.6353 44.105 3.0834 43.6209 4.2216C38.1637 3.4046 32.7345 3.4046 27.3892 4.2216C26.905 3.0581 26.1886 1.6353 25.5617 0.525289C25.5141 0.443589 25.4218 0.40133 25.3294 0.41542C20.2584 1.2888 15.4057 2.8186 10.8776 4.8978C10.8384 4.9147 10.8048 4.9429 10.7825 4.9795C1.57795 18.7309 -0.943561 32.1443 0.293408 45.3914C0.299005 45.4562 0.335386 45.5182 0.385761 45.5576C6.45866 50.0174 12.3413 52.7249 18.1147 54.5195C18.2071 54.5477 18.305 54.5139 18.3638 54.4378C19.7295 52.5728 20.9469 50.6063 21.9907 48.5383C22.0523 48.4172 21.9935 48.2735 21.8676 48.2256C19.9366 47.4931 18.0979 46.6 16.3292 45.5858C16.1893 45.5041 16.1781 45.304 16.3068 45.2082C16.679 44.9293 17.0513 44.6391 17.4067 44.3461C17.471 44.2926 17.5606 44.2813 17.6362 44.3151C29.2558 49.6202 41.8354 49.6202 53.3179 44.3151C53.3935 44.2785 53.4831 44.2898 53.5502 44.3433C53.9057 44.6363 54.2779 44.9293 54.6529 45.2082C54.7816 45.304 54.7732 45.5041 54.6333 45.5858C52.8646 46.6197 51.0259 47.4931 49.0921 48.2228C48.9662 48.2707 48.9102 48.4172 48.9718 48.5383C50.038 50.6034 51.2554 52.5699 52.5959 54.435C52.6519 54.5139 52.7526 54.5477 52.845 54.5195C58.6464 52.7249 64.529 50.0174 70.6019 45.5576C70.6551 45.5182 70.6887 45.459 70.6943 45.3942C72.1747 30.0791 68.2147 16.7757 60.1968 4.9823C60.1772 4.9429 60.1437 4.9147 60.1045 4.8978ZM23.7259 37.3253C20.2276 37.3253 17.3451 34.1136 17.3451 30.1693C17.3451 26.225 20.1717 23.0133 23.7259 23.0133C27.308 23.0133 30.1626 26.2532 30.1066 30.1693C30.1066 34.1136 27.28 37.3253 23.7259 37.3253ZM47.3178 37.3253C43.8196 37.3253 40.9371 34.1136 40.9371 30.1693C40.9371 26.225 43.7636 23.0133 47.3178 23.0133C50.9 23.0133 53.7545 26.2532 53.6986 30.1693C53.6986 34.1136 50.9 37.3253 47.3178 37.3253Z" fill="currentColor"/>
                </g>
                <defs>
                    <clipPath id="clip0">
                        <rect width="71" height="55" fill="white"/>
                    </clipPath>
                </defs>
            </svg>
        </div>
        
        <h1>Willkommen zurück</h1>
        <p class="subtitle">Melden Sie sich mit Ihrem Discord-Konto an, um fortzufahren.</p>
        
        <a href="<?= htmlspecialchars($oauth_url) ?>" class="btn-discord">
            <svg class="btn-icon" viewBox="0 0 71 55" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0)">
                    <path d="M60.1045 4.8978C55.5792 2.8214 50.7265 1.2916 45.6527 0.41542C45.5603 0.39851 45.468 0.440769 45.4204 0.525289C44.7963 1.6353 44.105 3.0834 43.6209 4.2216C38.1637 3.4046 32.7345 3.4046 27.3892 4.2216C26.905 3.0581 26.1886 1.6353 25.5617 0.525289C25.5141 0.443589 25.4218 0.40133 25.3294 0.41542C20.2584 1.2888 15.4057 2.8186 10.8776 4.8978C10.8384 4.9147 10.8048 4.9429 10.7825 4.9795C1.57795 18.7309 -0.943561 32.1443 0.293408 45.3914C0.299005 45.4562 0.335386 45.5182 0.385761 45.5576C6.45866 50.0174 12.3413 52.7249 18.1147 54.5195C18.2071 54.5477 18.305 54.5139 18.3638 54.4378C19.7295 52.5728 20.9469 50.6063 21.9907 48.5383C22.0523 48.4172 21.9935 48.2735 21.8676 48.2256C19.9366 47.4931 18.0979 46.6 16.3292 45.5858C16.1893 45.5041 16.1781 45.304 16.3068 45.2082C16.679 44.9293 17.0513 44.6391 17.4067 44.3461C17.471 44.2926 17.5606 44.2813 17.6362 44.3151C29.2558 49.6202 41.8354 49.6202 53.3179 44.3151C53.3935 44.2785 53.4831 44.2898 53.5502 44.3433C53.9057 44.6363 54.2779 44.9293 54.6529 45.2082C54.7816 45.304 54.7732 45.5041 54.6333 45.5858C52.8646 46.6197 51.0259 47.4931 49.0921 48.2228C48.9662 48.2707 48.9102 48.4172 48.9718 48.5383C50.038 50.6034 51.2554 52.5699 52.5959 54.435C52.6519 54.5139 52.7526 54.5477 52.845 54.5195C58.6464 52.7249 64.529 50.0174 70.6019 45.5576C70.6551 45.5182 70.6887 45.459 70.6943 45.3942C72.1747 30.0791 68.2147 16.7757 60.1968 4.9823C60.1772 4.9429 60.1437 4.9147 60.1045 4.8978ZM23.7259 37.3253C20.2276 37.3253 17.3451 34.1136 17.3451 30.1693C17.3451 26.225 20.1717 23.0133 23.7259 23.0133C27.308 23.0133 30.1626 26.2532 30.1066 30.1693C30.1066 34.1136 27.28 37.3253 23.7259 37.3253ZM47.3178 37.3253C43.8196 37.3253 40.9371 34.1136 40.9371 30.1693C40.9371 26.225 43.7636 23.0133 47.3178 23.0133C50.9 23.0133 53.7545 26.2532 53.6986 30.1693C53.6986 34.1136 50.9 37.3253 47.3178 37.3253Z" fill="currentColor"/>
                </g>
                <defs>
                    <clipPath id="clip0">
                        <rect width="71" height="55" fill="white"/>
                    </clipPath>
                </defs>
            </svg>
            Mit Discord anmelden
        </a>

      <!--  <a href="/media/index.php" class="btn-guest">
    Ohne Anmeldung fortfahren
</a> -->

        
        <div class="features">
            <div class="feature-list">
                <div class="feature-item">
                    <svg class="feature-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    Sichere OAuth 2.0 Authentifizierung
                </div>
                <div class="feature-item">
                    <svg class="feature-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    Keine Passwörter erforderlich
                </div>
                <div class="feature-item">
                    <svg class="feature-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    Schneller Zugriff mit einem Klick
                </div>
            </div>
            
            <div class="security-badge">
                <svg class="security-icon" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                Verschlüsselt & Sicher
            </div>
        </div>
    </div>
</body>
</html>