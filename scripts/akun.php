<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('SEDJATI_DATABASE', true);
require __DIR__ . '/../app/database.php';

$role = $argv[1] ?? '';
$username = $argv[2] ?? '';
$sqlOnly = ($argv[3] ?? '') === '--sql';
if (!in_array($role, ['admin', 'owner'], true) || !preg_match('/^[a-zA-Z0-9_.-]{1,50}$/D', $username)
    || $argc !== ($sqlOnly ? 4 : 3)) {
    fwrite(STDERR, "Penggunaan: php scripts/akun.php <admin|owner> <username> [--sql]\n");
    exit(1);
}

$password = bin2hex(random_bytes(12));
$hash = password_hash($password, PASSWORD_DEFAULT);

if ($sqlOnly) {
    echo "START TRANSACTION;\n";
    echo "UPDATE users SET password = '$hash', role = '$role' WHERE username = '$username';\n";
    echo "INSERT INTO users (username, password, role)\n";
    echo "SELECT '$username', '$hash', '$role' WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = '$username');\n";
    echo "COMMIT;\n";
} else {
    $db = openDatabase();
    ensureSchema($db);
    $db->begin_transaction();
    try {
        $check = $db->prepare('SELECT id FROM users WHERE username = ? FOR UPDATE');
        $check->bind_param('s', $username);
        $check->execute();
        $result = $check->get_result();
        if ($result->num_rows > 1) {
            throw new RuntimeException('Nama pengguna duplikat. Periksa record akun di database.');
        }
        if ($result->num_rows === 1) {
            $id = $result->fetch_row()[0];
            $stmt = $db->prepare('UPDATE users SET password = ?, role = ? WHERE id = ?');
            $stmt->bind_param('ssi', $hash, $role, $id);
        } else {
            $stmt = $db->prepare('INSERT INTO users (password, role, username) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $hash, $role, $username);
        }
        $stmt->execute();
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

fwrite(STDERR, "Password baru untuk $username ($role): $password\n");
