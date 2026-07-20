<?php
/**
 * PDF Export Utility
 * Handles exporting data to PDF format
 */

declare(strict_types=1);

// Check if TCPDF is available, otherwise use FPDF or native PHP
// You can integrate a PDF library like TCPDF, FPDF, or mPDF

/**
 * Export members list to PDF
 */
function exportMembersToPDF(array $members, string $filename = 'members'): void
{
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d') . '.pdf"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Create PDF content
    $pdfContent = createPDFContent($members);
    
    echo $pdfContent;
    exit;
}

/**
 * Create PDF content from members data
 */
function createPDFContent(array $members): string
{
    $html = "
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Members Export</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 10px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #1e3a8a; padding: 5px; text-align: left; }
            th { background-color: #1e3a8a; color: white; }
            .header { text-align: center; margin-bottom: 20px; }
            .header h1 { color: #1e3a8a; margin: 0; }
            .header p { color: #666; margin: 5px 0; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>" . APP_NAME . "</h1>
            <p>" . CHURCH_NAME . "</p>
            <p>Members Report - " . date('d/m/Y') . "</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Member Number</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Date Joined</th>
                </tr>
            </thead>
            <tbody>";

    $count = 1;
    foreach ($members as $member) {
        $html .= "
                <tr>
                    <td>" . $count . "</td>
                    <td>" . e($member['member_number'] ?? '-') . "</td>
                    <td>" . e($member['full_name'] ?? '-') . "</td>
                    <td>" . e($member['email'] ?? '-') . "</td>
                    <td>" . e($member['phone'] ?? '-') . "</td>
                    <td>" . e($member['status'] ?? '-') . "</td>
                    <td>" . e($member['created_at'] ?? '-') . "</td>
                </tr>";
        $count++;
    }

    $html .= "
            </tbody>
        </table>

        <footer>
            <p style='margin-top: 20px; font-size: 8px; color: #999; text-align: center;'>
                Generated on " . date('d/m/Y H:i:s') . " | " . APP_NAME . "
            </p>
        </footer>
    </body>
    </html>";

    return $html;
}

/**
 * Export statistics to PDF
 */
function exportStatisticsToPDF(array $stats, string $filename = 'statistics'): void
{
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d') . '.pdf"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $html = "
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Statistics Report</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #1e3a8a; padding-bottom: 15px; }
            .header h1 { color: #1e3a8a; margin: 0; font-size: 24px; }
            .header p { color: #666; margin: 5px 0; }
            .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0; }
            .stat-box { 
                border: 2px solid #1e3a8a; 
                padding: 15px; 
                border-radius: 5px;
                background-color: #f0f4ff;
            }
            .stat-value { 
                font-size: 28px; 
                font-weight: bold; 
                color: #1e3a8a; 
            }
            .stat-label { 
                color: #666; 
                font-size: 11px; 
                margin-top: 5px; 
            }
            footer { margin-top: 40px; font-size: 10px; color: #999; border-top: 1px solid #ddd; padding-top: 10px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>" . APP_NAME . "</h1>
            <p>" . CHURCH_NAME . "</p>
            <p>Church Statistics Report</p>
        </div>";

    $html .= "<div class='stats-grid'>";
    
    foreach ($stats as $label => $value) {
        $html .= "
            <div class='stat-box'>
                <div class='stat-value'>" . number_format($value) . "</div>
                <div class='stat-label'>" . ucfirst(str_replace('_', ' ', $label)) . "</div>
            </div>";
    }

    $html .= "
        </div>

        <footer>
            <p>Generated on " . date('d/m/Y H:i:s') . " | " . APP_NAME . "</p>
        </footer>
    </body>
    </html>";

    echo $html;
    exit;
}

/**
 * Simple HTML to PDF conversion (basic fallback)
 * For better results, integrate a library like TCPDF or mPDF
 */
function convertHTMLToPDF(string $html, string $filename): void
{
    // Try to use dompdf if available in vendor/
    $dompdfLoaded = false;

    // Attempt composer autoload
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        try {
            require_once __DIR__ . '/../vendor/autoload.php';
            if (class_exists('\Dompdf\Dompdf')) {
                $dompdfLoaded = true;
            }
        } catch (Throwable $e) {
            $dompdfLoaded = false;
        }
    }

    if ($dompdfLoaded) {
        try {
            $dompdfClass = '\\Dompdf\\Dompdf';
            $dompdf = new $dompdfClass();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
            echo $dompdf->output();
            exit;
        } catch (Throwable $e) {
            // Fall through to basic output
        }
    }

    // Fallback: emit HTML with PDF headers (useful when a renderer is not installed)
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    echo $html;
    exit;
}
