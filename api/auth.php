<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = get_current_user_record($pdo);
    json_response([
        'ok'   => true,
        'user' => $user,
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method tidak diizinkan.'], 405);
}

$input = get_json_input();
$action = trim((string)($input['action'] ?? ''));

if ($action === 'logout') {
    unset($_SESSION['user_id']);
    $_SESSION['logged_out'] = true;
    json_response([
        'ok'      => true,
        'message' => 'Berhasil keluar dari akun.',
        'user'    => null,
    ]);
}

if ($action === 'login') {
    $identifier = trim((string)($input['identifier'] ?? $input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($identifier === '' || $password === '') {
        json_response(['ok' => false, 'message' => 'Email/NIM dan password wajib diisi.'], 400);
    }

    $stmt = $pdo->prepare('SELECT id, nim, name, email, password_hash, role FROM users WHERE email = ? OR nim = ? LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_response(['ok' => false, 'message' => 'Email/NIM atau password salah.'], 401);
    }

    $_SESSION['user_id'] = (int)$user['id'];
    unset($_SESSION['logged_out']);
    unset($user['password_hash']);
    $user['id'] = (int)$user['id'];
    $user['is_demo'] = ($user['email'] === 'mahasiswa@binus.ac.id');

    json_response([
        'ok'      => true,
        'message' => 'Login berhasil! Selamat datang, ' . $user['name'] . '.',
        'user'    => $user,
    ]);
}

if ($action === 'register') {
    $nim = trim((string)($input['nim'] ?? ''));
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');

    if ($nim === '' || $name === '' || $email === '' || $password === '') {
        json_response(['ok' => false, 'message' => 'Semua field pendaftaran wajib diisi.'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'message' => 'Format email tidak valid.'], 400);
    }
    if (strlen($password) < 6) {
        json_response(['ok' => false, 'message' => 'Password minimal 6 karakter.'], 400);
    }
    if (strlen($nim) > 20 || strlen($name) > 100) {
        json_response(['ok' => false, 'message' => 'NIM atau nama terlalu panjang.'], 400);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? OR nim = ? LIMIT 1');
    $check->execute([$email, $nim]);
    if ($check->fetch()) {
        json_response(['ok' => false, 'message' => 'Email atau NIM sudah terdaftar.'], 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $insert = $pdo->prepare('INSERT INTO users (nim, name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    $insert->execute([$nim, $name, $email, $hash, 'student']);

    $userId = (int)$pdo->lastInsertId();
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['logged_out']);

    json_response([
        'ok'      => true,
        'message' => 'Akun mahasiswa berhasil dibuat!',
        'user'    => [
            'id'      => $userId,
            'nim'     => $nim,
            'name'    => $name,
            'email'   => $email,
            'role'    => 'student',
            'is_demo' => false,
        ],
    ], 201);
}

json_response(['ok' => false, 'message' => 'Action auth tidak dikenal.'], 400);
