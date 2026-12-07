<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if (empty($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');
function esc($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function imageUrl($stored) {
    $filename = basename(str_replace('\\', '/', trim((string)$stored)));
    if ($filename === '' || $filename === '.' || $filename === '..') return null;
    foreach (['../image/', '../images/'] as $dir) {
        if (is_file(__DIR__ . '/' . $dir . $filename)) return $dir . rawurlencode($filename);
    }
    return null;
}
function redirectDish() { header('Location: dish.php', true, 303); exit; }
if (empty($_SESSION['dish_csrf'])) $_SESSION['dish_csrf'] = bin2hex(random_bytes(32));
$error = '';
$edit = null;
$uploadDir = __DIR__ . '/../image/';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['dish_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Invalid request. Refresh and try again.';
    } elseif (isset($_POST['save'])) {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: null;
        $name = trim((string)($_POST['food_name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($name === '' || $desc === '') {
            $error = 'Please enter a food name and description.';
        } else {
            $filename = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Image upload failed. Please try again.';
                } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                    $error = 'Image must be smaller than 3 MB.';
                } else {
                    $info = @getimagesize($_FILES['image']['tmp_name']);
                    $types = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'];
                    $type = $info[2] ?? null;
                    if (!isset($types[$type])) {
                        $error = 'Only JPG, PNG or WEBP images are allowed.';
                    } elseif (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        $error = 'Image folder could not be created.';
                    } else {
                        $filename = 'dish_' . bin2hex(random_bytes(12)) . '.' . $types[$type];
                        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                            $error = 'Image could not be saved to the image folder.';
                            $filename = null;
                        }
                    }
                }
            }
            if ($error === '') {
                try {
                    if ($id !== null) {
                        if ($filename !== null) {
                            $stmt = $con->prepare('UPDATE food_items SET name=?, description=?, image=? WHERE id=?');
                            $stmt->bind_param('sssi', $name, $desc, $filename, $id);
                        } else {
                            $stmt = $con->prepare('UPDATE food_items SET name=?, description=? WHERE id=?');
                            $stmt->bind_param('ssi', $name, $desc, $id);
                        }
                    } else {
                        $imageValue = $filename ?? '';
                        $stmt = $con->prepare('INSERT INTO food_items (name, description, image) VALUES (?, ?, ?)');
                        $stmt->bind_param('sss', $name, $desc, $imageValue);
                    }
                    $stmt->execute();
                    $stmt->close();
                    redirectDish();
                } catch (Throwable $ex) {
                    $error = 'Could not save the food item.';
                    error_log('Dish save: ' . $ex->getMessage());
                    if ($filename !== null && is_file($uploadDir . $filename)) unlink($uploadDir . $filename);
                }
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$id) $error = 'Invalid item.';
        else {
            try {
                $stmt = $con->prepare('DELETE FROM food_items WHERE id=?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                redirectDish();
            } catch (Throwable $ex) {
                $error = 'Could not delete item.';
                error_log('Dish delete: ' . $ex->getMessage());
            }
        }
    }
}
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($id) {
        $stmt = $con->prepare('SELECT * FROM food_items WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }
}
$showPopup = isset($_GET['add']) || isset($_GET['edit']) || (isset($_POST['save']) && $error !== '');
if (isset($_POST['save']) && $error !== '') {
    $edit = ['id'=>$_POST['id'] ?? '', 'name'=>$_POST['food_name'] ?? '', 'description'=>$_POST['description'] ?? '', 'image'=>''];
}
$rows = $con->query('SELECT id, name, description, image FROM food_items ORDER BY id DESC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dish Management | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="pagecss/dish.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
  <div class="page-heading">
    <div><span class="eyebrow">HOTEL MIRAMAR / MANAGEMENT</span><h1>Dish Management</h1><p>Manage dishes, descriptions and images shown on your website.</p></div>
    <a href="dish.php?add=1" class="add-btn" data-dish-modal="add"><i class="fa-solid fa-plus"></i> Add Item</a>
  </div>
  <?php if ($error): ?><div class="alert error" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <section class="table-panel">
    <div class="panel-heading"><h2><i class="fa-solid fa-utensils"></i> All Dishes</h2><span><?= (int)$rows->num_rows ?> items</span></div>
    <div class="table-scroll"><table class="food-table">
      <thead><tr><th>Image</th><th>Name</th><th>Description</th><th>Actions</th></tr></thead><tbody>
      <?php while ($row = $rows->fetch_assoc()): $url = imageUrl($row['image']); ?>
      <tr>
        <td><?php if ($url): ?><img class="food-img" src="<?= esc($url) ?>" alt="<?= esc($row['name']) ?>" loading="lazy"><?php else: ?><div class="food-img placeholder"><i class="fa-solid fa-image"></i></div><?php endif; ?></td>
        <td class="food-name"><?= esc($row['name']) ?></td><td class="description"><?= esc($row['description']) ?></td>
        <td><div class="action-btns">
          <a class="update-btn" href="dish.php?edit=<?= (int)$row['id'] ?>" data-dish-modal="edit" data-id="<?= (int)$row['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
          <form method="post" onsubmit="return confirm('Delete this item?');">
            <input type="hidden" name="csrf" value="<?= esc($_SESSION['dish_csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button class="delete-btn" type="submit" name="delete" value="1"><i class="fa-solid fa-trash"></i> Delete</button>
          </form>
        </div></td>
      </tr>
      <?php endwhile; ?>
      <?php if ($rows->num_rows === 0): ?><tr><td colspan="4" class="empty">No dishes added yet.</td></tr><?php endif; ?>
      </tbody></table></div>
  </section>
</main>
<div class="popup" id="dishModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle" style="display:none">
  <div class="popup-box">
    <div class="modal-top"><div><span class="eyebrow">DISH MANAGEMENT</span><h2 id="modalTitle">Add New Dish</h2></div><a class="close-modal" href="dish.php" data-close-modal aria-label="Close"><i class="fa-solid fa-xmark"></i></a></div>
    <form method="post" enctype="multipart/form-data" id="dishForm" action="dish.php">
      <input type="hidden" name="csrf" value="<?= esc($_SESSION['dish_csrf']) ?>">
      <input type="hidden" name="id" id="dishId" value="">
      <label for="food_name">Food Name</label><input id="food_name" type="text" name="food_name" maxlength="255" placeholder="Enter food name" required>
      <label for="description">Description</label><textarea id="description" name="description" rows="4" placeholder="Enter description" required></textarea>
      <label for="image">Dish Image <small>(JPG, PNG, WEBP · max 3 MB)</small></label>
      <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
      <div id="existingDishImage"></div>
      <div class="popup-actions"><a href="dish.php" class="cancel-btn" data-close-modal>Cancel</a><button type="submit" name="save" value="1" class="save-btn"><i class="fa-solid fa-check"></i> Save Dish</button></div>
    </form>
  </div>
</div>
<script>
(function () {
    const modal = document.getElementById('dishModal');
    const form = document.getElementById('dishForm');
    const title = document.getElementById('modalTitle');
    const oldImage = document.getElementById('existingDishImage');
    const dishes = <?= json_encode((function() use ($con) { $data=[]; $result=$con->query('SELECT id,name,description,image FROM food_items'); while ($r=$result->fetch_assoc()) { $data[(string)$r['id']] = ['name'=>$r['name'],'description'=>$r['description'],'image'=>imageUrl($r['image'])]; } return $data; })(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    function closeModal() {
        modal.style.display = 'none';
        form.reset();
        oldImage.replaceChildren();
    }
    function openModal(id) {
        form.reset();
        oldImage.replaceChildren();
        document.getElementById('dishId').value = '';
        title.textContent = 'Add New Dish';
        if (id) {
            const item = dishes[String(id)];
            if (!item) return;
            title.textContent = 'Update Dish';
            document.getElementById('dishId').value = id;
            document.getElementById('food_name').value = item.name;
            document.getElementById('description').value = item.description;
            if (item.image) {
                const label = document.createElement('p');
                label.className = 'existing-image';
                label.textContent = 'Current image:';
                const img = document.createElement('img');
                img.className = 'preview-img';
                img.alt = 'Current dish image';
                img.src = item.image;
                oldImage.append(label, img);
            }
        }
        modal.style.display = 'flex';
    }
    document.addEventListener('click', function (event) {
        const link = event.target.closest('[data-dish-modal], [data-close-modal]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (link.hasAttribute('data-close-modal')) closeModal();
        else openModal(link.dataset.dishModal === 'edit' ? link.dataset.id : null);
    });
    // A direct old ?add / ?edit URL becomes the plain list URL without creating history entries.
    const params = new URLSearchParams(location.search);
    if (params.has('add') || params.has('edit')) {
        openModal(params.get('edit'));
        history.replaceState(null, '', 'dish.php');
    } else if (params.has('success')) {
        history.replaceState(null, '', 'dish.php');
    }
    // Back-forward cache must not restore an open modal or an old form.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) { closeModal(); window.location.reload(); }
    });
})();
</script>
</body>
</html>
