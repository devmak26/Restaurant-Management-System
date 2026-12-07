<?php
function payEsc($v): string {return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function payDb(mysqli $db): void {
 $db->query("CREATE TABLE IF NOT EXISTS restaurant_order_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL UNIQUE,
 customer_name VARCHAR(120) NOT NULL,
 customer_phone VARCHAR(20) NOT NULL,
 method ENUM('cash','upi') NOT NULL,
 status ENUM('initiated','paid') NOT NULL DEFAULT 'initiated',
 razorpay_order_id VARCHAR(100) DEFAULT NULL,
 razorpay_payment_id VARCHAR(100) DEFAULT NULL,
 actual_method VARCHAR(40) DEFAULT NULL,
 paid_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(status), INDEX(razorpay_order_id)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $r=$db->query("SHOW COLUMNS FROM restaurant_order_payments LIKE 'actual_method'");
 if(!$r->num_rows){try{$db->query("ALTER TABLE restaurant_order_payments ADD COLUMN actual_method VARCHAR(40) DEFAULT NULL");}catch(mysqli_sql_exception $e){if($e->getCode()!==1060)throw $e;}}
}
function payPhone(string $phone): string {
 $digits=preg_replace('/\D+/','',$phone);
 if(strlen($digits)===10 && preg_match('/^[6-9]/',$digits))return '91'.$digits;
 if(strlen($digits)===12 && str_starts_with($digits,'91') && preg_match('/^91[6-9]/',$digits))return $digits;
 throw new RuntimeException('Enter a valid Indian mobile number.');
}
function payOrder(mysqli $db,int $id,bool $lock=false): ?array {
 $s=$db->prepare("SELECT o.*,t.table_number,w.name AS waiter_name FROM restaurant_orders o JOIN tables_list t ON t.id=o.table_id JOIN waiters w ON w.id=o.waiter_id WHERE o.id=?".($lock?' FOR UPDATE':''));
 $s->bind_param('i',$id);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();return $row?:null;
}
function payRazorpayRequest(string $method,string $endpoint,?array $payload=null): array {
 if(!function_exists('curl_init'))throw new RuntimeException('Enable PHP cURL extension.');
 $ch=curl_init('https://api.razorpay.com/v1/'.$endpoint);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_USERPWD=>MIRAMAR_RZP_KEY_ID.':'.MIRAMAR_RZP_KEY_SECRET,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_TIMEOUT=>25]);
 if($payload!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload));
 $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
 $json=json_decode((string)$body,true);
 if($body===false||$status<200||$status>=300)throw new RuntimeException('Razorpay error: '.($json['error']['description']??$err??'Unknown error'));
 return is_array($json)?$json:[];
}
function payComplete(mysqli $db,int $orderId,int $paymentId): void {
 $s=$db->prepare("UPDATE restaurant_order_payments SET status='paid',paid_at=NOW() WHERE id=? AND order_id=?");$s->bind_param('ii',$paymentId,$orderId);$s->execute();$s->close();
 $s=$db->prepare("UPDATE restaurant_orders SET status='paid',closed_at=NOW() WHERE id=? AND status='sent_to_manager'");$s->bind_param('i',$orderId);$s->execute();$s->close();
}

function payDue(array $o): float {return max(0,round((float)$o["subtotal"]-(float)$o["advance_deduction"],2));}
