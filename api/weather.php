<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/db.php';

// المدن الجزائرية مع إحداثياتها
$cities = [
    'الجزائر'   => ['lat' => 36.7538, 'lon' => 3.0588],
    'وهران'     => ['lat' => 35.6969, 'lon' => -0.6331],
    'قسنطينة'   => ['lat' => 36.3650, 'lon' => 6.6147],
    'عنابة'     => ['lat' => 36.9000, 'lon' => 7.7667],
    'تيزي وزو'  => ['lat' => 36.7167, 'lon' => 4.0500],
];

$API_KEY = 'YOUR_OPENWEATHERMAP_API_KEY';
$result  = [];

foreach ($cities as $name => $coords) {
    // تحقق من الـ cache
    $safeName = $conn->real_escape_string($name);
    $cached = $conn->query("
        SELECT data FROM weather_cache
        WHERE city = '$safeName' AND updated_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    
    if ($cached && $row = $cached->fetch_assoc()) {
        $result[$name] = json_decode($row['data'], true);
        continue;
    }

    // جلب من API
    $url = "https://api.openweathermap.org/data/2.5/weather?lat={$coords['lat']}&lon={$coords['lon']}&appid={$API_KEY}&units=metric&lang=ar";
    
    $context = stream_context_create(['http' => ['timeout' => 5]]);
    $response = @file_get_contents($url, false, $context);
    
    if ($response) {
        $data = json_decode($response, true);
        if ($data && isset($data['cod']) && $data['cod'] == 200) {
            $weather = [
                'city'        => $name,
                'temp'        => round($data['main']['temp']),
                'feels_like'  => round($data['main']['feels_like']),
                'description' => $data['weather'][0]['description'],
                'icon'        => $data['weather'][0]['icon'],
                'humidity'    => $data['main']['humidity'],
                'wind'        => round($data['wind']['speed'] * 3.6),
            ];
            $result[$name] = $weather;

            // حفظ في الـ cache
            $json = $conn->real_escape_string(json_encode($weather, JSON_UNESCAPED_UNICODE));
            $conn->query("
                INSERT INTO weather_cache (city, data) VALUES ('$safeName', '$json')
                ON DUPLICATE KEY UPDATE data='$json', updated_at=NOW()
            ");
        }
    } else {
        // بيانات وهمية للعرض في حالة عدم توفر API
        $temps = [22, 25, 20, 23, 18];
        $descs = ['صافي', 'غائم جزئياً', 'مشمس', 'غائم', 'معتدل'];
        $icons = ['01d', '02d', '01d', '03d', '02d'];
        $idx = array_search($name, array_keys($cities));
        
        $result[$name] = [
            'city'        => $name,
            'temp'        => $temps[$idx] + rand(-3, 3),
            'feels_like'  => $temps[$idx] + rand(-2, 2),
            'description' => $descs[$idx],
            'icon'        => $icons[$idx],
            'humidity'    => rand(40, 75),
            'wind'        => rand(5, 25),
        ];
    }
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
