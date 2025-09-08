<?php
// เริ่มต้น session เพื่อเก็บข้อมูลผู้ใช้ที่ล็อกอินอยู่
session_start();

// ดึงไฟล์ config.php เข้ามาใช้ในการเชื่อมต่อฐานข้อมูลและฟังก์ชันที่จำเป็น
// ฟังก์ชัน clean_input() ถูกประกาศไว้ในไฟล์นี้แล้ว
require_once '../config.php';

// ตรวจสอบว่าผู้ใช้ล็อกอินอยู่แล้วหรือไม่ ถ้าไม่ ให้กลับไปหน้าล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// ดึงข้อมูลผู้ใช้ที่ล็อกอินอยู่จาก session
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$is_admin = ($user_role === 'admin');
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'ไม่ระบุชื่อ';

// กำหนดตัวแปรสำหรับข้อความแจ้งเตือน
$success_message = '';
$errors = [];

// ตรวจสอบว่ามีการส่งค่า `success` มาจาก URL หรือไม่
// นี่คือส่วนหนึ่งของการนำเทคนิค POST-Redirect-GET มาใช้
if (isset($_GET['success']) && $_GET['success'] === 'true') {
    $success_message = "แจ้งซ่อมสำเร็จ! คำขอของคุณกำลังรอการตรวจสอบ";
}

// ดึงข้อมูลอุปกรณ์ที่ผู้ใช้สามารถแจ้งซ่อมได้
// โดยจะแสดงอุปกรณ์ทั้งหมดที่มีสถานะ 'ใช้งานได้' หรือ 'ใช้งานไม่ได้'
$devices_sql = "SELECT id, name, location, status FROM devices WHERE status IN ('ใช้งานได้', 'ใช้งานไม่ได้') ORDER BY name ASC";
$devices_stmt = $conn->prepare($devices_sql);
$devices_stmt->execute();
$devices_result = $devices_stmt->get_result();
$devices = [];
if ($devices_result->num_rows > 0) {
    while ($row = $devices_result->fetch_assoc()) {
        $devices[] = $row;
    }
}

// ดึงข้อมูลประเภทปัญหาทั้งหมดจากฐานข้อมูล
$issues_sql = "SELECT id, name FROM issues ORDER BY name ASC";
$issues_result = $conn->query($issues_sql);
$issues = [];
if ($issues_result->num_rows > 0) {
    while ($row = $issues_result->fetch_assoc()) {
        $issues[] = $row;
    }
}

// การจัดการเมื่อผู้ใช้ส่งฟอร์ม (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ดึงและทำความสะอาดข้อมูลที่ส่งมา
    // ใช้ฟังก์ชัน clean_input() จากไฟล์ config.php
    $device_id = intval(clean_input($_POST['device_id']));
    $issue_id = intval(clean_input($_POST['issue_id']));
    $notes = clean_input($_POST['notes']);

    // ตรวจสอบความถูกต้องของข้อมูล
    if (empty($device_id)) {
        $errors[] = "โปรดเลือกอุปกรณ์ที่ต้องการแจ้งซ่อม";
    }
    if (empty($issue_id)) {
        $errors[] = "โปรดเลือกอาการเสียของอุปกรณ์";
    }

    // หากไม่มีข้อผิดพลาด
    if (empty($errors)) {
        // เริ่มต้น Database Transaction เพื่อให้การทำงานสองอย่าง (UPDATE และ INSERT) เป็นชุดเดียวกัน
        $conn->begin_transaction();

        try {
            // อัปเดตสถานะของอุปกรณ์เป็น 'กำลังซ่อม'
            $update_device_sql = "UPDATE devices SET status = 'กำลังซ่อม' WHERE id = ?";
            $update_stmt = $conn->prepare($update_device_sql);
            if (!$update_stmt) {
                throw new Exception("Error preparing update statement: " . $conn->error);
            }
            $update_stmt->bind_param("i", $device_id);
            if (!$update_stmt->execute()) {
                throw new Exception("Error executing update statement: " . $update_stmt->error);
            }
            
            // เพิ่มข้อมูลคำขอซ่อมใหม่ลงในตาราง repair_requests
            $insert_sql = "INSERT INTO repair_requests (user_id, device_id, issue_id, notes, status, created_at) VALUES (?, ?, ?, ?, 'รอดำเนินการ', NOW())";
            $insert_stmt = $conn->prepare($insert_sql);
            if (!$insert_stmt) {
                throw new Exception("Error preparing insert statement: " . $conn->error);
            }
            $insert_stmt->bind_param("iiss", $user_id, $device_id, $issue_id, $notes);
            if (!$insert_stmt->execute()) {
                throw new Exception("Error executing insert statement: " . $insert_stmt->error);
            }

            // ถ้าทุกอย่างสำเร็จ ให้ Commit การเปลี่ยนแปลงลงในฐานข้อมูล
            $conn->commit();
            
            // ใช้เทคนิค POST-Redirect-GET เพื่อป้องกันการส่งฟอร์มซ้ำ
            header('Location: request.php?success=true');
            exit;

        } catch (Exception $e) {
            // หากมีข้อผิดพลาด ให้ Rollback เพื่อยกเลิกการเปลี่ยนแปลงทั้งหมด
            $conn->rollback();
            $errors[] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แจ้งซ่อมอุปกรณ์ - Asset Management</title>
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

    <!-- แถบเมนูนำทาง (Navigation Bar) -->
    <nav class="bg-blue-600 p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <a href="../index.php" class="text-white text-2xl font-bold">Asset Management</a>
            <div class="flex items-center space-x-4">
                <a href="../devices/list.php" class="text-white hover:text-blue-200 transition duration-150">อุปกรณ์</a>
                <a href="request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <?php if ($is_admin): ?>
                <a href="../issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <a href="../reports/index.php" class="text-white hover:text-blue-200 transition duration-150">รายงาน</a>
                <a href="../users/list.php" class="text-white hover:text-blue-200 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <?php endif; ?>
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <!-- เนื้อหาหลัก (Main Content) -->
    <div class="container mx-auto mt-8 p-4">
        <div class="bg-white p-8 rounded-xl shadow-md max-w-2xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">แจ้งซ่อมอุปกรณ์</h1>
            
            <!-- แสดงข้อความแจ้งเตือนเมื่อแจ้งซ่อมสำเร็จ -->
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <p class="font-bold">สำเร็จ!</p>
                    <p><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            <?php endif; ?>
            
            <!-- แสดงข้อความแจ้งเตือนเมื่อมีข้อผิดพลาด -->
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <p class="font-bold">เกิดข้อผิดพลาด!</p>
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- แบบฟอร์มสำหรับแจ้งซ่อม -->
            <form action="request.php" method="POST">
                <div class="mb-4">
                    <label for="user_name" class="block text-sm font-medium text-gray-700">ชื่อผู้แจ้งซ่อม</label>
                    <input type="text" id="user_name" value="<?php echo htmlspecialchars($user_name); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm bg-gray-200 cursor-not-allowed" readonly>
                </div>

                <div class="mb-4">
                    <label for="device_id" class="block text-sm font-medium text-gray-700">รายการอุปกรณ์</label>
                    <select id="device_id" name="device_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- โปรดเลือกอุปกรณ์ --</option>
                        <?php if (!empty($devices)): ?>
                            <?php foreach ($devices as $device): ?>
                                <option value="<?php echo htmlspecialchars($device['id']); ?>"><?php echo htmlspecialchars($device['name'] . ' (' . $device['location'] . ') - สถานะ: ' . $device['status']); ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="" disabled>ไม่มีอุปกรณ์ให้เลือก</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="issue_id" class="block text-sm font-medium text-gray-700">อาการเสีย</label>
                    <select id="issue_id" name="issue_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- โปรดเลือกอาการเสีย --</option>
                        <?php foreach ($issues as $issue): ?>
                            <option value="<?php echo htmlspecialchars($issue['id']); ?>"><?php echo htmlspecialchars($issue['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="notes" class="block text-sm font-medium text-gray-700">หมายเหตุ (เพิ่มเติม)</label>
                    <textarea id="notes" name="notes" rows="4" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="อธิบายรายละเอียดเพิ่มเติมเกี่ยวกับปัญหา..."></textarea>
                </div>
                
                <div class="flex justify-end">
                    <button type="submit" class="py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                        แจ้งซ่อม
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
