<?php
session_start();
include 'koneksi.php';

// Cek parameter kategori
if (!isset($_GET['kategori'])) {
    // Tidak redirect, cukup tampilkan pesan
    echo "Kategori tidak ditemukan. <a href='kategori.php'>Kembali ke kategori</a>";
    exit;
}

$nama_kategori = mysqli_real_escape_string($koneksi, $_GET['kategori']);

// Ambil data kategori
$query_kategori = mysqli_query($koneksi, "SELECT * FROM kategori WHERE nama_kategori='$nama_kategori'");
if (mysqli_num_rows($query_kategori) == 0) {
    echo "Kategori '$nama_kategori' tidak ditemukan. <a href='kategori.php'>Kembali ke kategori</a>";
    exit;
}

$kategori = mysqli_fetch_assoc($query_kategori);

// Ambil wisata dalam kategori ini
$query_wisata = mysqli_query($koneksi, 
    "SELECT * FROM wisata WHERE kategori='$nama_kategori' ORDER BY nama_wisata"
);
$total_wisata = mysqli_num_rows($query_wisata);

// Jika query error
if (!$query_wisata) {
    die("Error: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($kategori['nama_kategori']); ?> - Pariwisata Indonesia</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    /* CSS tetap sama seperti sebelumnya */
    .kategori-detail-page {
      background-color: #F5E9CA;
      min-height: 100vh;
    }
    
    /* ... CSS lainnya tetap ... */
  </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="kategori-detail-page">
  <!-- HEADER SAMA SEPERTI SEBELUMNYA -->
  <header class="hero-kategori-detail" style="border-bottom: 5px solid <?php echo $kategori['warna']; ?>;">
    <nav>
      <ul>
        <li><a href="index.php">Beranda</a></li>
        <li><a href="kategori.php">Kategori</a></li>
        <li><a href="favorit.php">Favorit</a></li>
        <li><a href="cari.php">Cari</a></li>
        <?php if (isset($_SESSION['username'])): ?>
          <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <li><a href="admin/dashboard.php">Dashboard</a></li>
          <?php endif; ?>
          <li><a href="logout.php">Logout</a></li>
        <?php else: ?>
          <li><a href="login.php">Login</a></li>
          <li><a href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </nav>
    
    <div class="kategori-breadcrumb">
      <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
      <i class="fas fa-chevron-right"></i>
      <a href="kategori.php">Kategori</a>
      <i class="fas fa-chevron-right"></i>
      <span style="color: white; font-weight: 600;"><?php echo $kategori['nama_kategori']; ?></span>
    </div>
    
    <div class="hero-content">
      <!-- Konten hero sama seperti sebelumnya -->
    </div>
  </header>

  <!-- MAIN CONTENT -->
  <main class="kategori-detail-main">
    <!-- Konten utama sama seperti sebelumnya -->
  </main>
</body>
</html>