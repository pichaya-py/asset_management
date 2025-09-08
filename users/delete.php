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

// ตรวจสอบว่ามีค่า ID ส่งมาหรือไม่
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // เตรียมคำสั่ง SQL เพื่อลบข้อมูล
    $sql = "DELETE FROM users WHERE id = ?";
    
    // ใช้ Prepared Statement เพื่อป้องกัน SQL Injection
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // ลบสำเร็จ
            header('Location: list.php?msg=success');
            exit;
        } else {
            // ลบไม่สำเร็จ
            die("เกิดข้อผิดพลาดในการลบข้อมูล: " . $conn->error);
        }
        $stmt->close();
    }
} else {
    die("ไม่พบรหัสผู้ใช้งานที่ต้องการลบ");
}

// ปิดการเชื่อมต่อฐานข้อมูล
$conn->close();
?>
