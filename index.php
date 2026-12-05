<?php
// ตั้งค่าเขตเวลาเป็นประเทศไทย
date_default_timezone_set('Asia/Bangkok');

$message = '';
$userName = '';

// ตรวจสอบเมื่อมีการกดส่งฟอร์ม (POST Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userName = htmlspecialchars(trim($_POST['username'] ?? ''));
    if ($userName !== '') {
        $message = "สวัสดีคุณ {$userName}! ระบบ PHP บน AWS EC2 ทำงานปกติเรียบร้อย";
    } else {
        $message = "กรุณากรอกชื่อของคุณก่อนกดปุ่ม";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Web App on AWS EC2</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f4f6f9;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .card {
            background: #ffffff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 420px;
        }
        h1 { margin-top: 0; color: #1a73e8; font-size: 1.5rem; }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #1a73e8;
            padding: 0.75rem 1rem;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        input[type="text"] {
            width: 100%;
            padding: 0.65rem;
            margin: 0.5rem 0 1rem 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }
        button {
            width: 100%;
            padding: 0.7rem;
            background-color: #1a73e8;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
        }
        button:hover { background-color: #1557b0; }
        .result {
            margin-top: 1rem;
            padding: 0.75rem;
            background-color: #e6f4ea;
            color: #137333;
            border-radius: 6px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>🚀 ทดสอบเว็บ PHP บน EC2</h1>
        
        <div class="info-box">
            <strong>เวลาเซิร์ฟเวอร์:</strong> <?= date('d/m/Y H:i:s') ?><br>
            <strong>เวอร์ชัน PHP:</strong> <?= phpversion() ?><br>
            <strong>Server IP:</strong> <?= $_SERVER['SERVER_ADDR'] ?? 'Unknown' ?>
        </div>

        <form method="POST" action="">
            <label for="username">ลองพิมพ์ชื่อของคุณเพื่อทดสอบ PHP:</label>
            <input type="text" id="username" name="username" placeholder="เช่น สมชาย" value="<?= $userName ?>">
            <button type="submit">ส่งข้อมูล</button>
        </form>

        <?php if ($message !== ''): ?>
            <div class="result"><?= $message ?></div>
        <?php endif; ?>
    </div>
</body>
</html>