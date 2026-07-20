<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/analytics.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

if (!in_array($_SESSION['role_id'], [1, 2, 3], true)) {
    die('Access denied');
}

$assignedHomecellId = null;
if ((int) $_SESSION['role_id'] === 3) {
    $stmt = $pdo->prepare("SELECT id FROM homecells WHERE pastor_id = ? LIMIT 1");
    $stmt->execute([(int) $_SESSION['user_id']]);
    $homecell = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$homecell) {
        die('No homecell has been assigned to your account.');
    }

    $assignedHomecellId = (int) $homecell['id'];
}

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/

$isExportRequest = array_key_exists('type', $_GET);
$exportType = $isExportRequest ? trim($_GET['type'] ?? '') : '';
$search     = trim($_GET['search'] ?? '');
$homecellId = (int) ($_GET['homecell_id'] ?? 0);
$ministryId = (int) ($_GET['ministry_id'] ?? 0);
$familyId   = (int) ($_GET['family_id'] ?? 0);
$status     = trim($_GET['status'] ?? 'all'); // all, Active, Pending, Deceased, Transferred

$familyTable = getExistingTable($pdo, ['family', 'families']);
$familyNameColumn = $familyTable ? getExistingColumn($pdo, $familyTable, ['family_name', 'name']) : null;
$familyEnabled = $familyTable !== null && $familyNameColumn !== null && columnExists($pdo, 'members', 'family_id');
$familyGroups = [];

try {
    if (tableExists($pdo, 'member_relationships')) {
        $familyGroupStmt = $pdo->prepare('SELECT mr.member_id AS anchor_id, m1.full_name AS anchor_name, mr.related_member_id AS linked_member_id
            FROM member_relationships mr
            JOIN members m1 ON m1.id = mr.member_id
            ORDER BY m1.full_name');
        $familyGroupStmt->execute();
        $familyGroupRows = $familyGroupStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $groupMap = [];
        foreach ($familyGroupRows as $row) {
            $anchorId = (int) ($row['anchor_id'] ?? 0);
            $anchorName = trim((string) ($row['anchor_name'] ?? ''));
            $linkedMemberId = (int) ($row['linked_member_id'] ?? 0);

            if ($anchorId <= 0) {
                continue;
            }

            if (!isset($groupMap[$anchorId])) {
                $groupMap[$anchorId] = [
                    'id' => $anchorId,
                    'name' => $anchorName !== '' ? trim((string) preg_replace('/^.*\s+/', '', $anchorName)) . ' Family' : 'Family Group',
                    'members' => []
                ];
            }

            if ($linkedMemberId > 0) {
                $groupMap[$anchorId]['members'][] = $linkedMemberId;
            }
        }

        $familyGroups = array_values($groupMap);
    }
} catch (Exception $e) {
    $familyGroups = [];
}

/*
|--------------------------------------------------------------------------
| BUILD QUERY
|--------------------------------------------------------------------------
*/

$familySelect = "NULL AS family_name";
$familyJoin = "";
try {
    if ($familyEnabled) {
        $familySelect = "f.{$familyNameColumn} AS family_name";
        $familyJoin = "LEFT JOIN {$familyTable} f ON f.id = m.family_id";
    }
} catch (Exception $e) {
    // ignore, fall back to NULL family_name
}

// Also support new family_members table for export
$familyMembersEnabled = tableExists($pdo, 'family_members') && tableExists($pdo, 'families');

$ministryDirect = false;
$memberMinistryRelationEnabled = false;
$ministrySelect = "NULL AS ministry_name";
$ministryJoin = "";

try {
    $ministryDirect = columnExists($pdo, 'members', 'ministry_id');
    $memberMinistryRelationEnabled = tableExists($pdo, 'member_ministries') && tableExists($pdo, 'ministries');
    if ($memberMinistryRelationEnabled) {
        $ministryDirect = false;
    }
} catch (Exception $e) {
    // ignore; if detection fails, fall back to direct column behavior
}

if ($memberMinistryRelationEnabled) {
    $ministrySelect = "(
            SELECT GROUP_CONCAT(min.ministry_name SEPARATOR ', ')
            FROM member_ministries mm
            JOIN ministries min ON min.id = mm.ministry_id
            WHERE mm.member_id = m.id
        ) AS ministry_name";
} elseif ($ministryDirect) {
    $ministrySelect = "min.ministry_name";
    $ministryJoin = "LEFT JOIN ministries min ON min.id = m.ministry_id";
}

$sql = "
    SELECT 
        m.id,
        m.member_number, 
        m.full_name, 
        m.gender,
        m.date_of_birth,
        m.status, 
        m.created_at,
        h.homecell_name,
        {$ministrySelect},
        {$familySelect},
        COALESCE(u.email, m.email) AS user_email,
        COALESCE(u.phone, m.phone) AS user_phone
    FROM members m
    LEFT JOIN homecells h ON h.id = m.homecell_id
    {$ministryJoin}
    {$familyJoin}
    LEFT JOIN users u ON u.id = m.user_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (m.full_name LIKE ? OR m.member_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($assignedHomecellId !== null) {
    $sql .= " AND m.homecell_id = ?";
    $params[] = $assignedHomecellId;
    $homecellId = $assignedHomecellId;
} elseif ($homecellId > 0) {
    $sql .= " AND m.homecell_id = ?";
    $params[] = $homecellId;
}

if ($ministryId > 0) {
    if ($memberMinistryRelationEnabled) {
        $sql .= " AND EXISTS (
            SELECT 1 FROM member_ministries mm
            WHERE mm.member_id = m.id AND mm.ministry_id = ?
        )";
    } elseif ($ministryDirect) {
        $sql .= " AND m.ministry_id = ?";
    }
    $params[] = $ministryId;
}

if ($familyId > 0) {
    if ($familyEnabled) {
        $sql .= " AND m.family_id = ?";
        $params[] = $familyId;
    } elseif ($familyMembersEnabled) {
        $sql .= " AND EXISTS (
            SELECT 1 FROM family_members fm
            WHERE fm.member_id = m.id AND fm.family_id = ?
        )";
        $params[] = $familyId;
    } elseif (!empty($familyGroups)) {
        $sql .= " AND EXISTS (
            SELECT 1
            FROM (
                SELECT member_id AS family_anchor_id, related_member_id AS family_member_id
                FROM member_relationships
                UNION
                SELECT member_id AS family_anchor_id, member_id AS family_member_id
                FROM member_relationships
            ) fg
            WHERE fg.family_member_id = m.id AND fg.family_anchor_id = ?
        )";
        $params[] = $familyId;
    }
}

if ($status !== 'all' && $status !== '') {
    $sql .= " AND m.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY m.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If this script is visited without specifying 'type', show a simple UI to pick export type and filters
if (!$isExportRequest) {
    $homecells = $pdo->query("SELECT id, homecell_name FROM homecells ORDER BY homecell_name")->fetchAll();
    $ministries = $pdo->query("SELECT id, ministry_name FROM ministries ORDER BY ministry_name")->fetchAll();
    $families = [];
    try {
        if ($familyEnabled) {
            $families = $pdo->query("SELECT id, {$familyNameColumn} AS family_name FROM {$familyTable} ORDER BY {$familyNameColumn}")->fetchAll();
        } elseif ($familyMembersEnabled) {
            $families = $pdo->query("SELECT id, family_name FROM families ORDER BY family_name")->fetchAll();
        } elseif (!empty($familyGroups)) {
            $families = $familyGroups;
        }
    } catch (Exception $e) {
        $families = [];
    }

    // Render simple UI
    ?><!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Export Members | ZAG-CMMS</title>
        <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
        <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
    </head>
    <body class="hold-transition">
    <div class="wrapper">
        <?php require_once '../includes/navbar.php'; ?>
        <?php require_once '../includes/sidebar.php'; ?>

        <div class="content-wrapper p-4">
            <h3><?= _e('export_members_title'); ?></h3>

            <div class="card mb-3">
                <div class="card-body">
                    <form action="export-members.php" method="GET" class="form-inline">
                        <input type="text" name="search" class="form-control mr-2" placeholder="<?= _e('search'); ?>..." value="<?= e($search); ?>">
                        <select name="homecell_id" class="form-control mr-2">
                            <option value=""><?= _e('all_homecells'); ?></option>
                            <?php foreach ($homecells as $h): ?>
                                <option value="<?= $h['id']; ?>" <?= ($homecellId > 0 && (int) $h['id'] === $homecellId) ? 'selected' : ''; ?>><?= e($h['homecell_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="ministry_id" class="form-control mr-2">
                            <option value=""><?= _e('all_ministries'); ?></option>
                            <?php foreach ($ministries as $m): ?>
                                <option value="<?= $m['id']; ?>" <?= ($ministryId > 0 && (int) $m['id'] === $ministryId) ? 'selected' : ''; ?>><?= e($m['ministry_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="family_id" class="form-control mr-2" <?= ($familyEnabled || $familyMembersEnabled) ? '' : 'disabled'; ?> >
                            <option value=""><?= ($familyEnabled || $familyMembersEnabled || !empty($familyGroups)) ? _e('all_families') : _e('family_management'); ?></option>
                            <?php if ($familyEnabled): ?>
                                <?php foreach ($families as $f): ?>
                                    <option value="<?= $f['id']; ?>" <?= ($familyId > 0 && (int) $f['id'] === $familyId) ? 'selected' : ''; ?>><?= e($f['family_name']); ?></option>
                                <?php endforeach; ?>
                            <?php elseif ($familyMembersEnabled): ?>
                                <?php foreach ($families as $f): ?>
                                    <option value="<?= $f['id']; ?>" <?= ($familyId > 0 && (int) $f['id'] === $familyId) ? 'selected' : ''; ?>><?= e($f['family_name']); ?></option>
                                <?php endforeach; ?>
                            <?php elseif (!empty($familyGroups)): ?>
                                <?php foreach ($families as $f): ?>
                                    <option value="<?= $f['id']; ?>" <?= ($familyId > 0 && (int) $f['id'] === $familyId) ? 'selected' : ''; ?>><?= e($f['name']); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <select name="status" class="form-control mr-2">
                            <option value="all" <?= $status === 'all' ? 'selected' : ''; ?>><?= _e('all'); ?></option>
                            <option value="Active" <?= $status === 'Active' ? 'selected' : ''; ?>><?= _e('active'); ?></option>
                            <option value="Pending" <?= $status === 'Pending' ? 'selected' : ''; ?>><?= _e('pending'); ?></option>
                            <option value="Transferred" <?= $status === 'Transferred' ? 'selected' : ''; ?>><?= _e('transferred'); ?></option>
                            <option value="Deceased" <?= $status === 'Deceased' ? 'selected' : ''; ?>><?= _e('deceased'); ?></option>
                        </select>
                        <button type="submit" name="type" value="pdf" class="btn btn-success mr-2"><?= _e('export_pdf'); ?></button>
                        <button type="submit" name="type" value="excel" class="btn btn-info"><?= _e('export_excel'); ?></button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Filtered Members</h3>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th><?= _e('member_number'); ?></th>
                                <th><?= _e('full_name'); ?></th>
                                <th><?= _e('email'); ?></th>
                                <th><?= _e('phone'); ?></th>
                                <th><?= _e('homecell'); ?></th>
                                <th><?= _e('ministry'); ?></th>
                                <?php if ($familyEnabled): ?><th><?= _e('family'); ?></th><?php endif; ?>
                                <th><?= _e('status'); ?></th>
                                <th><?= _e('joined'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($members) > 0): ?>
                                <?php foreach ($members as $m): ?>
                                    <tr>
                                        <td><?= e($m['member_number'] ?? '-'); ?></td>
                                        <td><?= e($m['full_name'] ?? '-'); ?></td>
                                        <td><?= e($m['user_email'] ?? '-'); ?></td>
                                        <td><?= e($m['user_phone'] ?? '-'); ?></td>
                                        <td><?= e($m['homecell_name'] ?? '-'); ?></td>
                                        <td><?= e($m['ministry_name'] ?? '-'); ?></td>
                                        <?php if ($familyEnabled): ?><td><?= e($m['family_name'] ?? '-'); ?></td><?php endif; ?>
                                        <td><?= e($m['status'] ?? '-'); ?></td>
                                        <td><?= e(isset($m['created_at']) && $m['created_at'] ? date('Y-m-d', strtotime((string) $m['created_at'])) : '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="<?= $familyEnabled ? 9 : 8; ?>" class="text-center"><?= _e('no_members_found_filters'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <?php require_once '../includes/footer.php'; ?>
    </div>
    </body>
    </html>
    <?php
    exit;
}

function getExporterName(): string
{
    $name = $_SESSION['user_name'] ?? ($_SESSION['full_name'] ?? '');
    if ($name === '') {
        $name = $_SESSION['email'] ?? '';
    }

    return $name !== '' ? $name : 'System';
}

function getLogoDataUri(string $logoPath): string
{
    if (!is_file($logoPath)) {
        return '';
    }

    $mime = mime_content_type($logoPath) ?: 'image/png';
    $contents = file_get_contents($logoPath);

    if ($contents === false) {
        return '';
    }

    return 'data:' . $mime . ';base64,' . base64_encode($contents);
}

/**
 * Render HTML as PDF using Dompdf.
 */
function renderPdf(string $html, string $filename): void
{
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
    }

    if (class_exists('\Dompdf\Dompdf')) {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
        echo $dompdf->output();
        exit;
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    echo $html;
    exit;
}

function buildExportFilters(PDO $pdo, string $search, int $homecellId, int $ministryId, int $familyId, string $status, bool $familyEnabled, ?string $familyTable, ?string $familyNameColumn): array
{
    $filters = [];

    if ($search !== '') {
        $filters[] = 'Search: ' . $search;
    }

    if ($homecellId > 0) {
        $stmt = $pdo->prepare('SELECT homecell_name FROM homecells WHERE id = ?');
        $stmt->execute([$homecellId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $filters[] = 'Homecell: ' . $row['homecell_name'];
        }
    }

    if ($ministryId > 0) {
        $stmt = $pdo->prepare('SELECT ministry_name FROM ministries WHERE id = ?');
        $stmt->execute([$ministryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $filters[] = 'Ministry: ' . $row['ministry_name'];
        }
    }

    if ($familyId > 0 && $familyEnabled) {
        $stmt = $pdo->prepare("SELECT {$familyNameColumn} AS family_name FROM {$familyTable} WHERE id = ?");
        $stmt->execute([$familyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $filters[] = 'Family: ' . $row['family_name'];
        }
    }

    if ($status !== 'all' && $status !== '') {
        $filters[] = 'Status: ' . $status;
    }

    return $filters;
}

function buildPdfHtml(array $members, array $filters, string $exporterName, string $logoDataUri): string
{
    $rowsPerPage = 18;
    $memberPages = array_chunk($members, $rowsPerPage);
    $totalPages = count($memberPages) > 0 ? count($memberPages) : 1;
    $reportDate = date('F j, Y');
    $reportTime = date('H:i:s');

    $html = "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1f2937; margin: 0; padding: 18px; background: #fff; }
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .header { border: 2px solid #1e3a8a; border-radius: 10px; padding: 16px 20px; margin-bottom: 12px; background: linear-gradient(135deg, #f8fbff 0%, #eef5ff 100%); }
        .header-row { display: flex; justify-content: space-between; align-items: center; gap: 15px; }
        .title { font-size: 20px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .subtitle { font-size: 12px; color: #4b5563; margin: 3px 0 0; }
        .logo { width: 64px; height: 64px; object-fit: contain; }
        .meta { margin-top: 10px; font-size: 11px; color: #374151; }
        .meta strong { color: #111827; }
        .summary { background: #f3f6ff; border-left: 4px solid #2563eb; padding: 10px 12px; margin-bottom: 12px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; margin-top: 6px; }
        th { background: #1e3a8a; color: #fff; padding: 8px; text-align: left; }
        td { padding: 7px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        tr:nth-child(even) { background: #f9fbff; }
        .status-badge { padding: 2px 6px; border-radius: 999px; font-weight: bold; font-size: 9px; }
        .status-active { background: #dcfce7; color: #166534; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-deceased { background: #fee2e2; color: #991b1b; }
        .status-transferred { background: #e0e7ff; color: #4338ca; }
        .footer { margin-top: 14px; font-size: 9px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 8px; display: flex; justify-content: space-between; }
    </style>
</head>
<body>";

    foreach ($memberPages as $pageIndex => $pageMembers) {
        if ($pageIndex > 0) {
            $html .= "<div style='page-break-before: always;'></div>";
        }

        $html .= "
        <div class='page'>
            <div class='header'>
                <div class='header-row'>
                    <div>
                        <p class='title'>Zomba Assemblies of God</p>
                        <p class='subtitle'>Church Members Management System · Member Export Report</p>
                    </div>
                    " . ($logoDataUri !== '' ? "<img class='logo' src='{$logoDataUri}' alt='Church Logo'>" : '') . "
                </div>
                <div class='meta'>
                    <strong>Generated on:</strong> {$reportDate} at {$reportTime} &nbsp;|&nbsp;
                    <strong>Generated by:</strong> " . e($exporterName) . " &nbsp;|&nbsp;
                    <strong>Total Members:</strong> " . count($members) . " &nbsp;|&nbsp;
                    <strong>Page:</strong> " . ($pageIndex + 1) . " of {$totalPages}
                </div>
            </div>
            <div class='summary'>
                <strong>Filters Applied:</strong> " . (count($filters) > 0 ? e(implode(' • ', $filters)) : 'All members') . "
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Member #</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Date of Birth</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Homecell</th>
                        <th>Ministry</th>
                        <th>Family</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>";

        foreach ($pageMembers as $m) {
            $statusClass = 'status-' . strtolower((string) ($m['status'] ?? 'active'));
            $html .= "
                    <tr>
                        <td>" . e($m['member_number'] ?? '-') . "</td>
                        <td><strong>" . e($m['full_name'] ?? '-') . "</strong></td>
                        <td>" . e(isset($m['gender']) && $m['gender'] !== '' ? ucfirst((string) $m['gender']) : '-') . "</td>
                        <td>" . e((isset($m['date_of_birth']) && $m['date_of_birth']) ? date('Y-m-d', strtotime((string) $m['date_of_birth'])) : '-') . "</td>
                        <td>" . e($m['user_email'] ?? '-') . "</td>
                        <td>" . e($m['user_phone'] ?? '-') . "</td>
                        <td>" . e($m['homecell_name'] ?? '-') . "</td>
                        <td>" . e($m['ministry_name'] ?? '-') . "</td>
                        <td><span class='status-badge {$statusClass}'>" . e($m['status'] ?? '-') . "</span></td>
                        <td>" . e((isset($m['created_at']) && $m['created_at']) ? date('Y-m-d', strtotime((string) $m['created_at'])) : '-') . "</td>
                    </tr>";
        }

        $html .= "
                </tbody>
            </table>
            <div class='footer'>
                <span>This is an official document from Zomba Assemblies of God.</span>
                <span>Generated with ZAG-CMMS</span>
            </div>
        </div>";
    }

    $html .= "</body></html>";

    return $html;
}

function getExcelCellReference(int $columnIndex, int $rowIndex): string
{
    $letters = '';
    $column = $columnIndex + 1;

    while ($column > 0) {
        $mod = ($column - 1) % 26;
        $letters = chr(65 + $mod) . $letters;
        $column = intdiv($column - 1, 26);
    }

    return $letters . ($rowIndex + 1);
}

function buildExcelXml(array $rows): string
{
    $sheetRows = '';

    foreach ($rows as $rowIndex => $row) {
        $sheetRows .= '<row r="' . ($rowIndex + 1) . '">';

        foreach ($row as $columnIndex => $value) {
            $cellRef = getExcelCellReference($columnIndex, $rowIndex);
            $sheetRows .= '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</t></is></c>';
        }

        $sheetRows .= '</row>';
    }

    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheetRows . '</sheetData></worksheet>';
}

function generateExcelFile(array $rows): string
{
    $tempFile = tempnam(sys_get_temp_dir(), 'zag-export-');
    if ($tempFile === false) {
        throw new RuntimeException('Unable to create temporary export file.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to create Excel export archive.');
    }

    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>');
    $zip->addFromString('docProps/app.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"><Application>Microsoft Excel</Application></Properties>');
    $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>Member Export</dc:title><dc:creator>ZAG-CMMS</dc:creator><cp:lastModifiedBy>ZAG-CMMS</cp:lastModifiedBy></cp:coreProperties>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Members" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString('xl/worksheets/sheet1.xml', buildExcelXml($rows));
    $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="1"><fill><patternFill patternType="none"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
    $zip->close();

    return $tempFile;
}

/*
|--------------------------------------------------------------------------
| GENERATE PDF
|--------------------------------------------------------------------------
*/

if ($exportType === 'pdf') {
    $filters = buildExportFilters($pdo, $search, $homecellId, $ministryId, $familyId, $status, $familyEnabled, $familyTable, $familyNameColumn);
    $logoDataUri = getLogoDataUri(__DIR__ . '/../assets/images/logo.png');
    $exporterName = getExporterName();
    logAudit($pdo, $_SESSION['user_id'], 'EXPORT_MEMBERS', 'Exported member list to PDF');
    $html = buildPdfHtml($members, $filters, $exporterName, $logoDataUri);
    renderPdf($html, 'ZAG-Members-Report-' . date('Y-m-d'));
}

/*
|--------------------------------------------------------------------------
| GENERATE EXCEL
|--------------------------------------------------------------------------
*/

if ($exportType === 'excel') {
    $filters = buildExportFilters($pdo, $search, $homecellId, $ministryId, $familyId, $status, $familyEnabled, $familyTable, $familyNameColumn);
    logAudit($pdo, $_SESSION['user_id'], 'EXPORT_MEMBERS', 'Exported member list to Excel');
    $rows = [];
    $rows[] = ['ZOMBA ASSEMBLIES OF GOD - MEMBERS REPORT'];
    $rows[] = ['Report Generated: ' . date('Y-m-d H:i:s')];
    $rows[] = ['Generated By: ' . getExporterName()];
    $rows[] = ['Total Members: ' . count($members)];
    $rows[] = [];
    $rows[] = ['FILTERS APPLIED:'];

    if (count($filters) > 0) {
        foreach ($filters as $filter) {
            $rows[] = [$filter];
        }
    } else {
        $rows[] = ['No filters applied. All members are included.'];
    }

    $rows[] = [];
    $rows[] = ['Member #', 'Full Name', 'Gender', 'Date of Birth', 'Email', 'Phone', 'Homecell', 'Ministry', 'Family', 'Status', 'Joined Date'];

    foreach ($members as $m) {
        $rows[] = [
            $m['member_number'] ?? '-',
            $m['full_name'] ?? '-',
            $m['gender'] ?? '-',
            isset($m['date_of_birth']) && $m['date_of_birth'] ? date('Y-m-d', strtotime((string) $m['date_of_birth'])) : '-',
            $m['user_email'] ?? '-',
            $m['user_phone'] ?? '-',
            $m['homecell_name'] ?? '-',
            $m['ministry_name'] ?? '-',
            $m['family_name'] ?? '-',
            $m['status'] ?? '-',
            isset($m['created_at']) && $m['created_at'] ? date('Y-m-d', strtotime((string) $m['created_at'])) : '-'
        ];
    }

    try {
        $tempFile = generateExcelFile($rows);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="ZAG-Members-Report-' . date('Y-m-d') . '.xlsx"');
        readfile($tempFile);
        unlink($tempFile);
        exit;
    } catch (Throwable $e) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ZAG-Members-Report-' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($output, ['Excel export could not be generated in this environment.']);
        fclose($output);
        exit;
    }
}

// Default to PDF if no valid type
header('Location: members.php');
exit;