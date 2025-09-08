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

// ดึงข้อมูลผู้ใช้ที่ล็อกอินอยู่
$sql_user = "SELECT name, role FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $_SESSION['user_id']);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$current_user = $result_user->fetch_assoc();
$stmt_user->close();

// ดึงข้อมูลปัญหาทั้งหมดจากฐานข้อมูล
$sql = "SELECT * FROM issues ORDER BY name ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการปัญหา - Asset Management</title>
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
                <a href="../devices/list.php" class="text-white hover:text-blue-200 transition duration-150">อุปกรณ์</a>
                <?php if ($is_admin): ?>
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <a href="list.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ปัญหา</a>
                <?php if ($is_admin): ?>
                <a href="../reports/index.php" class="text-white hover:text-blue-200 transition duration-150">รายงาน</a>
                <?php endif; ?>
                <a href="../users/list.php" class="text-white hover:text-blue-200 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <?php endif; ?>                
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto mt-8 p-4">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">รายการปัญหา</h1>
            <a href="form.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150">
                + เพิ่มปัญหาใหม่
            </a>
        </div>
        
        <!-- Issues Table -->
        <div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
            <table class="w-full text-left table-auto">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="p-4 rounded-tl-md">ชื่อปัญหา</th>
                        <th class="p-4 rounded-tr-md">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr class="border-b last:border-0">
                                <td class="p-4"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td class="p-4">
                                    <a href="form.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-800 transition duration-150">แก้ไข</a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="text-red-600 hover:text-red-800 ml-2 transition duration-150" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบปัญหานี้?');">ลบ</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="p-4 text-center text-gray-500">ไม่พบปัญหาในระบบ</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
