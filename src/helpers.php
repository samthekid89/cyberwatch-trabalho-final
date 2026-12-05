<?php
/**
 * src/helpers.php — funções partilhadas por todos os endpoints
 * Responsável: Samuel
 */

// Valores válidos (iguais aos ENUM da base de dados)
const SEVERITIES   = ['low', 'medium', 'high', 'critical'];
const STATUSES     = ['open', 'investigating', 'resolved'];
const ATTACK_TYPES = ['brute_force', 'port_scan', 'suspicious_login'];
const EVENT_TYPES  = ['login_failed', 'port_scan_probe', 'suspicious_login'];
const ROLES        = ['admin', 'analista'];

// Resposta de sucesso: {"ok": true, "data": ...}
function json_ok($data = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// Resposta de erro: {"ok": false, "error": {"code": ..., "message": ...}}
function json_error(string $code, string $message, int $status): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['ok' => false, 'error' => ['code' => $code, 'message' => $message]],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Lê o corpo do pedido (JSON) e devolve um array
function read_json_body(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);

    if (!is_array($data)) {
        json_error('VALIDATION_ERROR', 'Pedido inválido: o corpo não é JSON válido.', 400);
    }

    return $data;
}

// Só deixa passar os métodos HTTP permitidos (ex.: require_method(['GET']))
function require_method(array $allowed): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? '';

    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_error('METHOD_NOT_ALLOWED', 'Método não permitido.', 405);
    }
}

// Escreve uma linha no ficheiro logs/app.log
function log_error(string $message): void
{
    $config = require __DIR__ . '/../config/config.php';
    $linha  = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($config['log_path'] . 'app.log', $linha, FILE_APPEND);
}

// Se algo rebentar sem ser apanhado: regista no log e responde 500 genérico
set_exception_handler(function (Throwable $e): void {
    log_error(get_class($e) . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    json_error('SERVER_ERROR', 'Ocorreu um erro interno. Tenta novamente mais tarde.', 500);
});