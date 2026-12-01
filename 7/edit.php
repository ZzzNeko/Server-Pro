<?php
require 'config.php';

if (!isset($_SESSION['role'])) {
    header('Location: index.html');
    exit;
}

$isAdmin = $_SESSION['role'] === 'admin';
$id = $isAdmin ? (int)($_GET['id'] ?? $_POST['id'] ?? 0) : (int)$_SESSION['id'];

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    header('Location: showdata.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname'] ?? '');
    $gender    = $_POST['gender'] ?? '';
    $age       = (int)($_POST['age'] ?? 0);
    $province  = $_POST['province'] ?? '';
    $email     = trim($_POST['email'] ?? '');

    if ($firstname === '' || $lastname === '' || $email === '') {
        back("กรุณากรอกข้อมูลให้ครบ");
    }
    if (!in_array($gender, $genders, true)) {
        back("กรุณาเลือกเพศ");
    }
    if ($age < 1 || $age > 120) {
        back("อายุไม่ถูกต้อง");
    }
    if (!in_array($province, $provinces, true)) {
        back("กรุณาเลือกจังหวัด");
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        back("รูปแบบอีเมล์ไม่ถูกต้อง");
    }

    $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ? AND id <> ?");
    $stmt->bind_param("si", $email, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        back("อีเมล์นี้ถูกใช้แล้ว");
    }

    $stmt = $conn->prepare("UPDATE customers SET firstname=?, lastname=?, gender=?, age=?, province=?, email=? WHERE id=?");
    $stmt->bind_param("sssissi", $firstname, $lastname, $gender, $age, $province, $email, $id);
    $stmt->execute();

    echo "<script>alert('แก้ไขข้อมูลสำเร็จ');location.href='showdata.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>แก้ไขข้อมูล</title>
</head>
<body>
<h2>แก้ไขข้อมูล</h2>
<form method="post" action="edit.php">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<p>Username: <?= h($row['username']) ?></p>
<p>ชื่อ: <input type="text" name="firstname" value="<?= h($row['firstname']) ?>" required></p>
<p>นามสกุล: <input type="text" name="lastname" value="<?= h($row['lastname']) ?>" required></p>
<p>เพศ:
<?php foreach ($genders as $g): ?>
<label><input type="radio" name="gender" value="<?= h($g) ?>" <?= $row['gender'] === $g ? 'checked' : '' ?> required> <?= h($g) ?></label>
<?php endforeach; ?>
</p>
<p>อายุ: <input type="number" name="age" min="1" max="120" value="<?= (int)$row['age'] ?>" required></p>
<p>จังหวัด: <select name="province" required>
<?php foreach ($provinces as $p): ?>
<option value="<?= h($p) ?>" <?= $row['province'] === $p ? 'selected' : '' ?>><?= h($p) ?></option>
<?php endforeach; ?>
</select></p>
<p>อีเมล์: <input type="email" name="email" value="<?= h($row['email']) ?>" required></p>
<p><button type="submit">บันทึก</button> <a href="showdata.php">กลับ</a></p>
</form>
</body>
</html>
