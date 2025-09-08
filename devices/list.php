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
$is_admin = ($_SESSION['user_role'] === 'admin');
$current_user_id = $_SESSION['user_id'];

// ดึงข้อมูลผู้ใช้ที่ล็อกอินอยู่
$sql_user = "SELECT name, role FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $current_user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$current_user = $result_user->fetch_assoc();
$stmt_user->close();

// การจัดการการค้นหาและตัวกรอง
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// SQL query เพื่อดึงข้อมูลอุปกรณ์ทั้งหมด
$sql = "SELECT d.*, u.name AS owner_name 
         FROM devices d 
         LEFT JOIN users u ON d.owner_id = u.id 
         WHERE 1=1";

// กำหนดตัวแปรสำหรับ bind_param
$param_types = '';
$params = [];

// เพิ่มเงื่อนไขการค้นหา
if ($search) {
    $sql .= " AND (d.name LIKE ? OR d.asset_code LIKE ? OR d.serial_number LIKE ?)";
    $param_types .= 'sss';
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// เพิ่มเงื่อนไขการกรองสถานะ
if ($status_filter) {
    $sql .= " AND d.status = ?";
    $param_types .= 's';
    $params[] = $status_filter;
}

// เตรียมคำสั่ง SQL
$stmt = $conn->prepare($sql);

// Bind parameters แบบไดนามิก
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการอุปกรณ์ - Asset Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans leading-normal tracking-normal">

    <!-- Navigation Bar -->
    <nav class="bg-blue-600 p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <a href="../index.php" class="text-white text-2xl font-bold">Asset Management</a>
            <div class="flex items-center space-x-4">
                <a href="list.php" class="text-white hover:text-blue-200 transition duration-150">อุปกรณ์</a>
                <?php if ($is_admin): ?>
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <a href="../issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <a href="../reports/index.php" class="text-white hover:text-blue-200 transition duration-150">รายงาน</a>
                <a href="../users/list.php" class="text-white hover:text-blue-200 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <?php endif; ?>
                <?php if (!$is_admin): ?>
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <?php endif; ?>
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto mt-8 p-4">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">รายการอุปกรณ์</h1>
            <a href="form.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150">
                + เพิ่มอุปกรณ์ใหม่
            </a>
        </div>
        
        <!-- Search and Filter -->
        <form action="list.php" method="GET" class="flex flex-col md:flex-row gap-4 mb-6" id="filterForm">
            <input type="text" name="search" placeholder="ค้นหาชื่อ, รหัส, ซีเรียล..." value="<?php echo htmlspecialchars($search); ?>" class="flex-grow px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            <select name="status" id="statusSelect" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <option value="">ทั้งหมด</option>
                <option value="ใช้งานได้" <?php echo ($status_filter === 'ใช้งานได้' ? 'selected' : ''); ?>>ใช้งานได้</option>
                <option value="กำลังซ่อม" <?php echo ($status_filter === 'กำลังซ่อม' ? 'selected' : ''); ?>>กำลังซ่อม</option>
                <option value="ใช้งานไม่ได้" <?php echo ($status_filter === 'ใช้งานไม่ได้' ? 'selected' : ''); ?>>ใช้งานไม่ได้</option>
            </select>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md shadow-sm hover:bg-blue-700 transition duration-150">
                ค้นหา
            </button>
        </form>

        <!-- Devices Table -->
        <div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
            <table class="w-full text-left table-auto">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="p-4 rounded-tl-md">ชื่ออุปกรณ์</th>
                        <th class="p-4">รหัสครุภัณฑ์</th>
                        <th class="p-4">สถานะ</th>
                        <th class="p-4">ผู้รับผิดชอบ</th>
                        <th class="p-4">วันที่ซื้อ</th>
                        <?php if ($is_admin): ?>
                        <th class="p-4 rounded-tr-md">จัดการ</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr class="border-b last:border-0">
                                <td class="p-4"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td class="p-4"><?php echo htmlspecialchars($row['asset_code']); ?></td>
                                <td class="p-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                        <?php 
                                            switch($row['status']) {
                                                case 'ใช้งานได้': echo 'bg-green-200 text-green-800'; break;
                                                case 'In Repair': echo 'bg-yellow-200 text-yellow-800'; break;
                                                case 'ไม่ใช้งาน': echo 'bg-red-200 text-red-800'; break;
                                                default: echo 'bg-gray-200 text-gray-800';
                                            }
                                        ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td class="p-4"><?php echo htmlspecialchars($row['owner_name']); ?></td>
                                <td class="p-4"><?php echo htmlspecialchars($row['purchase_date']); ?></td>
                                <?php if ($is_admin): ?>
                                <td class="p-4">
                                    <a href="form.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-800 transition duration-150">แก้ไข</a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="text-red-600 hover:text-red-800 ml-2 transition duration-150" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบอุปกรณ์นี้?');">ลบ</a>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo ($is_admin) ? '6' : '5'; ?>" class="p-4 text-center text-gray-500">ไม่พบอุปกรณ์ในระบบ</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // เมื่อเอกสารโหลดเสร็จแล้ว
        document.addEventListener('DOMContentLoaded', function() {
            // เลือก dropdown สำหรับสถานะ
            const statusSelect = document.getElementById('statusSelect');
            
            // เพิ่ม event listener เมื่อค่าใน dropdown เปลี่ยน
            statusSelect.addEventListener('change', function() {
                // ส่งฟอร์มอัตโนมัติเมื่อมีการเลือกสถานะใหม่
                statusSelect.closest('form').submit();
            });
        });
    </script>
</body>
</html>
