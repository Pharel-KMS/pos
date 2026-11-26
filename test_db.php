<?php
$config = include "D:/pos/config/config.php";
echo "Config: host=" . $config['db_host'] . ", port=" . $config['db_port'] . ", name=" . $config['db_name'] . ", user=" . $config['db_user'] . ", pass=" . $config['db_pass'] . "\n";
try {
    $pdo = new PDO(
        "mysql:host=" . $config['db_host'] . ";port=" . $config['db_port'] . ";dbname=" . $config['db_name'] . ";charset=utf8mb4",
        $config['db_user'],
        $config['db_pass']
    );
    echo "CONNEXION PDO OK\n";
} catch (Exception $e) {
    echo "ERREUR PDO: " . $e->getMessage() . "\n";
}
