<?php
/**
 * Cortexa Electronics — Contacts endpoints
 *   GET  ?action=list                  → grouped: { companies:[], customers:[], suppliers:[] }
 *   POST ?action=add {category, name}  → insert
 *   POST ?action=delete {id}           → delete
 *
 * Authentication required.
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'list': {
            require_auth();
            $rows = db()->query(
                'SELECT id, category, name FROM contacts ORDER BY category, name'
            )->fetchAll();
            $out = ['companies' => [], 'customers' => [], 'suppliers' => []];
            foreach ($rows as $r) {
                $key = $r['category'] === 'company'  ? 'companies'
                     : ($r['category'] === 'customer' ? 'customers' : 'suppliers');
                $out[$key][] = ['id' => (int)$r['id'], 'name' => $r['name']];
            }
            json_ok($out);
            break;
        }

        case 'add': {
            require_auth();
            require_post();
            $in = json_input();
            $cat = (string)($in['category'] ?? '');
            $name = trim((string)($in['name'] ?? ''));
            if (!in_array($cat, ['company', 'customer', 'supplier'], true)) {
                json_error('Invalid category', 400);
            }
            if ($name === '') json_error('Name is required', 400);
            try {
                $stmt = db()->prepare('INSERT INTO contacts (category, name) VALUES (?, ?)');
                $stmt->execute([$cat, $name]);
                json_ok(['id' => (int)db()->lastInsertId(), 'category' => $cat, 'name' => $name]);
            } catch (PDOException $e) {
                // Duplicate name in same category → idempotent success
                if ($e->getCode() === '23000') {
                    $row = db()->prepare('SELECT id FROM contacts WHERE category = ? AND name = ?');
                    $row->execute([$cat, $name]);
                    json_ok(['id' => (int)$row->fetchColumn(), 'category' => $cat, 'name' => $name, 'existed' => true]);
                }
                throw $e;
            }
            break;
        }

        case 'delete': {
            require_auth();
            require_post();
            $in = json_input();
            $id = (int)($in['id'] ?? 0);
            if ($id <= 0) json_error('Invalid id', 400);
            db()->prepare('DELETE FROM contacts WHERE id = ?')->execute([$id]);
            json_ok(['deleted' => true]);
            break;
        }

        default:
            json_error('Unknown action', 400);
    }
} catch (Throwable $e) {
    json_error('Server error: ' . $e->getMessage(), 500);
}
