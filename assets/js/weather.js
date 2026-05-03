const weatherIcons = {
    0: 'fa-sun', 1: 'fa-sun', 2: 'fa-cloud-sun',           // Clear to partly cloudy
    3: 'fa-cloud', 45: 'fa-smog', 48: 'fa-smog',            // Overcast / Fog
    51: 'fa-cloud-rain', 53: 'fa-cloud-rain', 55: 'fa-cloud-showers-heavy', // Drizzle
    61: 'fa-cloud-rain', 63: 'fa-cloud-showers-heavy', 65: 'fa-cloud-showers-water', // Rain
    71: 'fa-snowflake', 73: 'fa-snowflake', 75: 'fa-snowflake', // Snow
    80: 'fa-cloud-rain', 81: 'fa-cloud-showers-heavy', 82: 'fa-cloud-showers-water', // Showers
    95: 'fa-cloud-bolt', 96: 'fa-cloud-bolt', 99: 'fa-cloud-bolt', // Thunderstorms
};

// Night-specific icons (only for clear/partly cloudy conditions)
const weatherIconsNight = {
    0: 'fa-moon', 1: 'fa-moon', 2: 'fa-cloud-moon',
};

/**
 * Get the appropriate Font Awesome icon class for a weather code.
 * @param {number}  wmoCode  - The WMO weather condition code
 * @param {boolean} isNight  - Whether it's currently nighttime
 * @returns {string} Font Awesome icon class name
 */
function getWeatherIcon(wmoCode, isNight) {
    if (isNight && weatherIconsNight[wmoCode]) return weatherIconsNight[wmoCode];
    return weatherIcons[wmoCode] || 'fa-cloud';
}

/**
 * Generate a CSS gradient based on temperature.
 * Uses blue tones — darker blue for colder temperatures,
 * lighter blue for warmer temperatures.
 * @param {number|string} temp - Temperature in Celsius
 * @returns {string} CSS linear-gradient value
 */
function getTempGradient(temp) {
    if (temp === '--') return 'linear-gradient(135deg, #1a3a5c, #2d5f8a)';
    if (temp >= 35) return 'linear-gradient(135deg, #1e3b70, #3a6ea5)';
    if (temp >= 28) return 'linear-gradient(135deg, #224378, #4a7eb5)';
    if (temp >= 22) return 'linear-gradient(135deg, #284c80, #5b8fc0)';
    if (temp >= 16) return 'linear-gradient(135deg, #2f5488, #6b9dcb)';
    if (temp >= 10) return 'linear-gradient(135deg, #365c90, #7aa9d6)';
    return 'linear-gradient(135deg, #1a3558, #2a5880)';
}

/**
 * Get the Arabic day name from a date string.
 * @param {string} dateStr - Date in YYYY-MM-DD format
 * @returns {string} Arabic day name (e.g., "الأحد", "الإثنين")
 */
function getDayName(dateStr) {
    const days = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    return days[new Date(dateStr).getDay()];
}

/**
 * Build HTML for forecast temperature range bars.
 * Each bar shows a visual representation of the min/max temperature
 * relative to the overall week's range.
 *
 * @param {Array} daily - Array of daily forecast objects with date, temp_min, temp_max
 * @returns {string} HTML string of forecast bars
 */
function buildForecastBars(daily) {
    if (!daily || !daily.length) return '';

    // Calculate the overall min and max across all days
    const allTemps = daily.flatMap(d => [d.temp_min, d.temp_max]);
    const minTemp = Math.min(...allTemps);
    const maxTemp = Math.max(...allTemps);
    const range = maxTemp - minTemp || 1; // Avoid division by zero

    return daily.map(day => {
        // Calculate the bar position and width as percentages
        const left = ((day.temp_min - minTemp) / range) * 100;
        const width = ((day.temp_max - day.temp_min) / range) * 100;
        return `
        <div class="forecast-bar-row">
            <span class="bar-day">${getDayName(day.date)}</span>
            <div class="bar-bg">
                <div class="bar-fill" style="left:${left}%; width:${width}%;"></div>
            </div>
            <span class="bar-temps">${day.temp_min}° / ${day.temp_max}°</span>
        </div>`;
    }).join('');
}

/**
 * Main function: Fetch weather data and render widgets.
 * Called on DOMContentLoaded. Handles both full-page and mini widget modes.
 */
async function loadWeather() {
    const containers = document.querySelectorAll('[id="weather-cities"]');
    if (!containers.length) return;

    const loadingEl = document.getElementById('weather-loading');
    try {
        // Uses the modern fetch() API with async/await for cleaner asynchronous code.
        // It pauses execution of this function until the network request completes,
        // avoiding traditional callback hell or chained Promises.
        const response = await fetch('/newspaper/api/weather.php');
        const data = await response.json();

        // Hide the loading spinner
        if (loadingEl) loadingEl.style.display = 'none';

        containers.forEach(container => {
            const cities = Object.entries(data);
            if (!cities.length) {
                container.innerHTML = '<p class="weather-empty"><i class="fa-solid fa-cloud-xmark"></i> لا تتوفر بيانات</p>';
                return;
            }

            const isFullPage = container.classList.contains('weather-grid-full');
            const isMini = container.classList.contains('weather-mini');

                        if (isFullPage) {
                container.innerHTML = cities.map(([cityName, cityData]) => {
                    const cur = cityData.current;
                    const daily = cityData.daily;
                    const temp = cur.temp === '--' ? '--' : cur.temp;
                    const gradient = getTempGradient(temp === '--' ? 20 : temp);
                    const wmoMatch = cur.icon.match(/\d{2}/);
                    const wmo = wmoMatch ? parseInt(wmoMatch[0]) : 0;
                    const icon = getWeatherIcon(wmo, cur.icon.includes('n'));
                    const bars = buildForecastBars(daily);

                    return `
                    <div class="weather-card-full glass-card" style="background:${gradient}">
                        <div class="wc-top">
                            <div class="wc-icon-wrap"><i class="fa-solid ${icon}"></i></div>
                            <div class="wc-temp-wrap">
                                <span class="wc-temp">${temp}<span class="wc-unit">°م</span></span>
                                <span class="wc-city">${cityName}</span>
                            </div>
                        </div>
                        <p class="wc-desc">${cur.description}</p>
                        <div class="wc-meta">
                            <span><i class="fa-solid fa-temperature-half"></i> يشعر بـ ${cur.feels_like}°</span>
                            <span><i class="fa-solid fa-droplet"></i> ${cur.humidity}%</span>
                            <span><i class="fa-solid fa-wind"></i> ${cur.wind} كم/س</span>
                        </div>
                        <div class="wc-forecast-bars">${bars}</div>
                    </div>`;
                }).join('');
            }

                        else if (isMini) {
                // Default to Algiers data, fallback to first city
                const algiers = data['الجزائر'] || cities[0][1];
                const cur = algiers.current;
                const daily = algiers.daily;
                const temp = cur.temp === '--' ? '--' : cur.temp;
                const gradient = getTempGradient(temp === '--' ? 20 : temp);
                const wmoMatch = cur.icon.match(/\d{2}/);
                const wmo = wmoMatch ? parseInt(wmoMatch[0]) : 0;
                const icon = getWeatherIcon(wmo, cur.icon.includes('n'));
                const bars = buildForecastBars(daily);

                // Build clickable city chips for all cities except Algiers
                const otherCities = cities.filter(([name]) => name !== 'الجزائر');
                const chipsHTML = otherCities.map(([name, city]) => {
                    const c = city.current;
                    const t = c.temp === '--' ? '--' : c.temp;
                    const grad = getTempGradient(t === '--' ? 20 : t);
                    const m = c.icon.match(/\d{2}/);
                    const w = m ? parseInt(m[0]) : 0;
                    const ic = getWeatherIcon(w, c.icon.includes('n'));

                    // Store full city data as a JSON attribute for click handling
                    const fullData = {
                        name, temp: t, desc: c.description, gradient: grad, icon: ic,
                        feels_like: c.feels_like, humidity: c.humidity, wind: c.wind,
                        daily: city.daily
                    };

                    return `
                    <div class="city-chip" data-full='${JSON.stringify(fullData).replace(/'/g, "&#39;")}'>
                        <div class="chip-bg" style="background:${grad}"></div>
                        <i class="fa-solid ${ic} chip-icon"></i>
                        <span class="chip-name">${name}</span>
                        <span class="chip-temp">${t}°</span>
                    </div>`;
                }).join('');

                // Render the mini widget HTML
                container.innerHTML = `
                <div class="mini-main-card glass-card" style="background:${gradient}" id="mini-main-card">
                    <div class="mini-main-top">
                        <div class="mini-icon-wrap"><i class="fa-solid ${icon}"></i></div>
                        <div class="mini-city-wrap">
                            <span class="mini-city">الجزائر</span>
                        </div>
                        <div class="mini-temp">${temp}°</div>
                    </div>
                    <p class="mini-desc">${cur.description}</p>
                    <div class="mini-meta">
                        <span><i class="fa-solid fa-temperature-half"></i> ${cur.feels_like}°</span>
                        <span><i class="fa-solid fa-droplet"></i> ${cur.humidity}%</span>
                        <span><i class="fa-solid fa-wind"></i> ${cur.wind}</span>
                    </div>
                    <div class="mini-forecast-bars">${bars}</div>
                </div>
                <div class="city-chips-scroll">${chipsHTML}</div>`;

                                container.querySelectorAll('.city-chip').forEach(chip => {
                    chip.addEventListener('click', function () {
                        const data = JSON.parse(this.dataset.full.replace(/&#39;/g, "'"));
                        const mainCard = document.getElementById('mini-main-card');
                        if (!mainCard) return;

                        // Step 1: Slide-out animation
                        mainCard.classList.add('card-switching-out');

                        setTimeout(() => {
                            // Step 2: Update content while card is hidden
                            mainCard.style.background = data.gradient;
                            mainCard.querySelector('.mini-city').textContent = data.name;
                            mainCard.querySelector('.mini-temp').textContent = data.temp + '°';
                            mainCard.querySelector('.mini-desc').textContent = data.desc;
                            const iconEl = mainCard.querySelector('.mini-icon-wrap i');
                            if (iconEl) iconEl.className = 'fa-solid ' + data.icon;

                            const metaSpans = mainCard.querySelectorAll('.mini-meta span');
                            if (metaSpans.length) {
                                metaSpans[0].innerHTML = `<i class="fa-solid fa-temperature-half"></i> ${data.feels_like}°`;
                                metaSpans[1].innerHTML = `<i class="fa-solid fa-droplet"></i> ${data.humidity}%`;
                                metaSpans[2].innerHTML = `<i class="fa-solid fa-wind"></i> ${data.wind}`;
                            }
                            const barsContainer = mainCard.querySelector('.mini-forecast-bars');
                            if (barsContainer) barsContainer.innerHTML = buildForecastBars(data.daily);

                            // Step 3: Slide-in animation
                            mainCard.classList.remove('card-switching-out');
                            mainCard.classList.add('card-switching-in');
                            setTimeout(() => mainCard.classList.remove('card-switching-in'), 400);
                        }, 200);
                    });
                });
            }
        });
    } catch (err) {
        // Error handling: show error message in the UI
        console.error('خطأ في تحميل الطقس:', err);
        if (loadingEl) {
            loadingEl.innerHTML = '<p class="weather-error"><i class="fa-solid fa-triangle-exclamation"></i> تعذر تحميل بيانات الطقس</p>';
        }
        document.querySelectorAll('[id="weather-cities"]').forEach(container => {
            if (!container.innerHTML.trim()) container.innerHTML = '<p class="weather-error"><i class="fa-solid fa-triangle-exclamation"></i> خطأ في التحميل</p>';
        });
    }
}

// Initialize weather loading when the DOM is ready
document.addEventListener('DOMContentLoaded', loadWeather);
