
$path = "D:\pos\views\layouts\app.php"
$content = @
<?php
use SmartPOS\Core\Auth;
$nav=[];
if(in_array($role,["bartender","chef","hookah"],true)){
$station=$role==="bartender"?"bar":($role==="chef"?"kitchen":"hookah");
$stationIcon=$role==="chef"?"utensils":($role==="bartender"?"glass":"circle");
$nav=[["/station/".$station,t($station),$stationIcon],["/station/".$station."?status=preparing",t("preparing"),"clock"],["/station/".$station."?status=ready",t("ready"),"check-circle"]];
}elseif($role==="waiter"){
$nav=[["/tables",t("my_tables"),"table"],["/tables",t("new_order"),"plus-circle"],["/orders",t("my_orders"),"list"]];
}elseif($role==="cashier" && $mode==="retail"){
$nav=[["/sell",t("sell"),"plus-circle"],["/held-sales","Held","receipt"],["/customers",t("customers"),"users"]];
}elseif($role==="cashier" && $mode==="hybrid"){
