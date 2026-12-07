<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if (empty($_SESSION['waiter'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/connection.php';
date_default_timezone_set('Asia/Kolkata');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$con->set_charset('utf8mb4');
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function getWaiter(mysqli $db): array {
 $email=(string)$_SESSION['waiter'];
 $s=$db->prepare('SELECT id,waiter_id,name,email FROM waiters WHERE email=? LIMIT 1');
 $s->bind_param('s',$email); $s->execute(); $r=$s->get_result()->fetch_assoc(); $s->close();
 if (!$r) { http_response_code(403); exit('Waiter account unavailable.'); }
 return $r;
}
function csrfToken(): string {
 if (empty($_SESSION['order_csrf'])) $_SESSION['order_csrf']=bin2hex(random_bytes(24));
 return $_SESSION['order_csrf'];
}
function checkCsrf(): void {
 if (!hash_equals(csrfToken(), (string)($_POST['csrf']??''))) { http_response_code(403); exit('Invalid request token.'); }
}
function flash(string $msg): void { $_SESSION['order_flash']=$msg; }
function takeFlash(): string { $v=(string)($_SESSION['order_flash']??''); unset($_SESSION['order_flash']); return $v; }
function activeOrder(mysqli $db,int $tableId,bool $lock=false): ?array {
 $sql="SELECT * FROM restaurant_orders WHERE table_id=? AND status='open' ORDER BY id DESC LIMIT 1".($lock?' FOR UPDATE':'');
 $s=$db->prepare($sql); $s->bind_param('i',$tableId); $s->execute(); $r=$s->get_result()->fetch_assoc(); $s->close(); return $r?:null;
}
// A draft order does not occupy a table until at least one item exists.
function orderHasItems(mysqli $db,int $orderId): bool {
 $s=$db->prepare('SELECT 1 FROM restaurant_order_items WHERE order_id=? AND quantity>0 LIMIT 1');
 $s->bind_param('i',$orderId); $s->execute(); $found=(bool)$s->get_result()->fetch_row(); $s->close(); return $found;
}
function recalc(mysqli $db,int $orderId): void {
 $s=$db->prepare('UPDATE restaurant_orders SET subtotal=(SELECT COALESCE(SUM(unit_price*quantity),0) FROM restaurant_order_items WHERE order_id=?) WHERE id=?');
 $s->bind_param('ii',$orderId,$orderId); $s->execute(); $s->close();
}
function tableExists(mysqli $db,int $tableId): ?array {
 $s=$db->prepare('SELECT id,table_number,capacity FROM tables_list WHERE id=? LIMIT 1');
 $s->bind_param('i',$tableId);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();return $r?:null;
}
function reservationNow(mysqli $db,int $tableId): bool {
 $releasedAt = null;
 $rs=$db->prepare('SELECT released_at FROM restaurant_table_releases WHERE table_id=? ORDER BY released_at DESC LIMIT 1');
 $rs->bind_param('i',$tableId);$rs->execute();$releaseRow=$rs->get_result()->fetch_assoc();$rs->close();
 if($releaseRow) $releasedAt=$releaseRow['released_at'];
 $now=date('Y-m-d H:i:s'); $date=date('Y-m-d');
 $s=$db->prepare("SELECT id FROM booking WHERE table_id=? AND bookingdate=? AND LOWER(status) NOT IN ('cancelled','canceled','rejected') AND TIMESTAMP(bookingdate,bookingtime)<=? AND DATE_ADD(TIMESTAMP(bookingdate,bookingtime),INTERVAL 90 MINUTE)>? AND (? IS NULL OR TIMESTAMP(bookingdate,bookingtime)>?) LIMIT 1");
 $s->bind_param('isssss',$tableId,$date,$now,$now,$releasedAt,$releasedAt);$s->execute();$exists=(bool)$s->get_result()->fetch_assoc();$s->close();
 if($exists)return true;
 $key=(string)$tableId;
 $s=$db->prepare('SELECT id FROM manager_table_reservations WHERE table_key=? AND booking_date=? AND TIMESTAMP(booking_date,booking_time)<=? AND DATE_ADD(TIMESTAMP(booking_date,booking_time),INTERVAL duration_minutes MINUTE)>? AND (? IS NULL OR TIMESTAMP(booking_date,booking_time)>?) LIMIT 1');
 $s->bind_param('ssssss',$key,$date,$now,$now,$releasedAt,$releasedAt);$s->execute();$exists=(bool)$s->get_result()->fetch_assoc();$s->close();return $exists;
}
