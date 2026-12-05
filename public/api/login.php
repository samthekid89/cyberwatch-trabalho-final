<?php
/**
 * public/api/login.php — iniciar sessão
 * Responsável: Samuel | Contrato: docs/api.md
 * Métodos: POST | Acesso: público
 */

require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/auth.php';

require_method(['POST']);

$body     = read_json_body();
$username = trim((string) ($body['username'] ?? ''));
$password = (string) ($body['password'] ?? '');

if ($username === '' || $password === '') {
    json_error('VALIDATION_ERROR', 'Indica o utilizador e a palavra-passe.', 422);
}

if (strlen($username) > 50 || strlen($password) > 200) {
    json_error('VALIDATION_ERROR', 'Utilizador ou palavra-passe demasiado longos.', 422);
}

$user = attempt_login($username, $password);

if ($user === false) {
    // Fica registado (sem a password) para podermos ver tentativas suspeitas
    $nome = substr(preg_replace('/[^A-Za-z0-9._@-]/', '_', $username), 0, 50);
    log_error('LOGIN FALHADO utilizador=' . $nome . ' ip=' . ($_SERVER['REMOTE_ADDR'] ?? '?'));

    // Mesma mensagem para "utilizador não existe" e "password errada"
    json_error('INVALID_CREDENTIALS', 'Utilizador ou palavra-passe incorretos.', 401);
}

json_ok([
    'user'       => $user,
    'csrf_token' => csrf_token(),
]);
