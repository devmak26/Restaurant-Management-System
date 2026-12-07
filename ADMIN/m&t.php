<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
if (empty($_SESSION['admin'])) {
    if ($isAjax) { http_response_code(401); header('Content-Type: text/plain; charset=utf-8'); exit('Admin session expired. Please log in again.'); }
    header('Location: adminlogin.php'); exit;
}
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['timeline_csrf'])) $_SESSION['timeline_csrf'] = bin2hex(random_bytes(32));
$error = '';
$old = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['timeline_csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Invalid request token. Refresh the page and try again.');
        }
        $action = (string)($_POST['action'] ?? '');
        $idInput = (string)($_POST['id'] ?? '');
        $id = $idInput === '' ? null : filter_var($idInput, FILTER_VALIDATE_INT);
        if ($idInput !== '' && (!$id || $id < 1)) throw new RuntimeException('Invalid timeline ID.');
        if ($action === 'delete') {
            if (!$id) throw new RuntimeException('Invalid timeline ID.');
            $stmt = $con->prepare('DELETE FROM timeline WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        } elseif ($action === 'save') {
            $year = trim((string)($_POST['year'] ?? ''));
            $eventTitle = trim((string)($_POST['event_title'] ?? ''));
            $testimonial = trim((string)($_POST['testimonial'] ?? ''));
            $personName = trim((string)($_POST['person_name'] ?? ''));
            $old = ['id'=>$idInput, 'year'=>$year, 'event_title'=>$eventTitle, 'testimonial'=>$testimonial, 'person_name'=>$personName];
            if (!preg_match('/^[0-9]{4}$/', $year)) throw new RuntimeException('Enter a valid four-digit year.');
            if ($eventTitle === '' || mb_strlen($eventTitle) > 255) throw new RuntimeException('Enter a valid event title (maximum 255 characters).');
            if ($testimonial === '') throw new RuntimeException('Enter a testimonial or description.');
            if ($personName === '' || mb_strlen($personName) > 255) throw new RuntimeException('Enter a valid person name (maximum 255 characters).');
            if ($id) {
                $stmt = $con->prepare('UPDATE timeline SET year=?, event_title=?, testimonial=?, person_name=? WHERE id=?');
                $stmt->bind_param('ssssi', $year, $eventTitle, $testimonial, $personName, $id);
            } else {
                $stmt = $con->prepare('INSERT INTO timeline (year, event_title, testimonial, person_name) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $year, $eventTitle, $testimonial, $personName);
            }
            $stmt->execute();
            $stmt->close();
        } else throw new RuntimeException('Invalid action.');
        if ($isAjax) { header('Content-Type: text/plain; charset=utf-8'); exit('OK'); }
        header('Location: m&t.php?success=1', true, 303); exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        if ($isAjax) { http_response_code(422); header('Content-Type: text/plain; charset=utf-8'); exit($error); }
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId && $editId > 0) {
        $stmt = $con->prepare('SELECT id, year, event_title, testimonial, person_name FROM timeline WHERE id=?');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}
if ($old !== null) $edit = $old;
$items = $con->query('SELECT id, year, event_title, testimonial, person_name FROM timeline ORDER BY year DESC, id DESC');
$showPopup = isset($_GET['add']) || $edit !== null || $error !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Timeline | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="pagecss/m&amp;t.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <div><span class="eyebrow">HOTEL MIRAMAR / CONTENT MANAGEMENT</span><h1>Timeline Management</h1><p>Manage milestones, testimonials and people featured on your website.</p></div>
        <a href="m&amp;t.php?add=1" class="add-btn"><i class="fa-solid fa-plus"></i> Add Timeline</a>
    </div>
    <?php if ($error !== ''): ?><div class="alert error"><i class="fa-solid fa-circle-exclamation"></i> <?= h($error) ?></div><?php endif; ?>
    <?php if (isset($_GET['success'])): ?><div class="alert success"><i class="fa-solid fa-circle-check"></i> Changes saved successfully.</div><?php endif; ?>
    <section class="table-card">
        <div class="table-head"><h2><i class="fa-solid fa-clock-rotate-left"></i> All Timeline Entries</h2><span class="count"><?= (int)$items->num_rows ?> items</span></div>
        <div class="table-scroll"><table class="food-table">
            <thead><tr><th>Year</th><th>Event Title</th><th>Testimonial / Description</th><th>Person Name</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($row = $items->fetch_assoc()): ?>
                <tr>
                    <td><span class="year-tag"><?= h($row['year']) ?></span></td>
                    <td class="item-title"><?= h($row['event_title']) ?></td>
                    <td class="description-cell"><?= nl2br(h($row['testimonial'])) ?></td>
                    <td class="person-cell"><?= h($row['person_name']) ?></td>
                    <td><div class="action-btns">
                        <a class="update-btn" href="m&amp;t.php?edit=<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this timeline entry?');">
                            <input type="hidden" name="csrf" value="<?= h($_SESSION['timeline_csrf']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button>
                        </form>
                    </div></td>
                </tr>
            <?php endwhile; ?>
            <?php if ($items->num_rows === 0): ?><tr><td class="empty-state" colspan="5">No timeline entries yet. Click “Add Timeline” to create one.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
</main>
<?php if ($showPopup): ?>
<div class="popup" id="timelineModal">
    <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-heading"><div><span class="eyebrow">HOTEL MIRAMAR / CONTENT MANAGEMENT</span><h3 id="modalTitle"><?= !empty($edit['id']) ? 'Update' : 'Add' ?> Timeline</h3></div><a href="m&amp;t.php" class="close-btn" aria-label="Close"><i class="fa-solid fa-xmark"></i></a></div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['timeline_csrf']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
            <label for="year">Year</label>
            <input type="text" id="year" name="year" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="e.g. 2023" value="<?= h($edit['year'] ?? '') ?>" required>
            <label for="event_title">Event Title</label>
            <input type="text" id="event_title" name="event_title" maxlength="255" placeholder="Enter event title" value="<?= h($edit['event_title'] ?? '') ?>" required>
            <label for="testimonial">Testimonial / Description</label>
            <textarea id="testimonial" name="testimonial" rows="4" placeholder="Write about the milestone or testimonial" required><?= h($edit['testimonial'] ?? '') ?></textarea>
            <label for="person_name">Person Name</label>
            <input type="text" id="person_name" name="person_name" maxlength="255" placeholder="Enter person name" value="<?= h($edit['person_name'] ?? '') ?>" required>
            <div class="popup-actions"><a href="m&amp;t.php" class="cancel-btn">Cancel</a><button type="submit" class="save-btn"><i class="fa-solid fa-check"></i> Save Timeline</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
(function () {
    const cleanUrl = new URL('m&t.php', window.location.href);
    if (new URLSearchParams(window.location.search).has('success')) {
        window.history.replaceState(window.history.state, '', cleanUrl.href);
    }
    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== cleanUrl.pathname) return;
        if (!(url.searchParams.has('add') || url.searchParams.has('edit') || link.classList.contains('close-btn') || link.classList.contains('cancel-btn'))) return;
        event.preventDefault();
        window.location.replace(url.href);
    });
    document.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.closest('main.main-content, #timelineModal')) return;
        if (event.defaultPrevented) return;
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        try {
            const response = await fetch(cleanUrl.href, {
                method: 'POST', body: new FormData(form),
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin', cache: 'no-store', redirect: 'follow'
            });
            const message = (await response.text()).trim();
            if (response.status === 401) { window.location.replace('adminlogin.php'); return; }
            if (!response.ok || message !== 'OK') {
                throw new Error(message && message.length < 300 && !message.startsWith('<') ? message : 'Unable to save changes. Check your PHP error log.');
            }
            window.location.replace(cleanUrl.href);
        } catch (error) {
            alert(error.message || 'Unable to complete the request.');
            if (button) button.disabled = false;
        }
    });
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
})();
</script>
</body>
</html>
