<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
if (empty($_SESSION['admin']) && $isAjax) { http_response_code(401); header('Content-Type: text/plain; charset=utf-8'); exit('Session expired. Please log in again.'); }
if (empty($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');
const CATEGORY = 'Desert';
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
if (empty($_SESSION['desert_csrf'])) $_SESSION['desert_csrf'] = bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['desert_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Invalid request token. Refresh and try again.');
    }
    try {
        $action = $_POST['action'] ?? '';
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'delete') {
            if (!$id || $id < 1) throw new RuntimeException('Invalid item.');
            $stmt = $con->prepare('DELETE FROM foodmenu WHERE id=? AND category=?');
            $cat = CATEGORY;
            $stmt->bind_param('is', $id, $cat);
            $stmt->execute();
        } elseif ($action === 'save') {
            $name = trim((string)($_POST['itemname'] ?? ''));
            $priceInput = trim((string)($_POST['price'] ?? ''));
            if ($name === '' || mb_strlen($name) > 200) throw new RuntimeException('Enter a valid item name.');
            if (!is_numeric($priceInput) || (float)$priceInput < 0 || (float)$priceInput > 99999999) throw new RuntimeException('Enter a valid price.');
            $price = (float)$priceInput;
            $img = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed.');
                if ($_FILES['image']['size'] > 3 * 1024 * 1024) throw new RuntimeException('Image must be 3 MB or less.');
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
                $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
                if (!$ext) throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
                $folder = __DIR__ . '/../image';
                if (!is_dir($folder) && !mkdir($folder, 0755, true)) throw new RuntimeException('Cannot create image directory.');
                $img = 'desert_' . bin2hex(random_bytes(12)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $folder . '/' . $img)) throw new RuntimeException('Could not save image.');
            }
            $cat = CATEGORY;
            if ($id && $id > 0) {
                if ($img !== null) {
                    $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, price=?, image=? WHERE id=? AND category=?');
                    $stmt->bind_param('sdsis', $name, $price, $img, $id, $cat);
                } else {
                    $stmt = $con->prepare('UPDATE foodmenu SET itemname=?, price=? WHERE id=? AND category=?');
                    $stmt->bind_param('sdis', $name, $price, $id, $cat);
                }
            } else {
                $img = $img ?? '';
                $stmt = $con->prepare('INSERT INTO foodmenu (category,itemname,price,image) VALUES (?,?,?,?)');
                $stmt->bind_param('ssds', $cat, $name, $price, $img);
            }
            $stmt->execute();
        } else throw new RuntimeException('Invalid action.');
        if ($isAjax) { http_response_code(204); exit; }
        header('Location: desert.php', true, 303); exit;
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
        if ($isAjax) { http_response_code(400); header('Content-Type: text/plain; charset=utf-8'); exit($error); }
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id && $id > 0) {
        $cat = CATEGORY;
        $stmt = $con->prepare('SELECT id,itemname,price,image FROM foodmenu WHERE id=? AND category=?');
        $stmt->bind_param('is', $id, $cat); $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
    }
}
$cat = CATEGORY;
$stmt = $con->prepare('SELECT id,itemname,price,image FROM foodmenu WHERE category=? ORDER BY id DESC');
$stmt->bind_param('s', $cat); $stmt->execute();
$items = $stmt->get_result();
$showPopup = isset($_GET['add']) || $edit !== null || $error !== ''; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dessert Menu | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="pagecss/desert.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
  <div class="page-heading">
    <div><span class="eyebrow">HOTEL MIRAMAR / MENU MANAGEMENT</span><h1>Dessert Menu</h1><p>Manage dessert items, prices and images shown on your website.</p></div>
    <a href="desert.php" id="openDesertAdd" class="add-btn"><i class="fa-solid fa-plus"></i> Add Dessert Item</a>
  </div>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <?php if (isset($_GET['success'])): ?><div class="alert success">Changes saved successfully.</div><?php endif; ?>
  <section class="table-card">
    <div class="table-head"><h2><i class="fa-solid fa-utensils"></i> All Dessert Items</h2><span class="count"><?= (int)$items->num_rows ?> items</span></div>
    <div class="table-scroll"><table class="food-table">
      <thead><tr><th>Image</th><th>Item Name</th><th>Price</th><th>Actions</th></tr></thead>
      <tbody>
      <?php while ($row = $items->fetch_assoc()): ?>
      <tr>
        <td><?php $src = imagePath($row['image']); ?><?php if ($src): ?><img class="food-img" src="<?= e($src) ?>" alt="<?= e($row['itemname']) ?>"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i></div><?php endif; ?></td>
        <td class="item-title"><?= e($row['itemname']) ?></td>
        <td class="price">₹ <?= e(number_format((float)$row['price'], 2)) ?></td>
        <td><div class="action-btns">
          <a class="update-btn" href="desert.php" data-item="<?= e(json_encode(['id'=>$row['id'], 'itemname'=>$row['itemname'], 'price'=>$row['price'], 'image_url'=>imagePath($row['image'])], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
          <form method="post" onsubmit="return confirm('Delete this desert item?')"><input type="hidden" name="csrf" value="<?= e($_SESSION['desert_csrf']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button></form>
        </div></td>
      </tr>
      <?php endwhile; ?>
      <?php if ($items->num_rows === 0): ?><tr><td colspan="4" class="empty-state">No desert items yet. Click “Add Dessert Item” to create one.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</main>
<div class="popup" id="desertModal" style="display:none"><div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="modal-heading"><div><span class="eyebrow">HOTEL MIRAMAR / MENU MANAGEMENT</span><h3 id="modalTitle">Add Dessert Item</h3></div><a class="close-btn" href="desert.php" aria-label="Close"><i class="fa-solid fa-xmark"></i></a></div>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['desert_csrf']) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
    <label for="itemname">Dessert Item Name</label><input id="itemname" name="itemname" type="text" maxlength="200" placeholder="e.g. Chocolate Milkdesert" value="" required>
    <label for="price">Price (₹)</label><input id="price" name="price" type="number" min="0" max="99999999" step="0.01" placeholder="Enter price" value="" required>
    <label for="image">Item Image <span class="optional">(JPG, PNG, WEBP · max 3 MB)</span></label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
    <div class="preview-wrap"><img id="imagePreview" alt="Selected image preview" style="display:none"></div>
    <div class="popup-actions"><a class="cancel-btn" href="desert.php">Cancel</a><button class="save-btn" type="submit"><i class="fa-solid fa-check"></i> Save Item</button></div>
  </form>
</div></div>
<script>
// All Add/Edit modal interactions remain on the current URL: no history entries.
const desertModal = document.getElementById('desertModal');
const desertForm = desertModal.querySelector('form');
const imageInput = document.getElementById('image');
const preview = document.getElementById('imagePreview');
let previewUrl = null;
function openDesertModal(item) {
  desertForm.reset();
  desertForm.elements['id'].value = item ? item.id : '';
  desertForm.elements['itemname'].value = item ? item.itemname : '';
  desertForm.elements['price'].value = item ? item.price : '';
  document.getElementById('modalTitle').textContent = item ? 'Update Dessert Item' : 'Add Dessert Item';
  if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
  preview.style.display = 'none';
  const old = document.getElementById('desertOldImage');
  if (old) old.remove();
  if (item && item.image_url) {
    const img = document.createElement('img');
    img.id = 'desertOldImage'; img.src = item.image_url; img.alt = 'Current item image';
    desertModal.querySelector('.preview-wrap').appendChild(img);
  }
  desertModal.style.display = 'flex';
}
function closeDesertModal() { desertModal.style.display = 'none'; desertForm.reset(); }
document.getElementById('openDesertAdd').addEventListener('click', event => {
  event.preventDefault(); openDesertModal(null);
});
document.querySelectorAll('.update-btn[data-item]').forEach(link => {
  link.addEventListener('click', event => {
    event.preventDefault(); openDesertModal(JSON.parse(link.dataset.item));
  });
});
document.querySelectorAll('#desertModal .close-btn, #desertModal .cancel-btn').forEach(link => {
  link.addEventListener('click', event => { event.preventDefault(); closeDesertModal(); });
});
imageInput.addEventListener('change', () => {
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  const file = imageInput.files[0];
  if (!file) { preview.style.display = 'none'; return; }
  previewUrl = URL.createObjectURL(file);
  preview.src = previewUrl;
  preview.style.display = 'block';
  const old = document.getElementById('desertOldImage');
  if (old) old.style.display = 'none';
});
// Fetch uses an empty HTTP 204 success response; no JSON parsing or POST history entry.
document.querySelectorAll('form[method="post"]').forEach(form => {
  form.addEventListener('submit', async event => {
    if (event.defaultPrevented) return;
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    if (button) button.disabled = true;
    try {
      const response = await fetch('desert.php', {
        method: 'POST', body: new FormData(form),
        headers: {'X-Requested-With': 'XMLHttpRequest'},
        credentials: 'same-origin', cache: 'no-store'
      });
      if (response.status === 401 || (response.redirected && response.url.includes('adminlogin.php'))) {
        location.replace('adminlogin.php'); return;
      }
      if (response.status !== 204) {
        const message = (await response.text()).replace(/<[^>]*>/g, ' ').trim();
        throw new Error(message.slice(0, 300) || 'Action failed. Check the PHP error log.');
      }
      location.replace('desert.php');
    } catch (error) {
      alert(error.message || 'Request failed.');
      if (button) button.disabled = false;
    }
  });
});
// Clean legacy modal/success query parameters from this history entry.
if (location.search) history.replaceState(null, '', 'desert.php');
window.addEventListener('pageshow', event => {
  if (event.persisted) location.reload();
});
</script>
</body></html>
