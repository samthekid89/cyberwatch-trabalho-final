<?php
/**
 * public/api/logout.php — terminar sessão
 * Responsável: Samuel | Contrato: docs/api.md
 * Métodos: POST | Acesso: autenticado
 */

require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/auth.php';

require_method(['POST']);
require_login();     // sem sessão -> 401
verify_csrf();       // token inválido -> 403

logout_user();

json_ok(['logged_out' => true]);
