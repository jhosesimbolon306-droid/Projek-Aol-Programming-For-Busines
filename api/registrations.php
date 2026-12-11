<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function fetch_event_summary(PDO $pdo, int $eventId, bool $isRegistered): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM v_events_summary WHERE id = ? LIMIT 1');
    $stmt->execute([$eventId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    return [
        'id'               => (int)$row['id'],
        'code'             => 'E' . (int)$row['id'],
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
        'is_registered'    => $isRegistered,
    ];
}

if ($method === 'GET') {
    $user = get_current_user_record($pdo);
    if (!$user) {
        json_response([
            'ok'             => true,
            'events'         => [],
            'registered_ids' => [],
        ]);
    }

    $stmt = $pdo->prepare(
        'SELECT v.*, r.registered_at
         FROM registrations r
         INNER JOIN v_events_summary v ON v.id = r.event_id
         WHERE r.user_id = ?
         ORDER BY r.registered_at DESC'
    );
    $stmt->execute([$user['id']]);
    $rows = $stmt->fetchAll();

    $events = [];
    $ids = [];
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $ids[] = $id;
        $events[] = [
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
            'registered_at'    => $row['registered_at'],
            'is_registered'    => true,
        ];
    }

    json_response([
        'ok'             => true,
        'events'         => $events,
        'registered_ids' => $ids,
    ]);
}

if ($method === 'POST') {
    $user = require_auth_user($pdo);
    $input = get_json_input();
    $eventId = (int)($input['event_id'] ?? 0);

    if ($eventId <= 0) {
        json_response(['ok' => false, 'message' => 'ID event tidak valid.'], 400);
    }

    try {
        $pdo->beginTransaction();

        $evStmt = $pdo->prepare('SELECT id, capacity FROM events WHERE id = ? FOR UPDATE');
        $evStmt->execute([$eventId]);
        $event = $evStmt->fetch();
        if (!$event) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Event tidak ditemukan.'], 404);
        }

        $dupStmt = $pdo->prepare('SELECT id FROM registrations WHERE user_id = ? AND event_id = ? LIMIT 1');
        $dupStmt->execute([$user['id'], $eventId]);
        if ($dupStmt->fetch()) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Kamu sudah terdaftar di event ini.'], 409);
        }

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = ?');
        $cntStmt->execute([$eventId]);
        $currentCount = (int)$cntStmt->fetchColumn();

        if ($currentCount >= (int)$event['capacity']) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Maaf, kuota peserta untuk event ini sudah penuh.'], 409);
        }

        $insStmt = $pdo->prepare('INSERT INTO registrations (user_id, event_id) VALUES (?, ?)');
        $insStmt->execute([$user['id'], $eventId]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(['ok' => false, 'message' => 'Gagal memproses pendaftaran: ' . $e->getMessage()], 500);
    }

    json_response([
        'ok'      => true,
        'message' => 'Berhasil mendaftar! Event tersimpan di Event Saya.',
        'event'   => fetch_event_summary($pdo, $eventId, true),
    ], 201);
}

if ($method === 'DELETE') {
    $user = require_auth_user($pdo);
    $input = get_json_input();
    $eventId = (int)($_GET['event_id'] ?? $input['event_id'] ?? 0);

    if ($eventId <= 0) {
        json_response(['ok' => false, 'message' => 'ID event tidak valid.'], 400);
    }

    $stmt = $pdo->prepare('DELETE FROM registrations WHERE user_id = ? AND event_id = ?');
    $stmt->execute([$user['id'], $eventId]);

    if ($stmt->rowCount() === 0) {
        json_response(['ok' => false, 'message' => 'Pendaftaran tidak ditemukan.'], 404);
    }

    json_response([
        'ok'      => true,
        'message' => 'Pendaftaran event dibatalkan.',
        'event'   => fetch_event_summary($pdo, $eventId, false),
    ]);
}

json_response(['ok' => false, 'message' => 'Method tidak diizinkan.'], 405);
