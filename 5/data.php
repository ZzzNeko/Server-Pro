<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Bangkok');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function thaiDate(string $d): string
{
    if ($d === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    if (!$dt || $dt->format('Y-m-d') !== $d) {
        return $d;
    }
    $months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
               'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    return (int)$dt->format('j') . ' ' . $months[(int)$dt->format('n')] . ' ' . ((int)$dt->format('Y') + 543);
}

function serial(string $key): string
{
    $chars = $_POST[$key] ?? [];
    if (!is_array($chars)) {
        return '';
    }
    $chars = array_map(fn($c) => is_string($c) && trim($c) !== '' ? trim($c) : '', $chars);
    if (implode('', $chars) === '') {
        return '';
    }
    $groups = [];
    $i = 0;
    foreach ([3, 2, 5, 2] as $n) {
        $part = array_map(fn($c) => $c === '' ? '_' : $c, array_slice($chars, $i, $n));
        $groups[] = implode('', array_pad($part, $n, '_'));
        $i += $n;
    }
    return implode('-', $groups);
}

function saveUpload(string $field, array $allowed): array
{
    $r = ['status' => 'none', 'name' => '', 'path' => '', 'mime' => '', 'message' => ''];
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return $r;
    }
    $f = $_FILES[$field];
    $r['name'] = basename((string)$f['name']);
    $fail = function (string $msg) use ($r): array {
        $r['status'] = 'error';
        $r['message'] = $msg;
        return $r;
    };

    if ($f['error'] !== UPLOAD_ERR_OK) {
        return $fail('อัปโหลดไฟล์ไม่สำเร็จ (รหัสข้อผิดพลาด ' . $f['error'] . ')');
    }
    if ($f['size'] > 5 * 1024 * 1024) {
        return $fail('ไฟล์ใหญ่เกิน 5 MB');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowed[$mime])) {
        return $fail('ชนิดไฟล์ไม่รองรับ (รองรับ: ' . implode(', ', array_values($allowed)) . ')');
    }
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return $fail('สร้างโฟลเดอร์ uploads ไม่ได้ กรุณาตรวจสอบสิทธิ์การเขียนไฟล์');
    }
    $newName = $field . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $newName)) {
        return $fail('บันทึกไฟล์ไม่สำเร็จ');
    }
    $r['status'] = 'ok';
    $r['path'] = 'uploads/' . $newName;
    $r['mime'] = $mime;
    return $r;
}

function item(string $label, string $value, bool $full = false): string
{
    $val = $value === '' ? '<span class="empty">ไม่ได้ระบุ</span>' : e($value);
    return '<div class="item' . ($full ? ' full' : '') . '"><dt>' . e($label) . '</dt><dd>' . $val . '</dd></div>';
}

function card(string $title, string $body): string
{
    return '<section class="card"><h2>' . e($title) . '</h2><dl class="grid">' . $body . '</dl></section>';
}

$nationalities = ['thai' => 'ไทย', 'chinese' => 'จีน', 'other' => 'อื่น ๆ'];
$members = [
    'associate' => ['สมาชิกสมทบ', 500, 600],
    'ordinary'  => ['สมาชิกสามัญ', 1000, 1100],
];

$age         = post('age');
$nation      = $nationalities[post('country')] ?? '';
$memberKey   = post('member');
$member      = $members[$memberKey] ?? null;
$photo       = saveUpload('img', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);
$slip        = saveUpload('slip', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf']);
$submittedAt = thaiDate(date('Y-m-d')) . ' เวลา ' . date('H:i') . ' น.';
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลผู้สมัครสมาชิก - สมาคมใหหนำแห่งประเทศไทย</title>
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --ink: #1b2a38;
            --muted: #5d7284;
            --line: #cfe6f2;
            --sky: #e1f5ff;
            --header: rgb(173, 229, 248);
            --blue: #007bff;
            --blue-dark: #0056b3;
        }

        body { color: var(--ink); line-height: 1.5; }
        .page { width: 92%; max-width: 900px; margin: 24px auto 0; }

        .profile {
            display: flex; gap: 24px; align-items: center;
            background: #fff; border: 2px solid var(--line); border-radius: 15px;
            padding: 20px; box-shadow: 0 4px 8px rgba(0, 0, 0, .08);
        }
        .photo {
            flex: 0 0 auto; width: 120px; height: 150px; border-radius: 8px;
            border: 1px solid #b7d3e2; object-fit: cover; background: var(--sky);
            display: flex; align-items: center; justify-content: center;
            text-align: center; font-size: 13px; color: var(--muted); padding: 8px;
        }
        .profile-info { min-width: 0; }
        .profile-info .kicker { margin: 0; color: var(--muted); font-size: 14px; }
        .profile-info h1 { margin: 2px 0; font-size: 28px; line-height: 1.25; overflow-wrap: anywhere; }
        .profile-info .cn { margin: 0 0 10px; font-size: 20px; color: var(--muted); }
        .badge {
            display: inline-block; background: var(--blue); color: #fff;
            border-radius: 999px; padding: 4px 14px; font-size: 14px; font-weight: bold;
        }
        .badge.none { background: #8aa0b0; }

        .card {
            background: #fff; border: 2px solid var(--line); border-radius: 15px;
            margin-top: 18px; padding: 18px 20px 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, .06);
            break-inside: avoid;
        }
        .card h2 {
            margin: 0 0 14px; padding-bottom: 8px; font-size: 18px;
            border-bottom: 3px solid var(--header);
        }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 24px; margin: 0; }
        .item { padding: 8px 0 12px; border-bottom: 1px dashed var(--line); min-width: 0; }
        .item.full { grid-column: 1 / -1; }
        .item dt { font-size: 13px; color: var(--muted); font-weight: bold; }
        .item dd { margin: 2px 0 0; font-size: 17px; overflow-wrap: anywhere; }
        .empty { color: #9db0be; font-size: 15px; }

        .fee { display: flex; flex-wrap: wrap; gap: 8px 28px; padding: 4px 0 14px; }
        .fee strong { font-size: 20px; }
        .fee span { color: var(--muted); }
        .fee .total { color: var(--blue-dark); font-weight: bold; font-size: 20px; }

        .duo { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-top: 18px; }
        .duo .card { margin-top: 0; }
        .duo .grid { grid-template-columns: 1fr; }

        .signature {
            min-height: 34px; padding: 4px 0; font-size: 20px; font-style: italic;
            border-bottom: 1px solid #000; overflow-wrap: anywhere;
        }

        .slip { display: block; max-width: 100%; max-height: 420px; border: 1px solid var(--line); border-radius: 8px; margin-bottom: 12px; }
        .file-link { display: inline-block; margin-bottom: 12px; color: var(--blue-dark); font-weight: bold; }
        .alert { margin: 0 0 12px; padding: 10px 14px; border-radius: 8px; background: #fff1f0; border: 1px solid #f3b3ae; color: #a1281f; }
        .note { margin: 0 0 12px; color: var(--muted); }

        .actions { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin: 26px 0 0; }
        .btn {
            padding: 10px 22px; font-size: 16px; border-radius: 10px; border: 2px solid var(--blue);
            background: var(--blue); color: #fff; cursor: pointer; text-decoration: none; font-family: inherit;
        }
        .btn:hover { background: var(--blue-dark); border-color: var(--blue-dark); }
        .btn.ghost { background: #fff; color: var(--blue); }
        .btn.ghost:hover { background: var(--sky); }
        .btn:focus-visible { outline: 3px solid #ffbf47; outline-offset: 2px; }

        @media (max-width: 640px) {
            .profile { flex-direction: column; text-align: center; }
            .grid, .duo { grid-template-columns: 1fr; }
        }

        @media print {
            body { background: #fff; }
            header.bg-lightblue nav, .actions { display: none; }
            .profile, .card { box-shadow: none; }
        }
    </style>
</head>

<body>
    <header class="bg-lightblue">
        <img src="./logo/logo.png" alt="Logo" class="logo">
        <h1 class="logo-text">สมาคมใหหนำแห่งประเทศไทย</h1>
        <nav class="nav-links">
            <a class="nav-link" href="index.html">กลับไปหน้าสมัครสมาชิก</a>
        </nav>
    </header>

    <main class="page">

        <section class="profile">
            <?php if ($photo['status'] === 'ok'): ?>
                <img class="photo" src="<?= e($photo['path']) ?>" alt="รูปถ่ายผู้สมัคร">
            <?php else: ?>
                <div class="photo">ไม่มีรูปถ่าย</div>
            <?php endif; ?>
            <div class="profile-info">
                <p class="kicker">ข้อมูลผู้สมัครสมาชิก · ส่งเมื่อ <?= e($submittedAt) ?></p>
                <h1><?= post('name') !== '' ? e(post('name')) : '<span class="empty">ไม่ได้ระบุชื่อ</span>' ?></h1>
                <?php if (post('chinese-name') !== ''): ?>
                    <p class="cn"><?= e(post('chinese-name')) ?></p>
                <?php endif; ?>
                <span class="badge<?= $member ? '' : ' none' ?>"><?= $member ? e($member[0]) : 'ยังไม่ได้เลือกประเภทสมาชิก' ?></span>
            </div>
        </section>
        <?php if ($photo['status'] === 'error'): ?>
            <p class="alert" style="margin-top:12px">รูปถ่าย: <?= e($photo['message']) ?></p>
        <?php endif; ?>

        <?php
        echo card('ข้อมูลส่วนตัว',
            item('ชื่อไทย', post('name')) .
            item('ชื่อจีน', post('chinese-name')) .
            item('วันเดือนปีเกิด', thaiDate(post('birthdate'))) .
            item('อายุ', $age !== '' ? $age . ' ปี' : '') .
            item('สัญชาติ', $nation));

        echo card('เอกสารประจำตัว',
            item('เลขประจำตัวประชาชน / ใบสำคัญคนต่างด้าว / บัตรข้าราชการ', post('identification'), true) .
            item('ออกให้โดย', post('Issued'), true) .
            item('เมื่อวันที่', thaiDate(post('Issued-date'))) .
            item('สิ้นสุดวันที่', thaiDate(post('Issued-end'))));

        echo card('ที่อยู่และการติดต่อ',
            item('ที่อยู่', post('address'), true) .
            item('รหัสไปรษณีย์', post('sendpostal-code')) .
            item('เบอร์โทรศัพท์', post('phone')) .
            item('โทรสาร', post('fax')) .
            item('ส่งเอกสารไปถึง', post('destination'), true) .
            item('รหัสไปรษณีย์ (ที่ส่งเอกสาร)', post('postal-code')));

        echo card('อาชีพและสถานที่ทำงาน',
            item('อาชีพ', post('job')) .
            item('ตำแหน่ง', post('position')) .
            item('ชื่อบริษัท / ที่อยู่', post('company'), true) .
            item('รหัสไปรษณีย์', post('company-postal-code')) .
            item('โทรศัพท์', post('company-phone')) .
            item('โทรสาร', post('company-fax')));

        echo card('ครอบครัวและภูมิลำเนา',
            item('ภูมิลำเนาบรรพบุรุษ', post('ethnicity'), true) .
            item('ชื่อบิดา', post('father-name')) .
            item('ชื่อมารดา', post('mother-name')));
        ?>

        <section class="card">
            <h2>ประเภทสมาชิกที่สมัคร</h2>
            <?php if ($member): ?>
                <div class="fee">
                    <strong><?= e($member[0]) ?></strong>
                    <span>ลงทะเบียนครั้งแรก 100 บาท</span>
                    <span>บำรุงสมาคม <?= number_format($member[1]) ?> บาท</span>
                    <span class="total">รวม <?= number_format($member[2]) ?> บาท</span>
                </div>
            <?php else: ?>
                <p class="note"><span class="empty">ไม่ได้เลือกประเภทสมาชิก</span></p>
            <?php endif; ?>
        </section>

        <div class="duo">
            <?php foreach ([1, 2] as $n): ?>
                <section class="card">
                    <h2>ผู้รับรองคนที่ <?= $n ?></h2>
                    <dl class="grid">
                        <?= item('สมาชิกสามัญเลขที่', serial("guarantor{$n}_no")) ?>
                        <div class="item">
                            <dt>ผู้รับรองลงชื่อ</dt>
                            <dd><div class="signature"><?= e(post("guarantor{$n}-signature")) ?></div></dd>
                        </div>
                    </dl>
                </section>
            <?php endforeach; ?>
        </div>

        <section class="card">
            <h2>คำรับรองของผู้สมัคร</h2>
            <p class="note">ข้าพเจ้าได้รับข้อบังคับของสมาคมฯ และรับรองว่าจะยึดถือและปฏิบัติตามระเบียบข้อบังคับโดยเคร่งครัด</p>
            <dl class="grid">
                <div class="item full">
                    <dt>ผู้สมัครลงชื่อ</dt>
                    <dd><div class="signature"><?= e(post('signature')) ?></div></dd>
                </div>
            </dl>
        </section>

        <section class="card">
            <h2>หลักฐานการชำระเงิน</h2>
            <?php if ($slip['status'] === 'ok'): ?>
                <?php if ($slip['mime'] === 'application/pdf'): ?>
                    <a class="file-link" href="<?= e($slip['path']) ?>" target="_blank" rel="noopener">เปิดไฟล์สลิป (PDF): <?= e($slip['name']) ?></a>
                <?php else: ?>
                    <img class="slip" src="<?= e($slip['path']) ?>" alt="สลิปการโอนเงิน">
                    <p class="note">ไฟล์: <?= e($slip['name']) ?></p>
                <?php endif; ?>
            <?php elseif ($slip['status'] === 'error'): ?>
                <p class="alert"><?= e($slip['message']) ?></p>
            <?php else: ?>
                <p class="note"><span class="empty">ไม่ได้แนบสลิปการโอน</span></p>
            <?php endif; ?>
        </section>

        <div class="actions">
            <a class="btn ghost" href="index.html">กลับไปแก้ไข / สมัครใหม่</a>
            <button class="btn" type="button" onclick="window.print()">พิมพ์ข้อมูลนี้</button>
        </div>
    </main>

    <br><br><br>
    <footer class="footer">
        <div class="footer-content">
            <p>สมาคมใหหนำแห่งประเทศไทย</p>
            <p>324 ถนนสุรวงศ์ แขวง/ตำบล สี่พระยา เขต/อำเภอ บางรัก กรุงเทพมหานคร 10500</p>
            <p>โทรศัพท์: 02-631-5480 | โทรสาร: 02-233-9127</p>
        </div>
    </footer>
</body>

</html>
