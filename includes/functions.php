<?php
/**
 * Antigravity — Shared Application Helpers
 * Session security, CSRF protection, vibe metadata, and feed queries.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const ALLOWED_VIBES = ['#Tech', '#Design', '#Campus', '#Music', '#DeepThoughts'];

const SPACE_AVATAR_PALETTE = [
    ['color' => '#00F5D4', 'ring' => 'ring-cyan'],
    ['color' => '#7B2CBF', 'ring' => 'ring-violet'],
    ['color' => '#FF9E00', 'ring' => 'ring-amber'],
    ['color' => '#3A86FF', 'ring' => 'ring-blue'],
    ['color' => '#FF4D8D', 'ring' => 'ring-rose'],
    ['color' => '#70E000', 'ring' => 'ring-lime'],
];

/**
 * Escapes text safely for HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns metadata (slug, accent color, cluster origin) for a vibe tag.
 */
function getVibeMeta(string $vibe): array
{
    $map = [
        '#Tech' => [
            'slug'   => 'tech',
            'label'  => '#Tech',
            'color'  => '#00F5D4',
            'cx'     => 640,
            'cy'     => 240,
        ],
        '#Design' => [
            'slug'   => 'design',
            'label'  => '#Design',
            'color'  => '#7B2CBF',
            'cx'     => 280,
            'cy'     => 340,
        ],
        '#Campus' => [
            'slug'   => 'campus',
            'label'  => '#Campus',
            'color'  => '#3A86FF',
            'cx'     => 920,
            'cy'     => 480,
        ],
        '#Music' => [
            'slug'   => 'music',
            'label'  => '#Music',
            'color'  => '#FF9E00',
            'cx'     => 1160,
            'cy'     => 430,
        ],
        '#DeepThoughts' => [
            'slug'   => 'deep',
            'label'  => '#DeepThoughts',
            'color'  => '#E0AAFF',
            'cx'     => 1380,
            'cy'     => 260,
        ],
    ];

    return $map[$vibe] ?? $map['#DeepThoughts'];
}

/**
 * Generates or retrieves the session CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token in constant time.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sends a standardized JSON response and halts execution.
 */
function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Returns the currently authenticated user row, or null if signed out.
 */
function currentUser(PDO $pdo): ?array
{
    static $cached = false;

    if ($cached !== false) {
        return $cached;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        $cached = null;
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, username, email, bio, avatar_color, avatar_ring, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => (int) $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }

    $cached = $user;
    return $cached;
}

/**
 * Redirects unauthenticated visitors on page routes.
 */
function requireAuthPage(PDO $pdo): array
{
    $user = currentUser($pdo);
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

/**
 * Enforces authentication and CSRF validation for JSON API routes.
 */
function requireAuthApi(PDO $pdo): array
{
    $user = currentUser($pdo);
    if (!$user) {
        jsonResponse(['ok' => false, 'error' => 'Authentication required. Please log in to interact in orbit.'], 401);
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    if (!verifyCsrfToken($token)) {
        jsonResponse(['ok' => false, 'error' => 'Invalid or expired security token. Refresh the page and try again.'], 403);
    }

    return $user;
}

/**
 * Builds 2-character initials for a username.
 */
function getUserInitials(string $username): string
{
    $clean = preg_replace('/[^a-zA-Z0-9]/', '', $username) ?: 'AG';
    return strtoupper(substr($clean, 0, 2));
}

/**
 * Renders a glowing space-ring avatar badge.
 */
function renderAvatarHtml(array $user, string $size = 'md'): string
{
    $initials = e(getUserInitials((string) ($user['username'] ?? 'AG')));
    $color    = e((string) ($user['avatar_color'] ?? '#00F5D4'));
    $ring     = e((string) ($user['avatar_ring'] ?? 'ring-cyan'));
    $sizeCls  = 'avatar-' . preg_replace('/[^a-z]/', '', $size);

    return sprintf(
        '<span class="orbit-avatar %s %s" style="--avatar-color: %s;" aria-hidden="true"><span>%s</span></span>',
        $sizeCls,
        $ring,
        $color,
        $initials
    );
}

/**
 * Formats a timestamp into concise telemetry relative time.
 */
function timeAgo(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return 'just now';
    }

    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . 'd ago';
    }

    return date('M j', $ts);
}

/**
 * Returns remaining time string for ephemeral posts, or null if permanent.
 */
function formatExpiryRemaining(?string $expiresAt): ?string
{
    if (empty($expiresAt)) {
        return null;
    }

    $ts = strtotime($expiresAt);
    if ($ts === false) {
        return null;
    }

    $remaining = $ts - time();
    if ($remaining <= 0) {
        return 'drifting away';
    }

    $hours = (int) floor($remaining / 3600);
    $mins  = (int) floor(($remaining % 3600) / 60);

    if ($hours > 0) {
        return "{$hours}h {$mins}m left";
    }

    return max(1, $mins) . 'm left';
}

/**
 * Fetches active posts with author details, reply count, and viewer boost/anchor flags.
 *
 * Supported $options:
 *  - 'author_id'   => int (filter by post author)
 *  - 'anchored_by' => int (filter by posts anchored by this user)
 */
function fetchFeedPosts(PDO $pdo, ?int $viewerId, array $options = []): array
{
    $viewerId = $viewerId ?? 0;
    $where    = ['(p.expires_at IS NULL OR p.expires_at > NOW())'];
    $params   = [
        ':viewer_boost'  => $viewerId,
        ':viewer_anchor' => $viewerId,
    ];
    $joins    = '';

    if (!empty($options['author_id'])) {
        $where[]             = 'p.user_id = :author_id';
        $params[':author_id'] = (int) $options['author_id'];
    }

    if (!empty($options['anchored_by'])) {
        $joins                 .= ' INNER JOIN anchors fa ON fa.post_id = p.id AND fa.user_id = :anchored_by ';
        $params[':anchored_by'] = (int) $options['anchored_by'];
    }

    $sql = "
        SELECT
            p.id,
            p.user_id,
            p.content,
            p.image_path,
            p.vibe_tag,
            p.gravity_score,
            p.pos_x,
            p.pos_y,
            p.is_ephemeral,
            p.expires_at,
            p.created_at,
            u.username,
            u.avatar_color,
            u.avatar_ring,
            (SELECT COUNT(*) FROM tethers t WHERE t.post_id = p.id) AS tether_count,
            EXISTS(SELECT 1 FROM boosts b WHERE b.post_id = p.id AND b.user_id = :viewer_boost) AS has_boosted,
            EXISTS(SELECT 1 FROM anchors a WHERE a.post_id = p.id AND a.user_id = :viewer_anchor) AS has_anchored
        FROM posts p
        INNER JOIN users u ON u.id = p.user_id
        {$joins}
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['id']            = (int) $row['id'];
        $row['user_id']       = (int) $row['user_id'];
        $row['gravity_score'] = (int) $row['gravity_score'];
        $row['pos_x']         = (float) $row['pos_x'];
        $row['pos_y']         = (float) $row['pos_y'];
        $row['is_ephemeral']  = (bool) $row['is_ephemeral'];
        $row['tether_count']  = (int) $row['tether_count'];
        $row['has_boosted']   = (bool) $row['has_boosted'];
        $row['has_anchored']  = (bool) $row['has_anchored'];
    }
    unset($row);

    return $rows;
}
