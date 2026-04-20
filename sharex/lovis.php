<?php
header("Content-Type: text/plain");

/* =======================
   KONFIGURATION
======================= */
$key        = "LOVIS2405";
$uploadhost = "https://realsnow.de/media/img/";
$redirect   = "https://realsnow.de/media/";

$dbHost = "localhost";
$dbName = "image_share";
$dbUser = "root";
$dbPass = "";

$user_id = 3; // SNOW → immer User ID 1

/* =======================
   ROBOTS
======================= */
if ($_SERVER["REQUEST_URI"] === "/robots.txt") {
    die("User-agent: *\nDisallow: /");
}

/* =======================
   KEY CHECK
======================= */
if (!isset($_POST['k']) || $_POST['k'] !== $key) {
    header("Location: $redirect");
    exit;
}

if (!isset($_FILES['d'])) {
    die("No file uploaded.");
}

/* =======================
   UPLOAD
======================= */
$originalName = $_FILES['d']['name'];
$tmpFile      = $_FILES['d']['tmp_name'];
$size         = $_FILES['d']['size'];
$extension    = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

$allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
if (!in_array($extension, $allowedExt)) {
    die("Invalid file type.");
}

/* =======================
   ZIELORDNER (../img/)
======================= */
$targetDir = realpath(__DIR__ . "/../img") . "/";

if (!is_dir($targetDir) || !is_writable($targetDir)) {
    die("Upload directory not writable.");
}

$tempPath = $targetDir . basename($originalName);

if (!move_uploaded_file($tmpFile, $tempPath)) {
    die("Upload failed.");
}

/* =======================
   DATEI UMBENENNEN
======================= */
$md5     = md5_file($tempPath);
$newName = $md5 . "." . $extension;
$newPath = $targetDir . $newName;

rename($tempPath, $newPath);

/* =======================
   MIME CHECK
======================= */
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $newPath);
finfo_close($finfo);

if (!str_starts_with($mime, 'image/')) {
    unlink($newPath);
    die("Not an image.");
}

/* =======================
   DB VERBINDUNG
======================= */
try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    unlink($newPath);
    die("DB Error");
}

/* =======================
   INSERT
======================= */
$stmt = $pdo->prepare("
    INSERT INTO images
    (user_id, filename, uploaded_at, is_approved, file_type, token, size, comments_enabled, is_public, category)
    VALUES
    (:user_id, :filename, NOW(), 1, 'image', :token, :size, 1, 0, 'Unkategorisiert')
");

$stmt->execute([
    ":user_id"  => $user_id,
    ":filename" => $newName,
    ":token"    => $md5,
    ":size"     => $size
]);

/* =======================
   AUSGABE
======================= */
echo $uploadhost . $newName;
