<?php

declare(strict_types=1);

/**
 * Create the restricted dpw_app role on a CI Postgres that only bootstrapped
 * dpw_owner. Mirrors docker/postgres-init/10-create-app-role.sh so W2
 * migrations can GRANT to dpw_app and Pest can run as that role.
 */
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '5432';
$database = getenv('DB_DATABASE') ?: 'dpw_test';
$owner = getenv('DB_OWNER_USERNAME') ?: 'dpw_owner';
$ownerPassword = getenv('DB_OWNER_PASSWORD') ?: (getenv('PGPASSWORD') ?: '');
$appUser = getenv('DPW_APP_USERNAME') ?: 'dpw_app';
$appPassword = getenv('DPW_APP_PASSWORD') ?: '';

if ($ownerPassword === '' || $appPassword === '') {
    fwrite(STDERR, "DB_OWNER_PASSWORD and DPW_APP_PASSWORD must both be set.\n");
    exit(1);
}

$ident = static function (string $name): string {
    return '"'.str_replace('"', '""', $name).'"';
};

$pdo = new PDO(
    sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $database),
    $owner,
    $ownerPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$exists = $pdo->query(
    'SELECT 1 FROM pg_roles WHERE rolname = '.$pdo->quote($appUser)
)->fetchColumn();

$roleSql = $exists
    ? 'ALTER ROLE '.$ident($appUser).' WITH LOGIN PASSWORD '.$pdo->quote($appPassword)
    : 'CREATE ROLE '.$ident($appUser).' LOGIN PASSWORD '.$pdo->quote($appPassword);

$pdo->exec($roleSql);
$pdo->exec('GRANT CONNECT ON DATABASE '.$ident($database).' TO '.$ident($appUser));
$pdo->exec('GRANT USAGE ON SCHEMA public TO '.$ident($appUser));
$pdo->exec(
    'ALTER DEFAULT PRIVILEGES FOR ROLE '.$ident($owner).' IN SCHEMA public '
    .'GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO '.$ident($appUser)
);
$pdo->exec(
    'ALTER DEFAULT PRIVILEGES FOR ROLE '.$ident($owner).' IN SCHEMA public '
    .'GRANT USAGE, SELECT ON SEQUENCES TO '.$ident($appUser)
);

fwrite(STDOUT, "Role {$appUser} ready on {$database}.\n");
