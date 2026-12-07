<?php
session_start();

// ✅ Session destroy
session_unset();
session_destroy();

// ❌ Cache clear
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

header("Location: login.php");
exit();
?>