<?php
session_start();
include 'koneksi.php';

// Ambil 6 wisata tetap
$query = "SELECT * FROM wisata WHERE nama_wisata IN (
    'Curug Jenggala',
    'Candi Borobudur',
    'Gunung Merbabu',
    'Telaga Warna Dieng',
    'Lawang Sewu',
    'Pantai Menganti',
    'Taman Satwa Taru Jurug'
)";
$result = mysqli_query($koneksi, $query);

// Notifikasi favorit success
if (isset($_GET['favorit_success']) && $_GET['favorit_success'] == 1) {
    $wisata_name = isset($_GET['wisata']) ? $_GET['wisata'] : 'wisata';
    echo "<script>alert('Berhasil menambahkan " . $wisata_name . " ke favorit!');</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Info Pariwisata Indonesia</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="hero">
    <nav>
        <ul>
            <li><a href="kategori.php">Kategori</a></li>
            <li><a href="favorit.php">Favorit</a></li>
            <li><a href="cari.php">Cari</a></li>
            <?php if (isset($_SESSION['username'])): ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <li><a href="admin/dashboard.php" class="admin-btn">Dashboard</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="logout-btn">Logout (<?php echo $_SESSION['username']; ?>)</a></li>
            <?php else: ?>
                <li><a href="login.php" class="login-btn">Login</a></li>
                <li><a href="register.php" class="register-btn">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="hero-text">
        <h1>INFO PARIWISATA INDONESIA</h1>
        <p>Jelajahi Pesona Indonesia</p>
    </div>
</header>

  <main>
    <h2>TEMUKAN DESTINASI TERBAIK</h2>
    <div class="card-container">
      <?php while ($row = mysqli_fetch_assoc($result)) { ?>
        <div class="card">
          <img src="img/<?php echo $row['gambar']; ?>" alt="<?php echo $row['nama_wisata']; ?>">
          <h3><?php echo strtoupper($row['nama_wisata']); ?></h3>
          <p><?php echo strtoupper($row['lokasi']); ?></p>
          <div class="buttons">
            <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn">DETAIL</a>
            <!-- TOMBOL FAVORIT DIHAPUS -->
          </div>
        </div>
      <?php } ?>
    </div>
  </main>
</body>
</html>