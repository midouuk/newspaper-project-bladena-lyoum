<?php
$pageTitle = 'حالة الطقس';
$currentPage = 'weather';
$loadWeatherJS = true;
require_once 'includes/header.php';
?>

<main class="container">
    <div class="weather-hero">
        <div class="weather-hero-bg"></div>
        <div class="weather-hero-content">
            <i class="fa-solid fa-cloud-sun-rain weather-hero-icon"></i>
            <h1>طقس الجزائر اليوم</h1>
            <p>توقعات وأحوال الطقس لخمس مدن جزائرية رئيسية</p>
        </div>
    </div>

    <div id="weather-cities" class="weather-grid-full"></div>

    <div id="weather-loading" class="weather-loading">
        <div class="spinner"></div>
        <p>جاري تحميل بيانات الطقس...</p>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>