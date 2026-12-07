<?php
include("connection.php");

$id = $_GET['id'];

mysqli_query($con, "DELETE FROM waiters WHERE id=$id");

header("Location: waiter.php");
?>