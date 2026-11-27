<?php
require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$host = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? '';
$db   = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? '';
$user = $_ENV['DB_USERNAME'] ?? $_SERVER['DB_USERNAME'] ?? '';
$pass = $_ENV['DB_PASSWORD'] ?? $_SERVER['DB_PASSWORD'] ?? '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch(\PDOException $e){
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(["status" => "error", "code" => 500, "message" => "koneksi database gagal: " . $e->getMessage()]);
    exit();
}

$secret_key = "IniAdalahSecretKeySuperPanjangDanAmanUntukJWT_2026!@#";
$cookie_name = "user_jwt_token";
$current_user_id = null;

if(!isset($_COOKIE[$cookie_name])) {
    $unique_name = "User_" . substr(md5(mt_rand()), 0, 6);
    $stmt = $pdo->prepare("INSERT INTO users(username, nama_lengkap) VALUE (?, ?)");
    $stmt -> execute([$unique_name, $unique_name]);
    $new_user_id = $pdo->lastInsertId();

    $payload = [
        "iat" => time(),
        "exp" => time() + (86400*30),
        "data" => ["id" => $new_user_id]
    ];

    $jwt = JWT::encode($payload, $secret_key, 'HS256');
    setcookie($cookie_name, $jwt, time() + (86400 * 30), "/", "", false, true);
    $current_user_id = $new_user_id;
} else {
    try {
        $jwt = $_COOKIE[$cookie_name];
        $decoded = JWT::decode($jwt, new Key($secret_key, 'HS256'));
        $current_user_id = $decoded->data->id;
    } catch(Exception $e){
        setcookie($cookie_name, "", time() -3600, "/");
        http_response_code(401);
        echo json_encode(["status" => "error", "code" => 401, "message" => "Token Autentikasi tidak valid atau kadaluarsa"]);
        exit();
    }
}
?>