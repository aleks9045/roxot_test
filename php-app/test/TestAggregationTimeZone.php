<?php

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Aggregation/DailyStatsAggregator.php';

use App\Database;
use App\Aggregation\DailyStatsAggregator;

$pdo = Database::connect();

$pdo->beginTransaction();

try {
    $pdo->exec('TRUNCATE raw_events, daily_stats CASCADE');

    $date = '2026-08-07';

    $events = [
        [
            'occurred_at' => '2026-08-06 20:59:59',
            'placement_id' => 'placement-video-main',
            'action_type' => 'impression',
            'price_cents' => 100
        ],
        [
            'occurred_at' => '2026-08-06 21:00:00',
            'placement_id' => 'placement-video-main',
            'action_type' => 'impression',
            'price_cents' => 200
        ],
        [
            'occurred_at' => '2026-08-07 20:59:59',
            'placement_id' => 'placement-video-main',
            'action_type' => 'impression',
            'price_cents' => 300
        ],
        [
            'occurred_at' => '2026-08-07 21:00:00',
            'placement_id' => 'placement-video-main',
            'action_type' => 'impression',
            'price_cents' => 400
        ],
    ];

    $insert = $pdo->prepare(
        'INSERT INTO raw_events (occurred_at, placement_id, action_type, price_cents)
         VALUES (:occurred_at, :placement_id, :action_type, :price_cents)'
    );

    foreach ($events as $event) {
        $dt = new DateTimeImmutable(
            $event['occurred_at'],
            new DateTimeZone('UTC')
        );

        $insert->execute([
            'occurred_at' => $dt->format(DATE_ATOM),
            'placement_id' => $event['placement_id'],
            'action_type' => $event['action_type'],
            'price_cents' => $event['price_cents']
        ]);
    }

    $aggregator = new DailyStatsAggregator($pdo);
    $count = $aggregator->aggregate($date);

    $stmt = $pdo->prepare(
        'SELECT placement_id, impressions, clicks, revenue_cents
         FROM daily_stats
         WHERE stat_date = :date
         ORDER BY placement_id'
    );

    $stmt->execute([
        'date' => $date
    ]);

    $result = $stmt->fetchAll();

    $expected = [
        [
            'placement_id' => 'placement-video-main',
            'impressions' => 2,
            'clicks' => 0,
            'revenue_cents' => 500
        ]
    ];

    if ($result !== $expected) {
        echo 'Результат агрегации: ';
        print_r($result);

        echo 'Ожидалось: ';
        print_r($expected);

        throw new Exception('Агрегация работает неправильно');
    }

    if ($count !== 1) {
        throw new Exception(
            'Количество обработанных placement_id не совпадает'
        );
    }

    echo 'OK: Агрегация с учетом таймзоны работает правильно';

} catch (Exception $e) {
    echo 'Ошибка: ' . $e->getMessage();
} finally {
    $pdo->rollBack();
}