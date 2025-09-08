<?php
session_start();
require_once '../config.php';

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// โค้ดสำหรับดึงข้อมูลค่าใช้จ่ายการซ่อมทั้งหมด
$sql = "SELECT 
            rr.created_at, 
            d.asset_code, 
            d.name AS device_name, 
            u.name AS user_name, 
            i.name AS issue_name,
            rc.cost, 
            rc.description
        FROM repair_costs rc
        LEFT JOIN repair_requests rr ON rc.repair_request_id = rr.id
        LEFT JOIN devices d ON rr.device_id = d.id
        LEFT JOIN users u ON rr.user_id = u.id
        LEFT JOIN issues i ON rr.issue_id = i.id
        ORDER BY rr.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานค่าใช้จ่ายการซ่อม - Asset Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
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
                <a href="../issues/list.php" class="text-white hover:text-blue-200 transition duration-150">ปัญหา</a>
                <a href="../repair/request.php" class="text-white hover:text-blue-200 transition duration-150">แจ้งซ่อม</a>
                <a href="../repair/history.php" class="text-white hover:text-blue-200 transition duration-150">ประวัติการซ่อม</a>
                <a href="repair_cost.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">รายงาน</a>
                <a href="../logout.php" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-150">ออกจากระบบ</a>
            </div>
        </div>
    </nav>
    
    <div class="p-4 max-w-7xl mx-auto mt-8">
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-6 text-center">รายงานค่าใช้จ่ายการซ่อม</h1>

            <!-- Repair Cost Table -->
            <div class="overflow-x-auto bg-white rounded-lg shadow-md">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">วันที่ซ่อมเสร็จ</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">รหัสครุภัณฑ์</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ชื่ออุปกรณ์</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ผู้แจ้ง</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ปัญหา</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">รายละเอียด</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ค่าใช้จ่าย (บาท)</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['asset_code']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['device_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['issue_name']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?php echo htmlspecialchars($row['description']); ?>"><?php echo htmlspecialchars($row['description']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($row['cost'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">ไม่พบข้อมูลค่าใช้จ่ายการซ่อม</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>
<?php
$conn->close();
?>
