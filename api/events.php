<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function format_event_row(array $row, array $registeredIds = []): array
{
    $id = (int)$row['id'];
    return [
        'id'               => $id,
        'code'             => 'E' . $id,
        'title'            => $row['title'],
        'category'         => $row['category'],
        'category_icon'    => $row['category_icon'],
        'cover_class'      => $row['cover_class'],
        'organizer'        => $row['organizer'],
        'date'             => $row['date'],
        'time'             => $row['time'],
        'location'         => $row['location'],
        'capacity'         => (int)$row['capacity'],
        'registered_count' => (int)$row['registered_count'],
        'remaining_quota'  => (int)$row['remaining_quota'],
        'fee'              => $row['fee'],
        'description'      => $row['description'],
        'created_by'       => $row['created_by'] !== null ? (int)$row['created_by'] : null,
        'is_registered'    => in_array($id, $registeredIds, true),
    ];
}

function validate_event_payload(PDO $pdo, array $input, bool $requireFutureDate = true): array
{
    $title = trim((string)($input['title'] ?? ''));
    $category = trim((string)($input['category'] ?? ''));
    $organizer = trim((string)($input['organizer'] ?? ''));
    $date = trim((string)($input['date'] ?? ''));
    $time = trim((string)($input['time'] ?? ''));
    $location = trim((string)($input['location'] ?? ''));
    $capacity = (int)($input['capacity'] ?? 0);
    $fee = trim((string)($input['fee'] ?? 'Gratis'));
    $description = trim((string)($input['description'] ?? ''));

    if ($title === '' || $category === '' || $organizer === '' || $date === '' || $time === '' || $location === '' || $description === '') {
        json_response(['ok' => false, 'message' => 'Semua field event wajib diisi.'], 400);
    }
    if (mb_strlen($title) > 100) {
        json_response(['ok' => false, 'message' => 'Nama event maksimal 100 karakter.'], 400);
    }
    if ($capacity < 1 || $capacity > 1000) {
        json_response(['ok' => false, 'message' => 'Kuota peserta harus antara 1 sampai 1000.'], 400);
    }
    if (!in_array($fee, ['Gratis', 'Berbayar'], true)) {
        json_response(['ok' => false, 'message' => 'Biaya pendaftaran harus Gratis atau Berbayar.'], 400);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        json_response(['ok' => false, 'message' => 'Format tanggal tidak valid (YYYY-MM-DD).'], 400);
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
        json_response(['ok' => false, 'message' => 'Format waktu tidak valid (HH:MM).'], 400);
    }
    if ($requireFutureDate && $date < date('Y-m-d')) {
        json_response(['ok' => false, 'message' => 'Tanggal event harus hari ini atau setelahnya.'], 400);
    }

    $catStmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $catStmt->execute([$category]);
    $cat = $catStmt->fetch();
    if (!$cat) {
        json_response(['ok' => false, 'message' => 'Kategori event tidak valid.'], 400);
    }

    return [
        'title'       => $title,
        'category_id' => (int)$cat['id'],
        'organizer'   => $organizer,
        'event_date'  => $date,
        'event_time'  => strlen($time) === 5 ? $time . ':00' : $time,
        'location'    => $location,
        'capacity'    => $capacity,
        'fee'         => $fee,
        'description' => $description,
    ];
}

if ($method === 'GET') {
    $category = trim((string)($_GET['category'] ?? 'Semua'));
    $q = trim((string)($_GET['q'] ?? ''));

    $sql = 'SELECT * FROM v_events_summary WHERE 1=1';
    $params = [];

    if ($category !== '' && $category !== 'Semua') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }

    if ($q !== '') {
        $sql .= ' AND (title LIKE ? OR category LIKE ? OR organizer LIKE ? OR location LIKE ? OR description LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }

    $sql .= ' ORDER BY created_at DESC, id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $user = get_current_user_record($pdo);
    $registeredIds = [];
    if ($user) {
        $regStmt = $pdo->prepare('SELECT event_id FROM registrations WHERE user_id = ?');
        $regStmt->execute([$user['id']]);
        $registeredIds = array_map('intval', $regStmt->fetchAll(PDO::FETCH_COLUMN));
    }

    $events = array_map(fn($row) => format_event_row($row, $registeredIds), $rows);
    json_response([
        'ok'             => true,
        'events'         => $events,
        'registered_ids' => $registeredIds,
    ]);
}

if ($method === 'POST') {
    $user = require_auth_user($pdo);
    $input = get_json_input();
    $data = validate_event_payload($pdo, $input, true);

    $stmt = $pdo->prepare(
        'INSERT INTO events (title, category_id, organizer, event_date, event_time, location, capacity, fee, description, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['title'],
        $data['category_id'],
        $data['organizer'],
        $data['event_date'],
        $data['event_time'],
        $data['location'],
        $data['capacity'],
        $data['fee'],
        $data['description'],
        $user['id'],
    ]);

    $eventId = (int)$pdo->lastInsertId();
    $fetch = $pdo->prepare('SELECT * FROM v_events_summary WHERE id = ? LIMIT 1');
    $fetch->execute([$eventId]);
    $created = $fetch->fetch();

    json_response([
        'ok'      => true,
        'message' => 'Event berhasil dipublikasikan!',
        'event'   => format_event_row($created, []),
    ], 201);
}

if ($method === 'PUT') {
    require_auth_user($pdo);
    $input = get_json_input();
    $eventId = (int)($input['id'] ?? $_GET['id'] ?? 0);

    if ($eventId <= 0) {
        json_response(['ok' => false, 'message' => 'ID event tidak valid.'], 400);
    }

    $existingStmt = $pdo->prepare('SELECT id, registered_count FROM v_events_summary WHERE id = ? LIMIT 1');
    $existingStmt->execute([$eventId]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        json_response(['ok' => false, 'message' => 'Event tidak ditemukan.'], 404);
    }

    $data = validate_event_payload($pdo, $input, false);
    if ($data['capacity'] < (int)$existing['registered_count']) {
        json_response([
            'ok'      => false,
            'message' => 'Kuota tidak boleh lebih kecil dari jumlah peserta yang sudah terdaftar (' . $existing['registered_count'] . ').',
        ], 400);
    }

    $stmt = $pdo->prepare(
        'UPDATE events
         SET title = ?, category_id = ?, organizer = ?, event_date = ?, event_time = ?, location = ?, capacity = ?, fee = ?, description = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $data['title'],
        $data['category_id'],
        $data['organizer'],
        $data['event_date'],
        $data['event_time'],
        $data['location'],
        $data['capacity'],
        $data['fee'],
        $data['description'],
        $eventId,
    ]);

    $fetch = $pdo->prepare('SELECT * FROM v_events_summary WHERE id = ? LIMIT 1');
    $fetch->execute([$eventId]);
    $updated = $fetch->fetch();

    json_response([
        'ok'      => true,
        'message' => 'Event berhasil diperbarui!',
        'event'   => format_event_row($updated, []),
    ]);
}

if ($method === 'DELETE') {
    require_auth_user($pdo);
    $input = get_json_input();
    $eventId = (int)($_GET['id'] ?? $input['id'] ?? 0);

    if ($eventId <= 0) {
        json_response(['ok' => false, 'message' => 'ID event tidak valid.'], 400);
    }

    $stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
    $stmt->execute([$eventId]);

    if ($stmt->rowCount() === 0) {
        json_response(['ok' => false, 'message' => 'Event tidak ditemukan.'], 404);
    }

    json_response([
        'ok'      => true,
        'message' => 'Event berhasil dihapus.',
    ]);
}

json_response(['ok' => false, 'message' => 'Method tidak diizinkan.'], 405);
