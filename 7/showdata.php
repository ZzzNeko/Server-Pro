<?php
require 'config.php';

if (!isset($_SESSION['role'])) {
    header('Location: index.html');
    exit;
}

$isAdmin = $_SESSION['role'] === 'admin';

if ($isAdmin) {
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $like = "%" . $q . "%";
        $stmt = $conn->prepare("SELECT * FROM customers WHERE username LIKE ? OR firstname LIKE ? OR lastname LIKE ? OR email LIKE ? ORDER BY id");
        $stmt->bind_param("ssss", $like, $like, $like, $like);
    } else {
        $stmt = $conn->prepare("SELECT * FROM customers ORDER BY id");
    }
} else {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['id']);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ข้อมูลสมาชิก</title>
</head>
<body>
<h2><?= $isAdmin ? 'ผู้ดูแลระบบ: รายการบัญชีลูกค้า' : 'ข้อมูลของฉัน' ?></h2>
<p>ผู้ใช้: <?= h($_SESSION['username']) ?> | <a href="logout.php">ออกจากระบบ</a></p>

<?php if ($isAdmin): ?>
<p><a href="add.php">เพิ่มบัญชีลูกค้า</a></p>
<form method="get" action="showdata.php">
<input type="text" name="q" value="<?= h($q) ?>" placeholder="ค้นหา">
<button type="submit">ค้นหา</button>
<a href="showdata.php">ล้าง</a>
</form>
<br>
<?php endif; ?>

<table border="1" cellpadding="5" cellspacing="0">
<tr>
<th>ลำดับ</th>
<th>Username</th>
<th>ชื่อ</th>
<th>นามสกุล</th>
<th>เพศ</th>
<th>อายุ</th>
<th>จังหวัด</th>
<th>อีเมล์</th>
<th>จัดการ</th>
</tr>
<?php $i = 1; while ($row = $result->fetch_assoc()): ?>
<tr>
<td><?= $i++ ?></td>
<td><?= h($row['username']) ?></td>
<td><?= h($row['firstname']) ?></td>
<td><?= h($row['lastname']) ?></td>
<td><?= h($row['gender']) ?></td>
<td><?= (int)$row['age'] ?></td>
<td><?= h($row['province']) ?></td>
<td><?= h($row['email']) ?></td>
<td>
<a href="edit.php?id=<?= (int)$row['id'] ?>">แก้ไข</a>
<?php if ($isAdmin): ?>
<form method="post" action="delete.php" style="display:inline" onsubmit="return confirm('ยืนยันการลบบัญชีนี้?')">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<button type="submit">ลบ</button>
</form>
<?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
<?php if ($i === 1): ?>
<tr><td colspan="9" align="center">ไม่พบข้อมูล</td></tr>
<?php endif; ?>
</table>
</body>
</html>
