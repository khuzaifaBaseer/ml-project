<?php
declare(strict_types=1);

/**
 * Thin PHP REST gateway in front of the Python (Flask) model service.
 * The model itself runs in Python; PHP validates input, handles CORS
 * and forwards requests to the model service.
 */
final class Gateway
{
    public function __construct(
        private string $modelServiceUrl,
        private string $allowedOrigin = '*',
        private int $timeoutSeconds = 10
    ) {
    }

    public static function fromEnv(): self
    {
        return new self(
            rtrim(getenv('MODEL_SERVICE_URL') ?: 'http://backend:5000', '/'),
            getenv('CORS_ALLOW_ORIGIN') ?: '*'
        );
    }

    /** @return array<string,string> */
    public function corsHeaders(): array
    {
        return [
            'Access-Control-Allow-Origin' => $this->allowedOrigin,
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type',
        ];
    }

    /**
     * Checks that the body is a non-empty JSON object whose values are numbers.
     * Returns null when valid, or an error message.
     */
    public static function validatePayload(string $rawBody): ?string
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data) || $data === [] || array_is_list($data)) {
            return 'Expected a non-empty JSON object';
        }
        foreach ($data as $key => $value) {
            if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
                return "Feature '$key' must be numeric";
            }
        }
        return null;
    }

    /**
     * Routes one request. Returns [status, body array].
     * @return array{0:int,1:array<string,mixed>}
     */
    public function handle(string $method, string $path, string $rawBody): array
    {
        $path = '/' . trim(preg_replace('#^/api#', '', $path) ?? $path, '/');

        if ($method === 'OPTIONS') {
            return [204, []];
        }
        if ($path === '/health' && $method === 'GET') {
            [$status, $model] = $this->forward('GET', '/health', null);
            return [$status === 200 ? 200 : 503, [
                'status' => $status === 200 ? 'ok' : 'degraded',
                'gateway' => 'php',
                'php_version' => PHP_VERSION,
                'model_service' => $model,
            ]];
        }
        if ($path === '/predict' && $method === 'POST') {
            $error = self::validatePayload($rawBody);
            if ($error !== null) {
                return [400, ['error' => $error, 'gateway' => 'php']];
            }
            [$status, $body] = $this->forward('POST', '/predict', $rawBody);
            $body['gateway'] = 'php';
            return [$status, $body];
        }
        return [404, ['error' => 'Not found', 'routes' => ['GET /health', 'POST /predict']]];
    }

    /** @return array{0:int,1:array<string,mixed>} */
    private function forward(string $method, string $path, ?string $body): array
    {
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => "Content-Type: application/json\r\n",
            'content' => $body ?? '',
            'timeout' => $this->timeoutSeconds,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents($this->modelServiceUrl . $path, false, $context);
        if ($response === false) {
            return [502, ['error' => 'Model service unreachable']];
        }
        $status = 502;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $status = (int) $m[1];
            }
        }
        $decoded = json_decode($response, true);
        return [$status, is_array($decoded) ? $decoded : ['error' => 'Invalid model service response']];
    }
}
