<?php
if(session_status()===PHP_SESSION_NONE)session_start();header('Content-Type: application/json');
function failPay($msg,$code=400){http_response_code($code);echo json_encode(['ok'=>false,'error'=>$msg]);exit;}
if(empty($_SESSION['admin']))failPay('Not authenticated',401);
require_once __DIR__.'/connection.php';require_once __DIR__.'/payment_config.php';require_once __DIR__.'/payment_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$con->set_charset('utf8mb4');
payDb($con);
$data=json_decode(file_get_contents('php://input'),true);if(!is_array($data))failPay('Invalid payload');
if(!hash_equals((string)($_SESSION['admin_order_csrf']??''),(string)($data['csrf']??'')))failPay('Invalid CSRF token',403);
$id=(int)($data['order_id']??0);$rzpOrder=(string)($data['razorpay_order_id']??'');$rzpPayment=(string)($data['razorpay_payment_id']??'');$signature=(string)($data['razorpay_signature']??'');
if(!$id||!preg_match('/^order_[A-Za-z0-9]+$/',$rzpOrder)||!preg_match('/^pay_[A-Za-z0-9]+$/',$rzpPayment))failPay('Invalid payment identifiers');
$expected=hash_hmac('sha256',$rzpOrder.'|'.$rzpPayment,MIRAMAR_RZP_KEY_SECRET);
if(!hash_equals($expected,$signature))failPay('Invalid Razorpay signature');
try{
 // Verify amount, currency, order and captured status directly with Razorpay.
 $remote=payRazorpayRequest('GET','payments/'.rawurlencode($rzpPayment));
 $con->begin_transaction();$o=payOrder($con,$id,true);
 $s=$con->prepare("SELECT * FROM restaurant_order_payments WHERE order_id=? AND method='upi' FOR UPDATE");$s->bind_param('i',$id);$s->execute();$p=$s->get_result()->fetch_assoc();$s->close();
 if(!$o||!$p||$p['razorpay_order_id']!==$rzpOrder)throw new RuntimeException('Payment order mismatch');
 if($o['status']==='paid' && $p['status']==='paid' && $p['razorpay_payment_id']===$rzpPayment){$con->commit();echo json_encode(['ok'=>true]);exit;}
 if($o['status']!=='sent_to_manager')throw new RuntimeException('Bill already finalized');
 if(($remote['order_id']??'')!==$rzpOrder||($remote['currency']??'')!=='INR'||(int)($remote['amount']??0)!==(int)round(payDue($o)*100)||($remote['status']??'')!=='captured')throw new RuntimeException('Payment not captured or amount mismatch. Check Razorpay Dashboard.');
 $s=$con->prepare('UPDATE restaurant_order_payments SET razorpay_payment_id=?,actual_method=? WHERE id=?');$pid=(int)$p['id'];$actual=substr((string)($remote['method']??'online'),0,40);$s->bind_param('ssi',$rzpPayment,$actual,$pid);$s->execute();$s->close();payComplete($con,$id,$pid);
 $con->commit();echo json_encode(['ok'=>true]);
}catch(Throwable $ex){try{$con->rollback();}catch(Throwable $ignore){}failPay($ex->getMessage());}
