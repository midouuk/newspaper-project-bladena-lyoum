<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/db.php';

// المدن الجزائرية
$cities = [
    'الجزائر' => ['lat' => 36.7538, 'lon' => 3.0588],
    'وهران' => ['lat' => 35.6969, 'lon' => -0.6331],
    'قسنطينة' => ['lat' => 36.3650, 'lon' => 6.6147],
    'عنابة' => ['lat' => 36.9000, 'lon' => 7.7667],
    'تيزي وزو' => ['lat' => 36.7167, 'lon' => 4.0500],
    'قالمة' => ['lat' => 36.4619, 'lon' => 7.4258],
];

// رموز WMO
$wmoCodes = [
    0 => ['desc' => 'صافي', 'icon' => '01d'],
    1 => ['desc' => 'صافي غالباً', 'icon' => '01d'],
    2 => ['desc' => 'غائم جزئياً', 'icon' => '02d'],
    3 => ['desc' => 'غائم', 'icon' => '03d'],
    45 => ['desc' => 'ضباب', 'icon' => '50d'],
    48 => ['desc' => 'ضباب متجمد', 'icon' => '50d'],
    51 => ['desc' => 'رذاذ خفيف', 'icon' => '09d'],
    53 => ['desc' => 'رذاذ', 'icon' => '09d'],
    55 => ['desc' => 'رذاذ كثيف', 'icon' => '09d'],
    61 => ['desc' => 'مطر خفيف', 'icon' => '10d'],
    63 => ['desc' => 'مطر', 'icon' => '10d'],
    65 => ['desc' => 'مطر غزير', 'icon' => '10d'],
    71 => ['desc' => 'ثلج خفيف', 'icon' => '13d'],
    73 => ['desc' => 'ثلج', 'icon' => '13d'],
    75 => ['desc' => 'ثلج كثيف', 'icon' => '13d'],
    80 => ['desc' => 'زخات مطر خفيفة', 'icon' => '09d'],
    81 => ['desc' => 'زخات مطر', 'icon' => '09d'],
    82 => ['desc' => 'زخات مطر غزيرة', 'icon' => '09d'],
    95 => ['desc' => 'عاصفة رعدية', 'icon' => '11d'],
    96 => ['desc' => 'عاصفة مع برد', 'icon' => '11d'],
    99 => ['desc' => 'عاصفة مع برد كثيف', 'icon' => '11d'],
];

$result = [];

foreach ($cities as $name => $coords) {
    // جلب من الكاش
    $cacheStmt = $conn->prepare("SELECT data FROM weather_cache WHERE city = ? AND updated_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
    $cacheStmt->bind_param('s', $name);
    $cacheStmt->execute();
    $cached = $cacheStmt->get_result();

    if ($cached && $row = $cached->fetch_assoc()) {
        $decoded = json_decode($row['data'], true);
        if (json_last_error() === JSON_ERROR_NONE && isset($decoded['current']) && isset($decoded['daily'])) {
            $result[$name] = $decoded;
            continue;
        }
    }

    // طلب البيانات من Open-Meteo (حالي + توقعات 3 أيام)
    $url = "https://api.open-meteo.com/v1/forecast?"
        . "latitude={$coords['lat']}&longitude={$coords['lon']}"
        . "&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m"
        . "&daily=temperature_2m_max,temperature_2m_min,weather_code"
        . "&timezone=Africa/Algiers&forecast_days=3";

    $context = stream_context_create(['http' => ['timeout' => 5]]);
    $response = @file_get_contents($url, false, $context);

    if ($response) {
        $data = json_decode($response, true);
        if ($data && isset($data['current'], $data['daily'])) {
            $current = $data['current'];
            $wmoCurrent = $current['weather_code'] ?? 0;
            $wmoInfoCurrent = $wmoCodes[$wmoCurrent] ?? $wmoCodes[0];
            $hour = (int) date('H');
            $isNight = ($hour < 6 || $hour >= 20);
            $iconCurrent = $wmoInfoCurrent['icon'];
            if ($isNight)
                $iconCurrent = str_replace('d', 'n', $iconCurrent);

            // معالجة التوقعات اليومية
            $dailyForecast = [];
            $dailyData = $data['daily'];
            for ($i = 0; $i < count($dailyData['time']); $i++) {
                $code = $dailyData['weather_code'][$i] ?? 0;
                $wmoInfo = $wmoCodes[$code] ?? $wmoCodes[0];
                $dailyForecast[] = [
                    'date' => $dailyData['time'][$i],
                    'temp_max' => round($dailyData['temperature_2m_max'][$i]),
                    'temp_min' => round($dailyData['temperature_2m_min'][$i]),
                    'description' => $wmoInfo['desc'],
                    'icon' => $wmoInfo['icon'],
                ];
            }

            $weatherData = [
                'current' => [
                    'temp' => round($current['temperature_2m']),
                    'feels_like' => round($current['apparent_temperature']),
                    'description' => $wmoInfoCurrent['desc'],
                    'icon' => $iconCurrent,
                    'humidity' => round($current['relative_humidity_2m']),
                    'wind' => round($current['wind_speed_10m']),
                ],
                'daily' => $dailyForecast,
            ];

            $result[$name] = $weatherData;

            // تخزين في الكاش
            $json = json_encode($weatherData, JSON_UNESCAPED_UNICODE);
            $saveStmt = $conn->prepare("INSERT INTO weather_cache (city, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data=VALUES(data), updated_at=NOW()");
            $saveStmt->bind_param('ss', $name, $json);
            $saveStmt->execute();
            continue;
        }
    }

    // بيانات احتياطية إن فشل كل شيء
    $result[$name] = [
        'current' => [
            'temp' => '--',
            'feels_like' => '--',
            'description' => 'غير متوفر',
            'icon' => '03d',
            'humidity' => '--',
            'wind' => '--',
        ],
        'daily' => [],
    ];
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);