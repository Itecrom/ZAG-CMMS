<?php
/**
 * Analytics and Audit Functions
 * Track system usage, member activities, and generate reports
 */

declare(strict_types=1);

/**
 * Log user action for audit trail
 */
function logAudit(PDO $pdo, int $userId, string $action, string $description, ?string $ipAddress = null): bool
{
    if (!$ipAddress) {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }

    // Create audit table if it doesn't exist
    $createTableSQL = "
        CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            description TEXT,
            ip_address VARCHAR(45),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ";

    try {
        $pdo->exec($createTableSQL);

        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, description, ip_address)
            VALUES (?, ?, ?, ?)
        ");

        return $stmt->execute([$userId, $action, $description, $ipAddress]);
    } catch (Exception $e) {
        error_log('Audit log error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get dashboard statistics
 */
function getDashboardStats(PDO $pdo): array
{
    $stats = [];

    try {
        // Total members
        $stats['total_members'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members"
        )->fetchColumn();

        // Active members
        $stats['active_members'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members WHERE status = 'Active'"
        )->fetchColumn();

        // Pending members
        $stats['pending_members'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members WHERE status = 'Pending'"
        )->fetchColumn();

        // Transferred members
        $stats['transferred_members'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members WHERE status = 'Transferred'"
        )->fetchColumn();

        // Deceased members
        $stats['deceased_members'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members WHERE status = 'Deceased'"
        )->fetchColumn();

        // Disapproved members
        $stats['disapproved_members'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members WHERE status = 'Disapproved'"
        )->fetchColumn();

        // Home cells
        $stats['total_homecells'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM homecells"
        )->fetchColumn();

        // Ministries
        $stats['total_ministries'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM ministries"
        )->fetchColumn();

        // Families
        try {
            $stats['total_families'] = (int) $pdo->query(
                "SELECT COUNT(*) FROM families"
            )->fetchColumn();
        } catch (Exception $e) {
            $stats['total_families'] = 0;
        }

        // Total users
        $stats['total_users'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM users"
        )->fetchColumn();

        // Members added this month
        $stats['new_members_this_month'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM members WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())"
        )->fetchColumn();

    } catch (Exception $e) {
        error_log('Stats error: ' . $e->getMessage());
    }

    return $stats;
}

/**
 * Get member growth data (last 12 months)
 */
function getMemberGrowthData(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT 
            MONTH(created_at) as month,
            YEAR(created_at) as year,
            COUNT(*) as count
        FROM members
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY YEAR(created_at), MONTH(created_at)
        ORDER BY YEAR(created_at), MONTH(created_at)
    ");

    $growth = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $monthYear = date('M Y', mktime(0, 0, 0, (int)$row['month'], 1, (int)$row['year']));
        $growth[$monthYear] = (int) $row['count'];
    }

    return $growth;
}

/**
 * Get homecell distribution
 */
function getHomecellDistribution(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT 
            h.homecell_name,
            COUNT(m.id) as member_count
        FROM homecells h
        LEFT JOIN members m ON m.homecell_id = h.id AND m.status = 'Active'
        GROUP BY h.id, h.homecell_name
        ORDER BY member_count DESC
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get ministry distribution
 */
function getMinistryDistribution(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT 
            m.ministry_name AS name,
            COUNT(mm.id) as member_count
        FROM ministries m
        LEFT JOIN member_ministries mm ON mm.ministry_id = m.id
        LEFT JOIN members mb ON mb.id = mm.member_id AND mb.status = 'Active'
        GROUP BY m.id, m.ministry_name
        ORDER BY member_count DESC
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get member status distribution
 */
function getMemberStatusDistribution(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count
        FROM members
        GROUP BY status
    ");

    $distribution = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $distribution[$row['status']] = (int) $row['count'];
    }

    return $distribution;
}

/**
 * Get audit logs with role-based filtering and pagination
 *
 * @param PDO $pdo
 * @param int $roleId 1=Admin, 2=Pastor, 3=Homecell Pastor, 4=Member
 * @param int $userId The current user's ID
 * @param int $page Page number (1-based)
 * @param int $perPage Items per page
 * @param string $search Optional search term
 * @return array ['logs' => [], 'total' => 0, 'pages' => 0]
 */
function getAuditLogs(PDO $pdo, int $roleId, int $userId, int $page = 1, int $perPage = 20, string $search = ''): array
{
    $offset = ($page - 1) * $perPage;
    $where = [];
    $params = [];

    // Role-based filtering
    if ($roleId === 4) {
        // Member: only see their own logs
        $where[] = 'al.user_id = ?';
        $params[] = $userId;
    } elseif ($roleId === 3) {
        // Homecell Pastor: see logs for members in their homecell
        $where[] = 'm.homecell_id = (SELECT homecell_id FROM homecells WHERE pastor_id = ? LIMIT 1)';
        $params[] = $userId;
    }
    // Admin (1) and Pastor (2) see all logs

    // Search filter
    if ($search !== '') {
        $where[] = '(u.full_name LIKE ? OR al.action LIKE ? OR al.description LIKE ?)';
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    // Get total count
    $countSql = "
        SELECT COUNT(*)
        FROM audit_logs al
        LEFT JOIN users u ON u.id = al.user_id
        LEFT JOIN members m ON m.user_id = al.user_id
        {$whereClause}
    ";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pages = (int) ceil($total / $perPage);

    // Get logs
    $sql = "
        SELECT
            al.id,
            al.user_id,
            al.action,
            al.description,
            al.ip_address,
            al.created_at,
            u.full_name as user_name,
            m.member_number,
            m.full_name as member_name
        FROM audit_logs al
        LEFT JOIN users u ON u.id = al.user_id
        LEFT JOIN members m ON m.user_id = al.user_id
        {$whereClause}
        ORDER BY al.created_at DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'logs' => $logs,
        'total' => $total,
        'pages' => $pages,
        'page' => $page
    ];
}

/**
 * Get recent audit logs (backward compatibility)
 */
function getRecentAuditLogs(PDO $pdo, int $limit = 10): array
{
    $result = getAuditLogs($pdo, 1, 0, 1, $limit);
    return $result['logs'];
}

/**
 * Security check - log login activity
 */
function logLoginActivity(PDO $pdo, int $userId): void
{
    logAudit($pdo, $userId, 'LOGIN', 'User logged in successfully');
}

/**
 * Security check - log logout activity
 */
function logLogoutActivity(PDO $pdo, int $userId): void
{
    logAudit($pdo, $userId, 'LOGOUT', 'User logged out');
}

/**
 * Security check - log suspicious activity
 */
function logSuspiciousActivity(PDO $pdo, string $action, string $description): void
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO suspicious_activities (action, description, ip_address, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$action, $description, $ipAddress]);
    } catch (Exception $e) {
        error_log('Suspicious activity log error: ' . $e->getMessage());
    }
}
