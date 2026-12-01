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

function field(string $label, string $value): string
{
    return '<div class="form-group"><label class="lbl">' . e($label) . '</label><div class="field">' . e($value) . '</div></div>';
}

function row(string ...$groups): string
{
    return '<div class="form-row">' . implode('', $groups) . '</div><br>';
}

function serialBoxes(string $key): string
{
    $chars = $_POST[$key] ?? [];
    $chars = is_array($chars) ? array_values($chars) : [];
    $chars = array_map(fn($c) => is_string($c) ? mb_substr(trim($c), 0, 1) : '', $chars);
    $groups = [];
    $i = 0;
    foreach ([3, 2, 5, 2] as $n) {
        $boxes = '';
        for ($k = 0; $k < $n; $k++) {
            $boxes .= '<input type="text" class="box" value="' . e($chars[$i + $k] ?? '') . '" readonly tabindex="-1">';
        }
        $groups[] = '<div class="input-sub-group">' . $boxes . '</div>';
        $i += $n;
    }
    return implode('<span class="divider">-</span>', $groups);
}

function guarantor(int $n): string
{
    return '<div class="inline-form-row">'
        . '<span class="form-label lbl">ผู้รับรองสมาชิกสามัญเลขที่:</span>'
        . '<div class="serial-box-container">' . serialBoxes("guarantor{$n}_no") . '</div>'
        . '<div class="inline-form-row">'
        . '<span class="form-label lbl">ผู้รับรองลงชื่อ:</span>'
        . '<div class="form-border-bottom sig">' . e(post("guarantor{$n}-signature")) . '</div>'
        . '</div></div>';
}

function memberOption(string $value, string $text, string $picked): string
{
    $on = $picked === $value;
    return '<div class="member-option' . ($on ? ' picked' : '') . '">'
        . '<label class="lbl">ขอสมัครเป็นสมาชิกสมาคมประเภท:</label> '
        . '<input type="radio"' . ($on ? ' checked' : '') . ' onclick="return false" tabindex="-1"> '
        . '<span>' . e($text) . '</span></div>';
}

$nationalities = ['thai' => 'ไทย', 'chinese' => 'จีน', 'other' => 'อื่น ๆ'];

$photo = saveUpload('img', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);
$slip  = saveUpload('slip', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf']);

$submittedAt = thaiDate(date('Y-m-d')) . ' เวลา ' . date('H:i') . ' น.';
$member = post('member');
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลผู้สมัครสมาชิก - สมาคมใหหนำแห่งประเทศไทย</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .result-box {
            border-radius: 15px;
            border: 2px solid #ccc;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .result-box legend { font-size: 20px; font-weight: bold; }
        .submitted { margin: 0 0 18px; color: #4d6373; font-size: 14px; }

        .lbl { font-weight: bold; }
        .field {
            min-height: 38px;
            padding: 8px;
            background: #fff;
            border: 1px solid #767676;
            border-radius: 2px;
            font-size: 16px;
            overflow-wrap: anywhere;
        }
        .form-group .lbl { margin-bottom: 2px; }

        .inline-form-row { flex-wrap: wrap; }
        .sig {
            min-width: 200px;
            min-height: 28px;
            padding: 2px 4px;
            font-size: 18px;
            overflow-wrap: anywhere;
        }
        .form-row > .form-label { align-self: flex-end; }
        .form-row > .sig { flex: 1; margin-left: 10px; }

        .member-option { padding: 8px 10px; border-radius: 8px; }
        .member-option + .member-option { margin-top: 8px; }
        .member-option.picked { background: rgb(173, 229, 248); }
        .member-option.picked span { font-weight: bold; }

        .photo {
            width: 120px; height: 150px; object-fit: cover;
            border: 1px solid #767676; background: #fff;
        }
        .slip { max-width: 100%; max-height: 420px; border: 1px solid #767676; background: #fff; }
        .file-link { color: #0056b3; font-weight: bold; }
        .alert {
            margin: 0; padding: 8px 12px; border-radius: 6px;
            background: #fff1f0; border: 1px solid #f3b3ae; color: #a1281f;
        }

        .button-container { gap: 12px; flex-wrap: wrap; }
        .btn {
            padding: 10px 20px; font-size: 16px; font-family: inherit;
            background-color: #007bff; color: #fff; border: 2px solid #007bff;
            border-radius: 10px; cursor: pointer; text-decoration: none;
        }
        .btn:hover { background-color: #0056b3; border-color: #0056b3; }
        .btn.ghost { background-color: #fff; color: #007bff; }
        .btn.ghost:hover { background-color: #e1f5ff; }

        @media print {
            body { background: #fff; }
            .nav-links, .button-container { display: none; }
            .result-box { box-shadow: none; }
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
    <main>
        <section>
            <fieldset class="form-container result-box">
                <legend>ข้อมูลผู้สมัครสมาชิก</legend>
                <p class="submitted">ส่งข้อมูลเมื่อ <?= e($submittedAt) ?></p>
                <?php
                echo row(
                    field('ชื่อไทย:', post('name')),
                    field('ชื่อจีน:', post('chinese-name'))
                );
                echo row(
                    field('วันเดือนปีเกิด:', thaiDate(post('birthdate'))),
                    field('อายุ:', post('age')),
                    field('สัญชาติ:', $nationalities[post('country')] ?? '')
                );
                echo row(
                    field('เลขประจำตัวประชาชน/ใบสำคัญคนต่างด้าว/บัตรข้าราชการ:', post('identification'))
                );
                echo row(
                    field('ซึ่งออกให้โดย:', post('Issued')),
                    field('เมื่อวันที่:', thaiDate(post('Issued-date'))),
                    field('สิ้นสุดวันที่:', thaiDate(post('Issued-end')))
                );
                echo row(
                    field('ที่อยู่:', post('address')),
                    field('รหัสไปรษณีย์:', post('sendpostal-code'))
                );
                echo row(
                    field('เบอร์โทรศัพท์:', post('phone')),
                    field('โทรสาร:', post('fax'))
                );
                echo row(
                    field('ส่งเอกสารไปถึง:', post('destination')),
                    field('รหัสไปรษณีย์:', post('postal-code'))
                );
                echo row(
                    field('อาชีพ:', post('job')),
                    field('ตำแหน่ง:', post('position'))
                );
                echo row(
                    field('ชื่อบริษัท/ที่อยู่:', post('company')),
                    field('รหัสไปรษณีย์:', post('company-postal-code'))
                );
                echo row(
                    field('โทรศัพท์:', post('company-phone')),
                    field('โทรสาร:', post('company-fax'))
                );
                echo row(
                    field('ภูมิลำเนาบรรพบุรุษ:', post('ethnicity'))
                );
                echo row(
                    field('ชื่อบิดา:', post('father-name')),
                    field('ชื่อมารดา:', post('mother-name'))
                );
                ?>
                <div class="form-row">
                    <div>
                        <?= memberOption('associate', 'สมาชิกสมทบ ลงทะเบียนครั้งเเรก 100 บาท และบำรุงสมาคม 500 บาท รวม 600 บาท', $member) ?>
                        <?= memberOption('ordinary', 'สมาชิกสามัญ ลงทะเบียนครั้งเเรก 100 บาท และบำรุงสมาคม 1,000 บาท รวม 1,100 บาท', $member) ?>
                    </div>
                </div><br>

                <section>
                    <p>ข้าพเจ้าได้รับข้อบังคับของสมาคมฯ และได้ทราบรายละเอียดในข้อบังคับโดยตลอดดีเเล้วขอรับรองว่า
                        จะยึดถือเเละปฏิบัติตามระเบียบข้อบังคับของสมาคมฯ และกฎหมายของบ้านเมืองโดยเคร่งครัด</p>
                    <div class="form-row">
                        <div class="form-upload">
                            <label class="lbl">อัปโหลดรูปถ่าย 1 นิ้ว:</label>
                            <?php if ($photo['status'] === 'ok'): ?>
                                <div><img class="photo" src="<?= e($photo['path']) ?>" alt="รูปถ่ายผู้สมัคร"></div>
                                <span class="file-input-text"><?= e($photo['name']) ?></span>
                            <?php elseif ($photo['status'] === 'error'): ?>
                                <p class="alert"><?= e($photo['message']) ?></p>
                            <?php else: ?>
                                <span class="file-input-text">ไม่ได้อัปโหลดไฟล์</span>
                            <?php endif; ?>
                        </div>
                    </div><br>
                    <div class="form-row">
                        <label class="lbl form-label">ผู้สมัครลงชื่อ:</label>
                        <div class="form-border-bottom sig"><?= e(post('signature')) ?></div>
                    </div>
                </section><br>

                <?= guarantor(1) ?>
                <?= guarantor(2) ?>

                <div class="form-row">
                    <div class="form-upload">
                        <label class="lbl">แนบสลิปการโอน:</label>
                        <?php if ($slip['status'] === 'ok'): ?>
                            <?php if ($slip['mime'] === 'application/pdf'): ?>
                                <a class="file-link" href="<?= e($slip['path']) ?>" target="_blank" rel="noopener">เปิดไฟล์สลิป (PDF)</a>
                            <?php else: ?>
                                <div><img class="slip" src="<?= e($slip['path']) ?>" alt="สลิปการโอนเงิน"></div>
                            <?php endif; ?>
                            <span class="file-input-text"><?= e($slip['name']) ?></span>
                        <?php elseif ($slip['status'] === 'error'): ?>
                            <p class="alert"><?= e($slip['message']) ?></p>
                        <?php else: ?>
                            <span class="file-input-text">ไม่ได้อัปโหลดไฟล์</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="button-container">
                    <a class="btn ghost" href="index.html">กลับไปแก้ไข / สมัครใหม่</a>
                    <button class="btn" type="button" onclick="window.print()">พิมพ์ข้อมูลนี้</button>
                </div>
            </fieldset>
        </section>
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
