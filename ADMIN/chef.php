<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");


if (empty($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');

function chefEsc($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function chefImage($stored) {
    $file = basename(str_replace('\\', '/', trim((string)$stored)));
    if ($file === '') return '';
    foreach (['../image/', '../images/'] as $dir) {
        if (is_file(__DIR__ . '/' . $dir . $file)) return $dir . rawurlencode($file);
    }
    return '';
}
if (empty($_SESSION['chef_csrf'])) $_SESSION['chef_csrf'] = bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['chef_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Invalid request token.');
    }
    $newFile = null;
    try {
        $action = (string)($_POST['action'] ?? '');
        $rawId = (string)($_POST['id'] ?? '');
        $id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT);
        if ($rawId !== '' && (!$id || $id < 1)) throw new RuntimeException('Invalid chef ID.');
        if ($action === 'delete') {
            if (!$id) throw new RuntimeException('Invalid chef ID.');
            $stmt = $con->prepare('DELETE FROM chefs WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        } elseif ($action === 'save') {
            $name = trim((string)($_POST['name'] ?? ''));
            $role = trim((string)($_POST['role'] ?? ''));
            $signature = trim((string)($_POST['signature_dish'] ?? ''));
            $experienceInput = trim((string)($_POST['experience'] ?? ''));
            if ($name === '' || mb_strlen($name) > 200 || $role === '' || mb_strlen($role) > 200 || $signature === '' || mb_strlen($signature) > 255) {
                throw new RuntimeException('Please enter valid chef name, role and signature dish.');
            }
            if ($experienceInput !== '' && (!ctype_digit($experienceInput) || (int)$experienceInput > 100)) {
                throw new RuntimeException('Experience must be between 0 and 100 years.');
            }
            $experience = $experienceInput === '' ? 0 : (int)$experienceInput;
            if ($id) {
                $check = $con->prepare('SELECT id FROM chefs WHERE id=?');
                $check->bind_param('i', $id); $check->execute();
                if (!$check->get_result()->fetch_assoc()) throw new RuntimeException('Chef not found.');
            }
            $photo = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = $_FILES['photo'];
                if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) throw new RuntimeException('Photo upload failed.');
                if ($upload['size'] <= 0 || $upload['size'] > 3 * 1024 * 1024) throw new RuntimeException('Photo must be 3 MB or less.');
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
                $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
                if (!$ext || !@getimagesize($upload['tmp_name'])) throw new RuntimeException('Only valid JPG, PNG or WEBP photos are allowed.');
                $folder = __DIR__ . '/../image';
                if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) throw new RuntimeException('Cannot create image folder.');
                $photo = 'chef_' . bin2hex(random_bytes(12)) . '.' . $ext;
                $newFile = $folder . '/' . $photo;
                if (!move_uploaded_file($upload['tmp_name'], $newFile)) throw new RuntimeException('Could not save photo.');
            }
            if ($id) {
                if ($photo !== null) {
                    $stmt = $con->prepare('UPDATE chefs SET name=?, role=?, experience=?, signature_dish=?, photo=? WHERE id=?');
                    $stmt->bind_param('ssissi', $name, $role, $experience, $signature, $photo, $id);
                } else {
                    $stmt = $con->prepare('UPDATE chefs SET name=?, role=?, experience=?, signature_dish=? WHERE id=?');
                    $stmt->bind_param('ssisi', $name, $role, $experience, $signature, $id);
                }
            } else {
                $photo = $photo ?? '';
                $stmt = $con->prepare('INSERT INTO chefs (name,role,experience,signature_dish,photo) VALUES (?,?,?,?,?)');
                $stmt->bind_param('ssiss', $name, $role, $experience, $signature, $photo);
            }
            $stmt->execute();
        } else { throw new RuntimeException('Invalid action.'); }
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            http_response_code(204);
            exit;
        }
        header('Location: chef.php', true, 303); exit;
    } catch (Throwable $ex) {
        if ($newFile !== null && is_file($newFile)) unlink($newFile);
        $error = $ex->getMessage();
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            http_response_code(422);
            header('Content-Type: text/plain; charset=UTF-8');
            echo $error;
            exit;
        }
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id && $id > 0) {
        $stmt = $con->prepare('SELECT id,name,role,experience,signature_dish,photo FROM chefs WHERE id=?');
        $stmt->bind_param('i', $id); $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
    }
}
$items = $con->query('SELECT id,name,role,experience,signature_dish,photo FROM chefs ORDER BY id DESC');
$showPopup = isset($_GET['add']) || $edit !== null || $error !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chefs Management | Hotel Miramar Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="pagecss/chef.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
  <div class="page-heading">
    <div><span class="eyebrow">HOTEL MIRAMAR / TEAM MANAGEMENT</span><h1>Chefs Management</h1><p>Manage your chefs, roles, experience and signature dishes.</p></div>
    <a href="chef.php" class="add-btn" id="openChefAdd"><i class="fa-solid fa-plus"></i> Add Chef</a>
  </div>
  <?php if ($error): ?><div class="alert error"><?= chefEsc($error) ?></div><?php endif; ?>
  
  <section class="table-card">
    <div class="table-head"><h2><i class="fa-solid fa-user-tie"></i> All Chefs</h2><span class="count"><?= (int)$items->num_rows ?> items</span></div>
    <div class="table-scroll"><table class="food-table">
      <thead><tr><th>Photo</th><th>Name</th><th>Role</th><th>Experience</th><th>Signature Dish</th><th>Actions</th></tr></thead>
      <tbody>
      <?php while ($row = $items->fetch_assoc()): ?>
        <tr>
          <td><?php $src = chefImage($row['photo']); ?><?php if ($src): ?><img class="food-img" src="<?= chefEsc($src) ?>" alt="<?= chefEsc($row['name']) ?>"><?php else: ?><div class="image-placeholder"><i class="fa-regular fa-image"></i></div><?php endif; ?></td>
          <td class="item-title"><?= chefEsc($row['name']) ?></td>
          <td><?= chefEsc($row['role']) ?></td>
          <td><?= (int)$row['experience'] ?> years</td>
          <td><?= chefEsc($row['signature_dish']) ?></td>
          <td><div class="action-btns">
            <a href="chef.php" class="update-btn" data-chef="<?= chefEsc(json_encode(['id'=>$row['id'],'name'=>$row['name'],'role'=>$row['role'],'experience'=>$row['experience'],'signature_dish'=>$row['signature_dish'],'photo_url'=>chefImage($row['photo'])], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
            <form method="POST" onsubmit="return confirm('Delete this chef?')">
              <input type="hidden" name="csrf" value="<?= chefEsc($_SESSION['chef_csrf']) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button>
            </form>
          </div></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($items->num_rows === 0): ?><tr><td colspan="6" class="empty-state">No chefs yet. Click “Add Chef” to create one.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</main>

<div class="popup" id="chefModal" style="display:none"><div class="popup-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="modal-heading"><div><span class="eyebrow">HOTEL MIRAMAR / TEAM MANAGEMENT</span><h3 id="modalTitle">Add Chef</h3></div><a class="close-btn" href="chef.php" aria-label="Close"><i class="fa-solid fa-xmark"></i></a></div>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= chefEsc($_SESSION['chef_csrf']) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= chefEsc($edit['id'] ?? '') ?>">
    <label for="name">Chef Name</label><input id="name" type="text" name="name" maxlength="200" placeholder="e.g. Chef Rahul" value="<?= chefEsc($edit['name'] ?? '') ?>" required>
    <label for="role">Role</label><input id="role" type="text" name="role" maxlength="200" placeholder="e.g. Head Chef" value="<?= chefEsc($edit['role'] ?? '') ?>" required>
    <label for="experience">Experience (Years)</label><input id="experience" type="number" name="experience" min="0" max="100" step="1" placeholder="e.g. 8" value="<?= chefEsc($edit['experience'] ?? '') ?>">
    <label for="signature_dish">Signature Dish</label><input id="signature_dish" type="text" name="signature_dish" maxlength="255" placeholder="e.g. Paneer Tikka" value="<?= chefEsc($edit['signature_dish'] ?? '') ?>" required>
    <label for="photo">Chef Photo <span class="optional">(JPG, PNG, WEBP · max 3 MB)</span></label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    <div class="preview-wrap"><img id="imagePreview" alt="New photo preview" style="display:none"></div>
    <div class="popup-actions"><a class="cancel-btn" href="chef.php">Cancel</a><button type="submit" class="save-btn"><i class="fa-solid fa-check"></i> Save Chef</button></div>
  </form>
</div></div>
<script>
const photoInput = document.getElementById('photo');
const preview = document.getElementById('imagePreview');
let previewUrl;
photoInput?.addEventListener('change', () => {
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  const file = photoInput.files[0];
  if (!file) { preview.style.display = 'none'; return; }
  previewUrl = URL.createObjectURL(file);
  preview.src = previewUrl;
  preview.style.display = 'block';
  const existing = document.getElementById('existingImage');
  if (existing) existing.style.display = 'none';
});
</script>

<script>
window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});
</script>

<script>
// Open/close modal entirely within this page; do not add history entries.
const chefModal = document.getElementById('chefModal');
const chefForm = chefModal.querySelector('form');
const existingImage = document.getElementById('existingImage');
function closeChefModal() { chefModal.style.display = 'none'; chefForm.reset(); }
function openChefModal(chef) {
  chefForm.reset();
  document.getElementById('modalTitle').textContent = chef ? 'Update Chef' : 'Add Chef';
  for (const key of ['id','name','role','experience','signature_dish']) {
    chefForm.elements[key].value = chef ? (chef[key] ?? '') : '';
  }
  document.getElementById('imagePreview').style.display = 'none';
  let old = document.getElementById('chefOldPhoto');
  if (old) old.remove();
  if (chef && chef.photo_url) {
    old = document.createElement('img'); old.id = 'chefOldPhoto'; old.src = chef.photo_url;
    old.alt = 'Current chef photo'; chefModal.querySelector('.preview-wrap').appendChild(old);
  }
  chefModal.style.display = 'flex';
}
document.getElementById('openChefAdd').addEventListener('click', e => {
  e.preventDefault(); openChefModal(null);
});
document.querySelectorAll('.update-btn[data-chef]').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault(); openChefModal(JSON.parse(link.dataset.chef));
  });
});
document.querySelectorAll('#chefModal .close-btn, #chefModal .cancel-btn').forEach(link => {
  link.addEventListener('click', e => { e.preventDefault(); closeChefModal(); });
});
// POST via fetch, but expect NO JSON; successful server response is HTTP 204.
// Replace current history entry with the clean chef list URL.
document.querySelectorAll('form[method="POST"]').forEach(form => {
  form.addEventListener('submit', async e => {
    if (e.defaultPrevented) return;
    e.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    if (button) button.disabled = true;
    try {
      const response = await fetch('chef.php', {
        method: 'POST', body: new FormData(form),
        headers: {'X-Requested-With': 'XMLHttpRequest'},
        credentials: 'same-origin', cache: 'no-store', redirect: 'follow'
      });
      if (response.redirected && response.url.includes('adminlogin.php')) {
        location.replace('adminlogin.php'); return;
      }
      if (response.status !== 204) {
        const message = (await response.text()).replace(/<[^>]*>/g, ' ').trim();
        throw new Error(message.slice(0, 300) || 'Action failed. Please log in again or check PHP errors.');
      }
      location.replace('chef.php');
    } catch (error) {
      alert(error.message);
      if (button) button.disabled = false;
    }
  });
});
// Old ?add / ?edit / ?success URLs should not persist in navigation history.
if (location.search) history.replaceState(null, '', 'chef.php');
</script>
</body>
</html>
