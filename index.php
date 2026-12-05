<?php
// เริ่มต้น Session เพื่อเก็บข้อความแจ้งเตือนแบบแสดงครั้งเดียว (Flash Message)
session_start();
date_default_timezone_set('Asia/Bangkok');

// ตั้งค่าการเชื่อมต่อฐานข้อมูล MySQL
$host = 'localhost';
$dbname = 'mydb';
$user = 'webuser';
$pass = 'Pass1234!';

$records = [];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. บันทึกข้อมูลใหม่เมื่อกดส่งฟอร์ม (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
        $username = trim($_POST['username'] ?? '');
        if ($username !== '') {
            $stmt = $pdo->prepare("INSERT INTO messages (username) VALUES (:username)");
            $stmt->execute([':username' => $username]);
            $_SESSION['flash_msg'] = "✅ บันทึกชื่อคุณ " . htmlspecialchars($username) . " ลง MySQL สำเร็จ!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = "⚠️ กรุณากรอกชื่อก่อนกดบันทึก";
            $_SESSION['flash_type'] = 'error';
        }
        // Redirect กลับมาหน้าเดิมแบบ GET เพื่อล้างค่า POST (กันกดรีเฟรชแล้วข้อมูลซ้ำ)
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // 2. ลบข้อมูลเมื่อกดปุ่มลบ (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_msg'] = "🗑️ ลบรายการเรียบร้อยแล้ว";
            $_SESSION['flash_type'] = 'success';
        }
        // Redirect กลับมาหน้าเดิมแบบ GET
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // 3. ดึงข้อมูล 10 รายการล่าสุดจากตาราง messages (GET)
    $stmt = $pdo->query("SELECT id, username, created_at FROM messages ORDER BY id DESC LIMIT 10");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['flash_msg'] = "❌ เชื่อมต่อฐานข้อมูลไม่สำเร็จ: " . htmlspecialchars($e->getMessage());
    $_SESSION['flash_type'] = 'error';
}

// ดึงข้อความแจ้งเตือนจาก Session มาแสดง แล้วลบทิ้งทันทีเพื่อไม่ให้ค้างตอนรีเฟรช
$statusMsg = $_SESSION['flash_msg'] ?? '';
$statusType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP + MySQL on AWS EC2</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            justify-content: center;
            padding: 2rem 1rem;
            margin: 0;
        }
        .card {
            background: #ffffff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 480px;
        }
        h1 { margin-top: 0; color: #1a73e8; font-size: 1.4rem; }
        .meta { font-size: 0.85rem; color: #666; margin-bottom: 1.2rem; }
        input[type="text"] {
            width: 100%;
            padding: 0.65rem;
            margin: 0.5rem 0 1rem 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 1rem;
        }
        .btn-submit {
            width: 100%;
            padding: 0.7rem;
            background-color: #1a73e8;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 500;
        }
        .btn-submit:hover { background-color: #1557b0; }
        .alert {
            margin-top: 1rem;
            padding: 0.75rem;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .alert.success { background-color: #e6f4ea; color: #137333; }
        .alert.error { background-color: #fce8e6; color: #c5221f; }
        h3 { margin-top: 1.5rem; margin-bottom: 0.75rem; font-size: 1.1rem; color: #222; }
        .record-list { list-style: none; padding: 0; margin: 0; }
        .record-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid #eee;
        }
        .record-item:last-child { border-bottom: none; }
        .record-time { display: block; font-size: 0.8rem; color: #888; }
        .btn-delete {
            background: #fce8e6;
            color: #c5221f;
            border: none;
            padding: 0.35rem 0.65rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .btn-delete:hover { background: #fad2cf; }
        .empty { color: #888; font-size: 0.9rem; text-align: center; padding: 1rem 0; }
    </style>
</head>
<body>
    <div class="card">
        <h1>🗄️ PHP + MySQL บน AWS EC2</h1>
        <div class="meta">
            เวลาเซิร์ฟเวอร์: <?= date('d/m/Y H:i:s') ?> | PHP <?= phpversion() ?>
        </div>

        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <label for="username">พิมพ์ชื่อหรือข้อความเพื่อบันทึกลง MySQL:</label>
            <input type="text" id="username" name="username" placeholder="เช่น ทดสอบระบบกันรีเฟรชซ้ำ" required>
            <button type="submit" class="btn-submit">บันทึกลงฐานข้อมูล</button>
        </form>

        <?php if ($statusMsg !== ''): ?>
            <div class="alert <?= $statusType ?>"><?= $statusMsg ?></div>
        <?php endif; ?>

        <h3>รายการบันทึกล่าสุด (<?= count($records) ?> รายการ):</h3>
        <?php if (count($records) > 0): ?>
            <ul class="record-list">
                <?php foreach ($records as $row): ?>
                    <li class="record-item">
                        <div>
                            <strong><?= htmlspecialchars($row['username']) ?></strong>
                            <span class="record-time"><?= $row['created_at'] ?></span>
                        </div>
                        <form method="POST" action="" style="margin:0;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <button type="submit" class="btn-delete">ลบ</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="empty">ยังไม่มีข้อมูลในตาราง messages</div>
        <?php endif; ?>
    </div>
</body>
</html>