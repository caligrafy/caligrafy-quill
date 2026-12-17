<?php
// the person of the spec (reader@example.test / bookshelf-eval-1): php application/models/Bookshelf/seed_user.php
// run from the project's folder, after application/models/Auth/create_db.sql
$env = parse_ini_file(__DIR__ . '/../../../.env', false, INI_SCANNER_RAW);
$pdo = new PDO("mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_DATABASE']}", $env['DB_USERNAME'], $env['DB_PASSWORD']);
$pdo->prepare('INSERT IGNORE INTO users (username, passcode, permissions) VALUES (?, ?, 1)')
    ->execute(array('reader@example.test', password_hash('bookshelf-eval-1', PASSWORD_DEFAULT)));
