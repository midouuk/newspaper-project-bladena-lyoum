/**
 * جلب وعرض بيانات الطقس
 * Weather Widget JavaScript
 */

async function loadWeather() {
    const container = document.getElementById('weather-cities');
    const loading = document.getElementById('weather-loading');
    if (!container) return;

    try {
        const response = await fetch('/newspaper/api/weather.php');
        const data = await response.json();

        if (loading) loading.style.display = 'none';

        const cities = Object.values(data);
        if (cities.length === 0) {
            container.innerHTML = '<p style="text-align:center;color:#95a5a6;padding:20px;">لا تتوفر بيانات الطقس حالياً</p>';
            return;
        }

        // تحديد نوع العرض
        const isFullPage = container.classList.contains('weather-grid-full');
        const isMini = container.classList.contains('weather-mini');

        const gradients = [
            'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
            'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
            'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
            'linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%)',
            'linear-gradient(135deg, #fccb90 0%, #d57eeb 100%)',
        ];

        container.innerHTML = cities.map((city, i) => {
            const iconUrl = city.icon 
                ? `https://openweathermap.org/img/wn/${city.icon}@2x.png`
                : '';
            const gradient = gradients[i % gradients.length];

            if (isMini) {
                return `
                    <div class="weather-card" style="background:${gradient}">
                        ${iconUrl ? `<img src="${iconUrl}" alt="${city.description || ''}" loading="lazy">` : ''}
                        <div>
                            <h3>${city.city}</h3>
                            <p>${city.description || ''}</p>
                        </div>
                        <div class="temp">${city.temp}°</div>
                    </div>
                `;
            }

            return `
                <div class="weather-card" style="background:${gradient}">
                    ${iconUrl ? `<img src="${iconUrl}" alt="${city.description || ''}" loading="lazy">` : ''}
                    <h3>${city.city}</h3>
                    <div class="temp">${city.temp}°م</div>
                    <p>${city.description || ''}</p>
                    <div class="weather-details">
                        <span>💧 ${city.humidity}%</span>
                        <span>💨 ${city.wind} كم/س</span>
                    </div>
                </div>
            `;
        }).join('');

    } catch (err) {
        console.error('خطأ في تحميل الطقس:', err);
        if (loading) {
            loading.innerHTML = '<p style="color:#e74c3c;">⚠️ تعذر تحميل بيانات الطقس</p>';
        }
    }
}

document.addEventListener('DOMContentLoaded', loadWeather);
