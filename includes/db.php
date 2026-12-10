<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('<p style="font-family:sans-serif;padding:24px">Koneksi database gagal. '
               . 'Pastikan MySQL di XAMPP sudah Start dan database <b>' . e($c['name'])
               . '</b> sudah diimpor.<br><small>' . e($ex->getMessage()) . '</small></p>');
        }
    }
    return $pdo;
}
