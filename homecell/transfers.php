<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| AUTHORIZATION
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if ((int) $_SESSION['role_id'] !== 3) {
    die('Access denied. Homecell Pastors only.');
}

$userId = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| GET HOMECELL ASSIGNED TO PASTOR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id, homecell_name
    FROM homecells
    WHERE pastor_id = ?
    LIMIT 1
");

$stmt->execute([$userId]);

$homecell = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$homecell) {
    die('No homecell has been assigned to your account.');
}

$homecellId = (int) $homecell['id'];
$homecellName = $homecell['homecell_name'] ?? 'Your Homecell';

/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$transfers = [];
$transferTableExists = tableExists($pdo, 'member_transfers');

$transferDateColumn = null;

if ($transferTableExists) {
    try {
        $columns = $pdo->query("SHOW COLUMNS FROM member_transfers")->fetchAll(PDO::FETCH_COLUMN, 0);
        $candidates = ['created_at', 'transferred_at', 'transfer_date', 'date', 'timestamp'];
        foreach ($candidates as $column) {
            if (in_array($column, $columns, true)) {
                $transferDateColumn = $column;
                break;
            }
        }
    } catch (Throwable $e) {
        $transferDateColumn = null;
    }

    $selectedTimestamp = $transferDateColumn ? "mt.$transferDateColumn AS transfer_date" : "NULL AS transfer_date";
    $orderBy = $transferDateColumn ? "ORDER BY mt.$transferDateColumn DESC" : "ORDER BY mt.id DESC";

    $sql = "
        SELECT
            mt.id,
            m.member_number,
            m.full_name,
            COALESCE(hf.homecell_name, 'Unknown') AS from_homecell,
            COALESCE(ht.homecell_name, 'Unknown') AS to_homecell,
            mt.reason,
            $selectedTimestamp
        FROM member_transfers mt
        LEFT JOIN members m ON m.id = mt.member_id
        LEFT JOIN homecells hf ON hf.id = mt.from_homecell_id
        LEFT JOIN homecells ht ON ht.id = mt.to_homecell_id
        WHERE (mt.from_homecell_id = ? OR mt.to_homecell_id = ?)
    ";

    $params = [$homecellId, $homecellId];

    if ($search !== '') {
        $sql .= "
            AND (
                m.full_name LIKE ?
                OR m.member_number LIKE ?
                OR hf.homecell_name LIKE ?
                OR ht.homecell_name LIKE ?
                OR mt.reason LIKE ?
            )
        ";

        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $sql .= " $orderBy";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Homecell Transfers | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>

    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper">

        <section class="content-header">

            <div class="container-fluid">

                <div class="row mb-2">

                    <div class="col-sm-6">

                        <h1>
                            <?= e($homecellName); ?> Transfers
                        </h1>

                    </div>

                </div>

            </div>

        </section>

        <section class="content">

            <div class="container-fluid">

                <div class="card">

                    <div class="card-header">

                        <form method="GET">

                            <div class="input-group">

                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search by name or member number..."
                                    value="<?= e($search); ?>"
                                >

                                <div class="input-group-append">

                                    <button class="btn btn-primary">

                                        <i class="fas fa-search"></i>

                                    </button>

                                </div>

                            </div>

                        </form>

                    </div>

                    <div class="card-body table-responsive p-0">

                        <?php if (!$transferTableExists): ?>
                            <div class="p-4">
                                <div class="alert alert-warning mb-0">
                                    Transfer history is not available. The transfer history table is missing or not configured.
                                </div>
                            </div>
                        <?php else: ?>
                            <table class="table table-hover text-nowrap">

                                <thead>

                                    <tr>
                                        <th>Member No.</th>
                                        <th>Member Name</th>
                                        <th>From Homecell</th>
                                        <th>To Homecell</th>
                                        <th>Reason</th>
                                        <th>Date Transferred</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php if (empty($transfers)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center">
                                                No transfer records found.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($transfers as $transfer): ?>
                                            <tr>
                                                <td><?= e($transfer['member_number']); ?></td>
                                                <td><?= e($transfer['full_name']); ?></td>
                                                <td><?= e($transfer['from_homecell']); ?></td>
                                                <td><?= e($transfer['to_homecell']); ?></td>
                                                <td><?= e($transfer['reason'] ?: 'N/A'); ?></td>
                                                <td><?= $transfer['transfer_date'] ? date('d M Y', strtotime($transfer['transfer_date'])) : 'N/A'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>

                                </tbody>

                            </table>
                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </section>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>