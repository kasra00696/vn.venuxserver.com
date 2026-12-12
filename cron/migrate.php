<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/core/bootstrap.php';

try {
    $migrations = new \VnServer\Core\SchemaMigrations(getVnDatabaseConnection(false));
    $applied = $migrations->run();
    fwrite(STDOUT, $applied ? 'Applied migrations: ' . implode(', ', $applied) . PHP_EOL : 'Schema is up to date.' . PHP_EOL);
} catch (\Throwable $error) {
    $message = $error instanceof \PDOException ? 'Database connection or migration lock failed.' : $error->getMessage();
    fwrite(STDERR, 'vnserver migration failed: ' . $message . PHP_EOL);
    exit(1);
}
