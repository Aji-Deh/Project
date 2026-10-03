<?php
require_once 'koneksi.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET: Ambil Berita / Pengumuman
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM pengumuman ORDER BY id DESC");
    $data = $stmt->fetchAll();
    echo json_encode(["status" => true, "data" => $data]);
} 

// POST: Tambah Pengumuman Baru
elseif ($method === 'POST') {
    $data            = json_decode(file_get_contents("php://input"), true);
    $judul           = $data['judul'] ?? '';
    $kategori        = $data['kategori'] ?? 'Berita';
    $isi             = $data['isi'] ?? '';
    $penulis         = $data['penulis'] ?? 'Pengurus Yayasan';
    $tanggal_publish = $data['tanggal_publish'] ?? date('Y-m-d');

    if (!empty($judul) && !empty($isi)) {
        $stmt = $pdo->prepare("INSERT INTO pengumuman (judul, kategori, isi, penulis, tanggal_publish) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$judul, $kategori, $isi, $penulis, $tanggal_publish]);
        echo json_encode(["status" => true, "message" => "Pengumuman berhasil diterbitkan."]);
    } else {
        echo json_encode(["status" => false, "message" => "Judul dan isi pengumuman wajib diisi."]);
    }
}

// DELETE: Hapus Pengumuman
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM pengumuman WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["status" => true, "message" => "Pengumuman berhasil dihapus."]);
    }
}
?>