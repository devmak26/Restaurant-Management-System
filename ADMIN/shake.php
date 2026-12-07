<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if (empty($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');
const CATEGORY = 'Shake';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function imagePath($name) {
    $name = trim((string)$name);
    if ($name === '') return '';
    $file = basename(str_replace('\\', '/', $name));
    foreach (['../image/', '../images/'] as $dir) {
        if (is_file(__DIR__ . '/' . $dir . $file)) return $dir . rawurlencode($file);
    }
    return '';
}
if (empty($_SESSION['shake_csrf'])) $_SESSION['shake_csrf'] = bin2hex(random_bytes(32));
$error = '';
$old = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['shake_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        $error = 'Invalid request token. Refresh and try again.';
    } else {
        $uploadedFile = null;
        try {
            $action = (string)($_POST['action'] ?? '');
            $rawId = (string)($_POST['id'] ?? '');
            $id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new RuntimeException('Invalid item ID.');
            if ($action === 'delete') {
                if (!$id) throw new RuntimeException('Invalid item.');
                $stmt = $con->prepare('DELETE FROM foodmenu WHERE id=? AND category=?');
                $cat = CATEGORY;
                $stmt->bind_param('is', $id, $cat);
                $stmt->execute();
            } elseif ($action === 'save') {
                $name = trim((string)($_POST['itemname'] ?? ''));
                $pshakeInput = trim((string)($_POST['pshake'] ?? ''));
                $old = ['id' => $rawId, 'itemname' => $name, 'pshake' => $pshakeInput, 'image' => ''];
                if ($name === '' || mb_strlen($name) > 200) throw new RuntimeException('Enter a valid item name.');
                if (!is_numeric($pshakeInput) || !is_finite((float)$pshakeInput) || (float)$pshakeInput < 0 || (float)$pshakeInput > 99999999) throw new RuntimeException('Enter a valid pshake.');
                $pshake = (float)$pshakeInput;
                $img = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $file = $_FILES['image'];
                    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed.');
                    if ($file['size'] <= 0 || $file['size'] > 3 * 1024 * 1024) throw new RuntimeException('Image must be 3 MB or less.');
                    if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Invalid uploaded file.');
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                    $ext = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'][$mime] ?? null;
                    if (!$ext || @getimagesize($file['tmp_name']) === false) throw new RuntimeException('Only valid JPG, PNG and WEBP images are allowed.');
                    $folder = __DIR__ . '/../image';
                    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) throw new RuntimeException('Cannot create image directory.');
                    $img = 'shake_' . bin2hex(random_bytes(12)) . '.' . $ext;
                    $uploadedFile = $folder . '/' . $img;
                    if (!move_uploaded_file($file['tmp_name'], $uploadedFile)) throw new RuntimeException('Could not save image.');
                }
                $cat = CATEGORY;
                if ($id) {
                    if ($img !== null) {
                        $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, pshake=?, image=? WHERE id=? AND category=?');
                        $stmt->bind_param('sdsis', $name, $pshake, $img, $id, $cat);
                    } else {
                        $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, pshake=? WHERE id=? AND category=?');
                        $stmt->bind_param('sdis', $name, $pshake, $id, $cat);
                    }
                } else {
                    $img = $img ?? '';
                    $stmt = $con->prepare('INSERT INTO foodmenu (category,itemname,pshake,image) VALUES (?,?,?,?)');
                    $stmt->bind_param('ssds', $cat, $name, $pshake, $img);
                }
                $stmt->execute();
            } else throw new RuntimeException('Invalid action.');
            header('Location: shake.php?success=1');
            exit;
        } catch (Throwable $ex) {
            if ($uploadedFile && is_file($uploadedFile)) @unlink($uploadedFile);
            $error = $ex->getMessage();
        }
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id && $id > 0) {
        $cat = CATEGORY;
        $stmt = $con->prepare('SELECT id,itemname,pshake,image FROM foodmenu WHERE id=? AND category=?');
        $stmt->bind_param('is', $id, $cat);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
    }
}
if ($old !== null) $edit = $old;
$cat = CATEGORY;
$stmt = $con->prepare('SELECT id,itemname,pshake,image FROM foodmenu WHERE category=? ORDER BY id DESC');
$stmt->bind_param('s', $cat);
$stmt->execute();
$items = $stmt->get_result();
$showPopup = isset($_GET['add']) || $edit !== null || ($error !== '' && ($_POST['action'] ?? '') === 'save');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Shake Menu | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="pagecss/shake.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
  <div class="page-heading">
    <div><span class="eyebrow">HOTEL MIRAMAR / MENU MANAGEMENT</span><h1>Shake Menu</h1><p>Manage shake dishes, pshakes and images shown on your website.</p></div>
    <a href="shake.php?add=1" class="add-btn"><i class="fa-solid fa-plus"></i> Add Shake Item</a>
  </div>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <?php if (isset($_GET['success'])): ?><div class="alert success">Changes saved successfully.</div><?php endif; ?>
  <section class="table-card">
    <div class="table-head"><h2><i class="fa-solid fa-utensils"></i> All Shake Items</h2><span class="count"><?= (int)$items->num_rows ?> items</span></div>
    <div class="table-scroll"><table class="food-table">
      <thead><tr><th>Image</th><th>Item Name</th><th>Pshake</th><th>Actions</th></tr></thead>
      <tbody>
      <?php while ($row = $items->fetch_assoc()): ?>
      <tr>
        <td><?php $src = imagePath($row['image']); ?><?php if ($src): ?><img class="food-img" src="<?= e($src) ?>" alt="<?= e($row['itemname']) ?>"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i></div><?php endif; ?></td>
        <td class="item-title"><?= e($row['itemname']) ?></td>
        <td class="pshake">₹ <?= e(number_format((float)$row['pshake'], 2)) ?></td>
        <td><div class="action-btns">
          <a class="update-btn" href="shake.php?edit=<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
          <form method="post" onsubmit="return confirm('Delete this shake item?')"><input type="hidden" name="csrf" value="<?= e($_SESSION['shake_csrf']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button></form>
        </div></td>
      </tr>
      <?php endwhile; ?>
      <?php if ($items->num_rows === 0): ?><tr><td colspan="4" class="empty-state">No shake items yet. Click “Add Shake Item” to create one.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</main>
<?php if ($showPopup): ?>
<div class="popup" id="shakeModal"><div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="modal-heading"><div><span class="eyebrow">HOTEL MIRAMAR / MENU MANAGEMENT</span><h3 id="modalTitle"><?= !empty($edit['id']) ? 'Update' : 'Add' ?> Shake Item</h3></div><a class="close-btn" href="shake.php" aria-label="Close"><i class="fa-solid fa-xmark"></i></a></div>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['shake_csrf']) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
    <label for="itemname">Shake Item Name</label><input id="itemname" name="itemname" type="text" maxlength="200" placeholder="e.g. Chocolate Milkshake" value="<?= e($edit['itemname'] ?? '') ?>" required>
    <label for="pshake">Pshake (₹)</label><input id="pshake" name="pshake" type="number" min="0" max="99999999" step="0.01" placeholder="Enter pshake" value="<?= e($edit['pshake'] ?? '') ?>" required>
    <label for="image">Item Image <span class="optional">(JPG, PNG, WEBP · max 3 MB)</span></label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
    <div class="preview-wrap"><img id="imagePreview" alt="Selected image preview" style="display:none"><?php if ($edit && !empty($edit['image']) && imagePath($edit['image'])): ?><img id="existingImage" src="<?= e(imagePath($edit['image'])) ?>" alt="Current item image"><?php endif; ?></div>
    <div class="popup-actions"><a class="cancel-btn" href="shake.php">Cancel</a><button class="save-btn" type="submit"><i class="fa-solid fa-check"></i> Save Item</button></div>
  </form>
</div></div>
<?php endif; ?>
<script>
(() => {
  const base = 'shake.php';
  let previewUrl = null;
  let busy = false;
  function closeModal() {
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
    document.getElementById('shakeModal')?.remove();
  }
  function showError(message, modal = false) {
    const container = modal ? document.querySelector('#shakeModal .popup-box') : document.querySelector('.main-content');
    if (!container) { alert(message); return; }
    container.querySelector('.js-request-error')?.remove();
    const notice = document.createElement('div');
    notice.className = 'alert error js-request-error';
    notice.textContent = message;
    if (modal) container.insertBefore(notice, container.querySelector('form'));
    else container.prepend(notice);
  }
  async function loadModal(url) {
    if (busy) return;
    busy = true;
    try {
      const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
      if (response.redirected && response.url.includes('adminlogin.php')) { location.assign(response.url); return; }
      if (!response.ok) throw new Error('Unable to open the form.');
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      const modal = doc.getElementById('shakeModal');
      if (!modal) throw new Error('Form not found. Please refresh the page.');
      closeModal();
      document.body.appendChild(document.importNode(modal, true));
      document.querySelector('#shakeModal input[name="itemname"]')?.focus();
    } catch (error) { showError(error.message); }
    finally { busy = false; }
  }
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !url.pathname.endsWith('/shake.php')) return;
    if (link.closest('#shakeModal') && !url.search) {
      event.preventDefault();
      closeModal();
      return;
    }
    if (url.searchParams.has('add') || url.searchParams.has('edit')) {
      event.preventDefault();
      loadModal(url.href);
    }
  });
  document.addEventListener('change', (event) => {
    if (!event.target.matches('#shakeModal #image')) return;
    const preview = document.getElementById('imagePreview');
    const existing = document.getElementById('existingImage');
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
    const file = event.target.files?.[0];
    if (!file) { preview.style.display = 'none'; if (existing) existing.style.display = ''; return; }
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.style.display = 'block';
    if (existing) existing.style.display = 'none';
  });
  document.addEventListener('submit', async (event) => {
    if (event.defaultPrevented || busy) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !(form.closest('#shakeModal') || form.closest('.main-content'))) return;
    event.preventDefault();
    busy = true;
    const submitter = event.submitter;
    const formData = new FormData(form);
    if (submitter?.name) formData.set(submitter.name, submitter.value);
    const buttons = [...form.querySelectorAll('button[type="submit"]')];
    buttons.forEach(button => button.disabled = true);
    try {
      const response = await fetch(base, { method: 'POST', body: formData, credentials: 'same-origin', cache: 'no-store' });
      if (response.redirected && response.url.includes('adminlogin.php')) { location.assign(response.url); return; }
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (!response.ok || !response.redirected) {
        const message = doc.querySelector('.alert.error')?.textContent?.trim() || 'Unable to save changes. Please try again.';
        showError(message, !!form.closest('#shakeModal'));
        return;
      }
      closeModal();
      // Reload current list URL: reload does not add a new history entry.
      location.reload();
    } catch (error) { showError(error.message || 'Network error.', !!form.closest('#shakeModal')); }
    finally { buttons.forEach(button => button.disabled = false); busy = false; }
  });
  // Normalize direct links opened with ?add, ?edit or ?success.
  if (location.search) {
    const params = new URLSearchParams(location.search);
    if (params.has('add') || params.has('edit') || params.has('success')) history.replaceState(history.state, '', base);
  }
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
})();
</script>
</body></html>
