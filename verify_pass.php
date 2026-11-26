<?php
$hash = '$2y$10$mwLsbpwEcl9EgL89n.JfiOiMMQ3Mq6jRy/bQAuq7DggcnS.16KZx2';
$password = 'admin123';
if (password_verify($password, $hash)) {
    echo "MOT DE PASSE CORRECT\n";
} else {
    echo "MOT DE PASSE INCORRECT\n";
}
