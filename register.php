<?php
session_start();
include 'koneksi.php';

if (isset($_POST['register'])) {
  $username = mysqli_real_escape_string($koneksi, $_POST['username']);
  $email = mysqli_real_escape_string($koneksi, $_POST['email']);
  $password = mysqli_real_escape_string($koneksi, $_POST['password']);
  $confirm_password = mysqli_real_escape_string($koneksi, $_POST['confirm_password']);
  
  // Validasi
  $errors = [];
  
  // Cek username sudah ada
  $cek_username = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username'");
  if (mysqli_num_rows($cek_username) > 0) {
    $errors[] = "Username sudah terdaftar!";
  }
  
  // Cek email sudah ada
  $cek_email = mysqli_query($koneksi, "SELECT * FROM users WHERE email='$email'");
  if (mysqli_num_rows($cek_email) > 0) {
    $errors[] = "Email sudah terdaftar!";
  }
  
  // Cek password
  if (strlen($password) < 6) {
    $errors[] = "Password minimal 6 karakter!";
  }
  
  if ($password !== $confirm_password) {
    $errors[] = "Password tidak cocok!";
  }
  
  // Jika tidak ada error
  if (empty($errors)) {
    $hashed_password = md5($password);
    $query = "INSERT INTO users (username, email, password, role) 
              VALUES ('$username', '$email', '$hashed_password', 'user')";
    
    if (mysqli_query($koneksi, $query)) {
      $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
      header("Location: login.php");
      exit;
    } else {
      $error = "Gagal registrasi: " . mysqli_error($koneksi);
    }
  } else {
    $error = implode("<br>", $errors);
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Register - Pariwisata Indonesia</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .register-page {
      background-color: #F5E9CA;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    
    .register-container {
      background-color: #B3875B;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      width: 100%;
      max-width: 400px;
    }
    
    .register-container h2 {
      text-align: center;
      color: #202A44;
      margin-bottom: 25px;
    }
    
    .register-container label {
      display: block;
      margin-bottom: 8px;
      color: #3A2F2A;
      font-weight: bold;
    }
    
    .register-container input {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      box-sizing: border-box;
    }
    
    .register-container button {
      width: 100%;
      padding: 12px;
      background-color: #202A44;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      font-weight: bold;
      margin-top: 10px;
    }
    
    .register-container button:hover {
      background-color: #10182C;
    }
    
    .login-link {
      text-align: center;
      margin-top: 15px;
      color: #3A2F2A;
    }
    
    .login-link a {
      color: #202A44;
      text-decoration: none;
      font-weight: bold;
    }
    
    .login-link a:hover {
      text-decoration: underline;
    }
    
    .error {
      background-color: #f8d7da;
      color: #721c24;
      padding: 10px;
      border-radius: 5px;
      margin-bottom: 15px;
      text-align: center;
    }
    
    .success {
      background-color: #d4edda;
      color: #155724;
      padding: 10px;
      border-radius: 5px;
      margin-bottom: 15px;
      text-align: center;
    }
  </style>
</head>
<body class="register-page">
  <div class="register-container">
    <h2>Register</h2>
    
    <?php 
    if (isset($error)) echo "<div class='error'>$error</div>";
    if (isset($_SESSION['success'])) {
      echo "<div class='success'>" . $_SESSION['success'] . "</div>";
      unset($_SESSION['success']);
    }
    ?>
    
    <form method="POST">
      <label>Username</label>
      <input type="text" name="username" required>
      
      <label>Email</label>
      <input type="email" name="email" required>
      
      <label>Password</label>
      <input type="password" name="password" required>
      
      <label>Konfirmasi Password</label>
      <input type="password" name="confirm_password" required>
      
      <button type="submit" name="register">Daftar</button>
    </form>
    
    <div class="login-link">
      Sudah punya akun? <a href="login.php">Login disini</a>
    </div>
  </div>
</body>
</html>