
const fs = require("fs");
const path = "D:/pos/views/layouts/app.php";
const sq = String.fromCharCode(39);
let code = "";
code += "<?php\n";
code += "use SmartPOS\\Core\\Auth;\n";
code += "$user=current_user(); $role=$user["+sq+"role"+sq+"]??"+sq+sq+"; $mode=business_mode();\n";
l.push("$nav=[];");
