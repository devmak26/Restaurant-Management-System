<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Items | Admin Dashboard</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- CSS File -->
    <style>

 /* Layout */
body {
  margin: 0;
  font-family: Arial, sans-serif;
  background: #f7f7f7;
}

.dashboard-container {
  display: flex;
  width: 100%;
}

/* Sidebar */
.sidebar {
  width: 280px;
  background: #1a1a1a;
  color: white;
  height: 100vh;
  padding: 20px 0;
}

.logo {
  text-align: center;
  font-size: 22px;
  font-weight: bold;
  margin-bottom: 25px;
}

/* Menu Items */
.nav-links {
  list-style: none;
  padding: 0;
  margin: 0;
}

.menu-item {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 12px 20px;
  font-size: 17px;
  cursor: pointer;
  color: white;
  transition: 0.3s;
  justify-content: space-between;
}

.menu-item span {
  flex: 1;
  padding-left: 10px;
}

.menu-item:hover {
  background: red;
}

.no-sub {
  cursor: pointer;
}

/* Submenu */
.submenu {
  list-style: none;
  padding-left: 60px;
  max-height: 0;
  overflow: hidden;
  transition: 0.4s ease;
}

.submenu.active {
  max-height: 400px;
}

.submenu li a {
  display: block;
  padding: 8px 0;
  font-size: 15px;
  color: #dcdcdc;
  text-decoration: none;
}

.submenu li a:hover {
  color: red;
}

/* Arrow Rotation */
.arrow {
  transition: 0.3s;
}

.arrow.rotate {
  transform: rotate(90deg);
}
/*  end header*/
.main-content{padding:20px 40px}
/* HEADER BAR */
.top-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #000;            /* BLACK background */
  padding: 25px 20px;          /* reduced height */
  border-radius: 8px;
  margin-bottom: 20px;
}

/* HEADER TITLE */
.top-bar h2 {
  color: red;                  /* RED text */
  margin: 0;
  font-size: 22px;
  font-weight: bold;
}

/* ADD ITEM BUTTON */
/* ADD ITEM BUTTON - BLUE */
.add-btn {
  background: #007bff;      /* BLUE */
  color: white;
  padding: 10px 15px;        /* small height */
  border-radius: 5px;
  text-decoration: none;
  font-size: 14px;
  font-weight: bold;
}

.add-btn:hover {
  background: #0056b3;      /* darker blue on hover */
}


.food-table{width:100%;margin-top:20px;border-collapse:collapse;background:#fff}
.food-table th{background:#1a1a1a;color:#fff;padding:12px}
.food-table td{padding:12px;border-bottom:1px solid #ddd}
.food-img{width:70px;height:70px;border-radius:6px}
.action-btns{display:flex;gap:10px}
.update-btn{background:#28a745;color:#fff;padding:6px 14px;border-radius:5px;text-decoration:none}
.delete-btn{background:#dc3545;color:#fff;padding:6px 14px;border-radius:5px;text-decoration:none}

/* POPUP */
.popup{position:fixed;inset:0;background:rgba(0,0,0,.6);display:none;align-items:center;justify-content:center}
.popup-box{background:#fff;width:400px;padding:20px;border-radius:10px}
.popup-box input,.popup-box textarea{width:100%;padding:10px;margin-bottom:12px}
.popup-actions{display:flex;justify-content:flex-end;gap:10px}
.save-btn{background:#007bff;color:#fff;border:none;padding:8px 16px;border-radius:5px}
.cancel-btn{background:#dc3545;color:#fff;border:none;padding:8px 16px;border-radius:5px}
</style>
</head>




<?php
include("connection.php");

/* ADD / UPDATE */
if (isset($_POST['save'])) {
    $id   = $_POST['id'];
    $name = $_POST['food_name'];
    $desc = $_POST['description'];
    $img  = $_FILES['image']['name'];

    if (!empty($img)) {
        if (!is_dir("uploads")) mkdir("uploads");
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/$img");
    }

    if ($id == "") {
        mysqli_query($con, "INSERT INTO food_items (name, description, image)
                            VALUES ('$name','$desc','$img')");
    } else {
        if ($img != "") {
            mysqli_query($con, "UPDATE food_items
                                SET name='$name', description='$desc', image='$img'
                                WHERE id=$id");
        } else {
            mysqli_query($con, "UPDATE food_items
                                SET name='$name', description='$desc'
                                WHERE id=$id");
        }
    }

    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

/* DELETE */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($con, "DELETE FROM food_items WHERE id=$id");
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

/* FETCH FOR UPDATE */
$edit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $edit = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM food_items WHERE id=$id"));
}
?>


<body>
    <div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <h2 class="logo">HOTEL MIRAMAR</h2>

        <ul class="nav-links">
            <li>
                <div class="menu-item" onclick="toggleSubmenu(this)">
                    <i class="fa-solid fa-house"></i>
                    <span>Home</span>
                    <i class="fa-solid fa-chevron-right arrow"></i>
                </div>

                <ul class="submenu">
                    <li><a href="dish.php">Dish</a></li>
                    <li><a href="peoplechoose.php">People Choose</a></li>
                    <li><a href="popularfood.php">Popular Food</a></li>
                </ul>
            </li>

            <li>
                <div class="menu-item" onclick="toggleSubmenu(this)">
                    <i class="fa-solid fa-bars"></i>
                    <span>Food Menu</span>
                    <i class="fa-solid fa-chevron-right arrow"></i>
                </div>

                <ul class="submenu">
                    <li><a href="thali.php">Thali</a></li>
                    <li><a href="salad.php">Salad</a></li>
                    <li><a href="starter.php">Starter</a></li>
                    <li><a href="fastfood.php">Fastfood</a></li>
                    <li><a href="rice.php">Rice</a></li>
                    <li><a href="juice.php">Juice</a></li>
                    <li><a href="shake.php">Shake</a></li>
                    <li><a href="desert.php">Desert</a></li>
                </ul>
            </li>

            <li><a href="booking.php" class="menu-item no-sub"><i class="fa-solid fa-bookmark"></i><span>Bookings</span></a></li>
            <li><a href="gallery.php" class="menu-item no-sub"><i class="fa-solid fa-images"></i><span>Gallery</span></a></li>

            <li>
                <div class="menu-item" onclick="toggleSubmenu(this)">
                    <i class="fa-solid fa-address-card"></i>
                    <span>About</span>
                    <i class="fa-solid fa-chevron-right arrow"></i>
                </div>

                <ul class="submenu">
                    <li><a href="promise.php">Promise</a></li>
                    <li><a href="chef.php">Chef</a></li>
                    <li><a href="m&t.php">Milestones & Testimonials</a></li>
                </ul>
            </li>

            <li><a href="contact.php" class="menu-item no-sub"><i class="fa-solid fa-location-dot"></i><span>Contact Us</span></a></li>
            <li><a href="#" class="menu-item no-sub"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a></li>
        </ul>
    </aside>

<div class="main-content">

<div class="top-bar">
  <h2>Food Items</h2>
  <a href="?add=1" class="add-btn">+ Add Item</a>
</div>

<table class="food-table">
<thead>
<tr>
<th>Name</th><th>Description</th><th>Image</th><th>Action</th>
</tr>
</thead>
<tbody>
<?php
$res = mysqli_query($con,"SELECT * FROM food_items");
while($row=mysqli_fetch_assoc($res)){
echo "
<tr>
<td>{$row['name']}</td>
<td>{$row['description']}</td>
<td><img src='uploads/{$row['image']}' class='food-img'></td>
<td>
<div class='action-btns'>
<a href='?edit={$row['id']}' class='update-btn'>Update</a>
<a href='?delete={$row['id']}' class='delete-btn'
   onclick='return confirm(\"Delete this item?\")'>Delete</a>
</div>
</td>
</tr>";
}
?>
</tbody>
</table>
</div>

<!-- POPUP -->
<?php if (isset($_GET['add']) || isset($_GET['edit'])) { ?>
<div class="popup" style="display:flex">
<div class="popup-box">
<h3><?= $edit ? "Update" : "Add" ?> Food Item</h3>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
<input type="text" name="food_name" value="<?= $edit['name'] ?? '' ?>" required>
<textarea name="description" required><?= $edit['description'] ?? '' ?></textarea>
<input type="file" name="image">

<div class="popup-actions">
<button type="submit" name="save" class="save-btn">Save</button>
<a href="a.php" class="cancel-btn">Cancel</a>
</div>
</form>
</div>
</div>
<?php } ?>

</body>
</html>
