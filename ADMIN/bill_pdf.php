<?php
if(session_status()===PHP_SESSION_NONE) session_start();
if(empty($_SESSION['admin'])){header('Location: adminlogin.php');exit;}
require_once __DIR__.'/connection.php';
require_once __DIR__.'/payment_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$con->set_charset('utf8mb4');
date_default_timezone_set('Asia/Kolkata');
payDb($con);
$id=(int)($_GET['order_id']??0);
$o=payOrder($con,$id);
if(!$o||$o['status']!=='paid'){http_response_code(404);exit('Paid bill not found.');}
$s=$con->prepare("SELECT customer_name,customer_phone,COALESCE(actual_method,CASE WHEN method='upi' THEN 'online' ELSE method END) AS method,paid_at FROM restaurant_order_payments WHERE order_id=?");
$s->bind_param('i',$id);$s->execute();$p=$s->get_result()->fetch_assoc();$s->close();
$s=$con->prepare('SELECT item_name,unit_price,quantity FROM restaurant_order_items WHERE order_id=? ORDER BY id');
$s->bind_param('i',$id);$s->execute();$items=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
$receipt='HM-'.str_pad((string)$id,6,'0',STR_PAD_LEFT);
$paidAt=$p['paid_at']??$o['closed_at']??'';
$paidDate=$paidAt && strtotime($paidAt)!==false ? date('d M Y, h:i A',strtotime($paidAt)) : '—';
$total=number_format((float)$o['subtotal'],2);
$method=strtoupper((string)($p['method']??'Not recorded'));
$autoload=__DIR__.'/vendor/autoload.php';
if(is_file($autoload)) require_once $autoload;
$hasPdf=class_exists('Dompdf\\Dompdf');
ob_start();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title><?=payEsc($receipt)?></title>
<style>
@page{margin:32px 36px 36px;}
*{box-sizing:border-box;}
body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#252525;margin:0;background:#fff;}
.receipt{max-width:760px;margin:0 auto;}
.brand{background:#181818;color:#d4af67;text-align:center;padding:24px 15px;border-bottom:4px solid #d4af67;}
.logo{font-family:DejaVu Serif,serif;font-size:29px;border:2px solid #d4af67;border-radius:50%;width:48px;height:48px;line-height:44px;margin:0 auto 10px;}
.brand h1{font-size:25px;letter-spacing:3px;margin:0 0 7px;}
.tagline{font-size:9px;letter-spacing:1px;color:#ead9b8;}
table{width:100%;border-collapse:collapse;}
.heading td{padding:20px 0 14px;border-bottom:1px solid #d4af67;vertical-align:middle;}
h2{font-size:19px;margin:0 0 5px;}.muted{color:#686868;font-size:10px;}
.paid{background:#e8f5eb;color:#236b3a;font-weight:bold;padding:8px 14px;border:1px solid #b5d7bc;}
.details td{width:50%;vertical-align:top;padding:17px 8px 17px 0;line-height:1.8;overflow-wrap:break-word;}
.label{color:#947033;font-size:9px;font-weight:bold;letter-spacing:1px;}
.customer{font-size:14px;font-weight:bold;}
.items{table-layout:fixed;margin:4px 0 18px;}
.items th{background:#222;color:#fff;text-align:left;padding:11px 8px;font-size:9px;}
.items td{padding:11px 8px;border-bottom:1px solid #e8e3d9;overflow-wrap:break-word;vertical-align:top;}
.items tr:nth-child(even) td{background:#f8f6f1;}
.items .num{text-align:right;}.items .qty{text-align:center;}
.items thead{display:table-header-group;} .items tr{page-break-inside:avoid;}
.summary{page-break-inside:avoid;}.summary td{padding:9px 12px;}.right{text-align:right;}
.total td{background:#f5eddb;border-top:2px solid #d4af67;border-bottom:1px solid #d4af67;}
.total-label{font-size:12px;font-weight:bold;color:#74551d;}.total-value{font-size:22px;font-weight:bold;}
.balance{color:#236b3a;font-weight:bold;text-align:right;padding:12px 0;}
.footer{text-align:center;border-top:1px solid #d4af67;margin-top:20px;padding:20px 8px;page-break-inside:avoid;line-height:1.8;}
.thanks{font-family:DejaVu Serif,serif;font-size:16px;font-style:italic;color:#947033;}
.no-print{text-align:center;margin:20px;}button{background:#181818;color:#fff;border:0;padding:12px 24px;cursor:pointer;border-radius:5px;}
@media screen{body{padding:24px;background:#eee;}.receipt{background:#fff;padding:24px;}}
@media print{.no-print{display:none;}body{padding:0;}}
</style></head><body><div class="receipt">
<div class="brand"><div class="logo">M</div><h1>HOTEL MIRAMAR</h1><div class="tagline">DINING &bull; EXPERIENCE &bull; HOSPITALITY</div></div>
<table class="heading"><tr><td><h2>PAYMENT RECEIPT</h2><span class="muted">Receipt No: <?=payEsc($receipt)?></span></td><td class="right"><span class="paid">PAID</span></td></tr></table>
<table class="details"><tr><td><div class="label">BILLED TO</div><div class="customer"><?=payEsc($p['customer_name']??$o['customer_name'])?></div><div>Mobile: <?=payEsc($p['customer_phone']??'—')?></div><div class="muted"><?=payEsc($paidDate)?></div></td><td><div class="label">ORDER DETAILS</div><div>Table No: <strong><?=payEsc($o['table_number'])?></strong></div><div>Waiter: <?=payEsc($o['waiter_name'])?></div><div>Payment: <strong><?=payEsc($method)?></strong></div></td></tr></table>
<table class="items"><thead><tr><th style="width:43%">ITEM DESCRIPTION</th><th class="qty" style="width:10%">QTY</th><th class="num" style="width:22%">RATE (Rs.)</th><th class="num" style="width:25%">AMOUNT (Rs.)</th></tr></thead><tbody>
<?php foreach($items as $i): ?><tr><td><?=payEsc($i['item_name'])?></td><td class="qty"><?=(int)$i['quantity']?></td><td class="num"><?=number_format((float)$i['unit_price'],2)?></td><td class="num"><?=number_format((float)$i['unit_price']*(int)$i['quantity'],2)?></td></tr><?php endforeach; ?>
</tbody></table>
<div class="summary"><table><tr><td>Subtotal</td><td class="right">Rs. <?=$total?></td></tr><tr><td>Advance adjustment</td><td class="right">Rs. <?=number_format((float)$o['advance_deduction'],2)?></td></tr><tr class="total"><td><div class="total-label">TOTAL PAID</div><div class="muted">Payment successfully completed</div></td><td class="right total-value">Rs. <?=number_format(payDue($o),2)?></td></tr></table><div class="balance">Outstanding Balance: Rs. 0.00</div></div>
<div class="footer"><div class="thanks">Thank You for Dining With Us!</div><div>We look forward to welcoming you again.</div><div>Hotel Miramar &bull; Chikhli, Gujarat</div><div class="muted">Computer-generated payment receipt</div></div>
<?php if(!$hasPdf): ?><div class="no-print"><button onclick="window.print()">Print / Save as PDF</button></div><?php endif; ?>
</div></body></html>
<?php
$html=ob_get_clean();
header('Cache-Control: private, no-store');
if($hasPdf){
 $pdf=new \Dompdf\Dompdf(['isRemoteEnabled'=>false]);
 $pdf->loadHtml($html,'UTF-8');$pdf->setPaper('A4','portrait');$pdf->render();
 $pdf->stream('Miramar-Bill-'.$id.'.pdf',['Attachment'=>true]);exit;
}
header('Content-Type: text/html; charset=utf-8');echo $html;
