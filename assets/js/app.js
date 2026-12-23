/**
 * TAMAGPU Client-Side Interactions
 * Accessible mobile sidebar (Escape to close + focus return), weight calculator, Chart.js
 */

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');

    function openSidebar() {
        if (sidebar && backdrop) {
            sidebar.classList.add('show');
            backdrop.classList.add('show');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
            if (closeBtn) closeBtn.focus();
        }
    }

    function closeSidebar(returnFocus = false) {
        if (sidebar && backdrop && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', 'false');
                if (returnFocus) toggleBtn.focus();
            }
        }
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', () => closeSidebar(true));
    if (backdrop) backdrop.addEventListener('click', () => closeSidebar(true));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar(true);
        }
    });

    const weightInputs = document.querySelectorAll('.weight-input');
    const totalBadge = document.getElementById('totalWeightBadge');
    const submitWeightBtn = document.getElementById('submitWeightBtn');
    const weightWarning = document.getElementById('weightWarning');

    function updateWeightTotal() {
        if (!weightInputs.length || !totalBadge) return;

        let total = 0;
        weightInputs.forEach((input) => {
            const val = parseFloat(input.value);
            if (!Number.isNaN(val) && val >= 0) {
                total += val;
            }
        });

        const rounded = Math.round(total * 100) / 100;
        totalBadge.textContent = rounded + '%';

        const isValid = Math.abs(rounded - 100) < 0.001;
        totalBadge.classList.remove('bg-success', 'bg-danger', 'bg-warning');
        totalBadge.classList.add(isValid ? 'bg-success' : 'bg-danger');

        if (weightWarning) {
            weightWarning.classList.toggle('d-none', isValid);
        }
        if (submitWeightBtn) {
            submitWeightBtn.disabled = !isValid;
        }
    }

    if (weightInputs.length) {
        weightInputs.forEach((input) => {
            input.addEventListener('input', () => {
                const targetId = input.getAttribute('data-sync');
                if (targetId) {
                    const targetEl = document.getElementById(targetId);
                    if (targetEl) {
                        targetEl.value = input.value;
                    }
                }
                updateWeightTotal();
            });
        });
        updateWeightTotal();
    }
});

/**
 * Render Chart.js Bar Chart untuk Perbandingan Skor SAW GPU
 */
function renderSawBarChart(canvasId, labels, scores) {
    const canvas = document.getElementById(canvasId);
    if (!canvas || typeof Chart === 'undefined') return;

    const ctx = canvas.getContext('2d');
    const bgColors = scores.map((_, idx) => {
        if (idx === 0) return '#ea580c';
        if (idx === 1) return '#d97706';
        if (idx === 2) return '#a1a1aa';
        return '#52525b';
    });

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Nilai Preferensi SAW (Vi)',
                data: scores,
                backgroundColor: bgColors,
                borderRadius: 2,
                barPercentage: 0.62,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#18181b',
                    titleColor: '#f4f4f5',
                    bodyColor: '#e4e4e7',
                    borderColor: '#3f3f46',
                    borderWidth: 1,
                    callbacks: {
                        label: (context) => 'Skor SAW: ' + Number(context.parsed.y).toFixed(4)
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: '#d4d4d8', font: { size: 11 } },
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    max: 1.0,
                    ticks: {
                        color: '#d4d4d8',
                        callback: (val) => Number(val).toFixed(2)
                    },
                    grid: { color: '#2b2b31' }
                }
            }
        }
    });
}
