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

// ดึงข้อมูลผู้ใช้ที่เป็น admin เท่านั้น เพื่อใช้ใน dropdown
$sql_users = "SELECT id, name FROM users WHERE role = 'admin' ORDER BY name ASC";
$result_users = $conn->query($sql_users);

// ตรวจสอบว่าเป็นโหมดแก้ไขหรือไม่
$device_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$title = "เพิ่มอุปกรณ์ใหม่";
$action = "add";
$device = [
    'name' => '',
    'brand' => '',
    'model' => '',
    'asset_code' => '',
    'serial_number' => '',
    'purchase_date' => '',
    'status' => 'ใช้งานได้',
    'owner_id' => '',
    'warranty_period' => '',
    'warranty_start' => '',
    'warranty_end' => '',
    'warranty_by' => '',
    'location' => '',
];
$errors = [];

// ถ้าเป็นโหมดแก้ไข
if ($device_id > 0) {
    $title = "แก้ไขอุปกรณ์";
    $action = "edit";
    $sql_device = "SELECT * FROM devices WHERE id = ?";
    $stmt_device = $conn->prepare($sql_device);
    $stmt_device->bind_param("i", $device_id);
    $stmt_device->execute();
    $result_device = $stmt_device->get_result();
    if ($result_device->num_rows > 0) {
        $device = $result_device->fetch_assoc();
    } else {
        // ถ้าไม่พบอุปกรณ์ ให้เปลี่ยนเป็นโหมดเพิ่ม
        $device_id = 0;
        $title = "เพิ่มอุปกรณ์ใหม่";
        $action = "add";
    }
}

// การจัดการเมื่อส่งฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $device_id_post = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = clean_input($_POST['name']);
    $brand = clean_input($_POST['brand']);
    $model = clean_input($_POST['model']);
    $asset_code = clean_input($_POST['asset_code']);
    $serial_number = clean_input($_POST['serial_number']);
    $purchase_date = clean_input($_POST['purchase_date']);
    $status = clean_input($_POST['status']);
    $owner_id = clean_input($_POST['owner_id']);
    $warranty_period = clean_input($_POST['warranty_period']);
    $warranty_start = clean_input($_POST['warranty_start']);
    $warranty_end = clean_input($_POST['warranty_end']);
    $warranty_by = clean_input($_POST['warranty_by']);
    $location = clean_input($_POST['location']);

    // ตรวจสอบความถูกต้องของข้อมูล
    if (empty($name) || empty($brand) || empty($model) || empty($asset_code) || empty($purchase_date)) {
        $errors[] = "โปรดกรอกข้อมูลสำคัญให้ครบถ้วน";
    }

    if (empty($errors)) {
        if ($device_id_post > 0) {
            // อัปเดตข้อมูล
            $sql = "UPDATE devices SET name=?, brand=?, model=?, asset_code=?, serial_number=?, purchase_date=?, status=?, owner_id=?, warranty_period=?, warranty_start=?, warranty_end=?, warranty_by=?, location=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssisssssi", $name, $brand, $model, $asset_code, $serial_number, $purchase_date, $status, $owner_id, $warranty_period, $warranty_start, $warranty_end, $warranty_by, $location, $device_id_post);
        } else {
            // เพิ่มข้อมูลใหม่
            $sql = "INSERT INTO devices (name, brand, model, asset_code, serial_number, purchase_date, status, owner_id, warranty_period, warranty_start, warranty_end, warranty_by, location, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssisssss", $name, $brand, $model, $asset_code, $serial_number, $purchase_date, $status, $owner_id, $warranty_period, $warranty_start, $warranty_end, $warranty_by, $location);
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
            
            <form action="form.php" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <input type="hidden" name="id" value="<?php echo $device_id; ?>">

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">ชื่ออุปกรณ์</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($device['name']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="brand" class="block text-sm font-medium text-gray-700">ยี่ห้อ</label>
                    <input type="text" id="brand" name="brand" value="<?php echo htmlspecialchars($device['brand']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="model" class="block text-sm font-medium text-gray-700">รุ่น</label>
                    <input type="text" id="model" name="model" value="<?php echo htmlspecialchars($device['model']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="asset_code" class="block text-sm font-medium text-gray-700">หมายเลขครุภัณฑ์</label>
                    <input type="text" id="asset_code" name="asset_code" value="<?php echo htmlspecialchars($device['asset_code']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="serial_number" class="block text-sm font-medium text-gray-700">หมายเลขซีเรียล</label>
                    <input type="text" id="serial_number" name="serial_number" value="<?php echo htmlspecialchars($device['serial_number']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="purchase_date" class="block text-sm font-medium text-gray-700">วันที่ซื้อ</label>
                    <input type="date" id="purchase_date" name="purchase_date" value="<?php echo htmlspecialchars($device['purchase_date']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">สถานะ</label>
                    <select id="status" name="status" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="ใช้งานได้" <?php echo ($device['status'] === 'ใช้งานได้' ? 'selected' : ''); ?>>ใช้งานได้</option>
                        <option value="กำลังซ่อม" <?php echo ($device['status'] === 'กำลังซ่อม' ? 'selected' : ''); ?>>กำลังซ่อม</option>
                        <option value="ใช้งานไม่ได้" <?php echo ($device['status'] === 'ใช้งานไม่ได้' ? 'selected' : ''); ?>>ใช้งานไม่ได้</option>
                    </select>
                </div>
                
                <div>
                    <label for="owner_id" class="block text-sm font-medium text-gray-700">ผู้รับผิดชอบ</label>
                    <select id="owner_id" name="owner_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">เลือกผู้รับผิดชอบ</option>
                        <?php while ($user = $result_users->fetch_assoc()): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo ($device['owner_id'] == $user['id'] ? 'selected' : ''); ?>>
                                <?php echo htmlspecialchars($user['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label for="warranty_period" class="block text-sm font-medium text-gray-700">รับประกัน (ปี)</label>
                    <input type="text" id="warranty_period" name="warranty_period" value="<?php echo htmlspecialchars($device['warranty_period']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="warranty_start" class="block text-sm font-medium text-gray-700">วันที่เริ่มประกัน</label>
                    <input type="date" id="warranty_start" name="warranty_start" value="<?php echo htmlspecialchars($device['warranty_start']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="warranty_end" class="block text-sm font-medium text-gray-700">วันที่หมดประกัน</label>
                    <input type="date" id="warranty_end" name="warranty_end" value="<?php echo htmlspecialchars($device['warranty_end']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="warranty_by" class="block text-sm font-medium text-gray-700">ผู้รับประกัน</label>
                    <input type="text" id="warranty_by" name="warranty_by" value="<?php echo htmlspecialchars($device['warranty_by']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="md:col-span-2">
                    <label for="location" class="block text-sm font-medium text-gray-700">สถานที่ติดตั้ง</label>
                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($device['location']); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="md:col-span-2 flex justify-end space-x-4">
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
