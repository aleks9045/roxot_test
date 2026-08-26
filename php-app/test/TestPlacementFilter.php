<?php

require_once __DIR__ . '/../src/Database.php';

use App\Database;

$placementId = 'placement-video-main';
$date = '2026-08-07';

$url = 'http://localhost:8080/api/daily-stats?date=' . urlencode($date) . '&placement_id=' . urlencode($placementId);

$response = file_get_contents($url);

if ($response === false) {
    die('Ошибка HTTP запроса');
}

$apiData = json_decode($response, true);

if (!isset($apiData['items'])) {
    die('Нет поля items в ответе API');
}

$pdo = Database::connect();

$sql = 'SELECT
            ds.stat_date,
            ds.placement_id,
            p.code AS placement_code,
            p.format,
            s.domain,
            ds.impressions,
            ds.clicks,
            ds.revenue_cents,
            ROUND(ds.revenue_cents / 100.0, 2) AS revenue
        FROM daily_stats ds
        LEFT JOIN placements p ON p.id = ds.placement_id
        LEFT JOIN sites s ON s.id = p.site_id
        WHERE ds.stat_date = :date AND ds.placement_id = :placement_id
        ORDER BY ds.placement_id';

$stmt = $pdo->prepare($sql);
$stmt->execute(['date' => $date, 'placement_id' => $placementId]);
$dbData = $stmt->fetchAll();

$expected = ['items' => $dbData];
$actual = $apiData;

if ($expected !== $actual) {
    die('Данные API не совпадают с данными БД. Фильтр не работает');
}

echo 'OK';