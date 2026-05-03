<?php
// Page configuration
$pageTitle = 'حالة الطقس';   // "Weather Conditions"
$currentPage = 'weather';     // Highlights "Weather" in navbar
$loadWeatherJS = true;        // Tells footer.php to include weather.js
require_once 'includes/header.php';
?>

<main class="container">
    <!-- Hero section with decorative background and weather icon -->
    <div class="weather-hero">
        <div class="weather-hero-bg"></div>
        <div class="weather-hero-content">
            <i class="fa-solid fa-cloud-sun-rain weather-hero-icon"></i>
            <h1>طقس بلادنا اليوم</h1>
            <p>توقعات وأحوال الطقس لخمس مدن جزائرية رئيسية</p>
        </div>
    </div>

    <!-- Weather cards container (populated dynamically by weather.js) -->
    <div id="weather-cities" class="weather-grid-full"></div>

    <!-- Loading spinner (hidden after data loads) -->
    <div id="weather-loading" class="weather-loading">
        <div class="spinner"></div>
        <p>جاري تحميل بيانات الطقس...</p>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
