<?php
require_once __DIR__.'/order_common.php';
$waiter=getWaiter($con);
$tableId=(int)($_GET['table']??$_POST['table']??0);
$table=tableExists($con,$tableId);
if(!$table){http_response_code(404);exit('Table not found.');}
$error='';
// Opening a menu creates an EMPTY draft; it stays green until an item is added.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
 try {
  $con->query("SET time_zone='+05:30'");
  $con->begin_transaction();
  $lock=$con->prepare('SELECT id FROM tables_list WHERE id=? FOR UPDATE');
  $lock->bind_param('i',$tableId);$lock->execute();$lock->get_result()->fetch_assoc();$lock->close();
  $existing=activeOrder($con,$tableId,true);
  if (!$existing) {
   $kind=reservationNow($con,$tableId)?'reservation':'walkin';
   $wid=(int)$waiter['id']; $guest='Guest'; $guests=1;
   $s=$con->prepare('INSERT INTO restaurant_orders(table_id,waiter_id,customer_name,guest_count,order_type) VALUES (?,?,?,?,?)');
   $s->bind_param('iisis',$tableId,$wid,$guest,$guests,$kind);$s->execute();$s->close();
  }
  $con->commit();
 } catch(Throwable $ex) {$con->rollback();$error='Could not open table: '.$ex->getMessage();}
}
if($_SERVER['REQUEST_METHOD']==='POST') {
 checkCsrf();
 $action=(string)($_POST['action']??'');
 try {
  $con->query("SET time_zone='+05:30'");
  $con->begin_transaction();
  $lock=$con->prepare('SELECT id FROM tables_list WHERE id=? FOR UPDATE');
  $lock->bind_param('i',$tableId);$lock->execute();$lock->get_result()->fetch_assoc();$lock->close();
  $order=activeOrder($con,$tableId,true);
  if(!$order)throw new RuntimeException('No active order for this table.');
  if($order['status']!=='open')throw new RuntimeException('Bill already sent. The manager must finalize this order.');
  $oid=(int)$order['id'];
  if(in_array($action,['add','increase','decrease'],true)) {
   $menuId=(int)($_POST['menu_id']??0);
   $s=$con->prepare('SELECT id,itemname,price FROM foodmenu WHERE id=? LIMIT 1');
   $s->bind_param('i',$menuId);$s->execute();$food=$s->get_result()->fetch_assoc();$s->close();
   if(!$food)throw new RuntimeException('Menu item not found.');
   $price=round((float)$food['price'],2);$name=trim((string)$food['itemname']);
   if($action==='decrease') {
    $s=$con->prepare('UPDATE restaurant_order_items SET quantity=quantity-1 WHERE order_id=? AND menu_id=? AND quantity>1');
    $s->bind_param('ii',$oid,$menuId);$s->execute();$changed=$s->affected_rows;$s->close();
    if(!$changed) {
     $s=$con->prepare('DELETE FROM restaurant_order_items WHERE order_id=? AND menu_id=? AND quantity=1');
     $s->bind_param('ii',$oid,$menuId);$s->execute();$s->close();
    }
   } else {
    $s=$con->prepare('INSERT INTO restaurant_order_items(order_id,menu_id,item_name,unit_price,quantity) VALUES(?,?,?,?,1) ON DUPLICATE KEY UPDATE quantity=quantity+1');
    $s->bind_param('iisd',$oid,$menuId,$name,$price);$s->execute();$s->close();
   }
   recalc($con,$oid);flash('Order updated and saved.');
  } elseif($action==='send') {
   if(!orderHasItems($con,$oid))throw new RuntimeException('Add at least one item before sending bill.');
   $raw=trim((string)($_POST['booking_id']??''));
   $bid=(int)($order['booking_id']??0);
   if($raw!=='') {
    $requested=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if(!$requested || ($bid && $bid!==$requested))throw new RuntimeException('Invalid reservation ID.');
    $bid=$requested;
   }
   if($bid) {
    $s=$con->prepare("SELECT * FROM booking WHERE id=? AND table_id=? AND status='Booked' AND TIMESTAMP(bookingdate,bookingtime)<=NOW() AND DATE_ADD(TIMESTAMP(bookingdate,bookingtime),INTERVAL 90 MINUTE)>? FOR UPDATE");
    $s->bind_param('iis',$bid,$tableId,$order['created_at']);$s->execute();$b=$s->get_result()->fetch_assoc();$s->close();
    if(!$b)throw new RuntimeException('Reservation ID is invalid for this table or dining period.');
    $s=$con->prepare('SELECT id FROM restaurant_orders WHERE booking_id=? AND id<>? LIMIT 1');$s->bind_param('ii',$bid,$oid);$s->execute();$used=$s->get_result()->fetch_assoc();$s->close();
    if($used)throw new RuntimeException('This reservation has already been used.');
    $deduction=(!empty($b['razorpay_payment_id']) && !empty($b['advance_paid_at']))?min((float)$b['advance_amount'],(float)$order['subtotal']):0;
    $name=$b['name'];$guests=(int)$b['guests'];
    $s=$con->prepare("UPDATE restaurant_orders SET booking_id=?,customer_name=?,guest_count=?,order_type='reservation',advance_deduction=? WHERE id=?");$s->bind_param('isidi',$bid,$name,$guests,$deduction,$oid);$s->execute();$s->close();
   } else {
    if(reservationNow($con,$tableId) || $order['order_type']==='reservation')throw new RuntimeException('Enter the Reservation ID for this reserved table.');
   }
   $s=$con->prepare("UPDATE restaurant_orders SET status='sent_to_manager',sent_at=NOW() WHERE id=? AND status='open'");
   $s->bind_param('i',$oid);$s->execute();$s->close();
   // Early release preserves existing booking-release behavior.
   $s=$con->prepare('INSERT INTO restaurant_table_releases(table_id,released_at) VALUES(?,NOW())');
   $s->bind_param('i',$tableId);$s->execute();$s->close();
   $con->commit();flash('Bill sent to manager. Table is now available.');
   header('Location: dashboard.php');exit;
  } else throw new RuntimeException('Unknown action.');
  $con->commit();header('Location: table_order.php?table='.$tableId);exit;
 } catch(Throwable $ex){$con->rollback();$error=$ex->getMessage();}
}
$order=activeOrder($con,$tableId);
$items=[];$total=0;
if($order){$oid=(int)$order['id'];$s=$con->prepare('SELECT * FROM restaurant_order_items WHERE order_id=? ORDER BY id');$s->bind_param('i',$oid);$s->execute();$items=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();$total=(float)$order['subtotal'];}
$menu=[];$categories=[];$r=$con->query('SELECT id,category,itemname,price FROM foodmenu ORDER BY category,itemname');while($f=$r->fetch_assoc()){$menu[]=$f;$categories[$f['category']]=true;}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($table['table_number'])?> | Order</title><link rel="stylesheet" href="pagecss/orders.css?v=20261128-2"></head><body>
<header class="top"><div><strong>HOTEL MIRAMAR</strong><small>TABLE ORDERING</small></div><nav><span><?=h($waiter['name'])?></span><a href="dashboard.php">← Tables</a></nav></header>
<main class="wrap"><div class="heading"><div><p class="eyebrow">TABLE SERVICE</p><h1><?=h($table['table_number'])?> · <?=($order?'Order #'.(int)$order['id']:'New Order')?></h1><p><?=($order?'Saved to database · '.h(ucwords(str_replace('_',' ',$order['status']))):'Start a walk-in or reserved table order.')?></p></div><a class="back" href="dashboard.php">Back to Tables</a></div>
<?php if($error):?><div class="alert"><?=h($error)?></div><?php endif;?><?php if($msg=takeFlash()):?><div class="success"><?=h($msg)?></div><?php endif;?>
<?php if(!$order):?><section class="panel start-panel"><h2>Unable to open table</h2><p>Please return to the dashboard and try again.</p></section>
<?php else:?>
<div class="order-layout"><section class="panel menu-panel"><div class="panel-title"><h2>Food Menu</h2><span>Category wise</span></div>
<?php if($order['status']==='open'):?><div class="category-tabs"><?php foreach(array_keys($categories) as $index=>$category):?><button type="button" class="cat-btn <?=$index===0?'selected':''?>" data-cat="<?=h($category)?>"><?=h($category)?></button><?php endforeach;?></div>
<div class="menu-list"><?php foreach($menu as $f):?><div class="menu-item" data-category="<?=h($f['category'])?>"><div><strong><?=h(trim($f['itemname']))?></strong><small><?=h($f['category'])?> · ₹<?=number_format((float)$f['price'],2)?></small></div><form method="post" class="add-form"><input type="hidden" name="csrf" value="<?=h(csrfToken())?>"><input type="hidden" name="table" value="<?=$tableId?>"><input type="hidden" name="action" value="add"><input type="hidden" name="menu_id" value="<?=(int)$f['id']?>"><button class="small-btn">+ Add</button></form></div><?php endforeach;?></div>
<?php else:?><p class="muted padded">This bill has been sent to the manager. Editing is locked.</p><?php endif;?></section>
<aside class="panel cart-panel"><div class="panel-title"><h2>Current Order</h2><span><?=count($items)?> items</span></div><div class="cart-body"><p class="muted">Waiter: <?=h($order['waiter_id']==$waiter['id']?$waiter['name']:'Assigned waiter')?><br>Customer: <?=h($order['customer_name'])?><br>Guests: <?=(int)$order['guest_count']?></p><?php if(!$items):?><p class="muted">No items added yet.</p><?php else:foreach($items as $item):?><div class="cart-item"><div><strong><?=h($item['item_name'])?></strong><small>₹<?=number_format((float)$item['unit_price'],2)?> each</small></div><div class="cart-price"><strong>₹<?=number_format((float)$item['unit_price']*(int)$item['quantity'],2)?></strong><?php if($order['status']==='open'):?><div class="qty-controls"><form method="post"><input type="hidden" name="csrf" value="<?=h(csrfToken())?>"><input type="hidden" name="table" value="<?=$tableId?>"><input type="hidden" name="action" value="decrease"><input type="hidden" name="menu_id" value="<?=(int)$item['menu_id']?>"><button class="qty-btn" aria-label="Decrease quantity">−</button></form><span class="qty-value"><?=(int)$item['quantity']?></span><form method="post"><input type="hidden" name="csrf" value="<?=h(csrfToken())?>"><input type="hidden" name="table" value="<?=$tableId?>"><input type="hidden" name="action" value="increase"><input type="hidden" name="menu_id" value="<?=(int)$item['menu_id']?>"><button class="qty-btn" aria-label="Increase quantity">+</button></form></div><?php endif;?></div></div><?php endforeach;endif;?></div><div class="cart-footer"><div class="total"><span>Order Total</span><strong>₹<?=number_format($total,2)?></strong></div><?php if($order['status']==='open'):?><form method="post" onsubmit="return confirm('Send this bill to the manager? You cannot edit it afterwards.')"><input type="hidden" name="csrf" value="<?=h(csrfToken())?>"><input type="hidden" name="table" value="<?=$tableId?>"><input type="hidden" name="action" value="send"><div class="reservation-field"><label for="reservation-id">Reservation ID <span>Optional for walk-in</span></label><input id="reservation-id" name="booking_id" type="number" min="1" max="2147483647" step="1" placeholder="Enter reservation ID" value="<?=h($order['booking_id'] ?? ($_POST['booking_id'] ?? ''))?>" <?=!empty($order['booking_id'])?'readonly':''?>><small>Advance is verified and deducted automatically when you send the bill.</small></div><button class="primary" <?=!$items?'disabled':''?>>Send Bill to Manager →</button></form><?php else:?><div class="success">Bill sent. Waiting for manager payment confirmation.</div><?php endif;?><p class="muted">All items are stored in MySQL. You can safely leave this page.</p></div></aside></div>
<?php endif;?></main>
<script>
const tabs=[...document.querySelectorAll('.cat-btn')];
const key='miramar-category-'+<?=json_encode($tableId)?>;
function showCat(cat){tabs.forEach(b=>{b.classList.toggle('selected',b.dataset.cat===cat);b.setAttribute('aria-pressed',String(b.dataset.cat===cat));});document.querySelectorAll('.menu-item').forEach(e=>e.hidden=e.dataset.category!==cat);try{sessionStorage.setItem(key,cat)}catch(e){}}
let saved='';try{saved=sessionStorage.getItem(key)||''}catch(e){}
tabs.forEach(b=>b.addEventListener('click',()=>showCat(b.dataset.cat)));
if(tabs.length)showCat(tabs.some(b=>b.dataset.cat===saved)?saved:tabs[0].dataset.cat);
const reservation=document.getElementById('reservation-id');const draftKey='miramar-reservation-'+<?=json_encode((int)($order['id']??0))?>;
if(reservation&&!reservation.readOnly){try{if(!reservation.value)reservation.value=sessionStorage.getItem(draftKey)||'';reservation.addEventListener('input',()=>sessionStorage.setItem(draftKey,reservation.value));}catch(e){}}
</script>
</body></html>
