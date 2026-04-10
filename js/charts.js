// js/charts.js

// Make Chart.js completely dark mode friendly globally
Chart.defaults.color = '#94a3b8';
Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.05)';

let donutChartInstance = null;
let lineChartInstance = null;

function renderCharts(categoryData, trendData) {
    // 1. Donut Chart
    const donutCanvas = document.getElementById('donutChart').getContext('2d');
    
    if (donutChartInstance) {
        donutChartInstance.destroy();
    }

    const labels = categoryData.map(d => d.name);
    const data = categoryData.map(d => parseFloat(d.total));
    const bgColors = categoryData.map(d => d.color);

    donutChartInstance = new Chart(donutCanvas, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: bgColors,
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '75%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            }
        }
    });

    // 2. Line Chart
    const lineCanvas = document.getElementById('lineChart').getContext('2d');
    
    if (lineChartInstance) {
        lineChartInstance.destroy();
    }

    const trendLabels = trendData.map(d => {
        // Format date 'YYYY-MM-DD' to short 'DD'
        const dateObj = new Date(d.date);
        return dateObj.getDate().toString();
    });
    
    const trendValues = trendData.map(d => parseFloat(d.total));

    lineChartInstance = new Chart(lineCanvas, {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [{
                label: 'Daily Spend (₹)',
                data: trendValues,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                borderWidth: 2,
                tension: 0.4, // smooth curve
                fill: true,
                pointBackgroundColor: '#0f172a',
                pointBorderColor: '#3b82f6',
                pointHoverBackgroundColor: '#3b82f6',
                pointHoverBorderColor: '#fff',
                pointRadius: 3,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { drawBorder: false }
                },
                x: {
                    grid: { display: false, drawBorder: false }
                }
            }
        }
    });
}
