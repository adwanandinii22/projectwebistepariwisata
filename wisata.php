<?php
session_start();
include '../koneksi.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Handle tambah wisata
if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_wisata']);
    $lokasi = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $kategori = isset($_POST['kategori']) ? mysqli_real_escape_string($koneksi, $_POST['kategori']) : 'Lainnya';
    
    // Handle upload gambar
    $gambar = uploadGambar('gambar');
    $gambar2 = uploadGambar('gambar2');
    $gambar3 = uploadGambar('gambar3');
    
    if ($gambar && $gambar2 && $gambar3) {
        $query = "INSERT INTO wisata (nama_wisata, lokasi, deskripsi, gambar, gambar2, gambar3, kategori) 
                  VALUES ('$nama', '$lokasi', '$deskripsi', '$gambar', '$gambar2', '$gambar3', '$kategori')";
        
        if (mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "Wisata berhasil ditambahkan!";
            header("Location: wisata.php");
            exit;
        } else {
            $_SESSION['error'] = "Gagal menambahkan wisata: " . mysqli_error($koneksi);
        }
    }
}

// Handle edit wisata
if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_wisata']);
    $lokasi = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $kategori = isset($_POST['kategori']) ? mysqli_real_escape_string($koneksi, $_POST['kategori']) : 'Lainnya';
    
    // Jika ada gambar baru diupload
    $update_gambar = "";
    if (!empty($_FILES['gambar']['name'])) {
        $gambar = uploadGambar('gambar');
        if ($gambar) $update_gambar .= ", gambar='$gambar'";
    }
    if (!empty($_FILES['gambar2']['name'])) {
        $gambar2 = uploadGambar('gambar2');
        if ($gambar2) $update_gambar .= ", gambar2='$gambar2'";
    }
    if (!empty($_FILES['gambar3']['name'])) {
        $gambar3 = uploadGambar('gambar3');
        if ($gambar3) $update_gambar .= ", gambar3='$gambar3'";
    }
    
    $query = "UPDATE wisata SET 
              nama_wisata='$nama', 
              lokasi='$lokasi', 
              deskripsi='$deskripsi',
              kategori='$kategori'
              $update_gambar
              WHERE id=$id";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Wisata berhasil diupdate!";
        header("Location: wisata.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal mengupdate wisata: " . mysqli_error($koneksi);
    }
}

// Handle hapus wisata
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Hapus juga dari favorit jika ada
    mysqli_query($koneksi, "DELETE FROM favorit WHERE wisata_id=$id");
    
    if (mysqli_query($koneksi, "DELETE FROM wisata WHERE id=$id")) {
        $_SESSION['success'] = "Wisata berhasil dihapus!";
        header("Location: wisata.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menghapus wisata: " . mysqli_error($koneksi);
    }
}

// Fungsi upload gambar
function uploadGambar($input_name) {
    if ($_FILES[$input_name]['error'] === 4) {
        return ''; // Tidak ada file diupload
    }
    
    $nama_file = $_FILES[$input_name]['name'];
    $ukuran_file = $_FILES[$input_name]['size'];
    $tmp_file = $_FILES[$input_name]['tmp_name'];
    $error = $_FILES[$input_name]['error'];
    
    // Cek apakah ada error
    if ($error !== 0) {
        $_SESSION['error'] = "Error upload gambar: $error";
        return false;
    }
    
    // Validasi ekstensi file
    $ekstensi_valid = ['jpg', 'jpeg', 'png', 'gif'];
    $ekstensi_file = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    
    if (!in_array($ekstensi_file, $ekstensi_valid)) {
        $_SESSION['error'] = "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.";
        return false;
    }
    
    // Validasi ukuran file (max 2MB)
    if ($ukuran_file > 2097152) {
        $_SESSION['error'] = "Ukuran file terlalu besar. Maksimal 2MB.";
        return false;
    }
    
    // Generate nama file unik
    $nama_file_baru = uniqid() . '_' . date('Ymd') . '.' . $ekstensi_file;
    $tujuan = '../img/' . $nama_file_baru;
    
    if (move_uploaded_file($tmp_file, $tujuan)) {
        return $nama_file_baru;
    } else {
        $_SESSION['error'] = "Gagal mengupload gambar.";
        return false;
    }
}

// Ambil semua wisata
$query_wisata = mysqli_query($koneksi, "SELECT * FROM wisata ORDER BY id DESC");

// Ambil data untuk edit
$wisata_edit = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $result_edit = mysqli_query($koneksi, "SELECT * FROM wisata WHERE id=$id_edit");
    if (mysqli_num_rows($result_edit) > 0) {
        $wisata_edit = mysqli_fetch_assoc($result_edit);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Wisata - Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background-color: #f5f5f5;
      display: flex;
    }
    
    /* Sidebar */
    .sidebar {
      width: 250px;
      background-color: #202A44;
      color: white;
      height: 100vh;
      position: fixed;
      padding-top: 20px;
    }
    
    .sidebar-header {
      padding: 20px;
      text-align: center;
      border-bottom: 1px solid #34495e;
    }
    
    .sidebar-header h2 {
      font-size: 20px;
      margin-bottom: 5px;
    }
    
    .sidebar-header p {
      font-size: 14px;
      color: #bdc3c7;
    }
    
    .sidebar-menu {
      padding: 20px 0;
    }
    
    .sidebar-menu ul {
      list-style: none;
    }
    
    .sidebar-menu li {
      margin-bottom: 5px;
    }
    
    .sidebar-menu a {
      display: block;
      padding: 12px 20px;
      color: #ecf0f1;
      text-decoration: none;
      transition: 0.3s;
    }
    
    .sidebar-menu a:hover {
      background-color: #34495e;
      border-left: 4px solid #3498db;
    }
    
    .sidebar-menu .active {
      background-color: #34495e;
      border-left: 4px solid #3498db;
    }
    
    .sidebar-logout {
      position: absolute;
      bottom: 20px;
      width: 100%;
    }
    
    /* Main Content */
    .main-content {
      flex: 1;
      margin-left: 250px;
      padding: 20px;
    }
    
    .header {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .header h1 {
      color: #2c3e50;
      font-size: 24px;
    }
    
    /* Buttons */
    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s;
    }
    
    .btn i {
      font-size: 16px;
    }
    
    .btn-primary {
      background-color: #3498db;
      color: white;
    }
    
    .btn-primary:hover {
      background-color: #2980b9;
      transform: translateY(-2px);
    }
    
    .btn-success {
      background-color: #27ae60;
      color: white;
    }
    
    .btn-success:hover {
      background-color: #219653;
      transform: translateY(-2px);
    }
    
    .btn-warning {
      background-color: #f39c12;
      color: white;
    }
    
    .btn-warning:hover {
      background-color: #d68910;
      transform: translateY(-2px);
    }
    
    .btn-danger {
      background-color: #e74c3c;
      color: white;
    }
    
    .btn-danger:hover {
      background-color: #c0392b;
      transform: translateY(-2px);
    }
    
    .btn-info {
      background-color: #17a2b8;
      color: white;
    }
    
    .btn-info:hover {
      background-color: #138496;
      transform: translateY(-2px);
    }
    
    /* Table */
    .table-container {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      overflow-x: auto;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 800px;
    }
    
    th, td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #e0e0e0;
    }
    
    th {
      background-color: #f8f9fa;
      color: #333;
      font-weight: 600;
      position: sticky;
      top: 0;
    }
    
    tr:hover {
      background-color: #f9f9f9;
    }
    
    .action-buttons {
      display: flex;
      gap: 8px;
    }
    
    /* Modal */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
      overflow-y: auto;
      padding: 20px 0;
    }
    
    .modal-content {
      background-color: white;
      margin: 50px auto;
      padding: 30px;
      border-radius: 10px;
      width: 90%;
      max-width: 600px;
      box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    }
    
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 1px solid #eee;
    }
    
    .modal-header h2 {
      color: #2c3e50;
      font-size: 24px;
    }
    
    .close {
      font-size: 28px;
      color: #7f8c8d;
      cursor: pointer;
      transition: color 0.3s;
    }
    
    .close:hover {
      color: #e74c3c;
    }
    
    /* Form */
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #2c3e50;
    }
    
    .form-group input[type="text"],
    .form-group input[type="file"],
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 14px;
      transition: border 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      border-color: #3498db;
      outline: none;
      box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
    }
    
    .form-group textarea {
      height: 120px;
      resize: vertical;
    }
    
    .file-info {
      font-size: 12px;
      color: #7f8c8d;
      margin-top: 5px;
    }
    
    .current-images {
      display: flex;
      gap: 10px;
      margin-top: 10px;
      flex-wrap: wrap;
    }
    
    .current-image {
      width: 80px;
      height: 60px;
      object-fit: cover;
      border-radius: 5px;
      border: 1px solid #ddd;
    }
    
    /* Alert */
    .alert {
      padding: 15px 20px;
      margin-bottom: 20px;
      border-radius: 5px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    .alert-danger {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    
    .close-alert {
      background: none;
      border: none;
      font-size: 20px;
      cursor: pointer;
      color: inherit;
    }
    
    /* Image Preview */
    .img-preview {
      width: 80px;
      height: 60px;
      object-fit: cover;
      border-radius: 5px;
      border: 1px solid #ddd;
    }
    
    .preview-container {
      display: flex;
      gap: 10px;
      margin-top: 10px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
      .sidebar {
        width: 70px;
      }
      
      .sidebar-header h2,
      .sidebar-header p,
      .sidebar-menu a span {
        display: none;
      }
      
      .sidebar-menu a {
        text-align: center;
        padding: 15px 10px;
      }
      
      .main-content {
        margin-left: 70px;
      }
      
      .action-buttons {
        flex-direction: column;
      }
      
      .btn {
        padding: 8px 12px;
        font-size: 12px;
      }
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header">
      <h2>Admin Panel</h2>
      <p>Pariwisata Indonesia</p>
    </div>
    
    <div class="sidebar-menu">
      <ul>
        <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
        <li><a href="wisata.php" class="active"><i class="fas fa-mountain"></i> <span>Kelola Wisata</span></a></li>
        <li><a href="users.php"><i class="fas fa-users"></i> <span>Kelola Users</span></a></li>
        <li><a href="kategori.php"><i class="fas fa-tags"></i> <span>Kelola Kategori</span></a></li>
      </ul>
    </div>
    
    <div class="sidebar-logout">
      <ul>
        <li><a href="../index.php"><i class="fas fa-globe"></i> <span>Lihat Website</span></a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
      </ul>
    </div>
  </div>
  
  <!-- Main Content -->
  <div class="main-content">
    <div class="header">
      <h1><i class="fas fa-mountain"></i> Kelola Wisata</h1>
      <button class="btn btn-primary" onclick="tambahWisata()">
        <i class="fas fa-plus"></i> Tambah Wisata
      </button>
    </div>
    
    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success">
        <?php echo $_SESSION['success']; ?>
        <button class="close-alert" onclick="this.parentElement.style.display='none'">&times;</button>
      </div>
      <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger">
        <?php echo $_SESSION['error']; ?>
        <button class="close-alert" onclick="this.parentElement.style.display='none'">&times;</button>
      </div>
      <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <!-- Table Wisata -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Gambar</th>
            <th>Nama Wisata</th>
            <th>Lokasi</th>
            <th>Kategori</th>
            <th>Deskripsi</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($query_wisata) > 0): ?>
            <?php $no = 1; while ($row = mysqli_fetch_assoc($query_wisata)): ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td>
                <div class="preview-container">
                  <img src="../img/<?php echo $row['gambar']; ?>" class="img-preview" alt="Gambar 1">
                  <img src="../img/<?php echo $row['gambar2']; ?>" class="img-preview" alt="Gambar 2">
                  <img src="../img/<?php echo $row['gambar3']; ?>" class="img-preview" alt="Gambar 3">
                </div>
              </td>
              <td><?php echo $row['nama_wisata']; ?></td>
              <td><?php echo $row['lokasi']; ?></td>
              <td>
                <span style="background-color: #e3f2fd; color: #1976d2; padding: 3px 8px; border-radius: 20px; font-size: 12px;">
                  <?php echo $row['kategori'] ?? 'Lainnya'; ?>
                </span>
              </td>
              <td><?php echo substr($row['deskripsi'], 0, 100) . '...'; ?></td>
              <td>
                <div class="action-buttons">
                  <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  <a href="?hapus=<?php echo $row['id']; ?>" class="btn btn-danger" 
                     onclick="return confirm('Yakin menghapus wisata <?php echo $row['nama_wisata']; ?>?')">
                    <i class="fas fa-trash"></i> Hapus
                  </a>
                  <a href="../detail.php?id=<?php echo $row['id']; ?>" class="btn btn-info" target="_blank">
                    <i class="fas fa-eye"></i> Lihat
                  </a>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                <i class="fas fa-info-circle" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                <p style="font-size: 16px;">Belum ada data wisata</p>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  
  <!-- Modal Tambah/Edit Wisata -->
  <div id="modalWisata" class="modal" style="<?php echo $wisata_edit ? 'display: block;' : ''; ?>">
    <div class="modal-content">
      <div class="modal-header">
        <h2>
          <i class="fas <?php echo $wisata_edit ? 'fa-edit' : 'fa-plus'; ?>"></i>
          <?php echo $wisata_edit ? 'Edit Wisata' : 'Tambah Wisata Baru'; ?>
        </h2>
        <span class="close" onclick="closeModal()">&times;</span>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <?php if ($wisata_edit): ?>
          <input type="hidden" name="id" value="<?php echo $wisata_edit['id']; ?>">
          <input type="hidden" name="edit" value="1">
        <?php else: ?>
          <input type="hidden" name="tambah" value="1">
        <?php endif; ?>
        
        <div class="form-group">
          <label>Nama Wisata *</label>
          <input type="text" name="nama_wisata" 
                 value="<?php echo $wisata_edit ? $wisata_edit['nama_wisata'] : ''; ?>" 
                 required placeholder="Contoh: Candi Borobudur">
        </div>
        
        <div class="form-group">
          <label>Lokasi *</label>
          <input type="text" name="lokasi" 
                 value="<?php echo $wisata_edit ? $wisata_edit['lokasi'] : ''; ?>" 
                 required placeholder="Contoh: Magelang, Jawa Tengah">
        </div>
        
        <div class="form-group">
          <label>Kategori</label>
          <select name="kategori">
            <option value="Alam" <?php echo ($wisata_edit && $wisata_edit['kategori'] == 'Alam') ? 'selected' : ''; ?>>Alam</option>
            <option value="Budaya" <?php echo ($wisata_edit && $wisata_edit['kategori'] == 'Budaya') ? 'selected' : ''; ?>>Budaya</option>
            <option value="Sejarah" <?php echo ($wisata_edit && $wisata_edit['kategori'] == 'Sejarah') ? 'selected' : ''; ?>>Sejarah</option>
            <option value="Religi" <?php echo ($wisata_edit && $wisata_edit['kategori'] == 'Religi') ? 'selected' : ''; ?>>Religi</option>
            <option value="Kuliner" <?php echo ($wisata_edit && $wisata_edit['kategori'] == 'Kuliner') ? 'selected' : ''; ?>>Kuliner</option>
            <option value="Lainnya" <?php echo (!$wisata_edit || $wisata_edit['kategori'] == 'Lainnya') ? 'selected' : ''; ?>>Lainnya</option>
          </select>
        </div>
        
        <div class="form-group">
          <label>Deskripsi *</label>
          <textarea name="deskripsi" required placeholder="Deskripsi lengkap tentang wisata..."><?php echo $wisata_edit ? $wisata_edit['deskripsi'] : ''; ?></textarea>
        </div>
        
        <!-- Gambar 1 -->
        <div class="form-group">
          <label>Gambar 1 * <?php if ($wisata_edit): ?><small>(biarkan kosong jika tidak ingin mengganti)</small><?php endif; ?></label>
          <input type="file" name="gambar" accept="image/*" <?php echo !$wisata_edit ? 'required' : ''; ?>>
          <div class="file-info">Format: JPG, PNG, GIF | Maks: 2MB</div>
          <?php if ($wisata_edit && $wisata_edit['gambar']): ?>
            <div class="current-images">
              <span>Gambar saat ini:</span>
              <img src="../img/<?php echo $wisata_edit['gambar']; ?>" class="current-image" alt="Gambar 1">
            </div>
          <?php endif; ?>
        </div>
        
        <!-- Gambar 2 -->
        <div class="form-group">
          <label>Gambar 2 * <?php if ($wisata_edit): ?><small>(biarkan kosong jika tidak ingin mengganti)</small><?php endif; ?></label>
          <input type="file" name="gambar2" accept="image/*" <?php echo !$wisata_edit ? 'required' : ''; ?>>
          <div class="file-info">Format: JPG, PNG, GIF | Maks: 2MB</div>
          <?php if ($wisata_edit && $wisata_edit['gambar2']): ?>
            <div class="current-images">
              <span>Gambar saat ini:</span>
              <img src="../img/<?php echo $wisata_edit['gambar2']; ?>" class="current-image" alt="Gambar 2">
            </div>
          <?php endif; ?>
        </div>
        
        <!-- Gambar 3 -->
        <div class="form-group">
          <label>Gambar 3 * <?php if ($wisata_edit): ?><small>(biarkan kosong jika tidak ingin mengganti)</small><?php endif; ?></label>
          <input type="file" name="gambar3" accept="image/*" <?php echo !$wisata_edit ? 'required' : ''; ?>>
          <div class="file-info">Format: JPG, PNG, GIF | Maks: 2MB</div>
          <?php if ($wisata_edit && $wisata_edit['gambar3']): ?>
            <div class="current-images">
              <span>Gambar saat ini:</span>
              <img src="../img/<?php echo $wisata_edit['gambar3']; ?>" class="current-image" alt="Gambar 3">
            </div>
          <?php endif; ?>
        </div>
        
        <div style="display: flex; gap: 10px; margin-top: 30px;">
          <button type="submit" class="btn btn-success" style="flex: 1;">
            <i class="fas fa-save"></i> <?php echo $wisata_edit ? 'Update Wisata' : 'Simpan Wisata'; ?>
          </button>
          <button type="button" class="btn btn-danger" onclick="closeModal()" style="flex: 1;">
            <i class="fas fa-times"></i> Batal
          </button>
        </div>
      </form>
    </div>
  </div>
  
  <script>
    function tambahWisata() {
      document.getElementById('modalWisata').style.display = 'block';
      // Reset form jika ada
      const form = document.querySelector('#modalWisata form');
      if (form) form.reset();
    }
    
    function closeModal() {
      document.getElementById('modalWisata').style.display = 'none';
      // Redirect ke halaman tanpa parameter edit
      if (window.location.search.includes('edit=')) {
        window.location.href = 'wisata.php';
      }
    }
    
    // Tutup modal saat klik di luar
    window.onclick = function(event) {
      const modal = document.getElementById('modalWisata');
      if (event.target === modal) {
        closeModal();
      }
    }
    
    // Auto close alert setelah 5 detik
    setTimeout(() => {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => {
          alert.style.display = 'none';
        }, 500);
      });
    }, 5000);
    
    // Preview image sebelum upload
    document.addEventListener('DOMContentLoaded', function() {
      const fileInputs = document.querySelectorAll('input[type="file"]');
      fileInputs.forEach(input => {
        input.addEventListener('change', function(e) {
          const file = e.target.files[0];
          if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
              // Cari parent form-group
              const formGroup = input.closest('.form-group');
              // Hapus preview sebelumnya
              const oldPreview = formGroup.querySelector('.preview-upload');
              if (oldPreview) oldPreview.remove();
              
              // Buat preview baru
              const preview = document.createElement('div');
              preview.className = 'preview-upload';
              preview.innerHTML = `
                <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                  <strong>Preview:</strong>
                  <img src="${e.target.result}" style="width: 100px; height: 80px; object-fit: cover; border-radius: 5px; margin-top: 5px;">
                </div>
              `;
              formGroup.appendChild(preview);
            }
            reader.readAsDataURL(file);
          }
        });
      });
    });
  </script>
</body>
</html>