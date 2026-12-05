<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล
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

// ดึงข้อมูลไพ่ทั้งหมด
$stmt = $pdo->query("SELECT * FROM tarot_cards ORDER BY id ASC");
$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เปิดไพ่ดูดวงออนไลน์</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap');

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Prompt', sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: #F7F5F0; /* โทนสีครีมมินิมอลตามแบบ */
            color: #1C1C1E;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            overflow-x: hidden;
        }

        /* แถบด้านบน */
        header {
            width: 100%;
            max-width: 480px;
            padding: 20px 24px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.5px;
        }

        .admin-link {
            text-decoration: none;
            font-size: 13px;
            color: #666;
            background: #EAE6DF;
            padding: 6px 14px;
            border-radius: 20px;
            transition: 0.2s;
        }

        .admin-link:hover {
            background: #DCD6CC;
            color: #000;
        }

        .subtitle {
            font-size: 11px;
            letter-spacing: 2px;
            color: #8E8E93;
            text-transform: uppercase;
            margin-top: 4px;
        }

        /* พื้นที่ราวแขวนไพ่ (เลื่อนซ้าย-ขวา) */
        .rack-container {
            position: relative;
            width: 100%;
            max-width: 480px;
            margin-top: 20px;
            padding: 30px 0 40px;
        }

        /* เส้นราวแขวนด้านบน */
        .hanging-wire {
            position: absolute;
            top: 38px;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #C7C2B8 15%, #C7C2B8 85%, transparent);
            z-index: 1;
        }

        /* แถบเลื่อนไพ่ */
        .cards-slider {
            display: flex;
            gap: 22px;
            overflow-x: auto;
            padding: 10px calc(50% - 85px) 25px;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            scrollbar-width: none;
        }

        .cards-slider::-webkit-scrollbar {
            display: none;
        }

        /* ตัวไพ่แต่ละใบ */
        .card-item {
            flex: 0 0 170px;
            scroll-snap-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            transition: transform 0.35s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.35s;
            position: relative;
            z-index: 2;
        }

        /* ตะขอแขวนด้านบนไพ่ */
        .hanger-hook {
            width: 14px;
            height: 18px;
            border: 2px solid #A8A298;
            border-bottom: none;
            border-radius: 10px 10px 0 0;
            margin-bottom: -2px;
            background: #F7F5F0;
        }

        .card-box {
            width: 170px;
            height: 265px;
            background: #FFFFFF;
            border-radius: 16px;
            padding: 8px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
            transition: all 0.35s ease;
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
        }

        .card-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
            display: block;
        }

        /* สถานะเมื่อกดเลือกไพ่ */
        .card-item.active {
            transform: translateY(-10px) scale(1.06);
        }

        .card-item.active .card-box {
            border-color: #1C1C1E;
            box-shadow: 0 20px 38px rgba(0, 0, 0, 0.16);
        }

        /* จุดไข่ปลาด้านขวา (เลียนแบบตัวเลือกในภาพ) */
        .dots-indicator {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 5px;
        }

        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #D1CEC7;
            transition: 0.3s;
        }

        .dot.active {
            background: #1C1C1E;
            transform: scale(1.3);
        }

        /* ส่วนแสดงชื่อไพ่และคำแนะนำด้านล่าง */
        .info-panel {
            width: 100%;
            max-width: 420px;
            padding: 10px 24px 40px;
            text-align: center;
        }

        .card-counter {
            font-size: 12px;
            color: #8E8E93;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .card-title {
            font-size: 26px;
            font-weight: 600;
            color: #1C1C1E;
            min-height: 38px;
            transition: 0.3s;
        }

        .hint-text {
            font-size: 13px;
            color: #8E8E93;
            margin-top: 6px;
            margin-bottom: 24px;
        }

        /* ปุ่มหลักสีดำด้านล่างตามภาพ */
        .btn-primary {
            width: 100%;
            background: #1C1C1E;
            color: #FFFFFF;
            border: none;
            padding: 16px 24px;
            border-radius: 30px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(28, 28, 30, 0.2);
            transition: transform 0.2s, background 0.2s;
        }

        .btn-primary:active {
            transform: scale(0.98);
        }

        /* หน้าต่าง Modal แสดงไพ่ใบใหญ่เมื่อกดคลิก */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            backdrop-filter: blur(6px);
            z-index: 100;
            justify-content: center;
            align-items: center;
            padding: 24px;
        }

        .modal.show {
            display: flex;
            animation: fadeIn 0.25s ease;
        }

        .modal-content {
            background: #F7F5F0;
            padding: 24px;
            border-radius: 24px;
            max-width: 340px;
            width: 100%;
            text-align: center;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.25);
        }

        .modal-content img {
            width: 210px;
            height: 320px;
            object-fit: cover;
            border-radius: 14px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            margin-bottom: 18px;
        }

        .modal-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>
<body>

    <header>
        <div>
            <div class="brand">Mystic Deck</div>
            <div class="subtitle">เลื่อนราวไพ่ • แตะเพื่อเปิดคำทำนาย</div>
        </div>
        <a href="admin.php" class="admin-link">+ เพิ่มไพ่</a>
    </header>

    <?php if (empty($cards)): ?>
        <div style="text-align:center; margin-top: 80px; padding: 20px;">
            <p style="color:#8E8E93; margin-bottom: 16px;">ยังไม่มีไพ่ในสำรับ กรุณาเพิ่มไพ่ก่อนเริ่มใช้งาน</p>
            <a href="admin.php" class="btn-primary" style="text-decoration:none; display:inline-block;">ไปหน้าเพิ่มไพ่</a>
        </div>
    <?php else: ?>

        <div class="rack-container">
            <div class="hanging-wire"></div>
            <div class="cards-slider" id="cardsSlider">
                <?php foreach ($cards as $index => $card): ?>
                    <div class="card-item <?= $index === 0 ? 'active' : '' ?>" 
                         data-index="<?= $index ?>"
                         data-name="<?= htmlspecialchars($card['card_name'], ENT_QUOTES, 'UTF-8') ?>"
                         data-img="<?= htmlspecialchars($card['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                         onclick="selectCard(this, true)">
                        <div class="hanger-hook"></div>
                        <div class="card-box">
                            <img src="<?= htmlspecialchars($card['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Tarot Card">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="dots-indicator" id="dotsContainer">
                <?php foreach ($cards as $index => $card): ?>
                    <span class="dot <?= $index === 0 ? 'active' : '' ?>"></span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="info-panel">
            <div class="card-counter" id="cardCounter">01 / <?= str_pad(count($cards), 2, '0', STR_PAD_LEFT) ?></div>
            <div class="card-title" id="cardTitle"><?= htmlspecialchars($cards[0]['card_name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="hint-text">↔ เลื่อนซ้าย-ขวาเพื่อเลือก • กดที่ไพ่เพื่อดูใบใหญ่</div>

            <button class="btn-primary" onclick="shuffleAndPick()">✨ สุ่มเปิดไพ่ 1 ใบ</button>
        </div>

        <!-- Modal แสดงรายละเอียดไพ่เมื่อกดคลิก -->
        <div class="modal" id="cardModal" onclick="closeModal()">
            <div class="modal-content" onclick="event.stopPropagation()">
                <img id="modalImg" src="" alt="Card">
                <div class="modal-title" id="modalTitle"></div>
                <button class="btn-primary" onclick="closeModal()">ปิดหน้าต่าง</button>
            </div>
        </div>

    <?php endif; ?>

    <script>
        const slider = document.getElementById('cardsSlider');
        const items = document.querySelectorAll('.card-item');
        const dots = document.querySelectorAll('.dot');
        const titleEl = document.getElementById('cardTitle');
        const counterEl = document.getElementById('cardCounter');
        const totalCards = items.length;

        function selectCard(element, openModal = false) {
            items.forEach(item => item.classList.remove('active'));
            dots.forEach(dot => dot.classList.remove('active'));

            element.classList.add('active');
            const idx = parseInt(element.dataset.index);
            if (dots[idx]) dots[idx].classList.add('active');

            // อัปเดตชื่อไพ่และตัวเลข
            const name = element.dataset.name;
            const img = element.dataset.img;
            titleEl.textContent = name;
            counterEl.textContent = String(idx + 1).padStart(2, '0') + ' / ' + String(totalCards).padStart(2, '0');

            // เลื่อนไพ่มาอยู่ตรงกลางอัตโนมัติ
            element.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });

            // ถ้ากดคลิกที่ตัวไพ่ ให้เด้งดูใบใหญ่พร้อมชื่อ
            if (openModal) {
                document.getElementById('modalImg').src = img;
                document.getElementById('modalTitle').textContent = name;
                document.getElementById('cardModal').classList.add('show');
            }
        }

        function closeModal() {
            document.getElementById('cardModal').classList.remove('show');
        }

        // ตรวจจับการเลื่อนซ้าย-ขวา (Scroll Snap) เพื่อเปลี่ยนชื่อไพ่ตามใบที่อยู่ตรงกลาง
        let scrollTimeout;
        if (slider) {
            slider.addEventListener('scroll', () => {
                clearTimeout(scrollTimeout);
                scrollTimeout = setTimeout(() => {
                    const center = slider.scrollLeft + slider.offsetWidth / 2;
                    let closest = null;
                    let minDiff = Infinity;

                    items.forEach(item => {
                        const itemCenter = item.offsetLeft + item.offsetWidth / 2;
                        const diff = Math.abs(center - itemCenter);
                        if (diff < minDiff) {
                            minDiff = diff;
                            closest = item;
                        }
                    });

                    if (closest && !closest.classList.contains('active')) {
                        selectCard(closest, false);
                    }
                }, 80);
            });
        }

        // ปุ่มสุ่มไพ่
        function shuffleAndPick() {
            if (totalCards === 0) return;
            const randomIdx = Math.floor(Math.random() * totalCards);
            selectCard(items[randomIdx], true);
        }
    </script>
</body>
</html>