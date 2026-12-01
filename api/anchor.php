<?php
/**
 * Antigravity API — Anchor Post (Bookmark / Save to Personal Orbit Dock)
 * POST JSON or form-encoded: { post_id: int }
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$pdo  = getDB();
$user = requireAuthApi($pdo);

$rawBody = file_get_contents('php://input');
$data    = json_decode($rawBody ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$postId = (int) ($data['post_id'] ?? 0);
if ($postId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Invalid post ID.'], 422);
}

$postStmt = $pdo->prepare(
    'SELECT id FROM posts WHERE id = :id AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1'
);
$postStmt->execute([':id' => $postId]);
if (!$postStmt->fetch()) {
    jsonResponse(['ok' => false, 'error' => 'Post not found or has drifted away.'], 404);
}

$checkStmt = $pdo->prepare(
    'SELECT id FROM anchors WHERE user_id = :user_id AND post_id = :post_id LIMIT 1'
);
$checkStmt->execute([
    ':user_id' => (int) $user['id'],
    ':post_id' => $postId,
]);
$existing = $checkStmt->fetch();

if ($existing) {
    $delStmt = $pdo->prepare('DELETE FROM anchors WHERE id = :id');
    $delStmt->execute([':id' => (int) $existing['id']]);
    $anchored = false;
} else {
    $insStmt = $pdo->prepare('INSERT INTO anchors (user_id, post_id) VALUES (:user_id, :post_id)');
    $insStmt->execute([
        ':user_id' => (int) $user['id'],
        ':post_id' => $postId,
    ]);
    $anchored = true;
}

jsonResponse([
    'ok'       => true,
    'post_id'  => $postId,
    'anchored' => $anchored,
]);
