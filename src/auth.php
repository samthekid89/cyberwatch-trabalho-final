<?php
/**
 * src/auth.php — autenticação e utilizador atual
 * Responsável: Samuel
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Inicia a sessão com cookies mais seguros (só uma vez por pedido)
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $config = require __DIR__ . '/../config/config.php';
    $s      = $config['session'];

    ini_set('session.use_strict_mode', '1');    // recusa IDs de sessão inventados
    ini_set('session.use_only_cookies', '1');   // o ID da sessão nunca vai no URL
    ini_set('session.gc_maxlifetime', (string) $s['lifetime']);  // sessão no servidor dura o mesmo que o cookie

    session_name($config['app']['session_name']);
    session_set_cookie_params([
        'lifetime' => $s['lifetime'],
        'path'     => '/',
        'secure'   => $s['secure'],
        'httponly' => $s['httponly'],
        'samesite' => $s['samesite'],
    ]);
    session_start();
}

// Verifica utilizador e password.
// Devolve os dados do utilizador (sem o hash) ou false se falhar.
function attempt_login(string $username, string $password)
{
    // Prepared statement: o valor nunca é colado no SQL (protege de SQL injection)
    $stmt = get_db()->prepare(
        'SELECT id, username, password_hash, role FROM users WHERE username = :username'
    );
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    // Se o utilizador não existe, verificamos contra um hash qualquer.
    // Assim a resposta demora o mesmo tempo e não se descobre quem existe.
    $dummy = '$2y$10$qrS5KfnBLh5Iqm7UaJHMoOdyrqnIAR1kJIXXDicTROQLP9I3z5BZm';
    $hash  = $user['password_hash'] ?? $dummy;
    $ok    = password_verify($password, $hash);

    if (!$user || !$ok) {
        return false;
    }

    start_secure_session();
    session_regenerate_id(true);          // novo identificador de sessão após o login
    unset($_SESSION['csrf_token']);       // token CSRF novo em cada login
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role']    = $user['role'];

    unset($user['password_hash']);        // nunca devolver o hash
    return $user;
}

// Utilizador autenticado neste momento (ou null se não houver sessão).
// Lê sempre da base de dados: se o perfil mudar, a mudança vale logo.
function current_user(): ?array
{
    start_secure_session();

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = get_db()->prepare('SELECT id, username, role FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

// Token CSRF: criado uma vez por sessão
function csrf_token(): string
{
    start_secure_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Verifica o token enviado no header X-CSRF-Token (usar nos pedidos POST)
function verify_csrf(): void
{
    start_secure_session();

    $enviado  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $esperado = $_SESSION['csrf_token'] ?? '';

    if ($esperado === '' || !hash_equals($esperado, $enviado)) {
        json_error('CSRF_INVALID', 'Token de segurança inválido.', 403);
    }
}

// Termina a sessão por completo
function logout_user(): void
{
    start_secure_session();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

// Exige login: devolve o utilizador ou responde 401
function require_login(): array
{
    $user = current_user();

    if ($user === null) {
        json_error('UNAUTHENTICATED', 'Sessão inválida ou expirada. Inicia sessão.', 401);
    }

    return $user;
}

// Exige um perfil (ex.: 'admin'): responde 403 se não tiver
function require_role(string $role): array
{
    $user = require_login();

    if ($user['role'] !== $role) {
        log_error('ACESSO NEGADO utilizador=' . $user['username'] . ' perfil=' . $user['role'] . ' exigido=' . $role);
        json_error('FORBIDDEN', 'Não tens permissão para esta ação.', 403);
    }

    return $user;
}
