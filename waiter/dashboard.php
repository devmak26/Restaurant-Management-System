<?php
require_once __DIR__.'/order_common.php';
$waiter=getWaiter($con); $tables=[];
$result=$con->query('SELECT id,table_number,capacity FROM tables_list ORDER BY id');
while($t=$result->fetch_assoc()) {
 $order=activeOrder($con,(int)$t['id']);
 $t['order']=$order;
 // An empty draft must NOT turn the table red.
 $t['has_items']=$order ? orderHasItems($con,(int)$order['id']) : false;
 $t['reserved']=reservationNow($con,(int)$t['id']);
 $tables[]=$t;
}
$today=date('Y-m-d');
$s=$con->prepare("SELECT id,table_id,name,bookingtime,guests FROM booking WHERE bookingdate=? AND LOWER(status) NOT IN ('cancelled','canceled','rejected') ORDER BY bookingtime");
$s->bind_param('s',$today);$s->execute();$bookings=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="refresh" content="45"><title>Waiter Dashboard | Miramar</title><link rel="stylesheet" href="pagecss/orders.css"></head><body>
<header class="top"><div><strong>HOTEL MIRAMAR</strong><small>WAITER SERVICE PORTAL</small></div><nav><span><?=h($waiter['name'])?></span><a href="logout.php">Logout</a></nav></header>
<main class="wrap"><div class="heading"><div><p class="eyebrow">FLOOR MANAGEMENT</p><h1>Restaurant Tables</h1><p>Tap a table to start or continue its order.</p></div><div class="date"><?=h(date('d M Y · h:i A'))?> IST</div></div>
<div class="legend"><span>🟢 Available</span><span>🔴 Occupied / active reservation</span><span>🟢 Sent bills release tables immediately</span></div>
<section class="table-grid">
<?php foreach($tables as $t):
 $order=$t['order'];
 $hasItems=$t['has_items'];
 $status=($hasItems || $t['reserved'])?'occupied':'free';
 $label=$hasItems?'Order #'.$order['id']:($t['reserved']?'Reserved Now':'Available');
?>
<a class="table-tile <?=$status?>" href="table_order.php?table=<?=(int)$t['id']?>"><span class="table-icon">▣</span><strong><?=h($t['table_number'])?></strong><small><?=h($label)?></small><small>Seats: <?=(int)$t['capacity']?></small></a>
<?php endforeach; ?>
</section>
<section class="panel"><div class="panel-title"><h2>Today's Client Bookings</h2><span><?=count($bookings)?> bookings</span></div><div class="scroll"><table><thead><tr><th>Customer</th><th>Table</th><th>Booking Time</th><th>Guests</th></tr></thead><tbody><?php if(!$bookings):?><tr><td colspan="4">No customer reservations today.</td></tr><?php else:foreach($bookings as $b):?><tr><td><?=h($b['name'])?></td><td>T<?=(int)$b['table_id']?></td><td><?=h(date('h:i A',strtotime($b['bookingtime'])))?></td><td><?=h($b['guests'])?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<p class="note">Table status includes live client/manager reservations and food orders containing at least one item. Automatically refreshes every 45 seconds.</p>
</main></body></html>
