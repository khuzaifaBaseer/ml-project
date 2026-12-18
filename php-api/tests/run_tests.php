<?php
declare(strict_types=1);

// Dependency-free unit tests for the PHP gateway. Run: php tests/run_tests.php
require __DIR__ . '/../src/Gateway.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$ok) {
        $failures++;
    }
}

check('valid payload accepted', Gateway::validatePayload('{"Protocol": 6, "Flow_IAT_Min": 75.5}') === null);
check('numeric strings accepted', Gateway::validatePayload('{"Protocol": "6"}') === null);
check('invalid JSON rejected', Gateway::validatePayload('not-json') !== null);
check('JSON list rejected', Gateway::validatePayload('[1, 2]') !== null);
check('empty object rejected', Gateway::validatePayload('{}') !== null);
check('non-numeric value rejected', Gateway::validatePayload('{"Protocol": "tcp"}') !== null);

// Unreachable model service: the gateway must degrade, not crash.
$gw = new Gateway('http://127.0.0.1:9', '*', 1);
[$status] = $gw->handle('GET', '/api/health', '');
check('health reports 503 when model service is down', $status === 503);
[$status] = $gw->handle('POST', '/predict', '{"Protocol": 6}');
check('predict returns 502 when model service is down', $status === 502);
[$status] = $gw->handle('POST', '/predict', 'bad');
check('predict validates before forwarding (400)', $status === 400);
[$status] = $gw->handle('OPTIONS', '/predict', '');
check('CORS preflight returns 204', $status === 204);
[$status] = $gw->handle('GET', '/unknown', '');
check('unknown route returns 404', $status === 404);
check('CORS header present', ($gw->corsHeaders()['Access-Control-Allow-Origin'] ?? '') === '*');

echo $failures === 0 ? "All tests passed\n" : "$failures test(s) failed\n";
exit($failures === 0 ? 0 : 1);
