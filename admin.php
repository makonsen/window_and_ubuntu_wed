<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล (ให้ตรงกับ index.php)
$host = 'localhost';
$db_name = 'mydb';
$db_user = 'webuser';
$db_pass = 'Pass1234!'; // ใส่รหัสผ่าน MySQL ของคุณ

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ: " . $e->getMessage());
}

$message = '';
$error = '';

// สร้างโฟลเดอร์ uploads หากยังไม่มี
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0775, true);
}

// จัดการการเพิ่มไพ่ใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_card'])) {
    $card_name = trim($_POST['card_name'] ?? '');

    if ($card_name === '') {
        $error = 'กรุณากรอกชื่อไพ่';
    } elseif (!isset($_FILES['card_image']) || $_FILES['card_image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'กรุณาเลือกรูปภาพไพ่';
    } else {
        $file_tmp = $_FILES['card_image']['tmp_name'];
        $file_name = basename($_FILES['card_image']['name']);
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($ext, $allowed)) {
            $error = 'รองรับเฉพาะไฟล์รูปภาพ (JPG, PNG, WEBP, GIF)';
        } else {
            $new_filename = uniqid('card_', true) . '.' . $ext;
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($file_tmp, $destination)) {
                $stmt = $pdo->prepare("INSERT INTO tarot_cards (card_name, image_path) VALUES (?, ?)");
                $stmt->execute([$card_name, $destination]);
                $message = "เพิ่มไพ่ \"$card_name\" เรียบร้อยแล้ว!";
            } else {
                $error = 'อัปโหลดไฟล์ไม่สำเร็จ กรุณาตรวจสอบสิทธิ์โฟลเดอร์ uploads (chmod 775)';
            }
        }
    }
}

// จัดการการลบไพ่
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT image_path FROM tarot_cards WHERE id = ?");
    $stmt->execute([$id]);
    $card = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($card) {
        if (file_exists($card['image_path'])) {
            unlink($card['image_path']);
        }
        $del = $pdo->prepare("DELETE FROM tarot_cards WHERE id = ?");
        $del->execute([$id]);
        header("Location: admin.php");
        exit;
    }
}

// ดึงรายการไพ่ทั้งหมด
$cards = $pdo->query("SELECT * FROM tarot_cards ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสำรับไพ่ - เพิ่มไพ่ใหม่</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap');

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Prompt', sans-serif;
        }

        body {
            background-color: #F7F5F0;
            color: #1C1C1E;
            padding: 24px 16px;
            display: flex;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 480px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        h1 {
            font-size: 22px;
            font-weight: 600;
        }

        .back-btn {
            text-decoration: none;
            color: #1C1C1E;
            background: #EAE6DF;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        .card-form {
            background: #FFFFFF;
            padding: 24px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
            color: #3A3A3C;
        }

        input[type="text"],
        input[type="file"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #D1CEC7;
            border-radius: 12px;
            font-size: 15px;
            background: #FAFAFA;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: #1C1C1E;
            background: #FFF;
        }

        .preview-box {
            margin-top: 12px;
            text-align: center;
            display: none;
        }

        .preview-box img {
            width: 120px;
            height: 180px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }

        .btn-submit {
            width: 100%;
            background: #1C1C1E;
            color: #FFF;
            border: none;
            padding: 15px;
            border-radius: 30px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .alert-success {
            background: #E3F5EA;
            color: #1B7A43;
        }

        .alert-error {
            background: #FDE8E8;
            color: #C81E1E;
        }

        .list-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .card-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #FFFFFF;
            padding: 12px;
            border-radius: 14px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }

        .card-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .card-info img {
            width: 48px;
            height: 72px;
            object-fit: cover;
            border-radius: 8px;
        }

        .delete-btn {
            color: #FF3B30;
            text-decoration: none;
            font-size: 13px;
            padding: 6px 12px;
            border-radius: 8px;
            background: #FFF0F0;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="top-bar">
            <h1>เพิ่มไพ่ใหม่</h1>
            <a href="index.php" class="back-btn">← กลับหน้าเปิดไพ่</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form class="card-form" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="card_name">ชื่อไพ่ (เช่น The Fool, ไพ่เดอะซัน)</label>
                <input type="text" id="card_name" name="card_name" placeholder="ระบุชื่อไพ่..." required>
            </div>

            <div class="form-group">
                <label for="card_image">รูปภาพไพ่</label>
                <input type="file" id="card_image" name="card_image" accept="image/*" required onchange="previewImage(event)">
                <div class="preview-box" id="previewBox">
                    <img id="previewImg" src="" alt="Preview">
                </div>
            </div>

            <button type="submit" name="add_card" class="btn-submit">+ บันทึกไพ่ลงสำรับ</button>
        </form>

        <div class="list-title">ไพ่ทั้งหมดในระบบ (<?= count($cards) ?> ใบ)</div>
        <?php foreach ($cards as $c): ?>
            <div class="card-list-item">
                <div class="card-info">
                    <img src="<?= htmlspecialchars($c['image_path']) ?>" alt="Card">
                    <strong><?= htmlspecialchars($c['card_name']) ?></strong>
                </div>
                <a href="admin.php?delete=<?= $c['id'] ?>" class="delete-btn" onclick="return confirm('ยืนยันการลบไพ่ใบนี้?')">ลบ</a>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('previewBox').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>
</html>