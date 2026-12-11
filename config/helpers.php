<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function get_current_user_record(PDO $pdo): ?array
{
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT id, nim, name, email, role FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user) {
            $user['id'] = (int)$user['id'];
            $user['is_demo'] = ($user['email'] === 'mahasiswa@binus.ac.id');
            return $user;
        }
        unset($_SESSION['user_id']);
    }

    if (!empty($_SESSION['logged_out'])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, nim, name, email, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute(['mahasiswa@binus.ac.id']);
    $demo = $stmt->fetch();
    if ($demo) {
        $_SESSION['user_id'] = (int)$demo['id'];
        $demo['id'] = (int)$demo['id'];
        $demo['is_demo'] = true;
        return $demo;
    }

    return null;
}

function require_auth_user(PDO $pdo): array
{
    $user = get_current_user_record($pdo);
    if (!$user) {
        json_response([
            'ok'      => false,
            'message' => 'Silakan login terlebih dahulu untuk melakukan aksi ini.',
        ], 401);
    }
    return $user;
}
