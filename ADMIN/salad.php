<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['admin'])) {
    header('Location: adminlogin.php');
    exit;
}
require_once __DIR__ . '/connection.php';

const MENU_CATEGORY = 'Salad';
function esc($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function saladImageUrl($stored): string {
    $filename = basename(trim(str_replace('\\', '/', (string)$stored)));
    if ($filename === '' || $filename === '.' || $filename === '..') return '';
    foreach (['../image/', '../images/'] as $folder) {
        if (is_file(__DIR__ . '/' . $folder . $filename)) return $folder . rawurlencode($filename);
    }
    return '';
}
function saladRedirect(string $message): void {
    header('Location: salad.php?msg=' . rawurlencode($message));
    exit;
}
if (empty($_SESSION['salad_csrf'])) $_SESSION['salad_csrf'] = bin2hex(random_bytes(32));
$error = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['salad_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } elseif (isset($_POST['save'])) {
        $rawId = trim((string)($_POST['id'] ?? ''));
        $id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $itemname = trim((string)($_POST['itemname'] ?? ''));
        $priceInput = trim((string)($_POST['price'] ?? ''));
        $price = filter_var($priceInput, FILTER_VALIDATE_FLOAT);
        $imageName = null;
        if ($id === false) {
            $error = 'Invalid item ID.';
        } elseif ($itemname === '' || mb_strlen($itemname) > 255) {
            $error = 'Enter a valid salad name (maximum 255 characters).';
        } elseif ($price === false || !is_finite((float)$price) || $price < 0 || $price > 99999999) {
            $error = 'Enter a valid non-negative price.';
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed.';
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                $error = 'Image must be 3 MB or smaller.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $error = 'Invalid image upload.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
                    $error = 'Only valid JPG, PNG or WEBP images are allowed.';
                } else {
                    $dir = dirname(__DIR__) . '/image';
                    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                        $error = 'Unable to create image directory.';
                    } else {
                        $imageName = 'salad_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
                        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $imageName)) {
                            $error = 'Unable to save the uploaded image.';
                            $imageName = null;
                        }
                    }
                }
            }
        }
        if ($error === '') {
            try {
                $category = MENU_CATEGORY;
                if ($id === null) {
                    $stmt = $con->prepare('INSERT INTO foodmenu (category, itemname, price, image) VALUES (?, ?, ?, ?)');
                    $imageValue = $imageName ?? '';
                    $stmt->bind_param('ssds', $category, $itemname, $price, $imageValue);
                } elseif ($imageName !== null) {
                    $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, price=?, image=? WHERE id=? AND category=?');
                    $stmt->bind_param('sdsis', $itemname, $price, $imageName, $id, $category);
                } else {
                    $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, price=? WHERE id=? AND category=?');
                    $stmt->bind_param('sdis', $itemname, $price, $id, $category);
                }
                $stmt->execute();
                $stmt->close();
                saladRedirect('saved');
            } catch (mysqli_sql_exception $e) {
                error_log('salad save: ' . $e->getMessage());
                $error = 'Unable to save the item. Check your database connection and table columns.';
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $error = 'Invalid item.';
        } else {
            try {
                $category = MENU_CATEGORY;
                $stmt = $con->prepare('DELETE FROM foodmenu WHERE id=? AND category=?');
                $stmt->bind_param('is', $id, $category);
                $stmt->execute();
                $stmt->close();
                // Image files are retained to avoid breaking references elsewhere.
                saladRedirect('deleted');
            } catch (mysqli_sql_exception $e) {
                error_log('salad delete: ' . $e->getMessage());
                $error = 'Unable to delete the item.';
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false) {
        $category = MENU_CATEGORY;
        $stmt = $con->prepare('SELECT id, itemname, price, image FROM foodmenu WHERE id=? AND category=? LIMIT 1');
        $stmt->bind_param('is', $id, $category);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}
$showForm = isset($_GET['add']) || ($edit !== null) || (isset($_POST['save']) && $error !== '');
if (isset($_POST['save']) && $error !== '') {
    $edit = ['id' => $_POST['id'] ?? '', 'itemname' => $_POST['itemname'] ?? '', 'price' => $_POST['price'] ?? '', 'image' => ''];
}
$category = MENU_CATEGORY;
$stmt = $con->prepare('SELECT id, itemname, price, image FROM foodmenu WHERE category=? ORDER BY id DESC');
$stmt->bind_param('s', $category);
$stmt->execute();
$items = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Salad Menu | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="header.css">
<link rel="stylesheet" href="pagecss/salad.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <div><span class="eyebrow">HOTEL MIRAMAR / FOOD MENU</span><h1>Salad Menu</h1><p>Manage salad items, prices and food images.</p></div>
        <a class="add-btn" href="salad.php?add=1"><i class="fa-solid fa-plus"></i> Add Salad</a>
    </div>
    <?php if (($_GET['msg'] ?? '') === 'saved'): ?><div class="alert success">Salad item saved successfully.</div><?php endif; ?>
    <?php if (($_GET['msg'] ?? '') === 'deleted'): ?><div class="alert success">Salad item deleted successfully.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>
    <section class="table-card">
        <div class="table-head"><h2><i class="fa-solid fa-utensils"></i> All Salad Items</h2><span class="count"><?= (int)$items->num_rows ?> Items</span></div>
        <div class="table-scroll">
            <table class="food-table">
                <thead><tr><th>Image</th><th>Item Name</th><th>Price</th><th>Actions</th></tr></thead>
                <tbody>
                <?php while ($row = $items->fetch_assoc()): $imageUrl = saladImageUrl($row['image']); ?>
                    <tr>
                        <td><?php if ($imageUrl): ?><img class="food-img" src="<?= esc($imageUrl) ?>" alt="<?= esc($row['itemname']) ?>" loading="lazy"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i><small>No image</small></div><?php endif; ?></td>
                        <td class="item-title"><?= esc($row['itemname']) ?></td>
                        <td class="price-cell">₹ <?= number_format((float)$row['price'], 2) ?></td>
                        <td><div class="action-btns">
                            <a class="update-btn" href="salad.php?edit=<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this salad item?')">
                                <input type="hidden" name="csrf" value="<?= esc($_SESSION['salad_csrf']) ?>">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" name="delete" value="1" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button>
                            </form>
                        </div></td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($items->num_rows === 0): ?><tr><td colspan="4" class="empty-state">No salad items yet. Click Add Salad to create one.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php if ($showForm): ?>
<div class="popup" id="saladModal">
    <div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-heading"><div><span class="eyebrow">FOOD MENU MANAGEMENT</span><h2 id="modalTitle"><?= !empty($edit['id']) ? 'Update' : 'Add' ?> Salad Item</h2></div><a href="salad.php" class="close-btn" aria-label="Close">&times;</a></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= esc($_SESSION['salad_csrf']) ?>">
            <input type="hidden" name="id" value="<?= esc($edit['id'] ?? '') ?>">
            <label for="itemname">Salad Name</label>
            <input id="itemname" type="text" name="itemname" maxlength="255" placeholder="Enter salad name" value="<?= esc($edit['itemname'] ?? '') ?>" required>
            <label for="price">Price (₹)</label>
            <input id="price" type="number" name="price" min="0" max="99999999" step="0.01" placeholder="Enter price" value="<?= esc($edit['price'] ?? '') ?>" required>
            <label for="image">Image <span class="optional">(JPG, PNG, WEBP • max 3 MB)</span></label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <div class="preview-wrap">
                <img id="imagePreview" alt="Selected image preview" hidden>
                <?php if (!empty($edit['image']) && saladImageUrl($edit['image'])): ?><img id="existingImage" src="<?= esc(saladImageUrl($edit['image'])) ?>" alt="Current salad image"><?php endif; ?>
            </div>
            <div class="popup-actions"><a href="salad.php" class="cancel-btn">Cancel</a><button type="submit" name="save" value="1" class="save-btn"><i class="fa-solid fa-check"></i> Save Item</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(() => {
  const base = 'salad.php';
  let busy = false;
  let previewUrl = null;
  function closeModal() {
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
    document.getElementById('saladModal')?.remove();
  }
  function showError(message, inModal = false) {
    const host = inModal ? document.querySelector('#saladModal .popup-box') : document.querySelector('.main-content');
    if (!host) { alert(message); return; }
    host.querySelector('.ajax-error')?.remove();
    const div = document.createElement('div');
    div.className = 'alert error ajax-error';
    div.textContent = message;
    host.prepend(div);
  }
  if (location.search) history.replaceState(history.state, '', base);
  document.addEventListener('click', async (event) => {
    const link = event.target.closest('a[href]');
    if (!link) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !url.pathname.endsWith('/salad.php')) return;
    if (link.matches('.close-btn, .cancel-btn') && link.closest('#saladModal')) {
      event.preventDefault(); closeModal(); return;
    }
    if (!link.matches('.add-btn, .update-btn')) return;
    event.preventDefault();
    if (busy) return;
    busy = true;
    try {
      const response = await fetch(url.href, {credentials:'same-origin', cache:'no-store'});
      if (response.redirected && new URL(response.url).pathname.endsWith('/adminlogin.php')) { location.assign(response.url); return; }
      if (!response.ok) throw new Error('Unable to open the form.');
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      const modal = doc.getElementById('saladModal');
      if (!modal) throw new Error('Form could not be loaded. Please refresh the page.');
      closeModal();
      document.body.appendChild(document.importNode(modal, true));
      document.querySelector('#saladModal input:not([type=hidden])')?.focus();
    } catch (error) { showError(error.message); }
    finally { busy = false; }
  });
  document.addEventListener('change', (event) => {
    if (!event.target.matches('#saladModal #image')) return;
    const preview = document.querySelector('#saladModal #imagePreview');
    const existing = document.querySelector('#saladModal #existingImage');
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
    const file = event.target.files?.[0];
    if (!file) { preview.hidden = true; if (existing) existing.style.display = ''; return; }
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.hidden = false;
    if (existing) existing.style.display = 'none';
  });
  document.addEventListener('submit', async (event) => {
    if (event.defaultPrevented) return; // Respect cancelled inline Delete confirmation.
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || (!form.closest('.main-content') && !form.closest('#saladModal'))) return;
    event.preventDefault();
    if (busy) return;
    busy = true;
    const button = event.submitter;
    if (button) button.disabled = true;
    try {
      const data = new FormData(form);
      if (button?.name) data.set(button.name, button.value);
      const response = await fetch(base, {method:'POST', body:data, credentials:'same-origin', cache:'no-store'});
      if (response.redirected && new URL(response.url).pathname.endsWith('/adminlogin.php')) { location.assign(response.url); return; }
      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const errorText = doc.querySelector('.alert.error')?.textContent?.trim();
      if (!response.ok || errorText || !response.redirected) {
        throw new Error(errorText || (response.ok ? 'Could not save changes. Please try again.' : 'Request failed (' + response.status + ').'));
      }
      // Refresh current list without adding a new browser history entry.
      location.reload();
    } catch (error) {
      showError(error.message, !!form.closest('#saladModal'));
    } finally {
      busy = false;
      if (button?.isConnected) button.disabled = false;
    }
  });
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
})();
</script>

</body>
</html>
