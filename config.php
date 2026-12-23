<?php
$DB_HOST   = getenv('MASTER_DB_HOST') ?: '127.0.0.1';
$DB_PORT   = getenv('MASTER_DB_PORT') ?: '3306';
$DB_NAME   = getenv('MASTER_DB_NAME') ?: 'saas_master';
$DB_USER   = getenv('MASTER_DB_USER') ?: 'root';
$DB_PASS   = getenv('MASTER_DB_PASS') ?: '';
$DB_SSL_CA = getenv('DB_SSL_CA') ?: '';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
if ($DB_SSL_CA !== '' && file_exists($DB_SSL_CA)) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $DB_SSL_CA;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        $options
    );
} catch (PDOException $e) {
    die('Lỗi kết nối CSDL SaaS Master: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

function callTenantEndpoint(string $url): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $code >= 400) return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}