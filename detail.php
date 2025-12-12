<?php
session_start();
include 'koneksi.php';

if (isset($_GET['id'])) {
  $id = $_GET['id'];
  $query = "SELECT * FROM wisata WHERE id = $id";
  $result = mysqli_query($koneksi, $query);
  $row = mysqli_fetch_assoc($result);
  
  if (!$row) {
    echo "Data tidak ditemukan.";
    exit;
  }
} else {
  echo "Data tidak ditemukan.";
  exit;
}

// Handle tambah favorit
if (isset($_POST['tambah_favorit'])) {
  if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
  }
  
  $username = $_SESSION['username'];
  $wisata_id = $id;
  
  // Cek apakah sudah ada di favorit
  $cek_query = "SELECT * FROM favorit WHERE username='$username' AND wisata_id=$wisata_id";
  $cek_result = mysqli_query($koneksi, $cek_query);
  
  if (mysqli_num_rows($cek_result) == 0) {
    $insert_query = "INSERT INTO favorit (username, wisata_id) VALUES ('$username', $wisata_id)";
    mysqli_query($koneksi, $insert_query);
    
    // Redirect langsung ke index setelah berhasil tambah favorit
    header("Location: index.php?favorit_success=1&wisata=" . urlencode($row['nama_wisata']));
    exit;
  } else {
    // Jika sudah ada di favorit, tetap di detail tapi kasih pesan error
    $error_msg = "Sudah ada di favorit!";
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $row['nama_wisata']; ?> - Detail Wisata</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .detail-page {
      background-color: #F5E9CA;
      min-height: 100vh;
      padding: 20px;
    }

    .detail-card {
      max-width: 900px;
      margin: 0 auto;
      background-color: #B3875B;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      overflow: hidden;
    }

    .carousel-container {
      position: relative;
      max-width: 100%;
      height: 350px;
      overflow: hidden;
    }

    .carousel {
      display: flex;
      transition: transform 0.5s ease;
      height: 100%;
    }

    .carousel img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      flex-shrink: 0;
    }

    .prev, .next {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background-color: rgba(32, 42, 68, 0.7);
      color: white;
      border: none;
      padding: 10px 15px;
      cursor: pointer;
      font-size: 18px;
      border-radius: 5px;
    }

    .prev {
      left: 10px;
    }

    .next {
      right: 10px;
    }

    .detail-info {
      padding: 30px;
      color: #3A2F2A;
    }

    .detail-info h2 {
      font-size: 28px;
      margin-bottom: 10px;
      color: #202A44;
      text-align: center;
    }

    .lokasi {
      font-size: 18px;
      margin-bottom: 25px;
      text-align: center;
      font-weight: bold;
    }

    .deskripsi {
      font-size: 16px;
      line-height: 1.8;
      margin-bottom: 30px;
      text-align: center;
      max-width: 800px;
      margin-left: auto;
      margin-right: auto;
      padding: 0 20px;
    }

    .deskripsi-long {
      font-size: 16px;
      line-height: 1.8;
      margin-bottom: 30px;
      text-align: center;
      max-width: 800px;
      margin-left: auto;
      margin-right: auto;
      padding: 0 20px;
    }

    .action-buttons {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-top: 25px;
    }

    .back-btn, .favorit-btn {
      background-color: #202A44;
      color: white;
      text-decoration: none;
      padding: 12px 30px;
      border-radius: 5px;
      font-size: 14px;
      border: none;
      cursor: pointer;
      transition: background-color 0.3s;
      font-weight: bold;
      font-family: 'Times New Roman', serif;
    }

    .favorit-btn:hover {
      background-color: #10182C;
    }

    .back-btn:hover {
      background-color: #10182C;
    }

    .message {
      text-align: center;
      padding: 12px;
      margin: 15px 0;
      border-radius: 5px;
      font-weight: bold;
      max-width: 500px;
      margin-left: auto;
      margin-right: auto;
    }

    .error {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    @media (max-width: 768px) {
      .carousel-container {
        height: 250px;
      }
      
      .detail-info {
        padding: 20px;
      }
      
      .detail-info h2 {
        font-size: 22px;
      }
      
      .deskripsi {
        font-size: 14px;
        padding: 0 10px;
      }
      
      .action-buttons {
        flex-direction: column;
        align-items: center;
        gap: 10px;
      }
      
      .back-btn, .favorit-btn {
        width: 200px;
      }
    }
  </style>
</head>
<body class="detail-page">
  <div class="detail-card">
    <!-- Carousel untuk 3 foto -->
    <div class="carousel-container">
      <div class="carousel" id="carousel">
        <img src="img/<?php echo $row['gambar']; ?>" alt="<?php echo $row['nama_wisata']; ?>">
        <img src="img/<?php echo $row['gambar2']; ?>" alt="<?php echo $row['nama_wisata']; ?>">
        <img src="img/<?php echo $row['gambar3']; ?>" alt="<?php echo $row['nama_wisata']; ?>">
      </div>
      <button class="prev" onclick="moveSlide(-1)">&#10094;</button>
      <button class="next" onclick="moveSlide(1)">&#10095;</button>
    </div>

    <div class="detail-info">
      <h2><?php echo strtoupper($row['nama_wisata']); ?></h2>
      <p class="lokasi">📍 <?php echo $row['lokasi']; ?></p>
      
      <!-- Deskripsi yang lebih panjang dan di-center -->
      <div class="deskripsi-long">
        <?php 
        // Jika deskripsi di database pendek, kita buat lebih panjang
        $deskripsi = $row['deskripsi'];
        if (strlen($deskripsi) < 200) {
          // Tambahkan deskripsi lebih detail berdasarkan nama wisata
          $nama_wisata = $row['nama_wisata'];
          $deskripsi_lengkap = $deskripsi . "\n\n" . getAdditionalDescription($nama_wisata);
          echo nl2br($deskripsi_lengkap);
        } else {
          echo nl2br($deskripsi);
        }
        
        // Fungsi untuk menambahkan deskripsi tambahan
        function getAdditionalDescription($nama_wisata) {
          $additional_descriptions = [
            'Curug Jenggala' => "Curug Jenggala menawarkan pemandangan alam yang memukau dengan air terjun yang jernih dan hutan hijau yang asri. Tempat ini cocok untuk Anda yang ingin melepas penat dari kesibukan sehari-hari. Suasana sejuk dan udara segar membuat pengunjung betah berlama-lama menikmati keindahan alam.\n\nFasilitas yang tersedia cukup lengkap dengan area parkir yang luas, warung makan, dan spot foto yang instagramable. Cocok untuk dikunjungi bersama keluarga maupun teman.",
            
            'Candi Borobudur' => "Candi Borobudur merupakan warisan budaya dunia yang diakui UNESCO. Candi Buddha terbesar di dunia ini dibangun pada abad ke-9 dengan arsitektur yang megah dan penuh makna filosofis. Relief-relief yang terpahat menceritakan kisah kehidupan Buddha dan ajaran-ajaran spiritual.\n\nSunrise di Borobudur adalah pengalaman yang tak terlupakan, dimana Anda dapat menyaksikan matahari terbit dari balik gunung Merapi dan Merbabu. Jangan lewatkan juga museum Karmawibhangga yang menyimpan koleksi artefak sejarah.",
            
            'Gunung Merbabu' => "Gunung Merbabu dengan ketinggian 3.145 meter di atas permukaan laut menawarkan pendakian yang menantang namun menyenangkan. Terdapat beberapa jalur pendakian seperti Selo, Wekas, dan Tekelan dengan tingkat kesulitan yang berbeda-beda.\n\nPuncak Gunung Merbabu menyuguhkan pemandangan savana yang luas dan hamparan rumput hijau. Dari puncak, Anda dapat melihat gunung-gunung di sekitarnya seperti Merapi, Sumbing, dan Sindoro. Cocok untuk pendaki pemula maupun berpengalaman.",
            
            'Telaga Warna Dieng' => "Telaga Warna Dieng adalah danau vulkanik yang memiliki keunikan warna air yang dapat berubah-ubah tergantung cahaya matahari. Fenomena alam ini disebabkan oleh kandungan belerang yang tinggi dalam air danau. Warna air bisa tampak hijau, biru, atau bahkan kuning keemasan.\n\nDi sekitar telaga terdapat hutan pinus yang asri dan jalan setapak untuk berkeliling. Pagi hari adalah waktu terbaik untuk mengunjungi Telaga Warna ketika kabut masih menyelimuti danau menciptakan suasana mistis dan menakjubkan.",
            
            'Lawang Sewu' => "Lawang Sewu yang berarti 'Seribu Pintu' adalah bangunan bersejarah peninggalan Belanda dengan arsitektur yang megah. Meskipun terkenal dengan cerita misterinya, Lawang Sewu sebenarnya memiliki nilai sejarah yang tinggi sebagai bekas kantor perusahaan kereta api Belanda.\n\nKaca patri yang indah, lorong-lorong yang luas, dan desain arsitektur yang detail membuat Lawang Sewu layak dikunjungi. Kini bangunan ini telah direnovasi dan menjadi salah satu destinasi wisata heritage terpopuler di Semarang.",
            
            'Pantai Menganti' => "Pantai Menganti menawarkan pasir putih yang bersih dan air laut biru kehijauan yang jernih. Dikelilingi oleh tebing-tebing karst yang menjulang tinggi, pantai ini memiliki pemandangan yang spektakuler. Sunset di Pantai Menganti adalah pemandangan yang sangat direkomendasikan.\n\nTerdapat beberapa spot foto yang menarik seperti gardu pandang di atas bukit yang menawarkan panorama pantai dari ketinggian. Cocok untuk camping, piknik, atau sekedar bersantai menikmati angin pantai.",
            
            'Taman Satwa Taru Jurug' => "Taman Satwa Taru Jurug adalah kebun binatang modern yang menjadi tempat konservasi berbagai satwa langka. Terdapat lebih dari 100 spesies hewan dari dalam dan luar negeri yang dapat dilihat pengunjung. Fasilitas yang tersedia sangat lengkap termasuk area bermain anak, edukasi satwa, dan restoran.\n\nKonsep kebun binatang yang natural membuat pengunjung merasa seperti berada di habitat asli hewan. Program edukasi dan feeding time menjadi atraksi yang menarik untuk keluarga dengan anak-anak."
          ];
          
          return $additional_descriptions[$nama_wisata] ?? "Destinasi wisata ini menawarkan pengalaman yang tak terlupakan dengan keindahan alam dan budaya Indonesia yang kaya. Cocok untuk dikunjungi bersama keluarga, teman, atau pasangan. Fasilitas yang tersedia cukup lengkap untuk kenyamanan pengunjung.";
        }
        ?>
      </div>
      
      <!-- Pesan error saja (karena success langsung redirect ke index) -->
      <?php if (isset($error_msg)): ?>
        <div class="message error"><?php echo $error_msg; ?></div>
      <?php endif; ?>
      
      <div class="action-buttons">
        <a href="index.php" class="back-btn">KEMBALI</a>
        <form method="POST" style="display: inline;">
          <button type="submit" name="tambah_favorit" class="favorit-btn">
            TAMBAH FAVORIT
          </button>
        </form>
      </div>
    </div>
  </div>

  <script>
    let slideIndex = 0;
    const slides = document.querySelectorAll('.carousel img');
    const carousel = document.querySelector('.carousel');
    
    showSlide(slideIndex);

    function moveSlide(n) {
      slideIndex += n;
      if (slideIndex >= slides.length) slideIndex = 0;
      if (slideIndex < 0) slideIndex = slides.length - 1;
      showSlide(slideIndex);
    }

    function showSlide(n) {
      const offset = -n * 100;
      carousel.style.transform = `translateX(${offset}%)`;
    }

    // Auto slide setiap 5 detik
    setInterval(() => {
      moveSlide(1);
    }, 5000);
  </script>
</body>
</html>