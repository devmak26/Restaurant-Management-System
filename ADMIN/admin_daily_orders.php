<?php
session_start();
include("connection.php");

$today = date('Y-m-d');

/* TODAY ORDERS */
$todayOrders = mysqli_query($con, "
    SELECT o.id as order_id, t.table_number, o.created_at, o.payment_mode
    FROM orders o
    JOIN tables_list t ON o.table_id = t.id
    WHERE DATE(o.created_at) = '$today'
    AND o.payment_mode IS NOT NULL AND o.payment_mode != ''
    ORDER BY o.id DESC
");

/* 🔥 CALCULATE TODAY TOTAL */
$todayTotal = 0;
$tempOrders = mysqli_query($con, "
    SELECT o.id 
    FROM orders o
    WHERE DATE(o.created_at) = '$today'
    AND o.payment_mode IS NOT NULL AND o.payment_mode != ''
");

while($t = mysqli_fetch_assoc($tempOrders)){
    $items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id='".$t['id']."'");
    while($i = mysqli_fetch_assoc($items)){
        $todayTotal += $i['qty'] * $i['price'];
    }
}

/* ALL ORDERS */
$allOrders = mysqli_query($con, "
    SELECT o.id as order_id, t.table_number, o.created_at, o.payment_mode
    FROM orders o
    JOIN tables_list t ON o.table_id = t.id
    WHERE o.payment_mode IS NOT NULL AND o.payment_mode != ''
    ORDER BY o.id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Orders Report</title>
<link rel="stylesheet" href="header.css">
<link rel="stylesheet" href="pagecss/admin_daily_orders.css">
</head>

<body>

<?php include("header.php"); ?>

<div class="main-content">

<h2 class="main-title">
    <i class="fa-solid fa-chart-line"></i> Order's Report - Hotel Miramar
</h2>

<!-- TODAY BOX -->
<div class="box">

<div class="box-header">
    <h3><i class="fa-solid fa-calendar-days"></i> Today's Orders</h3>
    <div class="today-total">Total: ₹<?= $todayTotal ?></div>
</div>

<div class="summary header-row">
        <span>Table No</span>
        <span>Order No</span>
        <span>Time</span>
        <span>Payment</span>
        <span>Total</span>
    </div>

<?php if(mysqli_num_rows($todayOrders) == 0){ ?>
<p class="no-order">No Orders Today</p>
<?php } ?>

<?php while($order = mysqli_fetch_assoc($todayOrders)){ 

$orderTotal = 0;
$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id='".$order['order_id']."'");
while($i = mysqli_fetch_assoc($items)){
    $orderTotal += $i['qty'] * $i['price'];
}
if($orderTotal <= 0) continue;
?>

<div class="order-card" onclick="toggleDetails(this)">

<div class="summary">
<span> <?= $order['table_number']; ?></span>
<span>#<?= $order['order_id']; ?></span>
<span><?= date("h:i A", strtotime($order['created_at'])); ?></span>
<span><?= $order['payment_mode']; ?></span>
<span class="amount">₹<?= $orderTotal ?></span>
</div>

<div class="details">
<table>
<tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>

<?php
$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id='".$order['order_id']."'");
while($item = mysqli_fetch_assoc($items)){
$total = $item['qty'] * $item['price'];
?>

<tr>
<td><?= $item['item_name']; ?></td>
<td><?= $item['qty']; ?></td>
<td>₹<?= $item['price']; ?></td>
<td>₹<?= $total; ?></td>
</tr>

<?php } ?>
</table>
</div>

</div>

<?php } ?>
</div>

<!-- ALL ORDERS -->
<div class="box">
    <div class="box-header">
<h3><i class="fa-solid fa-box"></i> All Orders</h3>
</div>
<div class="summary header-row">
    <span>Table No</span>
    <span>Order No</span>
    <span>Date</span>
    <span>Payment</span>
    <span>Total</span>
</div>

<?php while($order = mysqli_fetch_assoc($allOrders)){ 

$orderTotal = 0;
$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id='".$order['order_id']."'");
while($i = mysqli_fetch_assoc($items)){
    $orderTotal += $i['qty'] * $i['price'];
}
if($orderTotal <= 0) continue;
?>

<div class="order-card" onclick="toggleDetails(this)">

<div class="summary">
<span> <?= $order['table_number']; ?></span>
<span>#<?= $order['order_id']; ?></span>
<span><?= date("d M", strtotime($order['created_at'])); ?></span>
<span><?= $order['payment_mode']; ?></span>
<span class="amount">₹<?= $orderTotal ?></span>
</div>

<div class="details">
<table>
<tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>

<?php
$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id='".$order['order_id']."'");
while($item = mysqli_fetch_assoc($items)){
$total = $item['qty'] * $item['price'];
?>

<tr>
<td><?= $item['item_name']; ?></td>
<td><?= $item['qty']; ?></td>
<td>₹<?= $item['price']; ?></td>
<td>₹<?= $total; ?></td>
</tr>

<?php } ?>
</table>
</div>

</div>

<?php } ?>

</div>

</div>

<script>
function toggleDetails(el){
    el.classList.toggle("active");
}
</script>

</body>
</html>