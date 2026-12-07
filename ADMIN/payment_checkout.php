<?php
if(session_status()===PHP_SESSION_NONE)session_start();
if(empty($_SESSION['admin'])){header('Location: adminlogin.php');exit;}
require_once __DIR__.'/connection.php';require_once __DIR__.'/payment_config.php';require_once __DIR__.'/payment_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$con->set_charset('utf8mb4');
$id=(int)($_GET['order_id']??0);$o=payOrder($con,$id);
$s=$con->prepare("SELECT * FROM restaurant_order_payments WHERE order_id=? AND method='upi'");$s->bind_param('i',$id);$s->execute();$p=$s->get_result()->fetch_assoc();$s->close();
if(!$o||!$p||$o['status']!=='sent_to_manager'){http_response_code(404);exit('Pending online bill not found.');}
$amount=(int)round(payDue($o)*100);
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Online Payment</title><style>body{font-family:Arial;background:#101113;color:#fff;display:grid;place-items:center;min-height:90vh}.card{background:#222;padding:30px;border-radius:15px;max-width:450px}button{background:#f6a32d;border:0;padding:13px 25px;border-radius:8px;cursor:pointer}a{color:#ffb23c}</style></head><body><div class="card"><h2>Hotel Miramar — Online Payment</h2><p>Table <?=payEsc($o['table_number'])?> · Bill #<?=$id?></p><h1>₹<?=number_format(payDue($o),2)?></h1><p id="message">Complete payment using your preferred payment method.</p><button id="pay">Open Razorpay Payment</button><p><a href="order.php">Back to Bills</a></p></div><script src="https://checkout.razorpay.com/v1/checkout.js"></script><script>
const msg=document.getElementById('message');
const options={key:<?=json_encode(MIRAMAR_RZP_KEY_ID)?>,amount:<?=$amount?>,currency:'INR',name:'Hotel Miramar',description:<?=json_encode('Bill #'.$id)?>,order_id:<?=json_encode($p['razorpay_order_id'])?>,prefill:{name:<?=json_encode($p['customer_name'])?>,contact:<?=json_encode($p['customer_phone'])?>},handler:async function(r){msg.textContent='Verifying payment on server...';try{const response=await fetch('payment_verify.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({order_id:<?=$id?>,razorpay_order_id:r.razorpay_order_id,razorpay_payment_id:r.razorpay_payment_id,razorpay_signature:r.razorpay_signature,csrf:<?=json_encode($_SESSION['admin_order_csrf']??'')?>})});const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.error||'Verification failed');location.href='order.php?status=paid';}catch(e){msg.textContent=e.message+' — Do not pay again until checked.';}},modal:{ondismiss:function(){msg.textContent='Payment not confirmed. You can retry or return to bills.';}}};
document.getElementById('pay').onclick=()=>{if(typeof Razorpay==='undefined'){msg.textContent='Razorpay checkout unavailable. Check internet connection.';return;}new Razorpay(options).open();};
</script></body></html>
