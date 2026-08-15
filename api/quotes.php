<?php
/**
 * Cortexa Electronics — Quotes (invoices) endpoints
 *   GET    ?action=list                → array of all quotes (no items)
 *   GET    ?action=get&id=...          → one quote + items
 *   POST   ?action=save                → create or update a quote (+ items)
 *   POST   ?action=delete&id=...       → delete a quote (cascade items)
 *
 * Authentication required for everything.
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'list': {
            require_auth();
            $rows = db()->query(
                'SELECT id, doc_type, second_party_name, doc_date,
                        subtotal, total_tax, grand_total, created_at
                 FROM quotes
                 ORDER BY doc_date DESC, created_at DESC, id DESC'
            )->fetchAll();
            // Re-shape to match the JS layer's expected fields
            $out = array_map(static function ($r) {
                return [
                    'id'           => $r['id'],
                    'type'         => $r['doc_type'],
                    'secondParty'  => $r['second_party_name'],
                    'timestamp'    => $r['doc_date'],
                    'subtotal'     => (float)$r['subtotal'],
                    'totalTax'     => (float)$r['total_tax'],
                    'grandTotal'   => (float)$r['grand_total'],
                    'createdAt'    => $r['created_at'],
                ];
            }, $rows);
            json_ok($out);
            break;
        }

        case 'get': {
            require_auth();
            $id = (string)($_GET['id'] ?? '');
            if ($id === '') json_error('Missing id', 400);
            $stmt = db()->prepare('SELECT * FROM quotes WHERE id = ?');
            $stmt->execute([$id]);
            $q = $stmt->fetch();
            if (!$q) json_error('Quote not found', 404);
            $its = db()->prepare('SELECT row_no, item_name, model, qty, price, tax_pct, amount,
                                         warranty, origin, notes
                                  FROM quote_items WHERE quote_id = ? ORDER BY row_no ASC, id ASC');
            $its->execute([$id]);
            $items = $its->fetchAll();
            json_ok([
                'id'               => $q['id'],
                'type'             => $q['doc_type'],
                'firstParty'       => $q['first_party_name'],
                'managerName'      => $q['manager_name'],
                'firstPartySig'    => $q['first_party_sig'],
                'secondParty'      => $q['second_party_name'],
                'secondPartyDetails' => [
                    'name'      => $q['second_party_name'],
                    'address'   => $q['second_address'],
                    'phone'     => $q['second_phone'],
                    'email'     => $q['second_email'],
                    'taxNum'    => $q['second_tax_num'],
                    'signature' => $q['second_sig'],
                ],
                'subtotal'   => (float)$q['subtotal'],
                'totalTax'   => (float)$q['total_tax'],
                'grandTotal' => (float)$q['grand_total'],
                'timestamp'  => $q['doc_date'],
                'items'      => array_map(static function ($it) {
                    return [
                        'no'       => (int)$it['row_no'],
                        'item'     => (string)($it['item_name'] ?? ''),
                        'model'    => (string)($it['model'] ?? ''),
                        'qty'      => (string)$it['qty'],
                        'price'    => (string)$it['price'],
                        'tax'      => (string)$it['tax_pct'],
                        'amount'   => (string)$it['amount'],
                        'warranty' => (string)($it['warranty'] ?? ''),
                        'origin'   => (string)($it['origin'] ?? ''),
                        'notes'    => (string)($it['notes'] ?? ''),
                    ];
                }, $items),
            ]);
            break;
        }

        case 'save': {
            require_auth();
            require_post();
            $in = json_input();
            $id   = trim((string)($in['id'] ?? ''));
            $type = (string)($in['type'] ?? 'quotation');
            if (!in_array($type, ['quotation', 'sales', 'purchase'], true)) {
                json_error('Invalid document type', 400);
            }
            $second = trim((string)($in['secondParty'] ?? ''));
            if ($second === '') json_error('Customer / supplier name is required', 400);
            $items = is_array($in['items'] ?? null) ? $in['items'] : [];
            $details = is_array($in['secondPartyDetails'] ?? null) ? $in['secondPartyDetails'] : [];

            // Totals from items (server-side truth)
            $subtotal = 0.0; $totalTax = 0.0;
            foreach ($items as $it) {
                $q  = (float)($it['qty']   ?? 0);
                $p  = (float)($it['price'] ?? 0);
                $tx = (float)($it['tax']   ?? 0);
                $base = $q * $p;
                $subtotal += $base;
                $totalTax += $base * ($tx / 100.0);
            }
            $grand = $subtotal + $totalTax;

            $docDate = (string)($in['timestamp'] ?? date('Y-m-d'));
            // Normalize to Y-m-d for DATE column
            $ts = strtotime(str_replace('/', '-', $docDate));
            $docDate = $ts ? date('Y-m-d', $ts) : date('Y-m-d');

            // If id is empty, generate one (mirrors front-end logic)
            if ($id === '') {
                $prefix = strtoupper(substr($type, 0, 3));
                $id = sprintf('%s-%s', $prefix, substr((string)time(), -6));
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                // Upsert header
                $sql = 'INSERT INTO quotes
                          (id, doc_type, first_party_name, manager_name, first_party_sig,
                           second_party_name, second_address, second_phone, second_email, second_tax_num, second_sig,
                           subtotal, total_tax, grand_total, doc_date)
                        VALUES
                          (:id, :type, :first_party, :manager, :first_sig,
                           :second, :addr, :phone, :email, :tax, :second_sig,
                           :subtotal, :total_tax, :grand_total, :doc_date)
                        ON DUPLICATE KEY UPDATE
                           doc_type = VALUES(doc_type),
                           first_party_name = VALUES(first_party_name),
                           manager_name = VALUES(manager_name),
                           first_party_sig = VALUES(first_party_sig),
                           second_party_name = VALUES(second_party_name),
                           second_address = VALUES(second_address),
                           second_phone = VALUES(second_phone),
                           second_email = VALUES(second_email),
                           second_tax_num = VALUES(second_tax_num),
                           second_sig = VALUES(second_sig),
                           subtotal = VALUES(subtotal),
                           total_tax = VALUES(total_tax),
                           grand_total = VALUES(grand_total),
                           doc_date = VALUES(doc_date)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':id'           => $id,
                    ':type'         => $type,
                    ':first_party'  => (string)($in['firstParty'] ?? 'Cortexa Electronics LLC'),
                    ':manager'      => (string)($in['managerName'] ?? ''),
                    ':first_sig'    => $in['firstPartySig'] ?? null,
                    ':second'       => $second,
                    ':addr'         => (string)($details['address'] ?? ''),
                    ':phone'        => (string)($details['phone'] ?? ''),
                    ':email'        => (string)($details['email'] ?? ''),
                    ':tax'          => (string)($details['taxNum'] ?? ''),
                    ':second_sig'   => $details['signature'] ?? null,
                    ':subtotal'     => $subtotal,
                    ':total_tax'    => $totalTax,
                    ':grand_total'  => $grand,
                    ':doc_date'     => $docDate,
                ]);

                // Replace items
                $pdo->prepare('DELETE FROM quote_items WHERE quote_id = ?')->execute([$id]);
                if (!empty($items)) {
                    $ins = $pdo->prepare(
                        'INSERT INTO quote_items
                            (quote_id, row_no, item_name, model, qty, price, tax_pct, amount, warranty, origin, notes)
                         VALUES
                            (:qid, :no, :item, :model, :qty, :price, :tax, :amount, :warranty, :origin, :notes)'
                    );
                    $rowNo = 1;
                    foreach ($items as $it) {
                        $q  = (float)($it['qty']   ?? 0);
                        $p  = (float)($it['price'] ?? 0);
                        $tx = (float)($it['tax']   ?? 0);
                        $amount = $q * $p * (1 + $tx / 100.0);
                        $ins->execute([
                            ':qid'     => $id,
                            ':no'      => $rowNo++,
                            ':item'    => (string)($it['item']     ?? ''),
                            ':model'   => (string)($it['model']    ?? ''),
                            ':qty'     => $q,
                            ':price'   => $p,
                            ':tax'     => $tx,
                            ':amount'  => round($amount, 2),
                            ':warranty'=> (string)($it['warranty'] ?? ''),
                            ':origin'  => (string)($it['origin']   ?? ''),
                            ':notes'   => (string)($it['notes']    ?? ''),
                        ]);
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            json_ok([
                'id'         => $id,
                'subtotal'   => round($subtotal, 2),
                'totalTax'   => round($totalTax, 2),
                'grandTotal' => round($grand, 2),
            ]);
            break;
        }

        case 'delete': {
            require_auth();
            require_post();
            $id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
            if ($id === '') json_error('Missing id', 400);
            $stmt = db()->prepare('DELETE FROM quotes WHERE id = ?');
            $stmt->execute([$id]);
            json_ok(['deleted' => $stmt->rowCount() > 0]);
            break;
        }

        default:
            json_error('Unknown action', 400);
    }
} catch (Throwable $e) {
    json_error('Server error: ' . $e->getMessage(), 500);
}
