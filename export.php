<?php
// 🔥 CRITICAL: no output before this line
error_reporting(0);
ini_set('display_errors', 0);

require 'db.php';
require 'vendor/autoload.php'; // composer
require 'fpdf/fpdf.php';

// 🔹 Read input
$data = json_decode(file_get_contents("php://input"), true);

$user_id = $data['user_id'] ?? 0;
$type    = $data['type'] ?? 'pdf';
$filter  = $data['filter'] ?? 'all';
$start   = $data['start_date'] ?? '';
$end     = $data['end_date'] ?? '';

if (!$user_id) exit;

// 🔹 Get user
$userRes = $conn->query("SELECT name, email FROM users WHERE user_id = $user_id");
$user = $userRes->fetch_assoc();

// 🔹 FILTER LOGIC
$dateCondition = "";

if ($filter === "today") {
    $dateCondition = "AND date = CURDATE()";
} 
elseif ($filter === "week") {
    $dateCondition = "AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
} 
elseif ($filter === "month") {
    $dateCondition = "AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
} 
elseif ($filter === "custom" && !empty($start) && !empty($end)) {
    $dateCondition = "AND date BETWEEN '$start' AND '$end'";
}

// 🔹 FETCH FILTERED DATA
$sql = "SELECT * FROM transactions WHERE user_id = $user_id $dateCondition ORDER BY date DESC";
$result = $conn->query($sql);

// 🔹 Balance (all-time)
$balQuery = $conn->query("
    SELECT 
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as expense
    FROM transactions WHERE user_id = $user_id
");
$bal = $balQuery->fetch_assoc();

$availableBalance = ($bal['income'] ?? 0) - ($bal['expense'] ?? 0);


// ================= EXCEL =================
// ================= EXCEL =================
if ($type === "excel") {

    if (ob_get_length()) ob_end_clean();

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // 🔹 Title
    $sheet->setCellValue('A1', 'SpendWise Report');
    $sheet->mergeCells('A1:E1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);

    // 🔹 User Info
    $sheet->setCellValue('A3', 'Name');
    $sheet->setCellValue('B3', $user['name']);

    $sheet->setCellValue('A4', 'Email');
    $sheet->setCellValue('B4', $user['email']);

    $sheet->setCellValue('A5', 'Export Date');
    $sheet->setCellValue('B5', date('Y-m-d'));

    // 🔥 Available Balance (RIGHT SIDE)
    $sheet->setCellValue('D3', 'Available Balance');
    $sheet->setCellValue('E3', number_format($availableBalance,2));

    // 🔹 Header
    $sheet->fromArray(['Type','Category','Amount','Date','Remarks'], NULL, 'A7');

    // Header Style
    $sheet->getStyle('A7:E7')->getFont()->setBold(true);
    $sheet->getStyle('A7:E7')->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setRGB('0F766E'); // teal

    $sheet->getStyle('A7:E7')->getFont()->getColor()->setRGB('FFFFFF');

    $rowNum = 8;

    $totalIncome = 0;
    $totalExpense = 0;

    while ($row = $result->fetch_assoc()) {

        $sheet->setCellValue("A$rowNum", ucfirst($row['type']));
        $sheet->setCellValue("B$rowNum", $row['category']);
        $sheet->setCellValue("C$rowNum", $row['amount']);
        $sheet->setCellValue("D$rowNum", $row['date']);
        $sheet->setCellValue("E$rowNum", $row['remarks']);

        // 🔥 Color rows
        if ($row['type'] === 'income') {
            $sheet->getStyle("A$rowNum:E$rowNum")
                  ->getFont()->getColor()->setRGB('15803D'); // green
            $totalIncome += $row['amount'];
        } else {
            $sheet->getStyle("A$rowNum:E$rowNum")
                  ->getFont()->getColor()->setRGB('DC2626'); // red
            $totalExpense += $row['amount'];
        }

        $rowNum++;
    }

    // 🔹 Totals Section
    $sheet->setCellValue("A$rowNum", "Total Income");
    $sheet->setCellValue("B$rowNum", number_format($totalIncome,2));
    $rowNum++;

    $sheet->setCellValue("A$rowNum", "Total Expense");
    $sheet->setCellValue("B$rowNum", number_format($totalExpense,2));
    $rowNum++;

    $sheet->setCellValue("A$rowNum", "Balance");
    $sheet->setCellValue("B$rowNum", number_format($totalIncome - $totalExpense,2));

    // Bold totals
    $sheet->getStyle("A$rowNum:B$rowNum")->getFont()->setBold(true);

    // 🔹 Auto column width
    foreach(range('A','E') as $col){
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // 🔹 Output
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="SpendWise_Report.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// ================= PDF EXPORT =================
if ($type === "pdf") {

    if (ob_get_length()) ob_end_clean();

    $pdf = new FPDF();
    $pdf->AddPage();

    // 🔹 Title
    $pdf->SetFont('Arial','B',18);
    $pdf->SetTextColor(15,118,110);
    $pdf->Cell(0,12,'SpendWise Report',0,1,'C');

    // 🔹 Available Balance (Right)
    $pdf->SetFont('Arial','B',12);
    $pdf->SetTextColor(0,0,0);
    $pdf->Cell(0,8,'Available Balance: Rs. '.number_format($availableBalance,2),0,1,'R');

    // 🔹 Divider
    $pdf->SetDrawColor(200,200,200);
    $pdf->Line(10,30,200,30);

    $pdf->Ln(5);

    // 🔹 User Info
    $pdf->SetFont('Arial','',12);
    $pdf->Cell(0,8,'Name: '.$user['name'],0,1);
    $pdf->Cell(0,8,'Email: '.$user['email'],0,1);
    $pdf->Cell(0,8,'Date: '.date('Y-m-d'),0,1);
    $pdf->Cell(0,8,'Filter: '.ucfirst($filter),0,1);

    $pdf->Ln(5);

    // 🔹 Table Header (SAFE WIDTHS)
    $pdf->SetFont('Arial','B',11);
    $pdf->SetFillColor(15,118,110);
    $pdf->SetTextColor(255,255,255);

    $pdf->Cell(20,10,'Type',1,0,'C',true);
    $pdf->Cell(30,10,'Category',1,0,'C',true);
    $pdf->Cell(30,10,'Amount',1,0,'C',true);
    $pdf->Cell(30,10,'Date',1,0,'C',true);
    $pdf->Cell(50,10,'Remarks',1,1,'C',true);

    // 🔹 Reset text
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Arial','',10);

    $totalIncome = 0;
    $totalExpense = 0;

    // 🔹 Data Rows
    while ($row = $result->fetch_assoc()) {

        if ($row['type'] === 'income') $totalIncome += $row['amount'];
        else $totalExpense += $row['amount'];

        // 🔥 Limit remarks to prevent overflow
        $remarks = substr($row['remarks'], 0, 35);

        $pdf->Cell(20,10,ucfirst($row['type']),1);
        $pdf->Cell(30,10,$row['category'],1);
        $pdf->Cell(30,10,'Rs. '.number_format($row['amount'],2),1);
        $pdf->Cell(30,10,$row['date'],1);
        $pdf->Cell(50,10,$remarks,1);

        $pdf->Ln();
    }

    // 🔹 Totals
    $pdf->Ln(5);
    $pdf->SetFont('Arial','B',12);

    $pdf->Cell(0,8,'Total Income: Rs. '.number_format($totalIncome,2),0,1);
    $pdf->Cell(0,8,'Total Expense: Rs. '.number_format($totalExpense,2),0,1);
    $pdf->Cell(0,8,'Balance: Rs. '.number_format($totalIncome - $totalExpense,2),0,1);

    // 🔥 FINAL CLEAN OUTPUT
    ob_clean();
    $pdf->Output();
    exit;
}