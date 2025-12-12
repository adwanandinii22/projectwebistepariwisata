<?php
session_start();
include 'koneksi.php';

if (isset($_POST['login'])) {
  $username = mysqli_real_escape_string($koneksi, $_POST['username']);
  $password = md5($_POST['password']);

  $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
  $result = mysqli_query($koneksi, $query);

  if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $user['role']; // PASTIKAN INI ADA
    $_SESSION['user_id'] = $user['id'];
    
    // Redirect berdasarkan role
    if ($user['role'] == 'admin') {
      header("Location: admin/dashboard.php");
    } else {
      header("Location: index.php");
    }
    exit;
  } else {
    $error = "Username atau password salah!";
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Login - Pariwisata Indonesia</title>
  <link rel="stylesheet" href="css/style.css">
  
</head>
<body class="login-page">
  <div class="login-container">
    <h2>Login</h2>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    
    <form method="POST">
      <label>Username</label>
      <input type="text" name="username" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <button type="submit" name="login">Masuk</button>
    </form>
    
    <div class="register-link">
      Belum punya akun? <a href="register.php">Daftar disini</a>
    </div>
    
    <!-- Login sebagai demo (opsional) -->
    <div style="margin-top: 20px; text-align: center; font-size: 14px; color: #3A2F2A;">
      <p>Login Demo:</p>
      <p>Admin: admin / admin123</p>
      <p>User: user / user123</p>
    </div>
  </div>
</body>
</html>