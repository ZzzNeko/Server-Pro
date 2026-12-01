<?php
require 'config.php';
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เพิ่มบัญชีลูกค้า</title>
</head>
<body>
<h2>เพิ่มบัญชีลูกค้า</h2>
<form method="post" action="register.php" onsubmit="return checkPass()">
<input type="hidden" name="from" value="admin">
<p>Username: <input type="text" name="username" maxlength="50" required></p>
<p>Password: <input type="password" name="password" id="password" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="ต้องมีอย่างน้อย 8 ตัว มีตัวเลข ตัวพิมพ์ใหญ่ และตัวพิมพ์เล็กอย่างละ 1 ตัว" required></p>
<p>ยืนยัน Password: <input type="password" name="confirm" id="confirm" required></p>
<p>ชื่อ: <input type="text" name="firstname" required></p>
<p>นามสกุล: <input type="text" name="lastname" required></p>
<p>เพศ:
<?php foreach ($genders as $g): ?>
<label><input type="radio" name="gender" value="<?= h($g) ?>" required> <?= h($g) ?></label>
<?php endforeach; ?>
</p>
<p>อายุ: <input type="number" name="age" min="1" max="120" required></p>
<p>จังหวัด: <select name="province" required>
<option value="">-- เลือกจังหวัด --</option>
<?php foreach ($provinces as $p): ?>
<option value="<?= h($p) ?>"><?= h($p) ?></option>
<?php endforeach; ?>
</select></p>
<p>อีเมล์: <input type="email" name="email" required></p>
<p><button type="submit">เพิ่มบัญชี</button> <a href="showdata.php">กลับ</a></p>
</form>
<script>
function checkPass() {
  if (document.getElementById("password").value !== document.getElementById("confirm").value) {
    alert("รหัสผ่านไม่ตรงกัน");
    return false;
  }
  return true;
}
</script>
</body>
</html>
