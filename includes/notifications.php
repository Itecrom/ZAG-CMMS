<?php
/**
 * Notifications System
 * Handles: Member approvals and birthdays
 * Transfers temporarily disabled
 */

declare(strict_types=1);

/**
 * Get pending member approvals count
 */
function getPendingApprovalsCount(PDO $pdo, ?int $homecellId = null): int
{
    $sql = "SELECT COUNT(*) FROM members WHERE status = 'Pending'";

    if ($homecellId) {
        $sql .= " AND homecell_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$homecellId]);
    } else {
        $stmt = $pdo->query($sql);
    }

    return (int) $stmt->fetchColumn();
}

/**
 * Get member transfer requests count
 * Transfers module disabled
 */
function getMemberTransfersCount(PDO $pdo, ?int $homecellId = null): int
{
    return 0;
}

/**
 * Get birthday celebrations this month
 */
function getBirthdayCelebrationsCount(PDO $pdo, ?int $homecellId = null): int
{
    $currentMonth = date('m');
    $currentDay = date('d');

    $sql = "
        SELECT COUNT(*)
        FROM members
        WHERE MONTH(date_of_birth) = ?
        AND DAY(date_of_birth) >= ?
        AND status = 'Active'
    ";

    $params = [$currentMonth, $currentDay];

    if ($homecellId) {
        $sql .= " AND homecell_id = ?";
        $params[] = $homecellId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Get published announcements count for members
 */
function getPublishedAnnouncementsCount(PDO $pdo): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM announcements WHERE status = 'Published' AND audience IN ('All','Members')");
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

/**
 * Get all notifications for dashboard
 */
function getDashboardNotifications(PDO $pdo, int $roleId, ?int $homecellId = null): array
{
    $notifications = [];

    // Super Admin
    if ($roleId === 1) {
        $notifications['pending_approvals'] = getPendingApprovalsCount($pdo);
        $notifications['pending_transfers'] = 0;
        $notifications['birthdays_this_month'] = getBirthdayCelebrationsCount($pdo);
    }
    // Pastor
    elseif ($roleId === 2) {
        $notifications['pending_approvals'] = getPendingApprovalsCount($pdo);
        $notifications['pending_transfers'] = 0;
        $notifications['birthdays_this_month'] = getBirthdayCelebrationsCount($pdo);
    }
    // Homecell Pastor
    elseif ($roleId === 3 && $homecellId) {
        $notifications['pending_approvals'] = getPendingApprovalsCount($pdo, $homecellId);
        $notifications['pending_transfers'] = 0;
        $notifications['birthdays_this_month'] = getBirthdayCelebrationsCount($pdo, $homecellId);
    }
    // Member
    elseif ($roleId === 4) {
        $notifications['announcements'] = getPublishedAnnouncementsCount($pdo);
        $notifications['birthdays_this_month'] = getBirthdayCelebrationsCount($pdo);
    }

    $notifications['total'] = array_sum($notifications);

    return $notifications;
}

/**
 * Get recently approved members
 */
function getRecentlyApprovedMembers(PDO $pdo, int $limit = 5): array
{
    $limit = (int) $limit;

    $stmt = $pdo->query("
        SELECT member_number, full_name AS fullname, created_at
        FROM members
        WHERE status = 'Active'
        ORDER BY created_at DESC
        LIMIT {$limit}
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get recently transferred members
 * Transfers module disabled
 */
function getRecentlyTransferredMembers(PDO $pdo, int $limit = 5): array
{
    return [];
}

/**
 * Get upcoming birthdays
 */
function getUpcomingBirthdays(PDO $pdo, int $days = 30, ?int $homecellId = null): array
{
    $sql = "
        SELECT
            member_number,
            full_name AS fullname,
            date_of_birth,
            DAYOFYEAR(
                DATE_ADD(
                    date_of_birth,
                    INTERVAL YEAR(NOW()) - YEAR(date_of_birth) YEAR
                )
            ) AS birthday_ordinal,
            DAYOFYEAR(NOW()) AS today_ordinal
        FROM members
        WHERE status = 'Active'
        AND DAYOFYEAR(
            DATE_ADD(
                date_of_birth,
                INTERVAL YEAR(NOW()) - YEAR(date_of_birth) YEAR
            )
        ) BETWEEN DAYOFYEAR(NOW()) AND DAYOFYEAR(NOW()) + ?
    ";

    $params = [$days];

    if ($homecellId) {
        $sql .= " AND homecell_id = ?";
        $params[] = $homecellId;
    }

    $sql .= " ORDER BY date_of_birth ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}