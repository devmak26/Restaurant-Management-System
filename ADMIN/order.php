<?php
if(session_status()===PHP_SESSION_NONE)session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if(empty($_SESSION['admin'])){header('Location: adminlogin.php');exit;}
require_once __DIR__.'/connection.php';
require_once __DIR__.'/payment_config.php';
require_once __DIR__.'/payment_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$con->set_charset('utf8mb4');date_default_timezone_set('Asia/Kolkata');
if(empty($_SESSION['admin_order_csrf']))$_SESSION['admin_order_csrf']=bin2hex(random_bytes(24));
$error='';$notice=(string)($_SESSION['bill_notice']??'');unset($_SESSION['bill_notice']);
try{payDb($con);}catch(Throwable $ex){$error=$ex->getMessage();}
if($_SERVER['REQUEST_METHOD']==='POST' && !$error){
 if(!hash_equals($_SESSION['admin_order_csrf'],(string)($_POST['csrf']??''))){http_response_code(403);exit('Invalid request');}
 $id=(int)($_POST['order_id']??0);$action=(string)($_POST['action']??'');
 try{
  $con->begin_transaction();$order=payOrder($con,$id,true);
  if(!$order || $order['status']!=='sent_to_manager')throw new RuntimeException('Bill is not pending.');
  $name=trim((string)($_POST['customer_name']??''));
  if($name==='' || mb_strlen($name)>120)throw new RuntimeException('Enter customer name (max 120 characters).');
  $phone=payPhone((string)($_POST['customer_phone']??''));
  $s=$con->prepare('SELECT * FROM restaurant_order_payments WHERE order_id=? FOR UPDATE');$s->bind_param('i',$id);$s->execute();$payment=$s->get_result()->fetch_assoc();$s->close();
  if($payment && $payment['status']==='paid')throw new RuntimeException('Payment already completed.');
  if(payDue($order) == 0 && !$payment) $action='cash';
  if($action==='cash'){
   if($payment && $payment['method']==='upi' && $payment['status']==='initiated')throw new RuntimeException('Online payment already initiated. Verify it before switching to cash.');
   if($payment){$pid=(int)$payment['id'];$s=$con->prepare("UPDATE restaurant_order_payments SET customer_name=?,customer_phone=?,method='cash' WHERE id=?");$s->bind_param('ssi',$name,$phone,$pid);$s->execute();$s->close();}
   else{$s=$con->prepare("INSERT INTO restaurant_order_payments(order_id,customer_name,customer_phone,method,status) VALUES(?,?,?,'cash','initiated')");$s->bind_param('iss',$id,$name,$phone);$s->execute();$pid=$con->insert_id;$s->close();}
   payComplete($con,$id,$pid);$con->commit();$_SESSION['bill_notice']='Cash payment recorded for bill #'.$id.'. Download the PDF and share it on WhatsApp.';header('Location: order.php?status=paid');exit;
  }
  if($action==='upi'){
   if(MIRAMAR_RZP_KEY_ID==='rzp_test_REPLACE_ME' || MIRAMAR_RZP_KEY_SECRET==='REPLACE_ME')throw new RuntimeException('Configure Razorpay API keys in payment_config.php.');
   if($payment && $payment['method']==='upi' && $payment['razorpay_order_id']){
    $rzpOrderId=$payment['razorpay_order_id'];
   }else{
    $amount=(int)round(payDue($order)*100);
    if($amount<100)throw new RuntimeException('UPI payment amount must be at least ₹1.');
    $rzp=payRazorpayRequest('POST','orders',['amount'=>$amount,'currency'=>'INR','receipt'=>'miramar_'.$id.'_'.bin2hex(random_bytes(3))]);
    $rzpOrderId=(string)$rzp['id'];
    if($payment){$s=$con->prepare("UPDATE restaurant_order_payments SET customer_name=?,customer_phone=?,method='upi',razorpay_order_id=? WHERE order_id=?");$s->bind_param('sssi',$name,$phone,$rzpOrderId,$id);$s->execute();$s->close();}
    else{$s=$con->prepare("INSERT INTO restaurant_order_payments(order_id,customer_name,customer_phone,method,razorpay_order_id) VALUES(?,?,?,'upi',?)");$s->bind_param('isss',$id,$name,$phone,$rzpOrderId);$s->execute();$s->close();}
   }
   $con->commit();header('Location: payment_checkout.php?order_id='.$id);exit;
  }
  throw new RuntimeException('Invalid payment method.');
 }catch(Throwable $ex){try{$con->rollback();}catch(Throwable $ignore){}$error=$ex->getMessage();}
}
$filter=(string)($_GET['status']??'pending');
$where=match($filter){'paid'=>"o.status='paid'",'all'=>"o.status IN ('open','sent_to_manager','paid')",default=>"o.status='sent_to_manager'"};
$orders=$con->query("SELECT o.*,t.table_number,w.name AS waiter_name,p.customer_name AS billing_name,p.customer_phone,COALESCE(p.actual_method,CASE WHEN p.method='upi' THEN 'online' ELSE p.method END) AS payment_method,p.status AS payment_status FROM restaurant_orders o JOIN tables_list t ON t.id=o.table_id JOIN waiters w ON w.id=o.waiter_id LEFT JOIN restaurant_order_payments p ON p.order_id=o.id WHERE $where ORDER BY o.created_at DESC LIMIT 150")->fetch_all(MYSQLI_ASSOC);
$itemsByOrder=[];
if($orders){$ids=implode(',',array_map(fn($o)=>(int)$o['id'],$orders));$r=$con->query("SELECT * FROM restaurant_order_items WHERE order_id IN ($ids) ORDER BY id");while($item=$r->fetch_assoc())$itemsByOrder[$item['order_id']][]=$item;}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manager Bills | Hotel Miramar</title><link rel="stylesheet" href="/RMSYSTEM/ADMIN/pagecss/order.css?v=<?=filemtime(__DIR__.'/pagecss/order.css')?>"></head><body>
<?php if(is_file(__DIR__.'/header.php'))include __DIR__.'/header.php';?>
<main class="bill-page"><div class="bill-heading"><div><p class="eyebrow">HOTEL MIRAMAR · MANAGEMENT</p><h1>Waiter Orders & Billing</h1><p>Manage waiter bills and customer payments.</p></div><div class="tabs"><a class="<?=$filter==='pending'?'active':''?>" href="order.php">Pending Bills</a><a class="<?=$filter==='paid'?'active':''?>" href="order.php?status=paid">Paid</a><a class="<?=$filter==='all'?'active':''?>" href="order.php?status=all">All</a></div></div>
<?php if($error):?><div class="error"><?=payEsc($error)?></div><?php endif;?><?php if($notice):?><div class="notice"><?=payEsc($notice)?></div><?php endif;?>
<?php if(!$orders):?><div class="empty">No orders in this section.</div><?php endif;?>
<div class="bill-grid"><?php foreach($orders as $o):?><article class="bill-card"><div class="bill-card-top"><div><span class="eyebrow">ORDER #<?=(int)$o['id']?></span><h2><?=payEsc($o['table_number'])?></h2><p>Waiter: <strong><?=payEsc($o['waiter_name'])?></strong></p><p><?=payEsc(ucfirst($o['order_type']))?> · <?=payEsc($o['customer_name'])?></p><p><?=payEsc(date('d M Y, h:i A',strtotime($o['created_at'])))?></p></div><span class="status <?=payEsc($o['status'])?>"><?=payEsc(str_replace('_',' ',$o['status']))?></span></div>
<div class="bill-table-wrap"><table><thead><tr><th>Food Item</th><th>Qty</th><th>Price</th><th>Amount</th></tr></thead><tbody><?php foreach($itemsByOrder[$o['id']]??[] as $item):?><tr><td><?=payEsc($item['item_name'])?></td><td><?=(int)$item['quantity']?></td><td>₹<?=number_format((float)$item['unit_price'],2)?></td><td>₹<?=number_format((float)$item['unit_price']*(int)$item['quantity'],2)?></td></tr><?php endforeach;?></tbody></table></div><div class="bill-summary">
<div class="bill-summary-row"><span>Food Subtotal</span><strong>₹<?=number_format((float)$o['subtotal'],2)?></strong></div>
<div class="bill-summary-row deduction"><span>Advance Deduction</span><strong>− ₹<?=number_format((float)$o['advance_deduction'],2)?></strong></div>
<div class="bill-summary-row final"><span>Final Bill Amount</span><strong>₹<?=number_format(payDue($o),2)?></strong></div>
</div>
<?php if($o['status']==='sent_to_manager'):?><details class="payment-box"><summary>Payment</summary><form method="post"><input type="hidden" name="csrf" value="<?=payEsc($_SESSION['admin_order_csrf'])?>"><input type="hidden" name="order_id" value="<?=(int)$o['id']?>"><label>Customer Name<input name="customer_name" maxlength="120" required value="<?=payEsc($o['billing_name']??'')?>" placeholder="Full name"></label><label>WhatsApp Mobile<input name="customer_phone" inputmode="tel" maxlength="15" required value="<?=payEsc($o['customer_phone']??'')?>" placeholder="10-digit mobile number"></label><div class="payment-actions"><button class="paid-button" name="action" value="cash" onclick="return confirm('Confirm cash received?')">Cash Received</button><button class="upi-button" name="action" value="upi">Online Payment</button></div></form><small>Cash confirms immediately. Online payment requires verified Razorpay payment.</small></details>
<?php elseif($o['status']==='paid'):?><div class="payment-done">Paid <?=payEsc(strtoupper((string)($o['payment_method']??'')))?></div><div class="payment-actions"><a class="upi-button" href="bill_pdf.php?order_id=<?=(int)$o['id']?>" target="_blank">Download PDF Bill</a><?php if(!empty($o['customer_phone'])):$msg='Thank you for visiting Hotel Miramar. Bill #'.$o['id'].', total Rs '.number_format(payDue($o),2).'. Please find your bill attached.';?><a class="paid-button" target="_blank" rel="noopener" href="https://wa.me/<?=payEsc($o['customer_phone'])?>?text=<?=rawurlencode($msg)?>">Open WhatsApp</a><?php endif;?></div><small>Attach the downloaded PDF manually in WhatsApp. Automatic PDF delivery requires an official WhatsApp API integration.</small><?php endif;?></article><?php endforeach;?></div></main></body></html>
