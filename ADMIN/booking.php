<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
require_once __DIR__ . '/connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$con->set_charset('utf8mb4');
date_default_timezone_set('Asia/Kolkata');
function esc($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function displayTime($v): string { $t = strtotime((string)$v); return $t === false ? '—' : date('h:i A', $t); }
$selectedDate = (string)($_GET['date'] ?? date('Y-m-d'));
$validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $selectedDate);
if (!$validDate || $validDate->format('Y-m-d') !== $selectedDate) $selectedDate = date('Y-m-d');
$error = '';
$tables = []; $customerBookings = []; $walkins = []; $tableStatus = [];
try {
    $res = $con->query('SELECT id, table_number, capacity FROM tables_list ORDER BY id');
    $tables = $res->fetch_all(MYSQLI_ASSOC);

    $stmt = $con->prepare("SELECT id, table_id, name, email, phone, bookingdate, bookingtime, guests, status FROM booking WHERE bookingdate=? AND LOWER(TRIM(status)) NOT IN ('cancelled','canceled','rejected','deleted') ORDER BY bookingtime, id");
    $stmt->bind_param('s', $selectedDate);
    $stmt->execute();
    $customerBookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // A walk-in is in service ONLY when its open order contains at least one item.
    // Empty draft orders do not occupy a table or appear in this list.
    // When viewing today, also include open orders started on an earlier date.
    $sql = "SELECT o.id, o.table_id, o.created_at, o.status,
                   t.table_number, w.name AS waiter_name
            FROM restaurant_orders o
            JOIN tables_list t ON t.id = o.table_id
            LEFT JOIN waiters w ON w.id = o.waiter_id
            WHERE o.order_type = 'walkin'
              AND o.status = 'open'
              AND EXISTS (
                  SELECT 1 FROM restaurant_order_items i
                  WHERE i.order_id = o.id AND i.quantity > 0
              )
              AND (DATE(o.created_at) = ? OR (? = CURDATE() AND DATE(o.created_at) < ?))
            ORDER BY o.created_at DESC, o.id DESC";
    $stmt = $con->prepare($sql);
    $stmt->bind_param('sss', $selectedDate, $selectedDate, $selectedDate);
    $stmt->execute();
    $walkins = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($walkins as $w) $tableStatus[(int)$w['table_id']]['walkin'] = $w;
    foreach ($customerBookings as $b) $tableStatus[(int)$b['table_id']]['bookings'][] = $b;
} catch (Throwable $ex) {
    error_log('Admin booking page: ' . $ex->getMessage());
    $error = 'Could not load bookings. Please check that the restaurant order tables are installed.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Booking Management | Hotel Miramar</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="pagecss/booking.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
  <div class="page-heading"><div><span class="eyebrow">HOTEL MIRAMAR / RESERVATION MANAGEMENT</span><h1>Booking Management</h1><p>Customer reservations and currently active waiter walk-in tables.</p></div></div>
  <?php if ($error): ?><div class="alert error"><?=esc($error)?></div><?php endif; ?>
  <div class="stats">
    <div class="stat"><span>Customer Bookings</span><strong><?=count($customerBookings)?></strong></div>
    <div class="stat"><span>Active Walk-ins</span><strong><?=count($walkins)?></strong></div>
    <div class="stat"><span>Total Tables</span><strong><?=count($tables)?></strong></div>
  </div>
  <form method="get" class="filter"><label for="date">View date</label><input id="date" type="date" name="date" value="<?=esc($selectedDate)?>"><button type="submit">Show Bookings</button></form>
  <section class="table-card">
    <div class="table-head"><h2><i class="fa-solid fa-chair"></i> Table Overview</h2><span class="count"><?=count($tables)?> tables</span></div>
    <div class="table-scroll"><table class="food-table"><thead><tr><th>Table</th><th>Status</th><th>Booking / Service Time</th></tr></thead><tbody>
    <?php foreach ($tables as $t):
      $tid = (int)$t['id']; $state = $tableStatus[$tid] ?? []; $details = [];
      if (!empty($state['walkin'])) $details[] = 'Walk-in since ' . displayTime($state['walkin']['created_at']);
      foreach ($state['bookings'] ?? [] as $b) $details[] = 'Customer booking at ' . displayTime($b['bookingtime']);
      $hasRecords = !empty($details);
    ?>
      <tr><td class="item-title"><?=esc($t['table_number'])?></td><td><span class="status <?=$hasRecords?'reserved':'available'?>"><?=$hasRecords?'Booking / Walk-in recorded':'No active walk-in or customer booking'?></span></td><td><?=$hasRecords?esc(implode(' • ', $details)):'—'?></td></tr>
    <?php endforeach; ?>
    <?php if (!$tables): ?><tr><td colspan="3" class="empty-state">No tables found.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <section class="table-card">
    <div class="table-head"><h2><i class="fa-solid fa-calendar-check"></i> Customer Bookings</h2><span class="count"><?=count($customerBookings)?> bookings</span></div>
    <div class="table-scroll"><table class="food-table"><thead><tr><th>Table</th><th>Name</th><th>Email</th><th>Phone</th><th>Guests</th><th>Time</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($customerBookings as $b): ?>
      <tr><td><?=esc($b['table_id'])?></td><td class="item-title"><?=esc($b['name'])?></td><td><?=esc($b['email'])?></td><td><?=esc($b['phone'])?></td><td><?=esc($b['guests'])?></td><td><?=esc(displayTime($b['bookingtime']))?></td><td><?=esc($b['status'])?></td></tr>
    <?php endforeach; ?>
    <?php if (!$customerBookings): ?><tr><td colspan="7" class="empty-state">No customer bookings for this date.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <section class="table-card">
    <div class="table-head"><h2><i class="fa-solid fa-utensils"></i> Waiter Walk-in Bookings</h2><span class="count"><?=count($walkins)?> active</span></div>
    <div class="table-scroll"><table class="food-table">
      <thead><tr><th>Table No.</th><th>Waiter Name</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($walkins as $w): ?>
        <tr><td class="item-title"><?=esc($w['table_number'])?></td><td><?=esc($w['waiter_name'] ?? '—')?></td><td><span class="status reserved">In Service</span></td></tr>
      <?php endforeach; ?>
      <?php if (!$walkins): ?><tr><td colspan="3" class="empty-state">No active walk-in bookings.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</main>
</body>
</html>
