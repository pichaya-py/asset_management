<?php
session_start();
require_once '../config.php';

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// ตรวจสอบบทบาทผู้ใช้
$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];
$is_admin = ($user_role === 'admin');

// โค้ดสำหรับจัดการการบันทึกค่าใช้จ่ายและอัปเดตสถานะ (ทำงานเฉพาะ Admin)
if ($is_admin && $_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['save_cost'])) {
        $request_id = clean_input($_POST['repair_request_id']);
        $cost = clean_input($_POST['cost']);
        $note = clean_input($_POST['note']);
        
        // ตรวจสอบว่ามีการบันทึกค่าใช้จ่ายแล้วหรือไม่
        $check_sql = "SELECT COUNT(*) FROM repair_costs WHERE repair_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $request_id);
        $check_stmt->execute();
        $check_stmt->bind_result($count);
        $check_stmt->fetch();
        $check_stmt->close();

        if ($count > 0) {
            $error_message = "ไม่สามารถบันทึกได้: รายการซ่อมนี้มีค่าใช้จ่ายบันทึกแล้ว";
        } else {
            $conn->begin_transaction();
            try {
                $insert_sql = "INSERT INTO repair_costs (repair_id, cost, note, created_at) VALUES (?, ?, ?, NOW())";
                $stmt_insert = $conn->prepare($insert_sql);
                $stmt_insert->bind_param("ids", $request_id, $cost, $note);
                $stmt_insert->execute();
                $stmt_insert->close();
                $conn->commit();
                $success_message = "บันทึกค่าใช้จ่ายสำเร็จแล้ว!";
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $error_message = "เกิดข้อผิดพลาดในการบันทึก: " . $e->getMessage();
            }
        }
    }

    // โค้ดสำหรับอัปเดตสถานะการซ่อมจาก dropdown
    if (isset($_POST['repair_id']) && isset($_POST['status'])) {
        $repair_id = clean_input($_POST['repair_id']);
        $new_status = clean_input($_POST['status']);
        
        $sql_update_status = "UPDATE repair_requests SET status = ? WHERE id = ?";
        if ($stmt_update = $conn->prepare($sql_update_status)) {
            $stmt_update->bind_param("si", $new_status, $repair_id);
            $stmt_update->execute();
            $stmt_update->close();
            $success_message = "อัปเดตสถานะสำเร็จ!";
        }
    }
}

// กำหนดตัวแปรสำหรับ filter
$filter_status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$start_date = isset($_GET['start_date']) ? clean_input($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? clean_input($_GET['end_date']) : '';

// สร้าง query
// ลบเงื่อนไข "AND rr.user_id = ?" เพื่อให้ผู้ใช้ทุกคนเห็นข้อมูลทั้งหมด
$sql = "SELECT 
            rr.id, 
            rr.created_at, 
            rr.status, 
            rr.notes, 
            d.name as device_name, 
            d.asset_code, 
            u.name as user_name, 
            i.name as issue_name,
            rc.cost AS repair_cost,
            rc.note AS repair_note
        FROM repair_requests rr
        LEFT JOIN devices d ON rr.device_id = d.id
        LEFT JOIN users u ON rr.user_id = u.id
        LEFT JOIN issues i ON rr.issue_id = i.id
        LEFT JOIN repair_costs rc ON rr.id = rc.repair_id
        WHERE 1=1";

$params = [];
$types = "";

// เพิ่มเงื่อนไข filter
if ($filter_status !== '') {
    $sql .= " AND rr.status = ?";
    $params[] = &$filter_status;
    $types .= "s";
}
if ($start_date !== '') {
    $sql .= " AND rr.created_at >= ?";
    $params[] = &$start_date;
    $types .= "s";
}
if ($end_date !== '') {
    $sql .= " AND rr.created_at <= ?";
    $params[] = &$end_date;
    $types .= "s";
}

$sql .= " ORDER BY rr.created_at DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการซ่อม - Asset Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: 500;
            color: white;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        .status-badge.pending { background-color: #f59e0b; }
        .status-badge.in-progress { background-color: #3b82f6; }
        .status-badge.completed { background-color: #10b981; }
        .status-badge.rejected { background-color: #ef4444; }
    </style>
</head>
<body class="bg-gray-100 font-sans leading-normal tracking-normal">
    <!-- Navigation Bar -->
    <nav class="bg-blue-600 p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <a href="../index.php" class="text-white text-2xl font-bold">Asset Management</a>
            <div class="flex items-center space-x-4">
                <a href="../devices/list.php" class="text-white hover:text-blue-200 transition duration-150">อุปกรณ์</a>
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ประวัติการซ่อม</a>
                <?php if ($is_admin): ?>
                    <a href="../issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <?php if ($is_admin): ?>
                    <a href="../reports/index.php" class="text-white hover:text-blue-200 transition duration-150">รายงาน</a>
                <?php endif; ?>
                    <a href="../users/list.php" class="text-white hover:text-blue-200 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <?php endif; ?>
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>
    
    <div class="p-4 max-w-7xl mx-auto mt-8">
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-6 text-center">ประวัติการซ่อม</h1>

            <?php if (isset($success_message)): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-md mb-4" role="alert">
                    <p class="font-bold">สำเร็จ!</p>
                    <p><?php echo $success_message; ?></p>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-md mb-4" role="alert">
                    <p class="font-bold">เกิดข้อผิดพลาด!</p>
                    <p><?php echo $error_message; ?></p>
                </div>
            <?php endif; ?>

            <!-- Filter Form -->
            <form action="history.php" method="GET" class="mb-6 bg-gray-50 p-4 rounded-lg shadow-inner">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="status" class="block text-gray-700 font-medium mb-1">สถานะ</label>
                        <select id="status" name="status" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทั้งหมด</option>
                            <option value="รอดำเนินการ" <?php echo $filter_status == 'รอดำเนินการ' ? 'selected' : ''; ?>>รอดำเนินการ</option>
                            <option value="กำลังดำเนินการ" <?php echo $filter_status == 'กำลังดำเนินการ' ? 'selected' : ''; ?>>กำลังดำเนินการ</option>
                            <option value="ซ่อมเสร็จสิ้น" <?php echo $filter_status == 'ซ่อมเสร็จสิ้น' ? 'selected' : ''; ?>>ซ่อมเสร็จสิ้น</option>
                            <option value="ยกเลิก" <?php echo $filter_status == 'ยกเลิก' ? 'selected' : ''; ?>>ยกเลิก</option>
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="block text-gray-700 font-medium mb-1">ตั้งแต่วันที่</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>"
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="end_date" class="block text-gray-700 font-medium mb-1">ถึงวันที่</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>"
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition duration-300 shadow-md">
                            <i class="fas fa-filter"></i> กรองข้อมูล
                        </button>
                        <a href="history.php" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg font-semibold hover:bg-gray-400 transition duration-300 shadow-md">
                            <i class="fas fa-sync-alt"></i> ล้าง
                        </a>
                    </div>
                </div>
            </form>

            <!-- Repair History Table -->
            <div class="overflow-x-auto bg-white rounded-lg shadow-md">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">วันที่แจ้ง</th>
                            <?php if ($is_admin): ?>
                                <!-- คอลัมน์ "ผู้แจ้ง" จะแสดงเฉพาะ Admin -->
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ผู้แจ้ง</th>
                            <?php endif; ?>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ชื่ออุปกรณ์</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">รหัสครุภัณฑ์</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ปัญหา</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">รายละเอียด</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">สถานะ</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ค่าใช้จ่าย</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">รายละเอียดค่าใช้จ่าย</th>
                            <?php if ($is_admin): ?>
                                <!-- คอลัมน์ "จัดการ" จะแสดงเฉพาะ Admin -->
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">จัดการ</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): 
                                $is_completed = ($row['status'] === 'ซ่อมเสร็จสิ้น');
                                $has_cost = !is_null($row['repair_cost']);
                            ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                    <?php if ($is_admin): ?>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <?php endif; ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['device_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['asset_code']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['issue_name']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?php echo htmlspecialchars($row['notes']); ?>"><?php echo htmlspecialchars($row['notes']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                            $status_class = '';
                                            $status_text = htmlspecialchars($row['status']);
                                            switch ($status_text) {
                                                case 'รอดำเนินการ':
                                                    $status_class = 'pending';
                                                    break;
                                                case 'กำลังดำเนินการ':
                                                    $status_class = 'in-progress';
                                                    break;
                                                case 'ซ่อมเสร็จสิ้น':
                                                    $status_class = 'completed';
                                                    break;
                                                case 'ยกเลิก':
                                                    $status_class = 'rejected';
                                                    break;
                                            }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $has_cost ? htmlspecialchars($row['repair_cost']) . " บาท" : 'ไม่มีข้อมูล'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?php echo htmlspecialchars($row['repair_note']); ?>">
                                        <?php echo $has_cost ? htmlspecialchars($row['repair_note']) : 'ไม่มีข้อมูล'; ?>
                                    </td>
                                    <?php if ($is_admin): ?>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex items-center space-x-2">
                                                <!-- Dropdown นี้จะใช้ได้เฉพาะ Admin -->
                                                <form action="history.php" method="POST" class="flex-grow">
                                                    <input type="hidden" name="repair_id" value="<?php echo $row['id']; ?>">
                                                    <select name="status" class="block w-full border-gray-300 rounded-lg shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500" onchange="this.form.submit()">
                                                        <option value="รอดำเนินการ" <?php echo $row['status'] == 'รอดำเนินการ' ? 'selected' : ''; ?>>รอดำเนินการ</option>
                                                        <option value="กำลังดำเนินการ" <?php echo $row['status'] == 'กำลังดำเนินการ' ? 'selected' : ''; ?>>กำลังดำเนินการ</option>
                                                        <option value="ซ่อมเสร็จสิ้น" <?php echo $row['status'] == 'ซ่อมเสร็จสิ้น' ? 'selected' : ''; ?>>ซ่อมเสร็จสิ้น</option>
                                                        <option value="ยกเลิก" <?php echo $row['status'] == 'ยกเลิก' ? 'selected' : ''; ?>>ยกเลิก</option>
                                                    </select>
                                                </form>
                                                <?php if ($is_completed && !$has_cost): ?>
                                                <!-- ปุ่มนี้จะแสดงเมื่อสถานะเป็น "ซ่อมเสร็จสิ้น" และยังไม่มีการบันทึกค่าใช้จ่าย -->
                                                <button onclick="showCostForm(<?php echo $row['id']; ?>)" class="px-3 py-2 bg-green-500 text-white rounded-lg text-sm font-semibold hover:bg-green-600 transition duration-300 shadow-md">
                                                    บันทึกค่าใช้จ่าย
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo ($is_admin) ? '10' : '8'; ?>" class="px-6 py-4 text-center text-sm text-gray-500">ไม่พบข้อมูลประวัติการซ่อม</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal for cost input -->
    <div id="cost-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">บันทึกค่าใช้จ่ายการซ่อม</h2>
            <form action="history.php" method="POST">
                <input type="hidden" name="repair_request_id" id="request-id-input">
                <input type="hidden" name="save_cost" value="1">
                
                <div class="mb-4">
                    <label for="cost" class="block text-gray-700 font-semibold mb-2">ค่าใช้จ่าย (บาท)</label>
                    <input type="number" step="0.01" id="cost" name="cost" required 
                            class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label for="note" class="block text-gray-700 font-semibold mb-2">รายละเอียดงานซ่อม</label>
                    <textarea id="note" name="note" rows="4" required 
                                    class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="hideCostForm()" class="bg-gray-300 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-400 transition duration-150">
                        ยกเลิก
                    </button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition duration-150">
                        บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        const modal = document.getElementById('cost-modal');
        const requestIdInput = document.getElementById('request-id-input');

        function showCostForm(requestId) {
            requestIdInput.value = requestId;
            modal.style.display = 'flex';
        }

        function hideCostForm() {
            modal.style.display = 'none';
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>
