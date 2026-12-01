<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Bangkok');

const DB_HOST = 'localhost';
const DB_NAME = 'dbhw6';
const DB_USER = 'root';
const DB_PASS = '';

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function t(string $key, int $len): ?string
{
    $v = mb_substr(post($key), 0, $len);
    return $v === '' ? null : $v;
}

function dateOrNull(string $key): ?string
{
    $d = post($key);
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : null;
}

function serialText(string $key): ?string
{
    $chars = $_POST[$key] ?? [];
    $chars = is_array($chars) ? array_values($chars) : [];
    $chars = array_map(fn($c) => is_string($c) ? mb_substr(trim($c), 0, 1) : '', $chars);
    $groups = [];
    $i = 0;
    foreach ([3, 2, 5, 2] as $n) {
        $part = implode('', array_slice($chars, $i, $n));
        if ($part !== '') {
            $groups[] = $part;
        }
        $i += $n;
    }
    return $groups ? implode('-', $groups) : null;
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
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    return (int)$dt->format('j') . ' ' . $months[(int)$dt->format('n')] . ' ' . ((int)$dt->format('Y') + 543);
}

function saveUpload(string $field, array $allowed): array
{
    $r = ['status' => 'none', 'name' => '', 'path' => null, 'message' => ''];
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return $r;
    }
    $f = $_FILES[$field];
    $r['name'] = basename((string)$f['name']);
    $fail = function (string $msg) use ($r): array {
        $r['status'] = 'error';
        $r['message'] = $r['name'] . ': ' . $msg;
        return $r;
    };
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return $fail('อัปโหลดไม่สำเร็จ (รหัส ' . $f['error'] . ')');
    }
    if ($f['size'] > 5 * 1024 * 1024) {
        return $fail('ไฟล์ใหญ่เกิน 5 MB');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowed[$mime])) {
        return $fail('ชนิดไฟล์ไม่รองรับ');
    }
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return $fail('สร้างโฟลเดอร์ uploads ไม่ได้');
    }
    $newName = $field . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $newName)) {
        return $fail('บันทึกไฟล์ไม่สำเร็จ');
    }
    $r['status'] = 'ok';
    $r['path'] = 'uploads/' . $newName;
    return $r;
}

function sqlHtml(string $sql): string
{
    return preg_replace(
        '/\b(SELECT|DISTINCT|FROM|WHERE|AND|OR|NOT|BETWEEN|IS|NULL|LIKE|IN|ORDER BY)\b/',
        '<b>$1</b>',
        e($sql)
    );
}

const LABELS = [
    'id' => 'ลำดับ', 'name_th' => 'ชื่อไทย', 'name_cn' => 'ชื่อจีน', 'birthdate' => 'วันเกิด',
    'age' => 'อายุ', 'nationality' => 'สัญชาติ', 'id_number' => 'เลขประจำตัว', 'issued_by' => 'ออกให้โดย',
    'issued_date' => 'วันออกบัตร', 'issued_end' => 'วันหมดอายุ', 'address' => 'ที่อยู่',
    'postal_code' => 'รหัสไปรษณีย์', 'phone' => 'โทรศัพท์', 'fax' => 'โทรสาร',
    'send_to' => 'ส่งเอกสารไปถึง', 'send_postal' => 'รหัสไปรษณีย์ (ส่งเอกสาร)', 'job' => 'อาชีพ',
    'job_position' => 'ตำแหน่ง', 'company' => 'บริษัท/ที่อยู่', 'company_postal' => 'รหัสไปรษณีย์ (บริษัท)',
    'company_phone' => 'โทรศัพท์ (บริษัท)', 'company_fax' => 'โทรสาร (บริษัท)',
    'ethnicity' => 'ภูมิลำเนาบรรพบุรุษ', 'father_name' => 'ชื่อบิดา', 'mother_name' => 'ชื่อมารดา',
    'member_type' => 'ประเภทสมาชิก', 'guarantor1_no' => 'ผู้รับรอง 1 (เลขที่)',
    'guarantor1_sign' => 'ผู้รับรอง 1 (ลงชื่อ)', 'guarantor2_no' => 'ผู้รับรอง 2 (เลขที่)',
    'guarantor2_sign' => 'ผู้รับรอง 2 (ลงชื่อ)', 'signature' => 'ผู้สมัครลงชื่อ', 'photo' => 'รูปถ่าย',
    'slip' => 'สลิปโอนเงิน', 'created_at' => 'วันที่สมัคร',
];

const TYPES = ['associate' => 'สมาชิกสมทบ', 'ordinary' => 'สมาชิกสามัญ'];

function cell(string $col, $v): string
{
    if ($v === null) {
        return '<span class="null">NULL</span>';
    }
    $v = (string)$v;
    switch ($col) {
        case 'birthdate':
        case 'issued_date':
        case 'issued_end':
            return e(thaiDate($v));
        case 'created_at':
            return e(thaiDate(substr($v, 0, 10)) . ' ' . substr($v, 11, 5));
        case 'member_type':
            return '<span class="badge ' . e($v) . '">' . e(TYPES[$v] ?? $v) . '</span>';
        case 'photo':
            return '<img class="thumb" src="' . e($v) . '" alt="รูปถ่าย">';
        case 'slip':
            return '<a href="' . e($v) . '" target="_blank" rel="noopener">ดูสลิป</a>';
        default:
            return e($v);
    }
}

function tableHtml(array $rows): string
{
    if (!$rows) {
        return '<p class="none">ไม่พบข้อมูลที่ตรงกับเงื่อนไข</p>';
    }
    $cols = array_keys($rows[0]);
    $h = '<div class="tablewrap"><table><thead><tr>';
    foreach ($cols as $c) {
        $h .= '<th>' . e(LABELS[$c] ?? $c) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $h .= '<tr>';
        foreach ($cols as $c) {
            $num = in_array($c, ['id', 'age'], true) ? ' class="num"' : '';
            $h .= '<td' . $num . '>' . cell($c, $row[$c]) . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
}

$pdo = null;
$dbError = null;
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    $dbError = $ex->getMessage();
}

$formError = null;
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('name') === '') {
        $formError = 'กรุณากรอกชื่อไทยก่อนส่งแบบฟอร์ม';
    } else {
        try {
            $imgTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $photo = saveUpload('img', $imgTypes);
            $slip = saveUpload('slip', $imgTypes + ['application/pdf' => 'pdf']);
            $nationalities = ['thai' => 'ไทย', 'chinese' => 'จีน', 'other' => 'อื่น ๆ'];
            $age = ctype_digit(post('age')) ? min(255, (int)post('age')) : null;
            $data = [
                'name_th' => t('name', 100),
                'name_cn' => t('chinese-name', 50),
                'birthdate' => dateOrNull('birthdate'),
                'age' => $age,
                'nationality' => $nationalities[post('country')] ?? 'ไทย',
                'id_number' => t('identification', 30),
                'issued_by' => t('Issued', 100),
                'issued_date' => dateOrNull('Issued-date'),
                'issued_end' => dateOrNull('Issued-end'),
                'address' => t('address', 255),
                'postal_code' => t('sendpostal-code', 10),
                'phone' => t('phone', 20),
                'fax' => t('fax', 20),
                'send_to' => t('destination', 255),
                'send_postal' => t('postal-code', 10),
                'job' => t('job', 100),
                'job_position' => t('position', 100),
                'company' => t('company', 255),
                'company_postal' => t('company-postal-code', 10),
                'company_phone' => t('company-phone', 20),
                'company_fax' => t('company-fax', 20),
                'ethnicity' => t('ethnicity', 100),
                'father_name' => t('father-name', 100),
                'mother_name' => t('mother-name', 100),
                'member_type' => array_key_exists(post('member'), TYPES) ? post('member') : null,
                'guarantor1_no' => serialText('guarantor1_no'),
                'guarantor1_sign' => t('guarantor1-signature', 100),
                'guarantor2_no' => serialText('guarantor2_no'),
                'guarantor2_sign' => t('guarantor2-signature', 100),
                'signature' => t('signature', 100),
                'photo' => $photo['path'],
                'slip' => $slip['path'],
            ];
            $cols = array_keys($data);
            $stmt = $pdo->prepare(
                'INSERT INTO members (' . implode(',', $cols) . ') VALUES ('
                . implode(',', array_map(fn($c) => ':' . $c, $cols)) . ')'
            );
            $stmt->execute($data);
            $qs = 'saved=' . $pdo->lastInsertId();
            $warn = array_filter([$photo['message'], $slip['message']]);
            if ($warn) {
                $qs .= '&warn=' . rawurlencode(implode(' / ', $warn));
            }
            header('Location: showdata.php?' . $qs);
            exit;
        } catch (PDOException $ex) {
            $formError = 'บันทึกข้อมูลไม่สำเร็จ: ' . $ex->getMessage();
        }
    }
}

$saved = null;
$stats = null;
if ($pdo) {
    try {
        if (isset($_GET['saved']) && ctype_digit((string)$_GET['saved'])) {
            $st = $pdo->prepare('SELECT * FROM members WHERE id = ?');
            $st->execute([(int)$_GET['saved']]);
            $saved = $st->fetch() ?: null;
        }
        $stats = $pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(member_type = 'ordinary') AS ordinary,
                    SUM(member_type = 'associate') AS associate,
                    ROUND(AVG(age), 1) AS avg_age
             FROM members"
        )->fetch();
    } catch (PDOException $ex) {
        $dbError = $ex->getMessage();
    }
}

$base = 'id, name_th, name_cn, age, nationality, job, member_type';

$sections = [
    [
        'title' => 'แสดงข้อมูลทุกเรคคอร์ด',
        'desc' => 'ดึงข้อมูลทุกคอลัมน์ของสมาชิกทั้งหมดโดยไม่มีเงื่อนไข (เลื่อนตารางไปทางขวาเพื่อดูคอลัมน์ที่เหลือ)',
        'queries' => [
            ['label' => 'SELECT *', 'sql' => 'SELECT * FROM members ORDER BY id'],
        ],
    ],
    [
        'title' => 'WHERE ด้วยตัวดำเนินการเปรียบเทียบ',
        'desc' => 'ใช้ตัวเปรียบเทียบ =, <, >, <=, >=, <> กรองข้อมูลตามสัญชาติและอายุ',
        'queries' => [
            ['label' => '= (เท่ากับ)', 'sql' => "SELECT $base FROM members WHERE nationality = 'จีน'"],
            ['label' => '< (น้อยกว่า)', 'sql' => "SELECT $base FROM members WHERE age < 30"],
            ['label' => '> (มากกว่า)', 'sql' => "SELECT $base FROM members WHERE age > 50"],
            ['label' => '<= (น้อยกว่าหรือเท่ากับ)', 'sql' => "SELECT $base FROM members WHERE age <= 25"],
            ['label' => '>= (มากกว่าหรือเท่ากับ)', 'sql' => "SELECT $base FROM members WHERE age >= 60"],
            ['label' => '<> (ไม่เท่ากับ)', 'sql' => "SELECT $base FROM members WHERE nationality <> 'ไทย'"],
        ],
    ],
    [
        'title' => 'WHERE ด้วยตัวดำเนินการทางลอจิก',
        'desc' => 'ใช้ AND, OR, NOT รวมหรือกลับเงื่อนไข',
        'queries' => [
            ['label' => 'AND', 'sql' => "SELECT $base FROM members WHERE member_type = 'ordinary' AND age >= 40"],
            ['label' => 'OR', 'sql' => "SELECT $base FROM members WHERE nationality = 'จีน' OR job = 'ข้าราชการ'"],
            ['label' => 'NOT', 'sql' => "SELECT $base FROM members WHERE NOT job = 'ธุรกิจส่วนตัว'"],
        ],
    ],
    [
        'title' => 'WHERE ด้วย BETWEEN ... AND ...',
        'desc' => 'กรองข้อมูลที่อยู่ในช่วงค่าที่กำหนด (รวมค่าขอบทั้งสองด้าน)',
        'queries' => [
            ['label' => 'ช่วงอายุ', 'sql' => 'SELECT id, name_th, age, job FROM members WHERE age BETWEEN 30 AND 45'],
            ['label' => 'ช่วงวันเกิด', 'sql' => "SELECT id, name_th, birthdate, age FROM members WHERE birthdate BETWEEN '1980-01-01' AND '1989-12-31'"],
        ],
    ],
    [
        'title' => 'WHERE ด้วย IS NULL',
        'desc' => 'หาเรคคอร์ดที่ไม่ได้กรอกค่าในคอลัมน์นั้น',
        'queries' => [
            ['label' => 'ไม่มีชื่อจีน', 'sql' => 'SELECT id, name_th, name_cn, nationality FROM members WHERE name_cn IS NULL'],
            ['label' => 'ไม่มีเบอร์โทรสาร', 'sql' => 'SELECT id, name_th, phone, fax FROM members WHERE fax IS NULL'],
        ],
    ],
    [
        'title' => 'WHERE ด้วย IS NOT NULL',
        'desc' => 'หาเรคคอร์ดที่มีการกรอกค่าในคอลัมน์นั้นแล้ว',
        'queries' => [
            ['label' => 'มีชื่อจีน', 'sql' => 'SELECT id, name_th, name_cn, nationality FROM members WHERE name_cn IS NOT NULL'],
            ['label' => 'มีเบอร์โทรสาร', 'sql' => 'SELECT id, name_th, phone, fax FROM members WHERE fax IS NOT NULL'],
        ],
    ],
    [
        'title' => 'WHERE ด้วย LIKE',
        'desc' => 'ค้นหาตามรูปแบบข้อความ โดย % แทนตัวอักษรกี่ตัวก็ได้',
        'queries' => [
            ['label' => 'ชื่อขึ้นต้นด้วย "ส"', 'sql' => "SELECT id, name_th, job, phone FROM members WHERE name_th LIKE 'ส%'"],
            ['label' => 'ที่อยู่มีคำว่า "เยาวราช"', 'sql' => "SELECT id, name_th, address FROM members WHERE address LIKE '%เยาวราช%'"],
        ],
    ],
    [
        'title' => 'WHERE ด้วย NOT LIKE',
        'desc' => 'ค้นหาเรคคอร์ดที่ไม่ตรงกับรูปแบบข้อความ',
        'queries' => [
            ['label' => 'ชื่อไม่ขึ้นต้นด้วย "ส"', 'sql' => "SELECT id, name_th, job, phone FROM members WHERE name_th NOT LIKE 'ส%'"],
            ['label' => 'เบอร์โทรไม่ขึ้นต้นด้วย 081', 'sql' => "SELECT id, name_th, phone FROM members WHERE phone NOT LIKE '081%'"],
        ],
    ],
    [
        'title' => 'WHERE ด้วย IN',
        'desc' => 'ตรวจว่าค่าอยู่ในรายการที่กำหนดหรือไม่',
        'queries' => [
            ['label' => 'อาชีพครู แพทย์ หรือวิศวกร', 'sql' => "SELECT $base FROM members WHERE job IN ('ครู', 'แพทย์', 'วิศวกร')"],
            ['label' => 'สัญชาติจีนหรืออื่น ๆ', 'sql' => "SELECT $base FROM members WHERE nationality IN ('จีน', 'อื่น ๆ')"],
        ],
    ],
    [
        'title' => 'DISTINCT (ตัดค่าซ้ำ)',
        'desc' => 'แสดงเฉพาะค่าที่ไม่ซ้ำกัน ใช้ร่วมกับ WHERE ได้',
        'queries' => [
            ['label' => 'สัญชาติที่มีในระบบ', 'sql' => 'SELECT DISTINCT nationality FROM members ORDER BY nationality'],
            ['label' => 'อาชีพที่มีในระบบ', 'sql' => 'SELECT DISTINCT job FROM members WHERE job IS NOT NULL ORDER BY job'],
            ['label' => 'อาชีพและประเภทสมาชิก (อายุ 30 ปีขึ้นไป)', 'sql' => 'SELECT DISTINCT job, member_type FROM members WHERE age >= 30 ORDER BY job'],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลสมาชิก - สมาคมใหหนำแห่งประเทศไทย</title>
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --ink: #1b2a38;
            --muted: #5d7284;
            --line: #cfe6f2;
            --header: rgb(173, 229, 248);
            --blue: #007bff;
            --blue-dark: #0056b3;
        }
        body { color: var(--ink); line-height: 1.5; }
        .page { width: 96%; max-width: 1200px; margin: 24px auto 0; }
        .page-title { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
        .page-title h2 { margin: 0; font-size: 26px; }

        .btn {
            display: inline-block; padding: 10px 20px; font-size: 16px; font-family: inherit;
            background: var(--blue); color: #fff; border: 2px solid var(--blue);
            border-radius: 10px; text-decoration: none; cursor: pointer;
        }
        .btn:hover { background: var(--blue-dark); border-color: var(--blue-dark); }

        .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
        .stat { background: #fff; border: 2px solid var(--line); border-radius: 15px; padding: 14px 18px; box-shadow: 0 4px 8px rgba(0, 0, 0, .06); }
        .stat span { display: block; color: var(--muted); font-size: 14px; }
        .stat strong { font-size: 30px; color: var(--blue-dark); }

        .jump { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .jump a {
            padding: 6px 14px; background: var(--header); color: var(--ink);
            border-radius: 999px; text-decoration: none; font-size: 14px;
        }
        .jump a:hover { background: var(--blue); color: #fff; }

        .panel {
            background: #fff; border: 2px solid #ccc; border-radius: 15px;
            padding: 20px; margin-bottom: 22px; box-shadow: 0 4px 8px rgba(0, 0, 0, .1);
            scroll-margin-top: 12px;
        }
        .panel h2 { display: flex; align-items: center; gap: 12px; margin: 0 0 4px; font-size: 20px; }
        .no {
            display: inline-flex; align-items: center; justify-content: center;
            width: 34px; height: 34px; border-radius: 50%; background: var(--blue);
            color: #fff; font-size: 17px; flex: 0 0 auto;
        }
        .desc { margin: 0 0 14px 46px; color: var(--muted); }

        .qblock { margin-top: 18px; }
        .qblock h3 { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 0 0 8px; font-size: 17px; padding-bottom: 6px; border-bottom: 3px solid var(--header); }
        .count { font-size: 13px; font-weight: normal; background: #e1f5ff; border-radius: 999px; padding: 2px 12px; color: var(--blue-dark); }
        .sql {
            margin: 0 0 10px; padding: 10px 14px; background: #f4fafd; border: 1px solid var(--line);
            border-left: 5px solid var(--blue); border-radius: 6px;
            font-family: Consolas, "Courier New", monospace; font-size: 14px;
            white-space: pre-wrap; overflow-wrap: anywhere;
        }
        .sql b { color: var(--blue-dark); }

        .tablewrap { overflow-x: auto; border: 1px solid var(--line); border-radius: 8px; }
        table { border-collapse: collapse; width: 100%; font-size: 15px; }
        th { background: var(--header); text-align: left; white-space: nowrap; }
        th, td { padding: 8px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
        tbody tr:nth-child(even) { background: #f4fafd; }
        tbody tr:hover { background: #e1f5ff; }
        td.num { text-align: right; }
        td { white-space: nowrap; }
        .none { padding: 12px; background: #f7f7f7; border-radius: 8px; color: var(--muted); margin: 0; }
        .null { color: #9db0be; font-style: italic; font-size: 13px; }
        .thumb { width: 40px; height: 50px; object-fit: cover; border-radius: 4px; }

        .badge { display: inline-block; padding: 2px 12px; border-radius: 999px; font-size: 13px; color: #fff; }
        .badge.ordinary { background: var(--blue); }
        .badge.associate { background: #3a9d8f; }

        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; }
        .alert.error { background: #fff1f0; border: 1px solid #f3b3ae; color: #a1281f; }
        .alert.warn { background: #fff8e1; border: 1px solid #f0d58a; color: #7a5b00; }
        .alert.ok { background: #e8f7ee; border: 1px solid #a9dcbb; color: #1d6b3a; font-weight: bold; }

        .saved-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 20px; margin: 12px 0 0; }
        .saved-grid div { padding: 6px 0 8px; border-bottom: 1px dashed var(--line); min-width: 0; }
        .saved-grid dt { font-size: 13px; color: var(--muted); font-weight: bold; }
        .saved-grid dd { margin: 0; overflow-wrap: anywhere; }

        @media (max-width: 800px) {
            .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .saved-grid { grid-template-columns: 1fr; }
            .desc { margin-left: 0; }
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
        <div class="page-title">
            <h2>ข้อมูลสมาชิกจากฐานข้อมูล <?= e(DB_NAME) ?></h2>
            <a class="btn" href="index.html">+ สมัครสมาชิกใหม่</a>
        </div>

        <?php if ($dbError !== null): ?>
            <div class="alert error">
                เชื่อมต่อหรืออ่านฐานข้อมูลไม่สำเร็จ: <?= e($dbError) ?><br>
                กรุณาตรวจสอบว่าเปิด MySQL ใน XAMPP แล้ว และนำเข้าไฟล์ dbhw6.sql ผ่าน phpMyAdmin เรียบร้อยแล้ว
            </div>
        <?php endif; ?>

        <?php if ($formError !== null): ?>
            <div class="alert error"><?= e($formError) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['warn']) && is_string($_GET['warn']) && $_GET['warn'] !== ''): ?>
            <div class="alert warn">บันทึกข้อมูลแล้ว แต่ไฟล์แนบบางไฟล์ไม่ถูกบันทึก: <?= e($_GET['warn']) ?></div>
        <?php endif; ?>

        <?php if ($saved): ?>
            <section class="panel">
                <div class="alert ok">บันทึกข้อมูลสมัครสมาชิกเรียบร้อยแล้ว (ลำดับที่ <?= (int)$saved['id'] ?>)</div>
                <h2>ข้อมูลที่เพิ่งบันทึก</h2>
                <dl class="saved-grid">
                    <?php foreach ($saved as $col => $val): ?>
                        <div>
                            <dt><?= e(LABELS[$col] ?? $col) ?></dt>
                            <dd><?= cell($col, $val) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endif; ?>

        <?php if ($pdo && $stats): ?>
            <div class="stats">
                <div class="stat"><span>สมาชิกทั้งหมด</span><strong><?= (int)$stats['total'] ?></strong></div>
                <div class="stat"><span>สมาชิกสามัญ</span><strong><?= (int)$stats['ordinary'] ?></strong></div>
                <div class="stat"><span>สมาชิกสมทบ</span><strong><?= (int)$stats['associate'] ?></strong></div>
                <div class="stat"><span>อายุเฉลี่ย (ปี)</span><strong><?= e((string)$stats['avg_age']) ?></strong></div>
            </div>

            <nav class="jump">
                <?php foreach ($sections as $i => $sec): ?>
                    <a href="#s<?= $i + 1 ?>"><?= $i + 1 ?>. <?= e(preg_replace('/^WHERE ด้วย |^WHERE ด้วยตัวดำเนินการ/u', '', $sec['title'])) ?></a>
                <?php endforeach; ?>
            </nav>

            <?php foreach ($sections as $i => $sec): ?>
                <section class="panel" id="s<?= $i + 1 ?>">
                    <h2><span class="no"><?= $i + 1 ?></span> <?= e($sec['title']) ?></h2>
                    <p class="desc"><?= e($sec['desc']) ?></p>
                    <?php foreach ($sec['queries'] as $qy): ?>
                        <div class="qblock">
                            <?php
                            $rows = [];
                            $qErr = null;
                            try {
                                $rows = $pdo->query($qy['sql'])->fetchAll();
                            } catch (PDOException $ex) {
                                $qErr = $ex->getMessage();
                            }
                            ?>
                            <h3><?= e($qy['label']) ?> <span class="count"><?= count($rows) ?> แถว</span></h3>
                            <pre class="sql"><?= sqlHtml($qy['sql']) ?></pre>
                            <?php if ($qErr !== null): ?>
                                <div class="alert error"><?= e($qErr) ?></div>
                            <?php else: ?>
                                <?= tableHtml($rows) ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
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
