<?php
declare(strict_types=1);

require __DIR__ . '/../src/Gateway.php';

$gateway = Gateway::fromEnv();
foreach ($gateway->corsHeaders() as $name => $value) {
    header("$name: $value");
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
[$status, $body] = $gateway->handle(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $path,
    (string) file_get_contents('php://input')
);

http_response_code($status);
if ($status !== 204) {
    header('Content-Type: application/json');
    echo json_encode($body);
}
