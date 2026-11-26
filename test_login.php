<?php
session_save_path("D:/pos/sessions");
session_start();
require "D:/pos/app/Core/Auth.php";
use SmartPOS\Core\Auth;
$result = Auth::login("admin@smartpos.local", "admin123");
echo "Result: " . ($result ? "true" : "false") . "\n";
echo "Session: " . (isset($_SESSION["user"]) ? json_encode($_SESSION["user"]) : "null") . "\n";
