<?php
/**
 * Antigravity API — Create Post ("Launch a Thought")
 * POST multipart/form-data: content, vibe_tag, is_ephemeral, image (optional)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$pdo  = getDB();
$user = requireAuthApi($pdo);

$content     = trim((string) ($_POST['content'] ?? ''));
$vibeTag     = trim((string) ($_POST['vibe_tag'] ?? '#DeepThoughts'));
$isEphemeral = !empty($_POST['is_ephemeral']) && $_POST['is_ephemeral'] !== '0' && $_POST['is_ephemeral'] !== 'false';

if ($content === '') {
    jsonResponse(['ok' => false, 'error' => 'Your thought cannot be empty.'], 422);
}

if (mb_strlen($content, 'UTF-8') > 500) {
    jsonResponse(['ok' => false, 'error' => 'Thoughts are limited to 500 characters.'], 422);
}

if (!in_array($vibeTag, ALLOWED_VIBES, true)) {
    jsonResponse(['ok' => false, 'error' => 'Invalid vibe frequency selected.'], 422);
}

// Handle optional image upload safely
$imagePath = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['ok' => false, 'error' => 'Image upload failed (error code ' . (int) $file['error'] . ').'], 400);
    }

    if ($file['size'] > 4 * 1024 * 1024) {
        jsonResponse(['ok' => false, 'error' => 'Image must be 4 MB or smaller.'], 422);
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $mimeMap  = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($mimeMap[$mimeType])) {
        jsonResponse(['ok' => false, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'], 422);
    }

    $uploadDir = __DIR__ . '/../uploads/posts';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        jsonResponse(['ok' => false, 'error' => 'Server could not initialize upload directory.'], 500);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $mimeMap[$mimeType];
    $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        jsonResponse(['ok' => false, 'error' => 'Failed to store uploaded image.'], 500);
    }

    $imagePath = 'uploads/posts/' . $filename;
}

// Spawn coordinates organically inside the selected vibe cluster
$vibeMeta = getVibeMeta($vibeTag);
$angle    = random_int(0, 359) * (M_PI / 180);
$radius   = random_int(60, 220);
$posX     = round($vibeMeta['cx'] + cos($angle) * $radius, 2);
$posY     = round($vibeMeta['cy'] + sin($angle) * $radius, 2);
$posX     = max(80.0, min(1680.0, $posX));
$posY     = max(80.0, min(940.0, $posY));

$expiresAt = $isEphemeral ? date('Y-m-d H:i:s', time() + 86400) : null;

$stmt = $pdo->prepare(
    'INSERT INTO posts (user_id, content, image_path, vibe_tag, gravity_score, pos_x, pos_y, is_ephemeral, expires_at)
     VALUES (:user_id, :content, :image_path, :vibe_tag, 0, :pos_x, :pos_y, :is_ephemeral, :expires_at)'
);

$stmt->execute([
    ':user_id'      => (int) $user['id'],
    ':content'      => $content,
    ':image_path'   => $imagePath,
    ':vibe_tag'     => $vibeTag,
    ':pos_x'        => $posX,
    ':pos_y'        => $posY,
    ':is_ephemeral' => $isEphemeral ? 1 : 0,
    ':expires_at'   => $expiresAt,
]);

$postId = (int) $pdo->lastInsertId();

jsonResponse([
    'ok'   => true,
    'post' => [
        'id'            => $postId,
        'user_id'       => (int) $user['id'],
        'username'      => $user['username'],
        'initials'      => getUserInitials($user['username']),
        'avatar_color'  => $user['avatar_color'],
        'avatar_ring'   => $user['avatar_ring'],
        'content'       => $content,
        'image_path'    => $imagePath,
        'vibe_tag'      => $vibeTag,
        'vibe_slug'     => $vibeMeta['slug'],
        'vibe_color'    => $vibeMeta['color'],
        'gravity_score' => 0,
        'pos_x'         => $posX,
        'pos_y'         => $posY,
        'is_ephemeral'  => $isEphemeral,
        'expires_at'    => $expiresAt,
        'expires_label' => formatExpiryRemaining($expiresAt),
        'time_ago'      => 'just now',
        'tether_count'  => 0,
        'has_boosted'   => false,
        'has_anchored'  => false,
    ],
], 201);
