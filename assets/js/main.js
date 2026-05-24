// assets/js/main.js

document.addEventListener('DOMContentLoaded', () => {
    
    // --- Homepage Lottery Grid Logic ---
    const lotteryGrid = document.getElementById('lottery-grid');
    if (lotteryGrid) {
        // We are on the homepage
        fetchLotteries();
    }

    // --- Results Page Logic ---
    const resultsContainer = document.getElementById('results-container');
    if (resultsContainer) {
        // We are on the results page
        initializeResultsPage();
    }
});

// ===================================
// HOMEPAGE: FETCH LOTTERIES
// ===================================
async function fetchLotteries() {
    const grid = document.getElementById('lottery-grid');
    const spinner = document.getElementById('loading-spinner');

    try {
        // Path is relative to the root (index.php)
        const response = await fetch('api/lotteries.php');
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const lotteries = await response.json();
        if (spinner) spinner.remove();

        if (lotteries.length === 0) {
            grid.innerHTML = `<p class="col-span-full text-center text-gray-600">No lotteries available at this time.</p>`;
            return;
        }

        lotteries.forEach(lotto => {
            const card = createLotteryCard(lotto);
            grid.innerHTML += card;
        });

    } catch (error) {
        console.error("Failed to fetch lotteries:", error);
        if (grid) {
            if(spinner) spinner.remove();
            grid.innerHTML = `<p class="col-span-full text-center text-red-600">
                Failed to load lottery data. Please try again later.
            </p>`;
        }
    }
}

function createLotteryCard(lotto) {
    const jackpotDetails = lotto.jackpot_details 
        ? `<p class="text-xs text-gray-500 mt-1">${lotto.jackpot_details}</p>` 
        : '';

    // Calculate countdown
    const drawDate = new Date(lotto.draw_date_utc);
    const now = new Date();
    const diff = drawDate.getTime() - now.getTime();
    let countdown = "Draw in progress";

    if (diff > 0) {
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        countdown = `${days}d ${hours}h ${mins}m left`;
    }

    return `
        <div class="bg-white rounded-lg shadow-md overflow-hidden transition-all duration-300 hover:shadow-xl">
            <div class="flex items-center p-4 md:hidden">
                <img src="${lotto.logo_url}" alt="${lotto.name} Logo" class="w-20 h-auto mr-4">
                <div class="flex-grow">
                    <h3 class="text-2xl font-bold text-gray-800">${lotto.prize_pool}</h3>
                    <p class="text-sm font-semibold text-gray-600">${countdown}</p>
                    ${jackpotDetails}
                </div>
                <a href="pages/play.php?id=${lotto.id}" class="bg-blue-600 text-white font-bold px-6 py-3 rounded-md text-center hover:bg-blue-700">
                    Play Now
                </a>
            </div>
            <div class="hidden md:block text-center p-5">
                <img src="${lotto.logo_url}" alt="${lotto.name} Logo" class="h-16 mx-auto mb-4">
                ${jackpotDetails}
                <h3 class="text-3xl font-bold text-gray-900 my-2">${lotto.prize_pool}</h3>
                <p class="text-md font-semibold text-gray-600 mb-4">${countdown}</p>
                <a href="pages/play.php?id=${lotto.id}" class="bg-blue-600 text-white font-bold px-6 py-3 rounded-md text-center hover:bg-blue-700 block w-full">
                    Play Now
                </a>
            </div>
        </div>
    `;
}


// ===================================
// RESULTS PAGE: SLIDER & DROPDOWN
// (This was the missing code)
// ===================================

let allResults = [];
let currentSlide = 0;
let sliderWrapper, desktopTitle, mobileSelector, mobileDisplay, mobileTitle;

async function initializeResultsPage() {
    // Select elements *inside* this function, after DOM loaded
    sliderWrapper = document.getElementById('slider-wrapper');
    desktopTitle = document.getElementById('desktop-title');
    mobileSelector = document.getElementById('mobile-result-selector');
    mobileDisplay = document.getElementById('mobile-result-display');
    mobileTitle = document.getElementById('mobile-title');

    const loading = document.getElementById('results-loading');
    const errorDisplay = document.getElementById('results-error');
    const desktopSlider = document.getElementById('results-desktop-slider');
    const mobileView = document.getElementById('results-mobile-view');

    try {
        // results.php is in /pages/, so it needs to go up one level
        const response = await fetch('../api/results.php'); 
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        allResults = await response.json();
        
        if (allResults.length === 0) {
            throw new Error('No lottery results found.');
        }

        // Hide loading, show content
        loading.classList.add('hidden');
        desktopSlider.classList.remove('hidden');
        mobileView.classList.remove('hidden', 'md:hidden'); // Make sure mobile view is shown

        // --- Build Desktop Slider ---
        allResults.forEach((result, index) => {
            sliderWrapper.innerHTML += createSliderSlide(result, index);
        });
        document.getElementById('slider-prev').addEventListener('click', () => changeSlide(-1));
        document.getElementById('slider-next').addEventListener('click', () => changeSlide(1));

        // --- Build Mobile Dropdown ---
        allResults.forEach((result, index) => {
            mobileSelector.innerHTML += `<option value="${index}">${result.lottery_name}</option>`;
        });
        mobileSelector.addEventListener('change', (e) => {
            const selectedIndex = parseInt(e.target.value);
            displayMobileResult(selectedIndex);
        });

        // --- Show first result ---
        showSlide(0);
        displayMobileResult(0);

    } catch (error) {
        console.error('Failed to initialize results page:', error);
        loading.classList.add('hidden');
        errorDisplay.classList.remove('hidden');
        errorDisplay.textContent = `Error: ${error.message}. Failed to fetch results.`;
    }
}

function createSliderSlide(result, index) {
    return `
        <div id="slide-${index}" class="slide absolute top-0 left-0 w-full h-full transition-opacity duration-500 ease-in-out opacity-0" style="display: none;">
            <img src="${result.banner_url}" alt="${result.lottery_name} Banner" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/30"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-lg z-10">
                ${createResultCardHTML(result)}
            </div>
        </div>
    `;
}

function createResultCardHTML(result) {
    const formatMainNumbers = (numbers) => {
        return numbers.map(num => `
            <div class="h-12 w-12 md:h-14 md:w-14 bg-white/90 rounded-full flex items-center justify-center text-gray-800 text-xl md:text-2xl font-bold shadow-md border border-gray-300">
                ${num}
            </div>
        `).join('');
    };
    
    const formatBonusNumbers = (bonus) => {
        let html = '';
        if (!bonus) return html;
        for (const key in bonus) {
            html += `<div class="text-center">
                <span class="text-sm font-semibold text-gray-700">${key}</span>
                <div class="flex justify-center space-x-2 mt-1">
                    ${Array.isArray(bonus[key]) ? bonus[key].map(num => `
                        <div class="h-10 w-10 md:h-12 md:w-12 bg-yellow-400/90 rounded-full flex items-center justify-center text-gray-900 text-lg md:text-xl font-bold shadow-md border border-yellow-500">
                            ${num}
                        </div>
                    `).join('') : ''}
                </div>
            </div>`;
        }
        return html;
    };

    // Format the date
    const drawDate = new Date(result.draw_date + 'T00:00:00'); // Add time to avoid timezone issues
    const formattedDate = drawDate.toLocaleDateString('en-UK', { 
        day: '2-digit', 
        month: 'short', 
        year: 'numeric' 
    });

    return `
        <div class="bg-white/95 rounded-lg shadow-xl p-4 md:p-6 mx-2 border-2 border-gray-200">
            <img src="${result.logo_url}" alt="${result.lottery_name} Logo" class="h-16 md:h-20 mx-auto mb-4">
            
            <div class="text-center border-b border-t border-gray-300 py-2 mb-4">
                <span class="text-sm text-gray-600">Draw No: <b class="text-gray-900">${result.draw_no}</b></span>
                <span class="mx-2">|</span>
                <span class="text-sm text-gray-600">Draw Date: <b class="text-gray-900">${formattedDate}</b></span>
            </div>

            <div class="text-center mb-4">
                <span class="text-md font-semibold text-gray-700">Main Draw</span>
                <div class="flex flex-wrap justify-center gap-2 mt-2">
                    ${formatMainNumbers(result.main_numbers)}
                </div>
            </div>

            ${Object.keys(result.bonus_numbers || {}).length > 0 ? `
                <div class="flex justify-center gap-4 mb-4">
                    ${formatBonusNumbers(result.bonus_numbers)}
                </div>
            ` : ''}
            
            <div class="text-center my-4">
                <span class="text-lg text-gray-600">Jackpot</span>
                <h3 class="text-3xl md:text-4xl font-bold text-gray-900">${result.jackpot_amount}</h3>
            </div>

            <a href="#" class="block w-full text-center bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-md text-lg">
                Prize Breakdown
            </a>
        </div>
    `;
}

function changeSlide(direction) {
    let newSlide = currentSlide + direction;
    if (newSlide < 0) {
        newSlide = allResults.length - 1;
    } else if (newSlide >= allResults.length) {
        newSlide = 0;
    }
    showSlide(newSlide);
}

function showSlide(index) {
    if (!allResults[index]) return;

    const oldSlide = document.getElementById(`slide-${currentSlide}`);
    if (oldSlide) {
        oldSlide.style.display = 'none';
        oldSlide.classList.remove('opacity-100');
    }
    
    const newSlide = document.getElementById(`slide-${index}`);
    if (newSlide) {
        newSlide.style.display = 'block';
        setTimeout(() => {
            newSlide.classList.add('opacity-100');
        }, 10);
    }
    
    currentSlide = index;
    desktopTitle.innerHTML = `Latest <span class="text-blue-600">${allResults[currentSlide].lottery_name}</span> Results`;
}

function displayMobileResult(index) {
    if (!allResults[index]) return;
    const result = allResults[index];
    mobileDisplay.innerHTML = createResultCardHTML(result);
    mobileTitle.innerHTML = `Latest <span class="text-blue-600">${result.lottery_name}</span> Results`;
}

