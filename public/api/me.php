<?php
/**
 * public/api/me.php — utilizador atual
 * Responsável: Samuel | Contrato: docs/api.md
 * Métodos: GET | Acesso: autenticado
 */

require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/auth.php';

require_method(['GET']);

$user = require_login();   // sem sessão -> 401 UNAUTHENTICATED

json_ok([
    'user'       => $user,
    'csrf_token' => csrf_token(),
]);
