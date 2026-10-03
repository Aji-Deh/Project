<?php
require_once 'koneksi.php';

$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        no_hp VARCHAR(30) NULL,
        role VARCHAR(30) NOT NULL DEFAULT 'jamaah',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$data = json_decode(file_get_contents("php://input"), true);
$action = isset($_GET['action']) ? $_GET['action'] : ($data['action'] ?? 'login');

if ($action === 'users') {
    $stmt = $pdo->query("SELECT id, nama, email, no_hp, role, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();

    echo json_encode([
        "status" => true,
        "users" => $users
    ]);
    exit();
}

// REGISTRASI USER BARU
if ($action === 'register') {
    $nama     = trim($data['nama'] ?? '');
    $email    = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role     = $data['role'] ?? 'jamaah';
    $no_hp    = $data['no_hp'] ?? '';

    if (empty($nama) || empty($email) || empty($password)) {
        echo json_encode(["status" => false, "message" => "Nama, Email, dan Password wajib diisi!"]);
        exit();
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(["status" => false, "message" => "Email sudah terdaftar!"]);
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, no_hp, role) VALUES (?, ?, ?, ?, ?)");

    if ($stmt->execute([$nama, $email, $hashed_password, $no_hp, $role])) {
        echo json_encode([
            "status" => true,
            "message" => "Pendaftaran berhasil! Silakan masuk.",
            "user" => [
                "id" => $pdo->lastInsertId(),
                "nama" => $nama,
                "email" => $email,
                "role" => $role,
                "no_hp" => $no_hp
            ]
        ]);
    } else {
        echo json_encode(["status" => false, "message" => "Gagal mendaftar!"]);
    }
}
// LOGIN USER
elseif ($action === 'login') {
    $email    = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(["status" => false, "message" => "Email dan Password wajib diisi!"]);
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        unset($user['password']); // Keamanan: hapus password dari respon
        echo json_encode([
            "status" => true,
            "message" => "Login berhasil!",
            "user" => $user
        ]);
    } else {
        echo json_encode(["status" => false, "message" => "Email atau password salah!"]);
    }
}
?>