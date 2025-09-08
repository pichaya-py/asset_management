<?php
// เริ่มต้น session
session_start();

// ดึงไฟล์ config.php เข้ามาเพื่อใช้ในการเชื่อมต่อฐานข้อมูล
require_once 'config.php';

// ตรวจสอบว่าผู้ใช้ล็อกอินอยู่แล้วหรือไม่ ถ้าไม่ ให้กลับไปหน้าล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// ดึงข้อมูลผู้ใช้ที่ล็อกอินอยู่
$sql_user = "SELECT name, role FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $_SESSION['user_id']);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$current_user = $result_user->fetch_assoc();
$stmt_user->close();

// ดึงข้อมูลสรุปจากฐานข้อมูล
$total_devices = $conn->query("SELECT COUNT(*) AS count FROM devices")->fetch_assoc()['count'];
$devices_in_repair = $conn->query("SELECT COUNT(*) AS count FROM devices WHERE status = 'In Repair'")->fetch_assoc()['count'];
$total_requests = $conn->query("SELECT COUNT(*) AS count FROM repair_requests")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Asset Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
            <a href="index.php" class="text-white text-2xl font-bold">Asset Management</a>
            <div class="flex items-center space-x-4">
                <!-- Links visible to all users -->
                <a href="devices/list.php" class="text-white hover:text-blue-200 transition duration-150">อุปกรณ์</a>
                <a href="repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>

                <!-- Links visible only to admin -->
                <?php if ($current_user['role'] === 'admin'): ?>
                <a href="issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <a href="reports/index.php" class="text-white hover:text-blue-200 transition duration-150">รายงาน</a>
                <a href="users/list.php" class="text-white hover:text-blue-200 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <?php endif; ?>
                
                <a href="logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto mt-8 p-4">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h1 class="text-3xl font-bold text-gray-800">ยินดีต้อนรับ, <?php echo htmlspecialchars($current_user['name']); ?></h1>
            <p class="text-gray-600 mt-2">นี่คือภาพรวมของระบบการจัดการทรัพย์สินของคุณ</p>
        </div>

        <!-- Dashboard Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
            <!-- Total Devices Card -->
            <div class="bg-blue-500 p-6 rounded-xl shadow-md text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm uppercase font-semibold">อุปกรณ์ทั้งหมด</h3>
                    <p class="text-4xl font-bold mt-1"><?php echo $total_devices; ?></p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m-9 1-1.393-2.785A3.493 3.493 0 0113.882 17H12.5a.5.5 0 00-.5.5v2a.5.5 0 00.5.5h1.382l-1.393 2.785a.5.5 0 01-.447.215h-1.312a.5.5 0 01-.447-.215L6.118 20H4.75a.75.75 0 01-.75-.75V15.5a.5.5 0 00-.5-.5H3.25a.75.75 0 01-.75-.75V11.5a.5.5 0 00-.5-.5H1.25a.75.75 0 01-.75-.75V7.5a.5.5 0 00-.5-.5H.25A.75.75 0 010 6.75V2.5A2.5 2.5 0 012.5 0h12A2.5 2.5 0 0117 2.5V6.75a.75.75 0 01-.75.75H14.75a.5.5 0 00-.5.5V11.5a.5.5 0 00.5.5h1.382a.5.5 0 01.447.215L19.882 14H21.25a.75.75 0 01.75.75V18.5a.5.5 0 00.5.5H23.75a.75.75 0 01.75.75V22a.5.5 0 01-.5.5H.5a.5.5 0 01-.5-.5z" />
                </svg>
            </div>

            <!-- Devices In Repair Card -->
            <div class="bg-yellow-500 p-6 rounded-xl shadow-md text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm uppercase font-semibold">กำลังซ่อม</h3>
                    <p class="text-4xl font-bold mt-1"><?php echo $devices_in_repair; ?></p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>

            <!-- Total Repair Requests Card -->
            <div class="bg-green-500 p-6 rounded-xl shadow-md text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm uppercase font-semibold">คำขอซ่อมทั้งหมด</h3>
                    <p class="text-4xl font-bold mt-1"><?php echo $total_requests; ?></p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 001 2 2h2m-2 0h-2m2 0a2 2 0 102 2m-2 0h-2m2 0a2 2 0 102 2" />
                </svg>
            </div>
        </div>
    </div>
</body>
</html>
