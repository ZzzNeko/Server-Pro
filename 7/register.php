<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: regis.html');
    exit;
}

$fromAdmin = isset($_POST['from']) && $_POST['from'] === 'admin';
if ($fromAdmin && ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.html');
    exit;
}

$username  = trim($_POST['username'] ?? '');
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['confirm'] ?? '';
$firstname = trim($_POST['firstname'] ?? '');
$lastname  = trim($_POST['lastname'] ?? '');
$gender    = $_POST['gender'] ?? '';
$age       = (int)($_POST['age'] ?? 0);
$province  = $_POST['province'] ?? '';
$email     = trim($_POST['email'] ?? '');

if ($username === '' || $firstname === '' || $lastname === '' || $email === '') {
    back("กรุณากรอกข้อมูลให้ครบ");
}
if (strtolower($username) === 'admin') {
    back("ไม่สามารถใช้ username นี้ได้");
}
if ($password !== $confirm) {
    back("รหัสผ่านไม่ตรงกัน");
}
if (!preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password)) {
    back("รหัสผ่านต้องมี 8 ตัวขึ้นไป มีตัวเลข ตัวพิมพ์ใหญ่ และตัวพิมพ์เล็กอย่างละ 1 ตัว");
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

$stmt = $conn->prepare("SELECT id FROM customers WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    back("username นี้ถูกใช้แล้ว");
}

$stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    back("อีเมล์นี้ถูกใช้แล้ว");
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO customers (username, password, firstname, lastname, gender, age, province, email) VALUES (?,?,?,?,?,?,?,?)");
$stmt->bind_param("sssssiss", $username, $hash, $firstname, $lastname, $gender, $age, $province, $email);

if (!$stmt->execute()) {
    back("เกิดข้อผิดพลาดในการบันทึกข้อมูล");
}

if ($fromAdmin) {
    header('Location: showdata.php');
} else {
    echo "<script>alert('สมัครสมาชิกสำเร็จ');location.href='index.html';</script>";
}
