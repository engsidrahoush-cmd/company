<?php
/**
 * Cortexa Electronics — Auth endpoints
 *   POST ?action=login   {email, password}    → sets session
 *   POST ?action=logout                       → destroys session
 *   GET  ?action=check                        → {authenticated: bool, user?: {...}}
 *   POST ?action=change_password {old, new}   → change current user's password
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'check': {
            if (!empty($_SESSION['user'])) {
                json_ok(['authenticated' => true, 'user' => $_SESSION['user']]);
            }
            json_ok(['authenticated' => false]);
            break;
        }

        case 'login': {
            require_post();
            $in  = json_input();
            $email    = trim((string)($in['email'] ?? ''));
            $password = (string)($in['password'] ?? '');
            if ($email === '' || $password === '') {
                json_error('Email and password are required', 400);
            }
            $stmt = db()->prepare('SELECT id, email, password_hash, display_name, is_active
                                   FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $u = $stmt->fetch();
            if (!$u || (int)$u['is_active'] !== 1 || !password_verify($password, $u['password_hash'])) {
                json_error('Invalid email or password', 401);
            }
            // Regenerate session id on successful login (fixation guard)
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'           => (int)$u['id'],
                'email'        => $u['email'],
                'display_name' => $u['display_name'],
            ];
            json_ok(['user' => $_SESSION['user']]);
            break;
        }

        case 'logout': {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']);
            }
            session_destroy();
            json_ok(['logged_out' => true]);
            break;
        }

        case 'change_password': {
            require_post();
            $user = require_auth();
            $in = json_input();
            $old = (string)($in['old'] ?? '');
            $new = (string)($in['new'] ?? '');
            if (strlen($new) < 8) json_error('New password must be at least 8 characters', 400);
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$user['id']]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($old, $row['password_hash'])) {
                json_error('Current password is incorrect', 401);
            }
            $newHash = password_hash($new, PASSWORD_BCRYPT);
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
            json_ok(['changed' => true]);
            break;
        }

        default:
            json_error('Unknown action', 400);
    }
} catch (Throwable $e) {
    json_error('Server error: ' . $e->getMessage(), 500);
}
