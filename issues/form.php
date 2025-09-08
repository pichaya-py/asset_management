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

// ตรวจสอบว่าเป็นโหมดแก้ไขหรือไม่
$issue_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$title = "เพิ่มปัญหาใหม่";
$issue_name = '';
$errors = [];

// ถ้าเป็นโหมดแก้ไข
if ($issue_id > 0) {
    $title = "แก้ไขปัญหา";
    $sql_issue = "SELECT name FROM issues WHERE id = ?";
    $stmt_issue = $conn->prepare($sql_issue);
    $stmt_issue->bind_param("i", $issue_id);
    $stmt_issue->execute();
    $result_issue = $stmt_issue->get_result();
    if ($result_issue->num_rows > 0) {
        $issue_name = $result_issue->fetch_assoc()['name'];
    } else {
        // ถ้าไม่พบปัญหา ให้เปลี่ยนเป็นโหมดเพิ่ม
        $issue_id = 0;
        $title = "เพิ่มปัญหาใหม่";
    }
}

// การจัดการเมื่อส่งฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issue_id_post = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = clean_input($_POST['name']);

    if (empty($name)) {
        $errors[] = "โปรดระบุชื่อปัญหา";
    }

    if (empty($errors)) {
        if ($issue_id_post > 0) {
            // อัปเดตข้อมูล
            $sql = "UPDATE issues SET name=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $name, $issue_id_post);
        } else {
            // เพิ่มข้อมูลใหม่
            $sql = "INSERT INTO issues (name) VALUES (?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $name);
        }

        if ($stmt->execute()) {
            header("Location: list.php");
            exit;
        } else {
            $errors[] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> - Asset Management</title>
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
        <div class="bg-white p-8 rounded-xl shadow-md">
            <h1 class="text-3xl font-bold text-gray-800 mb-6"><?php echo htmlspecialchars($title); ?></h1>
            
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form action="form.php" method="POST">
                <input type="hidden" name="id" value="<?php echo $issue_id; ?>">

                <div class="mb-4">
                    <label for="name" class="block text-sm font-medium text-gray-700">ชื่อปัญหา</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($issue_name); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="flex justify-end space-x-4">
                    <a href="list.php" class="py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150 ease-in-out">
                        ยกเลิก
                    </a>
                    <button type="submit" class="py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                        บันทึกข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
