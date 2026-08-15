<?php
/**
 * Cortexa Electronics — One-click installer
 *
 * 1. Edit api/config.php with your Hostinger MySQL credentials
 * 2. Upload the whole `cortexa-system/` folder to public_html
 * 3. Open https://yourdomain.com/install.php in your browser
 * 4. Click "Install" — it creates the tables and seeds defaults
 * 5. DELETE install.php from the server (security)
 */

declare(strict_types=1);

@set_time_limit(60);

$config = require __DIR__ . '/api/config.php';
$log = [];
$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'install') {
    try {
        $dsn = sprintf(
            'mysql:host=%s;charset=%s',
            $config['db_host'], $config['db_charset']
        );
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $log[] = '✓ Connected to MySQL server.';

        // Create DB if missing
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $log[] = "✓ Database `{$config['db_name']}` ready.";
        $pdo->exec("USE `{$config['db_name']}`");

        // Re-hash the default password with a fresh salt
        $sql = file_get_contents(__DIR__ . '/database/schema.sql');
        if ($sql === false) throw new RuntimeException('Cannot read database/schema.sql');
        $sql = str_replace(
            '$2y$10$3HJ2vFvT5lG7h.2pG3J8L.W7Tz0H9K1nCm2pJr0yB5wX/e0PzvH0i',
            password_hash('Cortexa@2024', PASSWORD_BCRYPT),
            $sql
        );
        // Strip line comments so they don't merge with the next statement
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        // Split on semicolons that end a statement
        $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\n|$)/', $sql)));
        foreach ($statements as $stmt) {
            if ($stmt === '') continue;
            $pdo->exec($stmt);
        }
        $log[] = '✓ Tables created and seeded (admin user + sample contacts/quotes).';

        // Verify
        $u = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $q = $pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
        $c = $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
        $log[] = "✓ Verified: $u users, $c contacts, $q demo quotes in DB.";

    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<title>Cortexa — Installer</title>
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#0A1F14;color:#e6efe7;margin:0;padding:40px}
  .card{max-width:720px;margin:0 auto;background:#143D31;padding:32px;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.4)}
  h1{color:#C9A84C;margin:0 0 8px;font-size:26px}
  .sub{color:#9DBDA5;margin-bottom:24px}
  pre{background:#0A1F14;color:#cfe5d4;padding:18px;border-radius:10px;white-space:pre-wrap;font-size:14px;line-height:1.6;max-height:340px;overflow:auto}
  .err{background:#7a1f25;color:#fff;padding:14px;border-radius:8px;margin-bottom:16px}
  .ok{background:#1B4D3E;color:#fff;padding:14px;border-radius:8px;margin-top:16px}
  button{background:linear-gradient(135deg,#1B4D3E 0%,#40916C 100%);color:#fff;border:none;padding:14px 28px;border-radius:10px;font-size:16px;font-weight:600;cursor:pointer}
  button:hover{transform:translateY(-2px)}
  .btn-danger{background:linear-gradient(135deg,#7a1f25 0%,#a83239 100%)}
  a{color:#C9A84C}
  code{background:#0A1F14;padding:2px 6px;border-radius:4px;color:#C9A84C}
  ol{line-height:1.9;color:#cfe5d4}
</style>
</head>
<body>
<div class="card">
  <h1>Cortexa Electronics — Installer</h1>
  <div class="sub">MySQL-backed Quotation &amp; Invoice System</div>

  <p style="color:#cfe5d4"><strong>How to use this installer</strong></p>
  <ol>
    <li>Create a MySQL database in Hostinger hPanel &rarr; <em>Databases &rarr; MySQL</em>.</li>
    <li>Open <code>api/config.php</code> and fill in <code>db_host</code>, <code>db_name</code>, <code>db_user</code>, <code>db_pass</code>.</li>
    <li>Upload the entire <code>cortexa-system/</code> folder to <code>public_html</code>.</li>
    <li>Reload this page and click <strong>Install</strong>.</li>
    <li>Open <code>index.html</code> and log in with <code>admin@cortexa-electronics.com</code> / <code>Cortexa@2024</code>.</li>
    <li><strong>Delete <code>install.php</code> from the server</strong> after installation.</li>
  </ol>

  <?php if ($err): ?>
    <div class="err"><strong>Error:</strong> <?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <?php if (!empty($log) && !$err): ?>
    <pre><?= htmlspecialchars(implode("\n", $log)) ?></pre>
    <div class="ok">Installation complete. You can now <a href="index.html">open the app</a>.</div>
  <?php else: ?>
    <form method="post" style="margin-top:24px">
      <input type="hidden" name="action" value="install">
      <button type="submit">▶ Install now</button>
    </form>
    <p style="margin-top:24px;color:#9DBDA5;font-size:13px">
      Current config target: <code><?= htmlspecialchars($config['db_host']) ?>/<?= htmlspecialchars($config['db_name']) ?></code> as <code><?= htmlspecialchars($config['db_user']) ?></code>
    </p>
  <?php endif; ?>
</div>
</body>
</html>
