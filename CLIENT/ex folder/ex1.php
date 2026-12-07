<?php
session_start();

$emailError = "";
$passwordError = "";
$emailValue = "";

if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $emailValue = htmlspecialchars($email);

    include("connection.php");

    // Secure query (to prevent SQL Injection)
    $stmt = $con->prepare("SELECT * FROM registration WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $userdata = $result->fetch_assoc();

        if (password_verify($password, $userdata['password'])) {
            session_regenerate_id(true); // secure session
            $_SESSION['userdata'] = $userdata;
            header("location:home.php");
            exit;
        } else {
            $passwordError = "Invalid password!";
        }
    } else {
        $emailError = "No user found with this email!";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Restaurant Management - Login</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f8f8f8;
      margin: 0;
      padding: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .login-container {
      background: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      width: 350px;
    }

    .login-container h1 {
      text-align: center;
      margin-bottom: 20px;
      color: #333;
    }

    label {
      font-weight: bold;
      margin-top: 10px;
      display: block;
      color: #444;
    }

    input[type="email"],
    input[type="password"] {
      width: 100%;
      padding: 10px;
      margin-top: 5px;
      border: 1px solid #ccc;
      border-radius: 6px;
      outline: none;
      transition: 0.3s;
    }

    input[type="email"].is-invalid,
    input[type="password"].is-invalid {
      border-color: red;
      background: #fff5f5;
    }

    .error-msg {
      color: red;
      font-size: 13px;
      margin: 4px 0 10px;
    }

    button {
      width: 100%;
      padding: 10px;
      margin-top: 15px;
      background: #ff4d4d;
      border: none;
      border-radius: 6px;
      color: #fff;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s;
    }

    button:hover {
      background: #e60000;
    }

    .forget-link, .register-link {
      text-align: center;
      margin-top: 12px;
    }

    .forget-link a, .register-link a {
      color: #007bff;
      text-decoration: none;
    }

    .forget-link a:hover, .register-link a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="login-container">
    <h1>Login</h1>
    <form action="" method="post">
      <label for="email">Email Id</label>
      <input type="email" id="email" name="email" placeholder="Enter email" value="<?php echo $emailValue; ?>" class="<?php echo !empty($emailError) ? 'is-invalid' : ''; ?>" required>
      <?php if(!empty($emailError)) { echo "<p class='error-msg'>$emailError</p>"; } ?>

      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="Enter password" class="<?php echo !empty($passwordError) ? 'is-invalid' : ''; ?>" required>
      <?php if(!empty($passwordError)) { echo "<p class='error-msg'>$passwordError</p>"; } ?>

      <button type="submit" name="submit">Login</button>
    </form>

    <p class="forget-link">
      <a href="forgot.php">Forgotten your password?</a>
    </p>
    <p class="register-link">
      Don't have an account? <a href="registration.php">Register here</a>
    </p>
  </div>
</body>
</html>
