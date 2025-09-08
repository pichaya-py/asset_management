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

// ตรวจสอบว่ามี id ของอุปกรณ์ที่ต้องการลบส่งมาหรือไม่
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$device_id = intval($_GET['id']);

// เตรียมคำสั่ง SQL สำหรับลบข้อมูล
$sql = "DELETE FROM devices WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $device_id);

// ประมวลผลคำสั่ง
if ($stmt->execute()) {
    // ลบสำเร็จ ให้กลับไปที่หน้ารายการอุปกรณ์
    header('Location: list.php');
    exit;
} else {
    // หากเกิดข้อผิดพลาด ให้แจ้งเตือนและกลับไปที่หน้ารายการอุปกรณ์
    echo "เกิดข้อผิดพลาดในการลบข้อมูล: " . $stmt->error;
    echo "<br><a href='list.php'>กลับไปที่รายการอุปกรณ์</a>";
}
?>
