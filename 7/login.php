<?php
require 'config.php';

$u = trim($_POST['username'] ?? '');
$p = $_POST['password'] ?? '';

if ($u === 'admin' && $p === '1234') {
    $_SESSION['role'] = 'admin';
    $_SESSION['username'] = 'admin';
    header('Location: showdata.php');
    exit;
}

$stmt = $conn->prepare("SELECT id, password FROM customers WHERE username = ?");
$stmt->bind_param("s", $u);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row && password_verify($p, $row['password'])) {
    $_SESSION['role'] = 'customer';
    $_SESSION['id'] = $row['id'];
    $_SESSION['username'] = $u;
    header('Location: showdata.php');
    exit;
}

back("username หรือ password ไม่ถูกต้อง");
