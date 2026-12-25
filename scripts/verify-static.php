<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];
$checks = 0;
$pass = static function (string $message) use (&$checks): void { $checks++; echo "PASS {$message}\n"; };
$fail = static function (string $message) use (&$failures): void { $failures[] = $message; fwrite(STDERR, "FAIL {$message}\n"); };

// 1. Lint every application and test PHP file (Laravel reference code is excluded).
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app'));
$phpFiles = [];
foreach ($iterator as $file) if ($file->isFile() && $file->getExtension() === 'php') $phpFiles[] = $file->getPathname();
$testIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/tests'));
foreach ($testIterator as $file) if ($file->isFile() && $file->getExtension() === 'php') $phpFiles[] = $file->getPathname();
foreach ($phpFiles as $file) {
    $command = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1';
    exec($command, $output, $code);
    if ($code !== 0) $fail(str_replace($root . DIRECTORY_SEPARATOR, '', $file) . ': ' . implode(' ', $output));
    $output = [];
}
if (!$failures) $pass(count($phpFiles) . ' file PHP app/tests lolos php -l');

// 2. Ensure every explicit Controller::method route points to a declared method.
$routes = file_get_contents($root . '/app/Config/Routes.php');
preg_match_all('/([A-Za-z][A-Za-z0-9_]*Controller)::([A-Za-z][A-Za-z0-9_]*)/', $routes, $matches, PREG_SET_ORDER);
$checkedTargets = [];
foreach ($matches as [$full, $controller, $method]) {
    $key = $controller . '::' . $method;
    if (isset($checkedTargets[$key])) continue;
    $checkedTargets[$key] = true;
    $path = $root . '/app/Controllers/' . $controller . '.php';
    $source = is_file($path) ? file_get_contents($path) : '';
    if (!preg_match('/function\s+' . preg_quote($method, '/') . '\s*\(/', $source)) $fail('Route target tidak ditemukan: ' . $key);
}
if (!$failures) $pass(count($checkedTargets) . ' target route/controller ditemukan');

// 3. Validate the source PBD feature catalogue and the requested 90% threshold.
$catalogPath = $root . '/docs/katalog-170-fitur.json';
$catalog = json_decode((string) file_get_contents($catalogPath), true, 512, JSON_THROW_ON_ERROR);
if (count($catalog['features'] ?? []) !== 170 || count($catalog['categories'] ?? []) !== 13) {
    $fail('Katalog harus berisi tepat 170 fitur dan 13 kategori.');
} else {
    $target = 0;
    foreach ($catalog['categories'] as $category) {
        $count = count(array_filter($catalog['features'], static fn(array $f): bool => $f['kategori'] === $category['id']));
        $required = (int) ceil($count * 0.90);
        $target += $required;
        if ($required !== (int) $category['target_90_persen']) $fail('Target kategori tidak konsisten: ' . $category['id']);
    }
    if ($target !== 156) $fail('Target kategori 90% seharusnya berjumlah 156, ditemukan ' . $target);
    else $pass('Katalog 170 fitur/13 kategori; target 90% per kategori = 156');
}

// 4. Run standalone behavior tests that do not require CI4/MySQL.
$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/run-static-tests.php') . ' 2>&1';
exec($command, $output, $code);
if ($code === 0 && preg_match('/40\/40 standalone tests passed/', implode("\n", $output))) $pass('40/40 tes helper mandiri lulus');
else $fail('Tes helper mandiri gagal: ' . implode(' | ', $output));

if ($failures) {
    fwrite(STDERR, "\nPemeriksaan statis gagal: " . count($failures) . " temuan.\n");
    exit(1);
}
echo "\nPemeriksaan statis selesai: {$checks} kelompok pemeriksaan lulus.\n";
echo "CATATAN: Ini bukan pengganti PHPUnit, migration MySQL, uji HTTP, OAuth/SMTP, beban, atau pemulihan.\n";
