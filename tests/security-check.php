<?php

declare(strict_types=1);

// Checks login rate limiting and helper hardening inside a transaction that is rolled back:
//   ddev exec php tests/security-check.php
require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::connection();
$results = [];
try {
    // IPv6 addresses of the same /64 share one counter, IPv4-mapped addresses count as IPv4.
    $results['ipv6_grouped_by_64'] = Security::clientAddress('2001:db8:1:2:aaaa::1') === Security::clientAddress('2001:db8:1:2:bbbb::2')
        && Security::clientAddress('2001:db8:1:3::1') !== Security::clientAddress('2001:db8:1:2::1') ? 1 : 0;
    $results['ipv4_mapped'] = Security::clientAddress('::ffff:192.0.2.7') === '192.0.2.7' ? 1 : 0;
    $results['ipv4_unchanged'] = Security::clientAddress('192.0.2.7') === '192.0.2.7' ? 1 : 0;

    // CSV cells cannot start a spreadsheet formula.
    $results['csv_formula_prefixed'] = csv_safe_cell('=1+1') === "'=1+1" && csv_safe_cell('@SUM(A1)') === "'@SUM(A1)"
        && csv_safe_cell("\t=1") === "'\t=1" && csv_safe_cell("\r+1") === "'\r+1" && csv_safe_cell('  -x') === "'  -x" ? 1 : 0;
    $results['csv_plain_untouched'] = csv_safe_cell('Familie') === 'Familie' && csv_safe_cell('-12.50') === '-12.50' && csv_safe_cell(5) === 5 ? 1 : 0;

    $pdo->beginTransaction();
    $_SERVER['REMOTE_ADDR'] = '2001:db8:' . dechex(random_int(1, 65000)) . ':1::' . dechex(random_int(1, 65000));
    $scope = 'test-' . bin2hex(random_bytes(4));

    // Eight attempts are allowed, the ninth is refused and the client is blocked.
    $allowed = 0;
    for ($i = 0; $i < 8; $i++) {
        if (Security::beginAttempt($scope)) {
            $allowed++;
            Security::recordFailure($scope);
        }
    }
    $results['eight_attempts_allowed'] = $allowed === 8 ? 1 : 0;
    $results['blocked_after_limit'] = Security::isRateLimited($scope) && !Security::beginAttempt($scope) ? 1 : 0;

    // Another address in the same /64 is blocked as well.
    $_SERVER['REMOTE_ADDR'] = preg_replace('/::[0-9a-f]+$/', '::ffff', (string) $_SERVER['REMOTE_ADDR']);
    $results['same_prefix_blocked'] = Security::isRateLimited($scope) ? 1 : 0;

    // A successful login gives its own attempt back but keeps earlier failures.
    $scope2 = $scope . '-ok';
    for ($i = 0; $i < 5; $i++) {
        Security::beginAttempt($scope2);
        Security::recordFailure($scope2);
    }
    Security::beginAttempt($scope2);
    Security::releaseAttempt($scope2);
    $count = $pdo->prepare('SELECT attempt_count FROM login_attempts WHERE scope = :scope');
    $count->execute(['scope' => $scope2]);
    $results['success_keeps_failures'] = (int) $count->fetchColumn() === 5 ? 1 : 0;

    // A password change logs out other admin sessions but keeps the current one.
    $password = bin2hex(random_bytes(16));
    set_content_setting(Settings::PASSWORD_KEY, password_hash($password, PASSWORD_DEFAULT));
    $_SESSION = [];
    $results['admin_login'] = Auth::loginAdmin($password) && Auth::isAdmin() ? 1 : 0;
    $otherDevice = $_SESSION;
    Auth::setAdminPassword(bin2hex(random_bytes(16)));
    $results['current_device_stays_admin'] = Auth::isAdmin() ? 1 : 0;
    $_SESSION = $otherDevice;
    $results['other_device_logged_out'] = !Auth::isAdmin() ? 1 : 0;
    $_SESSION = [];

    $pdo->rollBack();
    reset_content_setting_cache();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    reset_content_setting_cache();
    $_SESSION = [];
    $results['exception'] = 0;
    fwrite(STDERR, $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL);
}
echo json_encode(['ok' => !in_array(0, $results, true), 'checks' => $results]), PHP_EOL;
