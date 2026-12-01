<?php
/**
 * Antigravity API — Tether Replies
 * GET  ?post_id=123              -> Returns parent post summary and all tethered replies
 * POST { post_id, content }      -> Creates a new tethered reply (authenticated)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $postId = (int) ($_GET['post_id'] ?? 0);
    if ($postId <= 0) {
        jsonResponse(['ok' => false, 'error' => 'Invalid post ID.'], 422);
    }

    $postStmt = $pdo->prepare(
        'SELECT p.id, p.content, p.vibe_tag, p.gravity_score, p.pos_x, p.pos_y, p.created_at,
                u.username, u.avatar_color, u.avatar_ring
         FROM posts p
         INNER JOIN users u ON u.id = p.user_id
         WHERE p.id = :id AND (p.expires_at IS NULL OR p.expires_at > NOW())
         LIMIT 1'
    );
    $postStmt->execute([':id' => $postId]);
    $post = $postStmt->fetch();

    if (!$post) {
        jsonResponse(['ok' => false, 'error' => 'Parent post not found or has drifted away.'], 404);
    }

    $tetherStmt = $pdo->prepare(
        'SELECT t.id, t.post_id, t.user_id, t.content, t.created_at,
                u.username, u.avatar_color, u.avatar_ring
         FROM tethers t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.post_id = :post_id
         ORDER BY t.created_at ASC'
    );
    $tetherStmt->execute([':post_id' => $postId]);
    $tethers = $tetherStmt->fetchAll();

    $formattedTethers = array_map(static function (array $row): array {
        return [
            'id'           => (int) $row['id'],
            'post_id'      => (int) $row['post_id'],
            'user_id'      => (int) $row['user_id'],
            'username'     => $row['username'],
            'initials'     => getUserInitials($row['username']),
            'avatar_color' => $row['avatar_color'],
            'avatar_ring'  => $row['avatar_ring'],
            'content'      => $row['content'],
            'time_ago'     => timeAgo($row['created_at']),
        ];
    }, $tethers);

    $vibeMeta = getVibeMeta($post['vibe_tag']);

    jsonResponse([
        'ok'   => true,
        'post' => [
            'id'            => (int) $post['id'],
            'username'      => $post['username'],
            'initials'      => getUserInitials($post['username']),
            'avatar_color'  => $post['avatar_color'],
            'avatar_ring'   => $post['avatar_ring'],
            'content'       => $post['content'],
            'vibe_tag'      => $post['vibe_tag'],
            'vibe_color'    => $vibeMeta['color'],
            'gravity_score' => (int) $post['gravity_score'],
            'pos_x'         => (float) $post['pos_x'],
            'pos_y'         => (float) $post['pos_y'],
            'time_ago'      => timeAgo($post['created_at']),
        ],
        'tethers' => $formattedTethers,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = requireAuthApi($pdo);

    $rawBody = file_get_contents('php://input');
    $data    = json_decode($rawBody ?: '', true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $postId  = (int) ($data['post_id'] ?? 0);
    $content = trim((string) ($data['content'] ?? ''));

    if ($postId <= 0) {
        jsonResponse(['ok' => false, 'error' => 'Invalid post ID.'], 422);
    }

    if ($content === '') {
        jsonResponse(['ok' => false, 'error' => 'Tether reply cannot be empty.'], 422);
    }

    if (mb_strlen($content, 'UTF-8') > 400) {
        jsonResponse(['ok' => false, 'error' => 'Tether replies are limited to 400 characters.'], 422);
    }

    $postCheck = $pdo->prepare(
        'SELECT id FROM posts WHERE id = :id AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1'
    );
    $postCheck->execute([':id' => $postId]);
    if (!$postCheck->fetch()) {
        jsonResponse(['ok' => false, 'error' => 'Parent post not found or has drifted away.'], 404);
    }

    $ins = $pdo->prepare(
        'INSERT INTO tethers (post_id, user_id, content) VALUES (:post_id, :user_id, :content)'
    );
    $ins->execute([
        ':post_id' => $postId,
        ':user_id' => (int) $user['id'],
        ':content' => $content,
    ]);

    $tetherId = (int) $pdo->lastInsertId();

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM tethers WHERE post_id = :post_id');
    $countStmt->execute([':post_id' => $postId]);
    $tetherCount = (int) $countStmt->fetchColumn();

    jsonResponse([
        'ok'           => true,
        'tether_count' => $tetherCount,
        'tether'       => [
            'id'           => $tetherId,
            'post_id'      => $postId,
            'user_id'      => (int) $user['id'],
            'username'     => $user['username'],
            'initials'     => getUserInitials($user['username']),
            'avatar_color' => $user['avatar_color'],
            'avatar_ring'  => $user['avatar_ring'],
            'content'      => $content,
            'time_ago'     => 'just now',
        ],
    ], 201);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
