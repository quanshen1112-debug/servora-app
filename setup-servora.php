<?php
// First-run setup: creates missing app keys, and imports the database ONLY if it does not exist yet.
$envFile = __DIR__ . '/.env';
$env = file_get_contents($envFile);

function value(string $env, string $key): string
{
    return preg_match('/^' . $key . '=(.*)$/m', $env, $m) ? trim($m[1], " \t\r\"'") : '';
}

$new = [
    'APP_KEY'           => 'base64:' . base64_encode(random_bytes(32)),
    'REVERB_APP_ID'     => (string) random_int(100000, 999999),
    'REVERB_APP_KEY'    => bin2hex(random_bytes(10)),
    'REVERB_APP_SECRET' => bin2hex(random_bytes(10)),
];
$changed = false;
foreach ($new as $key => $made) {
    if (value($env, $key) !== '') {
        continue;
    }
    $line = $key . '=' . $made;
    $env = preg_match('/^' . $key . '=.*$/m', $env)
        ? preg_replace('/^' . $key . '=[^\r\n]*/m', $line, $env)
        : rtrim($env) . PHP_EOL . $line . PHP_EOL;
    $changed = true;
}
if ($changed) {
    file_put_contents($envFile, $env);
    echo "Created the website's private keys.\n";
}

if (value($env, 'DB_CONNECTION') !== 'mysql') {
    exit(0);
}

$name = value($env, 'DB_DATABASE') ?: 'servora';
if (! preg_match('/^\w+$/', $name)) {
    fwrite(STDERR, "DB_DATABASE may only contain letters, numbers and _\n");
    exit(1);
}

if (! extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "The PHP extension pdo_mysql is not available.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        'mysql:host=' . value($env, 'DB_HOST') . ';port=' . (value($env, 'DB_PORT') ?: '3306') . ';charset=utf8mb4',
        value($env, 'DB_USERNAME'),
        value($env, 'DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]
    );
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$name`");

    // The SQL file replaces tables, so it is only used on an empty database.
    if ($pdo->query('SHOW TABLES')->fetchColumn() !== false) {
        echo "Database '$name' already has tables. It was left unchanged.\n";
        exit(0);
    }

    echo "Importing the database. Please wait...\n";
    $statement = $pdo->query(file_get_contents(__DIR__ . '/database/servora_database.sql'));
    while ($statement->nextRowset()) {
        // Walk through every statement so that errors are reported.
    }
    echo "Database ready.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Database problem: " . $e->getMessage() . "\nIs MySQL started in the XAMPP Control Panel?\n");
    exit(1);
}
