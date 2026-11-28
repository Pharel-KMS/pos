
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
$nav=[["/sell",t("sell"),"plus-circle"],["/cashier",t("payments"),"credit-card"],["/orders",t("orders"),"list"]];
}elseif($role==="cashier" && $mode==="hospitality"){
$nav=[["/cashier",t("payments"),"credit-card"],["/orders",t("open_bills"),"receipt"],["/cashier/shift",t("shift"),"clock"]];
}elseif($role==="storekeeper"){
$nav=[["/storekeeper","Home","home"],["/purchases/new",t("receive"),"download"],["/stock/count",t("count"),"check-circle"],["/stock/transfer","Move","repeat"]];
}elseif($role==="customer_care"){
$nav=[["/customer-care",t("care"),"heart"],["/customers",t("customers"),"users"],["/debts",t("debts"),"alert-triangle"]];
}elseif($role==="accountant"){
$nav=[["/reports/accounting","Accounting","bar-chart"],["/shifts","Shifts","clock"],["/reports/stock","Stock","package"]];
}elseif($mode==="hybrid"){
$nav=[["/dashboard",t("home"),"home"],["/sell",t("sell"),"plus-circle"],["/tables",t("tables"),"table"],["/orders",t("orders"),"list"]];
}elseif($mode==="hospitality"){
$nav=[["/dashboard",t("home"),"home"],["/tables",t("tables"),"table"],["/orders",t("orders"),"list"],["/customers",t("customers"),"users"]];
}else{
$nav=[["/dashboard",t("home"),"home"],["/sell",t("sell"),"plus-circle"],["/stock",t("stock"),"package"],["/customers",t("customers"),"users"]];
}
