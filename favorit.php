<?php
session_start();
include 'koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// Ambil data wisata favorit user
$query = "SELECT w.* FROM wisata w 
          JOIN favorit f ON w.id = f.wisata_id 
          WHERE f.username = '$username' 
          ORDER BY f.created_at DESC";
$result = mysqli_query($koneksi, $query);

// Handle hapus favorit
if (isset($_GET['hapus'])) {
    $wisata_id = $_GET['hapus'];
    $hapus_query = "DELETE FROM favorit WHERE username='$username' AND wisata_id=$wisata_id";
    mysqli_query($koneksi, $hapus_query);
    header("Location: favorit.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Favorit - Pariwisata Indonesia</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .favorit-page {
      background-color: #F5E9CA;
      min-height: 100vh;
    }

    .hero-favorit {
      background: linear-gradient(to bottom, rgba(0,0,0,0.6), rgba(0,0,0,0.2)), url('img/img_index.jpg') no-repeat center/cover;
      color: white;
      text-align: center;
      padding: 100px 20px 120px;
      position: relative;
    }

    .hero-favorit nav {
      position: absolute;
      top: 20px;
      right: 30px;
    }

    .hero-favorit nav ul {
      list-style: none;
      display: flex;
      gap: 20px;
    }

    .hero-favorit nav ul li a {
      color: white;
      text-decoration: none;
      font-size: 25px;
    }

    .hero-text-favorit h1 {
      font-size: 40px;
      letter-spacing: 1px;
      margin-bottom: 5px;
    }

    .hero-text-favorit p {
      font-size: 30px;
    }

    .favorit-main {
      text-align: center;
      padding: 30px 0 60px;
    }

    .favorit-main h2 {
      font-size: 18px;
      margin-bottom: 20px;
      color: #3A2F2A;
      letter-spacing: 1px;
    }

    .card-container-favorit {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 30px;
      justify-items: center;
      padding: 0 50px;
    }

    .card-favorit {
      background-color: #B3875B;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      width: 220px;
      padding-bottom: 20px;
      transition: 0.3s;
      position: relative;
    }

    .card-favorit:hover {
      transform: translateY(-5px);
    }

    .card-favorit img {
      width: 100%;
      height: 130px;
      border-radius: 15px 15px 0 0;
      object-fit: cover;
    }

    .card-favorit h3 {
      color: #3A2F2A;
      margin: 10px 0 0;
      font-size: 14px;
    }

    .card-favorit p {
      font-size: 12px;
      color: #3A2F2A;
      margin: 4px 0 8px;
    }

    .buttons-favorit {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
    }

    .btn-favorit {
      background-color: #202A44;
      color: white;
      text-decoration: none;
      padding: 6px 25px;
      border-radius: 5px;
      font-size: 12px;
      font-family: 'Times New Roman', serif;
    }

    .btn-hapus {
      background-color: #dc3545;
      color: white;
      text-decoration: none;
      padding: 6px 25px;
      border-radius: 5px;
      font-size: 12px;
      border: none;
      cursor: pointer;
      font-family: 'Times New Roman', serif;
    }

    .btn-hapus:hover {
      background-color: #c82333;
    }

    .empty-favorit {
      text-align: center;
      padding: 50px;
      color: #3A2F2A;
    }

    .empty-favorit p {
      font-size: 18px;
      margin-bottom: 20px;
    }

    .btn-explore {
      background-color: #202A44;
      color: white;
      text-decoration: none;
      padding: 10px 30px;
      border-radius: 5px;
      font-size: 14px;
      display: inline-block;
    }

    @media (max-width: 768px) {
      .card-container-favorit {
        padding: 0 20px;
      }
      
      .hero-favorit nav ul {
        gap: 15px;
      }
      
      .hero-favorit nav ul li a {
        font-size: 20px;
      }
    }
  </style>
</head>
<body class="favorit-page">
  <header class="hero-favorit">
    <nav>
      <ul>
        <li><a href="kategori.php">Kategori</a></li>
        <li><a href="favorit.php">Favorit</a></li>
        <li><a href="cari.php">Cari</a></li>
      </ul>
    </nav>
    <div class="hero-text-favorit">
      <h1>FAVORIT</h1>
      <p>Destinasi Pilihan Anda</p>
    </div>
  </header>

  <main class="favorit-main">
    <h2>DAFTAR WISATA FAVORIT</h2>
    
    <?php if (mysqli_num_rows($result) > 0): ?>
      <div class="card-container-favorit">
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <div class="card-favorit">
            <img src="img/<?php echo $row['gambar']; ?>" alt="<?php echo $row['nama_wisata']; ?>">
            <h3><?php echo strtoupper($row['nama_wisata']); ?></h3>
            <p><?php echo strtoupper($row['lokasi']); ?></p>
            <div class="buttons-favorit">
              <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn-favorit">DETAIL</a>
              <form method="GET" style="display: inline;">
                <button type="submit" name="hapus" value="<?php echo $row['id']; ?>" class="btn-hapus" 
                        onclick="return confirm('Hapus dari favorit?')">
                  HAPUS
                </button>
              </form>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="empty-favorit">
        <p>Belum ada destinasi favorit</p>
        <a href="index.php" class="btn-explore">JELAJAHI WISATA</a>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>