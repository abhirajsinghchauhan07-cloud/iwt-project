<?php
/**
 * Antigravity API — Boost Post (Toggle Upvote / Gravity Score)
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

try {
    $pdo->beginTransaction();

    $postStmt = $pdo->prepare(
        'SELECT id, gravity_score
         FROM posts
         WHERE id = :id AND (expires_at IS NULL OR expires_at > NOW())
         FOR UPDATE'
    );
    $postStmt->execute([':id' => $postId]);
    $post = $postStmt->fetch();

    if (!$post) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => 'Post not found or has drifted away.'], 404);
    }

    $checkStmt = $pdo->prepare(
        'SELECT id FROM boosts WHERE user_id = :user_id AND post_id = :post_id LIMIT 1'
    );
    $checkStmt->execute([
        ':user_id' => (int) $user['id'],
        ':post_id' => $postId,
    ]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $delStmt = $pdo->prepare('DELETE FROM boosts WHERE id = :id');
        $delStmt->execute([':id' => (int) $existing['id']]);

        $updStmt = $pdo->prepare('UPDATE posts SET gravity_score = GREATEST(0, gravity_score - 1) WHERE id = :id');
        $updStmt->execute([':id' => $postId]);
        $boosted = false;
    } else {
        $insStmt = $pdo->prepare('INSERT INTO boosts (user_id, post_id) VALUES (:user_id, :post_id)');
        $insStmt->execute([
            ':user_id' => (int) $user['id'],
            ':post_id' => $postId,
        ]);

        $updStmt = $pdo->prepare('UPDATE posts SET gravity_score = gravity_score + 1 WHERE id = :id');
        $updStmt->execute([':id' => $postId]);
        $boosted = true;
    }

    $scoreStmt = $pdo->prepare('SELECT gravity_score FROM posts WHERE id = :id');
    $scoreStmt->execute([':id' => $postId]);
    $newScore = (int) $scoreStmt->fetchColumn();

    $pdo->commit();

    jsonResponse([
        'ok'            => true,
        'post_id'       => $postId,
        'boosted'       => $boosted,
        'gravity_score' => $newScore,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Boost API error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'Could not update gravity boost.'], 500);
}
