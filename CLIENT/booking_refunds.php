<?php
require_once __DIR__.'/razorpay_config.php';
date_default_timezone_set('Asia/Kolkata');
function refundPercent(array $b): int {
 $seconds=strtotime($b['bookingdate'].' '.$b['bookingtime'])-time();
 return $seconds>=86400?100:($seconds>=64800?70:($seconds>=43200?50:($seconds>=21600?30:0)));
}
function bookingApi(string $method,string $path,?array $data=null): array {
 $ch=curl_init('https://api.razorpay.com/v1/'.$path);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_USERPWD=>RAZORPAY_KEY_ID.':'.RAZORPAY_KEY_SECRET,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_TIMEOUT=>25]);
 if($data!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($data));
 $raw=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$r=json_decode((string)$raw,true);
 if($code<200||$code>=300||!is_array($r))throw new RuntimeException('Refund requires reconciliation in Razorpay Dashboard. Do not submit another refund.');return $r;
}
function recordRefund(mysqli $db,array $b,array $r): void {
 if(($r['payment_id']??'')!==$b['razorpay_payment_id'] || (int)($r['amount']??0)!==(int)round((float)$b['refund_amount']*100) || empty($r['id']))throw new RuntimeException('Refund verification mismatch.');
 $rid=$r['id'];$status=$r['status']??'pending';if(!in_array($status,['pending','processed','failed'],true))$status='pending';$id=(int)$b['id'];
 $s=$db->prepare("UPDATE booking SET razorpay_refund_id=?,refund_status=?,refunded_at=CASE WHEN ?='processed' THEN COALESCE(refunded_at,NOW()) ELSE refunded_at END WHERE id=? AND refund_status<>'processed'");$s->bind_param('sssi',$rid,$status,$status,$id);$s->execute();$s->close();
}
function cancelReservation(mysqli $db,int $id,string $email): string {
 mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db->query("SET time_zone='+05:30'");$db->begin_transaction();
 try {
 $s=$db->prepare('SELECT table_id FROM booking WHERE id=? AND email=?');$s->bind_param('is',$id,$email);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();if(!$row)throw new RuntimeException('Booking not found.');$tid=(int)$row['table_id'];
 $s=$db->prepare('SELECT id FROM tables_list WHERE id=? FOR UPDATE');$s->bind_param('i',$tid);$s->execute();$s->get_result()->fetch_assoc();$s->close();
 $s=$db->prepare("SELECT * FROM booking WHERE id=? AND email=? AND status='Booked' FOR UPDATE");$s->bind_param('is',$id,$email);$s->execute();$b=$s->get_result()->fetch_assoc();$s->close();if(!$b||strtotime($b['bookingdate'].' '.$b['bookingtime'])<=time())throw new RuntimeException('Only future active bookings can be cancelled.');
 $s=$db->prepare('SELECT id FROM restaurant_orders WHERE booking_id=? LIMIT 1');$s->bind_param('i',$id);$s->execute();$linked=$s->get_result()->fetch_assoc();$s->close();if($linked)throw new RuntimeException('Booking already checked in. Contact manager.');
 $percent=refundPercent($b);$amount=empty($b['razorpay_payment_id'])?0:round((float)$b['advance_amount']*$percent/100,2);$status=$amount>0?'submitting':'not_required';
 $s=$db->prepare("UPDATE booking SET status='Cancelled',cancelled_at=NOW(),refund_amount=?,refund_percentage=?,refund_status=? WHERE id=?");$s->bind_param('disi',$amount,$percent,$status,$id);$s->execute();$s->close();$db->commit();
 }catch(Throwable $e){$db->rollback();throw $e;}
 if($amount<=0)return 'Booking cancelled. No automatic refund is due. Contact manager for older payments.';
 $b['refund_amount']=$amount;
 try{$r=bookingApi('POST','payments/'.rawurlencode($b['razorpay_payment_id']).'/refund',['amount'=>(int)round($amount*100),'notes'=>['booking_id'=>(string)$id]]);recordRefund($db,$b,$r);return 'Booking cancelled. Refund ₹'.number_format($amount,2).' — '.($r['status']??'pending').'.';}catch(Throwable $e){error_log($e->getMessage());return 'Booking cancelled. Refund needs verification by manager; do not request another refund.';}
}
function refreshCustomerRefunds(mysqli $db,string $email): void {
 $s=$db->prepare("SELECT * FROM booking WHERE email=? AND refund_status IN ('pending','submitting') AND refund_amount>0");$s->bind_param('s',$email);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
 foreach($rows as $b){try{if($b['razorpay_refund_id']){$r=bookingApi('GET','refunds/'.rawurlencode($b['razorpay_refund_id']));recordRefund($db,$b,$r);}else{$r=bookingApi('GET','payments/'.rawurlencode($b['razorpay_payment_id']).'/refunds');foreach($r['items']??[] as $item){if((string)($item['notes']['booking_id']??'')===(string)$b['id']){recordRefund($db,$b,$item);break;}}}}catch(Throwable $e){error_log($e->getMessage());}}
}
