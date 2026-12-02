<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db   = 'gracia_fitness';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Ошибка подключения к БД: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Некорректные данные (не JSON)'], JSON_UNESCAPED_UNICODE);
    exit;
}

$errors = [];

if (empty($data['client_full_name']) || !preg_match('/^[А-ЯЁа-яё\s\-]+$/u', $data['client_full_name'])) {
    $errors['client_full_name'] = 'Некорректное ФИО';
}
if (empty($data['phone']) || !preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $data['phone'])) {
    $errors['phone'] = 'Некорректный телефон';
}
if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Некорректный email';
}
if (empty($data['service_id'])) {
    $errors['service_id'] = 'Не выбрана услуга';
}
if (empty($data['policy_agreed'])) {
    $errors['policy_agreed'] = 'Не подтверждено согласие';
}

if ($errors) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO trial_bookings (client_full_name, phone, email, service_id, policy_agreed)
         VALUES (:fio, :phone, :email, :service_id, 1)'
    );
    $stmt->execute([
        ':fio'        => trim($data['client_full_name']),
        ':phone'      => trim($data['phone']),
        ':email'      => trim($data['email']),
        ':service_id' => (int)$data['service_id'],
    ]);
    
    echo json_encode(['ok' => true, 'booking_id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Ошибка записи в БД: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}