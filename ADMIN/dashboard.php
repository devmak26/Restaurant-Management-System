<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/connection.php';
date_default_timezone_set('Asia/Kolkata');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
$con->set_charset('utf8mb4');
function de($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function normalizedDate($raw): ?string {
    $raw = trim((string)$raw);
    foreach (['!Y-m-d', '!Y-m-d H:i:s', '!d-m-Y', '!d/m/Y', '!Y/m/d'] as $format) {
        $d = DateTimeImmutable::createFromFormat($format, $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if ($d && (!$errors || (!$errors['warning_count'] && !$errors['error_count']))) return $d->format('Y-m-d');
    }
    return null;
}
function normalizedTime($raw): ?string {
    $raw = strtoupper(trim((string)$raw));
    foreach (['!H:i:s', '!H:i', '!h:i A', '!g:i A'] as $format) {
        $d = DateTimeImmutable::createFromFormat($format, $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if ($d && (!$errors || (!$errors['warning_count'] && !$errors['error_count']))) return $d->format('H:i:s');
    }
    return null;
}
$today = date('Y-m-d'); $current = date('Y-m-d H:i:s');
$allCount = 0; $todayCount = 0; $upcomingCount = 0; $managerCount = 0; $customerCount = 0;
$rows = []; $todayRows = []; $upcomingRows = []; $error = ''; $invalidDates = 0;
try {
    $result = $con->query('SELECT `id`,`table_id`,`name`,`phone`,`bookingdate`,`bookingtime`,`guests`,`status` FROM `booking`');
    while ($b = $result->fetch_assoc()) {
        $customerCount++;
        $date = normalizedDate($b['bookingdate']);
        if (!$date) { $invalidDates++; continue; }
        $time = normalizedTime($b['bookingtime']);
        $status = trim((string)($b['status'] ?? ''));
        $rows[] = ['source'=>'Customer', 'table'=>(string)$b['table_id'], 'name'=>$b['name'], 'phone'=>$b['phone'], 'date'=>$date, 'time'=>$time, 'guests'=>$b['guests'], 'status'=>$status !== '' ? $status : 'Booked', 'active'=>!in_array(strtolower($status), ['cancelled','canceled'], true)];
    }
    // Manager bookings are saved in a separate table by the existing booking.php.
    $exists = $con->query("SHOW TABLES LIKE 'manager_table_reservations'");
    if ($exists && $exists->num_rows > 0) {
        $result = $con->query('SELECT `id`,`table_key`,`booking_date`,`booking_time`,`duration_minutes` FROM `manager_table_reservations`');
        while ($b = $result->fetch_assoc()) {
            $managerCount++;
            $date = normalizedDate($b['booking_date']);
            if (!$date) { $invalidDates++; continue; }
            $rows[] = ['source'=>'Manager', 'table'=>$b['table_key'], 'name'=>'Manager reservation', 'phone'=>'', 'date'=>$date, 'time'=>normalizedTime($b['booking_time']), 'guests'=>'—', 'status'=>'Reserved', 'active'=>true];
        }
    }
    foreach ($rows as $r) {
        if (!$r['active']) continue;
        if ($r['date'] === $today) { $todayCount++; $todayRows[] = $r; }
        if ($r['date'].' '.($r['time'] ?? '00:00:00') >= $current) { $upcomingCount++; $upcomingRows[] = $r; }
    }
    usort($todayRows, static fn($a,$b)=>strcmp($a['time'] ?? '', $b['time'] ?? ''));
    usort($upcomingRows, static fn($a,$b)=>strcmp($a['date'].' '.$a['time'], $b['date'].' '.$b['time']));
} catch (Throwable $e) {
    error_log('Dashboard booking error: '.$e->getMessage());
    $error = 'Could not load booking data. Check the database connection and tables.';
}
$allCount = $customerCount + $managerCount;
$next = $upcomingRows[0] ?? null;
$display = $todayRows;
$displayTitle = "Today's Reservations";
$manager = (string)($_SESSION['admin'] ?? 'Manager');
$managerLabel = filter_var($manager, FILTER_VALIDATE_EMAIL) ? explode('@', $manager)[0] : $manager;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard | Hotel Miramar</title>
<link rel="stylesheet" href="pagecss/dashboard.css?v=7">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content miramar-dashboard">
  <section class="dash-hero">
    <div class="dash-hero-copy">
      <span class="dash-kicker">HOTEL MIRAMAR · RESTAURANT MANAGEMENT</span>
      <h1>Welcome back, <span><?= de(ucfirst($managerLabel)) ?></span></h1>
      <p>Customer and manager table reservations in one place.</p>
      <div class="dash-hero-meta">
        <span><i class="fa-regular fa-calendar"></i> <?= de(date('l, d F Y')) ?></span>
        <span><i class="fa-regular fa-clock"></i> India Standard Time</span>
      </div>
    </div>
  </section>
  <?php if ($error): ?><div class="dash-warning" role="alert"><?= de($error) ?></div><?php endif; ?>
  <?php if ($invalidDates): ?><div class="dash-warning" role="status"><?= (int)$invalidDates ?> booking(s) have an unrecognized date and are excluded from date counts.</div><?php endif; ?>
  <div class="dash-content-grid">
    <section class="dash-panel reservations-panel">
      <div class="dash-panel-head">
        <div>
          <span class="section-eyebrow">RESERVATION ACTIVITY</span>
          <h2>Today's Reservations</h2>
          <p>Customer and manager bookings together</p>
        </div>
        <span class="dash-count"><?= count($display) ?> shown</span>
      </div>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead><tr><th>Guest / Source</th><th>Table</th><th>Date</th><th>Time</th><th>Guests</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (!$display): ?>
            <tr><td colspan="6" class="dash-empty">No reservations for today.</td></tr>
          <?php else: foreach ($display as $b): ?>
            <tr>
              <td><div class="guest-cell"><span class="guest-avatar"><i class="fa-regular fa-user"></i></span><div><strong><?= de($b['name']) ?></strong><small><?= de($b['source']) ?><?= $b['phone'] ? ' · '.de($b['phone']) : '' ?></small></div></div></td>
              <td><?= de($b['table']) ?></td>
              <td><?= de(date('d M Y', strtotime($b['date']))) ?></td>
              <td><?= $b['time'] ? de(date('h:i A', strtotime($b['time']))) : '—' ?></td>
              <td><?= de($b['guests']) ?></td>
              <td><span class="dash-status"><?= de($b['status']) ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
    <aside class="dash-panel summary-panel">
      <div class="side-panel-heading">
        <span class="section-eyebrow">DAILY OVERVIEW</span>
        <h2>Today's Snapshot</h2>
      </div>
      <div class="snapshot-row"><span>Bookings today</span><strong><?= number_format($todayCount) ?></strong></div>
      <div class="snapshot-row"><span>Customer bookings (all time)</span><strong><?= number_format($customerCount) ?></strong></div>
      <div class="snapshot-row"><span>Manager reservations (all time)</span><strong><?= number_format($managerCount) ?></strong></div>
      <div class="snapshot-row"><span>Total records</span><strong><?= number_format($allCount) ?></strong></div>
    </aside>
  </div>
</main>
<script>window.addEventListener('pageshow', function(e) { if (e.persisted) location.reload(); });</script>
</body>
</html>
