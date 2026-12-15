<?php

function startAuthSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('SEDJATISESSID');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function checkCsrf(): void
{
    $token = $_SESSION['csrf'] ?? '';
    if ($token === '' || !hash_equals($token, postText('csrf'))) {
        abortRequest(403, 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function recognizedRole($role): bool
{
    return in_array($role, ['admin', 'owner'], true);
}

function authenticatedUser(mysqli $db): ?array
{
    if (!isset($_SESSION['user_id'], $_SESSION['password_version'], $_SESSION['last_seen'])) {
        return null;
    }

    $id = $_SESSION['user_id'];
    $stmt = $db->prepare('SELECT id, username, role, password FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !recognizedRole($user['role']) || time() - $_SESSION['last_seen'] >= 8 * 3600
        || !hash_equals($_SESSION['password_version'], hash('sha256', (string) $user['password']))) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }

    $_SESSION['last_seen'] = time();
    unset($user['password']);
    return $user;
}

function legacyDefaultPassword(string $password): bool
{
    return in_array(hash('sha256', strtolower($password)), [
        'f02b7c1e519e4fa436147f7e1399974f9510aa9c8e0cb8be29151eb540f9d214',
        '1bf1f47464ca7eae5bc995f09e9929ca512a9cd939b8faecd26b6179f9824680',
    ], true);
}

function attemptLogin(mysqli $db): bool
{
    $username = postText('username');
    $password = $_POST['password'] ?? '';
    if (!is_string($password) || strlen($password) > 4096 || $username === '' || !lengthAtMost($username, 50)) {
        flash('error', 'Username atau password salah.');
        return false;
    }

    // Simpan pembatasan per alamat klien di database supaya berlaku untuk sesi baru.
    $client = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $now = time();
    $cutoff = $now - 900;
    $limit = $db->prepare('INSERT INTO login_attempts (client_key, window_start, attempts) VALUES (?, ?, 1)
        ON DUPLICATE KEY UPDATE attempts = IF(window_start <= ?, 1, LEAST(attempts + 1, 11)),
        window_start = IF(window_start <= ?, VALUES(window_start), window_start)');
    $limit->bind_param('siii', $client, $now, $cutoff, $cutoff);
    $limit->execute();

    $attempts = $db->prepare('SELECT attempts FROM login_attempts WHERE client_key = ?');
    $attempts->bind_param('s', $client);
    $attempts->execute();
    if ((int) $attempts->get_result()->fetch_row()[0] > 10) {
        header('Retry-After: 900');
        abortRequest(429, 'Terlalu banyak percobaan login. Coba lagi dalam 15 menit.');
    }

    $stmt = $db->prepare('SELECT id, username, role, password FROM users WHERE username = ? LIMIT 2');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->num_rows === 1 ? $result->fetch_assoc() : null;
    $stored = (string) ($user['password'] ?? '');
    $isHash = password_get_info($stored)['algoName'] !== 'unknown';
    $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $validHash = password_verify($password, $isHash ? $stored : $dummyHash);
    $valid = $isHash ? $validHash : (
        $stored !== '' && hash_equals($stored, $password) && !legacyDefaultPassword($password)
    );

    if (!$user || !recognizedRole($user['role']) || !$valid) {
        flash('error', 'Username atau password salah.');
        return false;
    }

    if (!$isHash || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = $db->prepare('UPDATE users SET password = ? WHERE id = ? AND BINARY password = ?');
        $update->bind_param('sis', $hash, $user['id'], $stored);
        $update->execute();
        if ($update->affected_rows !== 1) {
            flash('error', 'Data akun berubah. Silakan masuk kembali.');
            return false;
        }
        $stored = $hash;
    }

    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['id'],
        'password_version' => hash('sha256', $stored),
        'last_seen' => $now,
    ];
    return true;
}

function endAuthSession(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}

function flash(string $type, string $message): void
{
    $_SESSION['toast'] = $type . '|' . $message;
}
