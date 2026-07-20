<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$role = (int) ($_SESSION['role_id'] ?? 0);
$userId = (int) ($_SESSION['user_id'] ?? 0);
$homecellId = null;

if ($role === 3) {
    $h = $pdo->prepare("SELECT id FROM homecells WHERE pastor_id = ? LIMIT 1");
    $h->execute([$userId]);
    $homecellId = $h->fetchColumn() ?: null;
}

try {
    if ($role === 4) {
        // Members: no notifications table entries to mark (they see announcements)
        echo json_encode(['success' => true]);
        exit;
    }

    // Mark all role-specific and homecell-specific notifications as read
    $sql = "UPDATE notifications SET is_read = 1 WHERE is_read = 0 AND (role_id = ? OR role_id IS NULL";
    $params = [$role];

    if ($homecellId !== null) {
        $sql .= " OR homecell_id = ?";
        $params[] = $homecellId;
    }

    $sql .= ")";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    error_log('Mark all notifications read failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'DB error']);
}

exit;
