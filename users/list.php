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
if ($user_role !== 'admin') {
    die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
}

// ดึงข้อมูลผู้ใช้ทั้งหมดจากฐานข้อมูล
$sql = "SELECT id, name, email, role FROM users";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผู้ใช้งาน - Asset Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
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
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <a href="../issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <a href="../reports/index.php" class="text-white hover:text-blue-200 transition duration-150">รายงาน</a>
                <a href="list.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">จัดการบัญชีผู้ใช้</a>
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto mt-8 p-4">
        <div class="bg-white p-8 rounded-xl shadow-md max-w-4xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">รายการผู้ใช้งาน</h1>
            
            <a href="form.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-150 mb-6">
                เพิ่มผู้ใช้งานใหม่
            </a>

            <div class="overflow-x-auto rounded-lg shadow-md">
                <table class="min-w-full bg-white">
                    <thead class="bg-blue-100 border-b border-blue-200">
                        <tr>
                            <th class="py-3 px-4 text-left font-semibold text-sm text-blue-800 uppercase">ID</th>
                            <th class="py-3 px-4 text-left font-semibold text-sm text-blue-800 uppercase">ชื่อ</th>
                            <th class="py-3 px-4 text-left font-semibold text-sm text-blue-800 uppercase">อีเมล</th>
                            <th class="py-3 px-4 text-left font-semibold text-sm text-blue-800 uppercase">สิทธิ์</th>
                            <th class="py-3 px-4 text-center font-semibold text-sm text-blue-800 uppercase">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr class='border-b border-gray-200 hover:bg-gray-50 transition duration-150'>";
                                echo "<td class='py-3 px-4 text-gray-700'>" . htmlspecialchars($row['id']) . "</td>";
                                echo "<td class='py-3 px-4 text-gray-700'>" . htmlspecialchars($row['name']) . "</td>";
                                echo "<td class='py-3 px-4 text-gray-700'>" . htmlspecialchars($row['email']) . "</td>";
                                echo "<td class='py-3 px-4 text-gray-700'>" . htmlspecialchars($row['role']) . "</td>";
                                echo "<td class='py-3 px-4 text-center'>";
                                echo "<a href='form.php?id=" . htmlspecialchars($row['id']) . "' class='text-blue-600 hover:underline mx-1'>แก้ไข</a>";
                                echo "<a href='delete.php?id=" . htmlspecialchars($row['id']) . "' class='text-red-600 hover:underline mx-1' onclick=\"return confirm('คุณแน่ใจว่าต้องการลบผู้ใช้งานนี้?');\">ลบ</a>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-4 text-gray-500'>ไม่พบข้อมูลผู้ใช้งาน</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

<?php
// ปิดการเชื่อมต่อฐานข้อมูล
$conn->close();
?>
