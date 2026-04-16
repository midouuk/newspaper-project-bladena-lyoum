<?php
$pageTitle = 'حالة الطقس';
$currentPage = 'weather';
$loadWeatherJS = true;
require_once 'includes/header.php';
?>

<main class="container">
    <div class="weather-page-header">
        <h1 class="page-title"><i class="fa-solid fa-cloud-sun"></i> حالة الطقس في الجزائر</h1>
        <p class="weather-subtitle">آخر تحديث لحالة الطقس في أهم المدن الجزائرية</p>
    </div>
    
    <div id="weather-cities" class="weather-grid-full"></div>
    
    <div id="weather-loading" class="weather-loading">
        <div class="spinner"></div>
        <p>جاري تحميل بيانات الطقس...</p>
    </div>

    <div class="weather-note">
        <p><i class="fa-solid fa-thumbtack"></i> يتم تحديث بيانات الطقس كل ساعة من خلال خدمة OpenWeatherMap</p>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
