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

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_name = '';
$user_email = '';
$user_role_current = 'user';
$form_title = 'เพิ่มผู้ใช้งานใหม่';
$button_text = 'บันทึก';

// ตรวจสอบว่าเป็นโหมดแก้ไขหรือไม่
if ($id > 0) {
    $sql = "SELECT name, email, role FROM users WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $user_name = $row['name'];
            $user_email = $row['email'];
            $user_role_current = $row['role'];
            $form_title = 'แก้ไขข้อมูลผู้ใช้งาน';
            $button_text = 'อัปเดต';
        } else {
            die("ไม่พบผู้ใช้งานที่ระบุ");
        }
        $stmt->close();
    }
}

// จัดการการส่งฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $role = clean_input($_POST['role']);

    if ($post_id > 0) { // โหมดแก้ไข
        if (!empty($password)) {
            $sql = "UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ssssi", $name, $email, $password, $role, $post_id);
                $stmt->execute();
            }
        } else {
            $sql = "UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("sssi", $name, $email, $role, $post_id);
                $stmt->execute();
            }
        }
        header('Location: list.php');
        exit;
    } else { // โหมดเพิ่ม
        $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ssss", $name, $email, $password, $role);
            $stmt->execute();
            header('Location: list.php');
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $form_title; ?> - Asset Management</title>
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
        <div class="bg-white p-8 rounded-xl shadow-md max-w-lg mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-6 text-center"><?php echo $form_title; ?></h1>
            
            <form action="form.php" method="POST">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                
                <div class="mb-4">
                    <label for="name" class="block text-gray-700 text-sm font-semibold mb-2">ชื่อ</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user_name); ?>" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600 transition duration-150">
                </div>
                
                <div class="mb-4">
                    <label for="email" class="block text-gray-700 text-sm font-semibold mb-2">อีเมล</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_email); ?>" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600 transition duration-150">
                </div>
                
                <div class="mb-4">
                    <label for="password" class="block text-gray-700 text-sm font-semibold mb-2">รหัสผ่าน</label>
                    <input type="password" id="password" name="password" <?php echo ($id == 0) ? 'required' : ''; ?> class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600 transition duration-150">
                    <?php if ($id > 0) : ?>
                    <p class="text-sm text-gray-500 mt-2">ใส่รหัสผ่านใหม่หากต้องการเปลี่ยน</p>
                    <?php endif; ?>
                </div>
                
                <div class="mb-6">
                    <label for="role" class="block text-gray-700 text-sm font-semibold mb-2">สิทธิ์การเข้าถึง</label>
                    <select id="role" name="role" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600 transition duration-150">
                        <option value="user" <?php if ($user_role_current === 'user') echo 'selected'; ?>>User</option>
                        <option value="admin" <?php if ($user_role_current === 'admin') echo 'selected'; ?>>Admin</option>
                    </select>
                </div>
                
                <div class="flex items-center justify-between">
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg font-semibold hover:bg-blue-700 transition duration-150">
                        <?php echo $button_text; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

<?php
// ปิดการเชื่อมต่อฐานข้อมูล
$conn->close();
?>
