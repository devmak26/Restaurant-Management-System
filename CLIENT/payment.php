<?php
$data = $_POST;
?>

<!DOCTYPE html>
<html>
<head>
<title>UPI Payment</title>

<style>
body{
    font-family: Arial;
    text-align:center;
    background:#f4f4f4;
}

.box{
    background:white;
    padding:30px;
    margin:100px auto;
    width:350px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.2);
}

img{
    width:200px;
}

button{
    background:green;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:5px;
    cursor:pointer;
    margin-top:20px;
}
</style>

</head>
<body>

<div class="box">

<h2>Scan & Pay ₹500</h2>

<img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=upi://pay?pa=demo@upi&pn=Restaurant&am=500" />

<p>UPI ID: demo@upi</p>

<form action="confirm.php" method="POST">

<?php
foreach($data as $key=>$value){
    echo "<input type='hidden' name='$key' value='$value'>";
}
?>

<input type="hidden" name="payment" value="done">

<button type="submit">I Have Paid</button>

</form>

</div>

</body>
</html>