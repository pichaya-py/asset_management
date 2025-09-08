<?php
require_once __DIR__ . "/../config.php";
check_login();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ตรวจสอบ role และ user_id
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Path ของ TCPDF
$tcpdf_path = __DIR__ . "/../assets/tdpdf/tcpdf.php";
if(!file_exists($tcpdf_path)){
    die("ไฟล์ TCPDF ไม่พบ: " . $tcpdf_path);
}
require_once $tcpdf_path;

// Path ของ PhpSpreadsheet
$phpspreadsheet_path = __DIR__ . "/../assets/PhpSpreadsheet/vendor/autoload.php";
if(!file_exists($phpspreadsheet_path)){
    die("ไฟล์ PhpSpreadsheet ไม่พบ: " . $phpspreadsheet_path);
}
require_once $phpspreadsheet_path;

// ดึงข้อมูล repair_requests
if($user_role=='admin'){
    $stmt = $conn->query("SELECT r.*, u.name as user_name, d.name as device_name, i.name as issue_name 
                          FROM repair_requests r
                          LEFT JOIN users u ON r.user_id=u.id
                          LEFT JOIN devices d ON r.device_id=d.id
                          LEFT JOIN issues i ON r.issue_id=i.id
                          ORDER BY r.created_at DESC");
} else {
    $stmt = $conn->prepare("SELECT r.*, u.name as user_name, d.name as device_name, i.name as issue_name 
                            FROM repair_requests r
                            LEFT JOIN users u ON r.user_id=u.id
                            LEFT JOIN devices d ON r.device_id=d.id
                            LEFT JOIN issues i ON r.issue_id=i.id
                            WHERE r.user_id=?
                            ORDER BY r.created_at DESC");
    $stmt->execute([$user_id]);
}
$repairs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Export PDF
if(isset($_POST['export_pdf'])){
    $pdf = new TCPDF();
    $pdf->SetFont('thsarabunpsk','',14); // ฟ้อนเฉพาะ PDF
    $pdf->AddPage();

    $html = "<h3>รายงานการซ่อม</h3>
    <table border='1' cellpadding='4'>
        <tr style='background-color:#cce5ff'>
            <th>ID</th><th>ผู้แจ้ง</th><th>อุปกรณ์</th><th>อาการเสีย</th><th>สถานที่</th><th>หมายเหตุ</th><th>สถานะ</th><th>วันที่แจ้ง</th>
        </tr>";
    foreach($repairs as $r){
        $html .= "<tr>
            <td>{$r['id']}</td>
            <td>{$r['user_name']}</td>
            <td>{$r['device_name']}</td>
            <td>{$r['issue_name']}</td>
            <td>{$r['location']}</td>
            <td>{$r['notes']}</td>
            <td>{$r['status']}</td>
            <td>{$r['created_at']}</td>
        </tr>";
    }
    $html .= "</table>";
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('repair_report.pdf','D');
    exit;
}

// Export Excel
if(isset($_POST['export_excel'])){
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Repair Report');

    // Header
    $sheet->setCellValue('A1','ID');
    $sheet->setCellValue('B1','ผู้แจ้ง');
    $sheet->setCellValue('C1','อุปกรณ์');
    $sheet->setCellValue('D1','อาการเสีย');
    $sheet->setCellValue('E1','สถานที่');
    $sheet->setCellValue('F1','หมายเหตุ');
    $sheet->setCellValue('G1','สถานะ');
    $sheet->setCellValue('H1','วันที่แจ้ง');

    $rowNum = 2;
    foreach($repairs as $r){
        $sheet->setCellValue("A$rowNum",$r['id']);
        $sheet->setCellValue("B$rowNum",$r['user_name']);
        $sheet->setCellValue("C$rowNum",$r['device_name']);
        $sheet->setCellValue("D$rowNum",$r['issue_name']);
        $sheet->setCellValue("E$rowNum",$r['location']);
        $sheet->setCellValue("F$rowNum",$r['notes']);
        $sheet->setCellValue("G$rowNum",$r['status']);
        $sheet->setCellValue("H$rowNum",$r['created_at']);
        $rowNum++;
    }

    $writer = new Xlsx($spreadsheet);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="repair_report.xlsx"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    exit;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>รายงานการซ่อม</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h3 class="text-primary">รายงานการซ่อม</h3>

    <form method="post" class="mb-3">
        <button type="submit" name="export_pdf" class="btn btn-danger">Export PDF</button>
        <button type="submit" name="export_excel" class="btn btn-success">Export Excel</button>
    </form>

    <table class="table table-bordered table-striped">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>ผู้แจ้ง</th>
                <th>อุปกรณ์</th>
                <th>อาการเสีย</th>
                <th>สถานที่</th>
                <th>หมายเหตุ</th>
                <th>สถานะ</th>
                <th>วันที่แจ้ง</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($repairs as $r): ?>
            <tr>
                <td><?php echo $r['id']; ?></td>
                <td><?php echo $r['user_name']; ?></td>
                <td><?php echo $r['device_name']; ?></td>
                <td><?php echo $r['issue_name']; ?></td>
                <td><?php echo $r['location']; ?></td>
                <td><?php echo $r['notes']; ?></td>
                <td><?php echo $r['status']; ?></td>
                <td><?php echo $r['created_at']; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
