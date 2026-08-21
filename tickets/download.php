<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
requirePermission('TICKET_SELL');

$ticketId = $_GET['id'] ?? '';

if (empty($ticketId)) {
    die('Ticket ID required');
}

// Validate ticket exists and user has permission (or is super admin)
$userId = $_SESSION['user_id'];
$isSuper = isSuperAdmin();

if ($isSuper) {
    $stmt = $pdo->prepare("SELECT t.*, u.name as seller_name FROM tickets t JOIN users u ON u.id = t.generated_by WHERE t.id = :id LIMIT 1");
    $stmt->execute(['id' => $ticketId]);
} else {
    $stmt = $pdo->prepare("SELECT t.*, u.name as seller_name FROM tickets t JOIN users u ON u.id = t.generated_by WHERE t.id = :id AND t.generated_by = :uid LIMIT 1");
    $stmt->execute(['id' => $ticketId, 'uid' => $userId]);
}

$ticket = $stmt->fetch();

if (!$ticket) {
    die('Ticket not found or you do not have permission to access it');
}

// Load TCPDF
require_once __DIR__ . '/../vendor/tcpdf/tcpdf.php';

// Create custom PDF class for dark theme
class PDF_Ticket extends TCPDF {
    public function Header() {
        // No header
    }
    
    public function Footer() {
        // No footer
    }
}

// Create PDF document (A6 landscape - 105mm x 148mm)
$pdf = new PDF_Ticket('P', 'mm', 'A6', true, 'UTF-8', false);
$pdf->SetCreator('Nuit Royale');
$pdf->SetAuthor('Nuit Royale');
$pdf->SetTitle('Ticket - ' . $ticketId);
$pdf->SetSubject('Event Ticket');

// Remove default margins
$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false, 0);

// Add page
$pdf->AddPage();

// Set background color
$pdf->SetFillColor(13, 13, 26); // #0D0D1A
$pdf->Rect(0, 0, 105, 148, 'F');

// Add purple border line at top
$pdf->SetDrawColor(124, 58, 237); // #7C3AED
$pdf->SetLineWidth(2);
$pdf->Line(0, 20, 105, 20);

// Header text
$pdf->SetFont('helvetica', 'B', 18);
$pdf->SetTextColor(124, 58, 237);
$pdf->SetY(8);
$pdf->Cell(105, 10, 'NUIT ROYALE', 0, 1, 'C');

// QR Code
$style = array(
    'border' => 0,
    'vpadding' => 'auto',
    'hpadding' => 'auto',
    'fgcolor' => array(124, 58, 237),
    'bgcolor' => array(13, 13, 26),
    'module_width' => 1,
    'module_height' => 1
);
$pdf->write2DBarcode($ticketId, 'QRCODE,M', 17.5, 35, 70, 70, $style);

// Purple divider line
$pdf->SetDrawColor(124, 58, 237);
$pdf->SetLineWidth(0.5);
$pdf->Line(10, 115, 95, 115);

// Buyer name
$pdf->SetY(120);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(105, 8, $ticket['buyer_name'], 0, 1, 'C');

// Gender badge
$pdf->SetFont('helvetica', 'B', 10);
if ($ticket['gender'] == 'male') {
    $pdf->SetFillColor(59, 130, 246);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Rect(37.5, 131, 30, 8, 'F');
    $pdf->SetXY(37.5, 131);
    $pdf->Cell(30, 8, 'MALE', 0, 0, 'C');
} else {
    $pdf->SetFillColor(236, 72, 153);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Rect(37.5, 131, 30, 8, 'F');
    $pdf->SetXY(37.5, 131);
    $pdf->Cell(30, 8, 'FEMALE', 0, 0, 'C');
}

// Price
$priceFormatted = number_format($ticket['price'], 0, '', ' ') . ' XAF';
$pdf->SetY(142);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetTextColor(124, 58, 237);
$pdf->Cell(105, 6, $priceFormatted, 0, 1, 'C');

// Output PDF
$pdf->Output('ticket_' . $ticketId . '.pdf', 'D');
exit;
?>