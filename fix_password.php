<?php
$hash = password_hash("admin123", PASSWORD_DEFAULT);
echo "Hash: $hash\n";
$pdo = new PDO("mysql:host=localhost;port=3306;dbname=smart_pos;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
$stmt->execute([$hash, "admin@smartpos.local"]);
echo "Mise à jour effectuée pour admin@smartpos.local\n";
$stmt = $pdo->prepare("SELECT id, email, role, is_active FROM users WHERE email = ?");
$stmt->execute(["admin@smartpos.local"]);
$user = $stmt->fetch();
print_r($user);

