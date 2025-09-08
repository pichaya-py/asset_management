<?php
// เริ่มต้น session
session_start();

// ดึงไฟล์ config.php เข้ามาเพื่อใช้ในการเชื่อมต่อฐานข้อมูล
require_once '../config.php';

// ตรวจสอบว่าผู้ใช้ล็อกอินอยู่แล้วหรือไม่ ถ้าไม่ ให้กลับไปหน้าล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// ตรวจสอบบทบาทผู้ใช้
$user_role = $_SESSION['user_role'];
// ไม่จำเป็นต้องตรวจสอบสิทธิ์ตรงนี้อีกแล้ว เพราะจะแสดงส่วน UI ตามบทบาท
// if ($user_role !== 'admin') {
//     die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
// }

// ดึงไฟล์ไลบรารี TCPDF
require_once('../tcpdf/tcpdf.php');

// ดึงประเภทรายงานจาก URL
$report_type = isset($_GET['type']) ? $_GET['type'] : '';

// สร้าง Class สำหรับ PDF Generator โดยเฉพาะ
class MYPDF extends TCPDF {
    public function Header() {
        // เพิ่มส่วนหัวของเอกสาร
        $this->SetY(15);
        $this->SetFont('thsarabun', 'B', 16);
        $this->Cell(0, -25, 'ระบบจัดการทรัพย์สิน', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->SetFont('thsarabun', '', 12);
        $this->Cell(0, 25, 'ออกรายงาน ณ วันที่: ' . date('d/m/Y'), 0, false, 'R', 0, '', 0, false, 'M', 'M');
    }
    public function Footer() {
        // เพิ่มส่วนท้ายของเอกสาร
        $this->SetY(-15);
        $this->SetFont('thsarabun', '', 10);
        $this->Cell(0, 10, 'หน้า '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// Function สร้างรายงาน
function generateReport($conn, $report_type, $MYPDF) {
    // กำหนดข้อมูลและหัวข้อรายงานตามประเภท
    $sql = "";
    $report_title = "";
    $headers = [];
    $is_excel = false;

    switch ($report_type) {
        case 'devices_pdf':
            $report_title = "รายงานอุปกรณ์ทั้งหมด";
            $headers = ['รหัสครุภัณฑ์', 'ชื่ออุปกรณ์', 'ยี่ห้อ', 'รุ่น', 'สถานะ', 'วันที่ซื้อ', 'สถานที่ติดตั้ง'];
            $sql = "SELECT asset_code, name, brand, model, status, purchase_date, location FROM devices";
            break;
        case 'devices_excel':
            $report_title = "รายงานอุปกรณ์ทั้งหมด";
            $headers = ['รหัสครุภัณฑ์', 'ชื่ออุปกรณ์', 'ยี่ห้อ', 'รุ่น', 'สถานะ', 'วันที่ซื้อ', 'สถานที่ติดตั้ง'];
            $sql = "SELECT asset_code, name, brand, model, status, purchase_date, location FROM devices";
            $is_excel = true;
            break;
        
        case 'repair_requests_pdf':
            $report_title = "ใบแจ้งซ่อม";
            $headers = ['วันที่แจ้ง', 'อุปกรณ์', 'อาการเสีย', 'สถานะ'];
            $sql = "SELECT rr.created_at, d.name AS device_name, i.name AS issue_name, rr.status FROM repair_requests rr LEFT JOIN devices d ON rr.device_id = d.id LEFT JOIN issues i ON rr.issue_id = i.id ORDER BY rr.created_at DESC";
            break;
        case 'repair_requests_excel':
            $report_title = "ใบแจ้งซ่อม";
            $headers = ['วันที่แจ้ง', 'อุปกรณ์', 'อาการเสีย', 'สถานะ'];
            $sql = "SELECT rr.created_at, d.name AS device_name, i.name AS issue_name, rr.status FROM repair_requests rr LEFT JOIN devices d ON rr.device_id = d.id LEFT JOIN issues i ON rr.issue_id = i.id ORDER BY rr.created_at DESC";
            $is_excel = true;
            break;

        case 'repair_summary_pdf':
            $report_title = "รายงานสรุปการซ่อมในแต่ละเดือน / ปี แยกตามอุปกรณ์";
            $headers = ['อุปกรณ์', 'เดือน/ปี', 'จำนวนครั้งที่ซ่อม'];
            $sql = "SELECT d.name AS device_name, DATE_FORMAT(rr.created_at, '%M %Y') AS repair_month_year, COUNT(rr.id) AS repair_count FROM repair_requests rr LEFT JOIN devices d ON rr.device_id = d.id GROUP BY d.name, repair_month_year ORDER BY d.name, repair_month_year";
            break;
        case 'repair_summary_excel':
            $report_title = "รายงานสรุปการซ่อมในแต่ละเดือน / ปี แยกตามอุปกรณ์";
            $headers = ['อุปกรณ์', 'เดือน/ปี', 'จำนวนครั้งที่ซ่อม'];
            $sql = "SELECT d.name AS device_name, DATE_FORMAT(rr.created_at, '%M %Y') AS repair_month_year, COUNT(rr.id) AS repair_count FROM repair_requests rr LEFT JOIN devices d ON rr.device_id = d.id GROUP BY d.name, repair_month_year ORDER BY d.name, repair_month_year";
            $is_excel = true;
            break;

        case 'expenses_pdf':
            $report_title = "รายงานค่าใช้จ่ายแต่ละเดือน / ปี";
            $headers = ['เดือน', 'ปี', 'ค่าใช้จ่ายรวม (บาท)'];
            $sql = "SELECT MONTH(created_at) AS month, YEAR(created_at) AS year, SUM(cost) AS total_cost FROM repair_costs GROUP BY year, month ORDER BY year, month";
            break;
        case 'expenses_excel':
            $report_title = "รายงานค่าใช้จ่ายแต่ละเดือน / ปี";
            $headers = ['เดือน', 'ปี', 'ค่าใช้จ่ายรวม (บาท)'];
            $sql = "SELECT MONTH(created_at) AS month, YEAR(created_at) AS year, SUM(cost) AS total_cost FROM repair_costs GROUP BY year, month ORDER BY year, month";
            $is_excel = true;
            break;
            
        case 'warranty_pdf':
        case 'warranty_excel':
            $report_title = "รายงานอุปกรณ์ที่ยังอยู่ในประกัน / หมดประกัน";
            $headers = ['รหัสครุภัณฑ์', 'ชื่ออุปกรณ์', 'วันที่ซื้อ', 'วันหมดประกัน', 'สถานะประกัน'];
            $sql = "SELECT asset_code, name, purchase_date, warranty_end FROM devices";
            $is_excel = ($report_type == 'warranty_excel');
            break;

        default:
            die("ไม่พบประเภทรายงานที่ระบุ");
            break;
    }

    $result = $conn->query($sql);
    if (!$result) {
        die("Query failed: " . $conn->error);
    }
    
    // สร้างรายงานตามประเภท
    if ($is_excel) {
        // สร้างไฟล์ Excel (CSV)
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $report_title . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF"); // เพิ่ม BOM เพื่อให้รองรับภาษาไทยใน Excel
        fputcsv($output, $headers);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // สำหรับรายงานประกัน ให้เพิ่มคอลัมน์สถานะ
                if (strpos($report_type, 'warranty') !== false) {
                    // ตรวจสอบความถูกต้องของข้อมูลวันที่ในคอลัมน์ warranty_end_date
                    $warranty_date_str = $row['warranty_end'];
                    $warranty_end_timestamp = false;
                    $warranty_status = 'ไม่มีข้อมูล';
                    
                    if (!empty($warranty_date_str)) {
                        // แยกปีออกมาเพื่อตรวจสอบว่าเป็นพุทธศักราชหรือไม่
                        $parts = explode('-', $warranty_date_str);
                        if (count($parts) === 3 && is_numeric($parts[0]) && $parts[0] > 2500) {
                            // แปลงปีพุทธศักราชเป็นคริสต์ศักราช
                            $gregorian_year = intval($parts[0]) - 543;
                            $gregorian_date_str = $gregorian_year . '-' . $parts[1] . '-' . $parts[2];
                            $warranty_end_timestamp = strtotime($gregorian_date_str);
                        } else {
                            // ลองแปลงแบบปกติ (คริสต์ศักราช)
                            $warranty_end_timestamp = strtotime($warranty_date_str);
                        }
                    }

                    if ($warranty_end_timestamp !== false) {
                        $warranty_status = ($warranty_end_timestamp >= strtotime(date('Y-m-d'))) ? 'อยู่ในประกัน' : 'หมดประกัน';
                    }
                    
                    fputcsv($output, [
                        $row['asset_code'],
                        $row['name'],
                        $row['purchase_date'],
                        $row['warranty_end'],
                        $warranty_status
                    ]);
                } 
                // สำหรับรายงานค่าใช้จ่าย ให้แสดงข้อมูลตามที่ดึงมา
                else if (strpos($report_type, 'expenses') !== false) {
                    // แปลงเดือนจากตัวเลขเป็นชื่อภาษาไทย
                    $thai_month = [
                        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
                    ];
                    $row['month'] = $thai_month[$row['month']];
                    fputcsv($output, [$row['month'], $row['year'], $row['total_cost']]);
                } 
                // สำหรับรายงานอื่นๆ
                else {
                    fputcsv($output, $row);
                }
            }
        }
        fclose($output);
        $conn->close();
        exit;
    } else {
        // สร้าง PDF
        $pdf = new $MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Asset Management System');
        $pdf->SetTitle('รายงาน');
        $pdf->SetSubject('รายงาน');
        $pdf->SetKeywords('รายงาน, Asset Management');
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        $pdf->SetFont('thsarabun', '', 14);
        $pdf->AddPage();
        $pdf->SetFont('thsarabun', 'B', 18);
        $pdf->Cell(0, 10, $report_title, 0, 1, 'C');
        $pdf->Ln(5);

        // กำหนดความกว้างคอลัมน์แบบยืดหยุ่น (กำหนดเองตามจำนวนคอลัมน์)
        $pageWidth = $pdf->getPageWidth() - PDF_MARGIN_LEFT - PDF_MARGIN_RIGHT;
        $col_count = count($headers);
        $col_widths = [];
        // กำหนดความกว้างคอลัมน์ตามประเภทรายงาน
        switch ($report_type) {
            case 'warranty_pdf':
                $col_widths = [0.2, 0.3, 0.15, 0.15, 0.2];
                break;
            case 'expenses_pdf':
                $col_widths = [0.35, 0.15, 0.5];
                break;
            default:
                $col_widths = array_fill(0, $col_count, 1.0 / $col_count);
                break;
        }
        foreach ($col_widths as &$w) $w = $w * $pageWidth;

        // สร้างหัวตาราง
        $pdf->SetFillColor(230, 230, 230);
        $pdf->SetTextColor(0);
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.3);
        $pdf->SetFont('thsarabun', 'B', 14);
        foreach($headers as $i => $header) {
            $pdf->MultiCell($col_widths[$i], 10, $header, 1, 'C', 1, 0, '', '', true, 0, false, true, 10, 'M');
        }
        $pdf->Ln();

        // ดึงข้อมูลและสร้างแถวในตาราง
        $pdf->SetFont('thsarabun', '', 12);
        $fill = 0;
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $pdf->SetFillColor(($fill) ? 245 : 255);
                $i = 0;
                
                // สำหรับรายงานประกัน ให้กำหนดสถานะเอง
                if ($report_type == 'warranty_pdf') {
                    // ตรวจสอบความถูกต้องของข้อมูลวันที่ในคอลัมน์ warranty_end_date
                    $warranty_date_str = $row['warranty_end'];
                    $warranty_end_timestamp = false;
                    $warranty_status = 'ไม่มีข้อมูล';
                    
                    if (!empty($warranty_date_str)) {
                        // แยกปีออกมาเพื่อตรวจสอบว่าเป็นพุทธศักราชหรือไม่
                        $parts = explode('-', $warranty_date_str);
                        if (count($parts) === 3 && is_numeric($parts[0]) && $parts[0] > 2500) {
                            // แปลงปีพุทธศักราชเป็นคริสต์ศักราช
                            $gregorian_year = intval($parts[0]) - 543;
                            $gregorian_date_str = $gregorian_year . '-' . $parts[1] . '-' . $parts[2];
                            $warranty_end_timestamp = strtotime($gregorian_date_str);
                        } else {
                            // ลองแปลงแบบปกติ (คริสต์ศักราช)
                            $warranty_end_timestamp = strtotime($warranty_date_str);
                        }
                    }

                    if ($warranty_end_timestamp !== false) {
                        $warranty_status = ($warranty_end_timestamp >= strtotime(date('Y-m-d'))) ? 'อยู่ในประกัน' : 'หมดประกัน';
                    }
                    
                    $data_to_display = [
                        $row['asset_code'],
                        $row['name'],
                        $row['purchase_date'],
                        $row['warranty_end'],
                        $warranty_status
                    ];
                } 
                // สำหรับรายงานค่าใช้จ่าย
                else if ($report_type == 'expenses_pdf') {
                    $thai_month = [
                        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
                    ];
                    $data_to_display = [
                        $thai_month[$row['month']],
                        $row['year'],
                        $row['total_cost']
                    ];
                }
                else {
                    $data_to_display = $row;
                }

                foreach($data_to_display as $data) {
                    $pdf->MultiCell($col_widths[$i], 8, $data, 1, 'L', 1, 0, '', '', true, 0, false, true, 8, 'M');
                    $i++;
                }
                $pdf->Ln();
                $fill = !$fill;
            }
            // เส้นปิดตาราง
            $pdf->Cell(array_sum($col_widths), 0, '', 'T');
        } else {
            $pdf->Cell(0, 10, "ไม่พบข้อมูลสำหรับรายงานนี้", 1, 1, 'C');
        }

        $pdf->Output($report_title . '.pdf', 'I');
        $conn->close();
        exit;
    }
}

// ตรวจสอบว่ามีประเภทรายงานที่ระบุหรือไม่ ถ้ามีจึงจะสร้าง PDF
if (!empty($report_type)) {
    generateReport($conn, $report_type, 'MYPDF');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงาน - Asset Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans leading-normal tracking-normal">
    <nav class="bg-blue-600 p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <a href="../index.php" class="text-white text-2xl font-bold">Asset Management</a>
            <div class="flex items-center space-x-4">

                <a href="../devices/list.php" class="text-white hover:text-blue-200 transition duration-150">อุปกรณ์</a>
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <a href="../issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <a href="../reports/index.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">รายงาน</a>
                <?php if ($user_role === 'admin'): ?>
                    <a href="../users/list.php" class="text-white hover:text-blue-200 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <?php endif; ?>                
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <div class="p-4 max-w-4xl mx-auto mt-8">
        <div class="bg-white rounded-xl shadow-lg p-6 text-center">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">เลือกประเภทรายงาน</h1>
            <p class="text-gray-600 mb-6">โปรดเลือกประเภทรายงานที่คุณต้องการจะสร้าง และรูปแบบไฟล์ที่ต้องการ</p>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-blue-50 p-6 rounded-lg shadow-inner">
                    <i class="fas fa-desktop text-5xl text-blue-600 mb-4"></i>
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">รายงาน<br>อุปกรณ์ทั้งหมด</h2>
                    <div class="flex justify-center space-x-4">
                        <a href="?type=devices_pdf" class="bg-red-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-red-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-pdf mr-2"></i> PDF
                        </a>
                        <a href="?type=devices_excel" class="bg-green-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-green-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-excel mr-2"></i> Excel
                        </a>
                    </div>
                </div>

                <div class="bg-blue-50 p-6 rounded-lg shadow-inner">
                    <i class="fas fa-file-alt text-5xl text-blue-600 mb-4"></i>
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">ใบแจ้งซ่อม</h2>
                    <div class="flex justify-center space-x-4">
                        <a href="?type=repair_requests_pdf" class="bg-red-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-red-700 transform hover:scale-105">
                            <i class="fas fa-file-pdf mr-2"></i> PDF
                        </a>
                        <a href="?type=repair_requests_excel" class="bg-green-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-green-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-excel mr-2"></i> Excel
                        </a>
                    </div>
                </div>

                <div class="bg-blue-50 p-6 rounded-lg shadow-inner">
                    <i class="fas fa-chart-bar text-5xl text-blue-600 mb-4"></i>
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">รายงานสรุปการซ่อม<br>แต่ละเดือน/ปี</h2>
                    <div class="flex justify-center space-x-4">
                        <a href="?type=repair_summary_pdf" class="bg-red-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-red-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-pdf mr-2"></i> PDF
                        </a>
                        <a href="?type=repair_summary_excel" class="bg-green-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-green-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-excel mr-2"></i> Excel
                        </a>
                    </div>
                </div>

                <div class="bg-blue-50 p-6 rounded-lg shadow-inner">
                    <i class="fas fa-coins text-5xl text-blue-600 mb-4"></i>
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">รายงานค่าใช้จ่าย<br>แต่ละเดือน/ปี</h2>
                    <div class="flex justify-center space-x-4">
                        <a href="?type=expenses_pdf" class="bg-red-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-red-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-pdf mr-2"></i> PDF
                        </a>
                        <a href="?type=expenses_excel" class="bg-green-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-green-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-excel mr-2"></i> Excel
                        </a>
                    </div>
                </div>

                <div class="bg-blue-50 p-6 rounded-lg shadow-inner">
                    <i class="fas fa-calendar-check text-5xl text-blue-600 mb-4"></i>
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">รายงานอุปกรณ์<br>ที่ยังอยู่ในประกัน/หมดประกัน</h2>
                    <div class="flex justify-center space-x-4">
                        <a href="?type=warranty_pdf" class="bg-red-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-red-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-pdf mr-2"></i> PDF
                        </a>
                        <a href="?type=warranty_excel" class="bg-green-600 text-white py-2 px-4 rounded-lg shadow-md hover:bg-green-700 transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-excel mr-2"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>
