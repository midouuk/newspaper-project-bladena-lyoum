<?php
// Set JSON response headers
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/db.php';

$cities = [
    'الجزائر' => ['lat' => 36.7538, 'lon' => 3.0588],    // Algiers
    'وهران' => ['lat' => 35.6969, 'lon' => -0.6331],      // Oran
    'قسنطينة' => ['lat' => 36.3650, 'lon' => 6.6147],     // Constantine
    'عنابة' => ['lat' => 36.9000, 'lon' => 7.7667],       // Annaba
    'تيزي وزو' => ['lat' => 36.7167, 'lon' => 4.0500],   // Tizi Ouzou
    'قالمة' => ['lat' => 36.4619, 'lon' => 7.4258],       // Guelma
];

$wmoCodes = [
    0 => ['desc' => 'صافي', 'icon' => '01d'],            // Clear sky
    1 => ['desc' => 'صافي غالباً', 'icon' => '01d'],     // Mainly clear
    2 => ['desc' => 'غائم جزئياً', 'icon' => '02d'],     // Partly cloudy
    3 => ['desc' => 'غائم', 'icon' => '03d'],             // Overcast
    45 => ['desc' => 'ضباب', 'icon' => '50d'],            // Fog
    48 => ['desc' => 'ضباب متجمد', 'icon' => '50d'],     // Depositing rime fog
    51 => ['desc' => 'رذاذ خفيف', 'icon' => '09d'],      // Light drizzle
    53 => ['desc' => 'رذاذ', 'icon' => '09d'],            // Moderate drizzle
    55 => ['desc' => 'رذاذ كثيف', 'icon' => '09d'],      // Dense drizzle
    61 => ['desc' => 'مطر خفيف', 'icon' => '10d'],       // Slight rain
    63 => ['desc' => 'مطر', 'icon' => '10d'],             // Moderate rain
    65 => ['desc' => 'مطر غزير', 'icon' => '10d'],       // Heavy rain
    71 => ['desc' => 'ثلج خفيف', 'icon' => '13d'],       // Slight snow
    73 => ['desc' => 'ثلج', 'icon' => '13d'],             // Moderate snow
    75 => ['desc' => 'ثلج كثيف', 'icon' => '13d'],       // Heavy snow
    80 => ['desc' => 'زخات مطر خفيفة', 'icon' => '09d'], // Slight rain showers
    81 => ['desc' => 'زخات مطر', 'icon' => '09d'],       // Moderate rain showers
    82 => ['desc' => 'زخات مطر غزيرة', 'icon' => '09d'], // Violent rain showers
    95 => ['desc' => 'عاصفة رعدية', 'icon' => '11d'],    // Thunderstorm
    96 => ['desc' => 'عاصفة مع برد', 'icon' => '11d'],   // Thunderstorm with hail
    99 => ['desc' => 'عاصفة مع برد كثيف', 'icon' => '11d'], // Thunderstorm with heavy hail
];

$result = [];

foreach ($cities as $name => $coords) {

    // Step 1: Check the database cache (valid for 30 minutes)
    $cacheStmt = $conn->prepare("SELECT data FROM weather_cache WHERE city = ? AND updated_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
    $cacheStmt->bind_param('s', $name);
    $cacheStmt->execute();
    $cached = $cacheStmt->get_result();

    // If valid cache exists, use it and skip the API call
    if ($cached && $row = $cached->fetch_assoc()) {
        $decoded = json_decode($row['data'], true);
        if (json_last_error() === JSON_ERROR_NONE && isset($decoded['current']) && isset($decoded['daily'])) {
            $result[$name] = $decoded;
            continue;
        }
    }

    // Step 2: Fetch fresh data from Open-Meteo API
    $url = "https://api.open-meteo.com/v1/forecast?"
        . "latitude={$coords['lat']}&longitude={$coords['lon']}"
        . "&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m"
        . "&daily=temperature_2m_max,temperature_2m_min,weather_code"
        . "&timezone=Africa/Algiers&forecast_days=3";

    // stream_context_create allows us to modify the HTTP headers and configuration 
    // of the underlying socket wrapper used by file_get_contents.
    // Setting a 5-second timeout prevents the application from hanging if the external API is slow.
    $context = stream_context_create(['http' => ['timeout' => 5]]);
    $response = @file_get_contents($url, false, $context);

    if ($response) {
        $data = json_decode($response, true);
        if ($data && isset($data['current'], $data['daily'])) {
            // Parse current weather conditions
            $current = $data['current'];
            $wmoCurrent = $current['weather_code'] ?? 0;
            $wmoInfoCurrent = $wmoCodes[$wmoCurrent] ?? $wmoCodes[0];

            // Determine if it's nighttime (before 6 AM or after 8 PM)
            $hour = (int) date('H');
            $isNight = ($hour < 6 || $hour >= 20);
            $iconCurrent = $wmoInfoCurrent['icon'];
            if ($isNight)
                $iconCurrent = str_replace('d', 'n', $iconCurrent); // Day icon → Night icon

            // Parse daily forecast data (3 days)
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

            // Build the structured weather data object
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

            // Step 3: Save to database cache (INSERT or UPDATE)
            $json = json_encode($weatherData, JSON_UNESCAPED_UNICODE);
            $saveStmt = $conn->prepare("INSERT INTO weather_cache (city, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data=VALUES(data), updated_at=NOW()");
            $saveStmt->bind_param('ss', $name, $json);
            $saveStmt->execute();
            continue;
        }
    }

    // Step 4: Fallback data if both cache and API fail
    $result[$name] = [
        'current' => [
            'temp' => '--',
            'feels_like' => '--',
            'description' => 'غير متوفر',  // "Not available"
            'icon' => '03d',
            'humidity' => '--',
            'wind' => '--',
        ],
        'daily' => [],
    ];
}

// Output the final JSON response
echo json_encode($result, JSON_UNESCAPED_UNICODE);
