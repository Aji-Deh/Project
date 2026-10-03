<?php
require_once 'koneksi.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET: Ambil Data Donasi
if ($method === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    
    if ($user_id) {
        // Ambil donasi milik jamaah tertentu
        $stmt = $pdo->prepare("SELECT * FROM donasi WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$user_id]);
    } else {
        // Ambil seluruh donasi (Untuk Dashboard Pengurus)
        $stmt = $pdo->query("SELECT d.*, u.email FROM donasi d LEFT JOIN users u ON d.user_id = u.id ORDER BY d.id DESC");
    }
    
    $donasi = $stmt->fetchAll();
    echo json_encode(["status" => true, "data" => $donasi]);
} 

// POST: Tambah Donasi Baru & Upload Bukti Transfer
elseif ($method === 'POST') {
    $user_id        = $_POST['user_id'] ?? null;
    $nama_donatur   = $_POST['nama_donatur'] ?? 'Hamba Allah';
    $jenis_zis      = $_POST['jenis_zis'] ?? 'infaq';
    $jumlah         = $_POST['jumlah'] ?? 0;
    $tanggal_donasi = $_POST['tanggal_donasi'] ?? date('Y-m-d');
    $catatan        = $_POST['catatan'] ?? '';

    $bukti_filename = null;
    if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION);
        $bukti_filename = 'bukti_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], 'uploads/' . $bukti_filename);
    }

    $stmt = $pdo->prepare("INSERT INTO donasi (user_id, nama_donatur, jenis_zis, jumlah, tanggal_donasi, bukti_transfer, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$user_id, $nama_donatur, $jenis_zis, $jumlah, $tanggal_donasi, $bukti_filename, $catatan]);

    if ($result) {
        echo json_encode(["status" => true, "message" => "Donasi berhasil dikirim! Menunggu verifikasi pengurus."]);
    } else {
        echo json_encode(["status" => false, "message" => "Gagal menyimpan donasi."]);
    }
} 

// PUT: Update Status Verifikasi (Pengurus/Admin)
elseif ($method === 'PUT') {
    $data   = json_decode(file_get_contents("php://input"), true);
    $id     = $data['id'] ?? null;
    $status = $data['status'] ?? 'terverifikasi';

    if ($id) {
        $stmt = $pdo->prepare("UPDATE donasi SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        echo json_encode(["status" => true, "message" => "Status donasi diperbarui menjadi $status."]);
    } else {
        echo json_encode(["status" => false, "message" => "ID Donasi tidak ditemukan."]);
    }
}

// DELETE: Hapus Data Donasi
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM donasi WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["status" => true, "message" => "Data donasi berhasil dihapus."]);
    }
}
?>