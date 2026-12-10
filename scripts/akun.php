<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('SEDJATI_DATABASE', true);
require __DIR__ . '/../app/database.php';

$role = $argv[1] ?? '';
$username = $argv[2] ?? '';
$options = array_slice($argv, 3);
$sqlOnly = in_array('--sql', $options, true);
$readPassword = in_array('--password-stdin', $options, true);
if (!in_array($role, ['admin', 'owner'], true) || !preg_match('/^[a-zA-Z0-9_.-]{1,50}$/D', $username)
    || array_diff($options, ['--sql', '--password-stdin']) || count($options) !== count(array_unique($options))) {
    fwrite(STDERR, "Penggunaan: php scripts/akun.php <admin|owner> <username> [--sql] [--password-stdin]\n");
    exit(1);
}

if ($readPassword) {
    $input = fgets(STDIN);
    $password = $input === false ? '' : rtrim($input, "\r\n");
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 6
        || strlen($password) > 72 || strpos($password, "\0") !== false) {
        fwrite(STDERR, "Gunakan password dengan minimal 6 karakter dan maksimal 72 byte.\n");
        exit(1);
    }
} else {
    $password = bin2hex(random_bytes(12));
}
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

if (!$readPassword) {
    fwrite(STDERR, "Password baru untuk $username ($role): $password\n");
}
