class ReportsManager {
    constructor() {
        this.charts = {};
        this.init();
    }

    init() {
        this.initializeDateRangePicker();
        this.initializeCharts();
        this.bindEvents();
        this.loadReportData();
    }

    initializeDateRangePicker() {
        $('#date_range').daterangepicker({
            opens: 'left',
            startDate: moment($('#start_date').val()),
            endDate: moment($('#end_date').val()),
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            }
        }, this.updateDateRange.bind(this));
    }

    updateDateRange(start, end) {
        $('#start_date').val(start.format('YYYY-MM-DD'));
        $('#end_date').val(end.format('YYYY-MM-DD'));
        $('#date_range').val(start.format('MMM D, YYYY') + ' - ' + end.format('MMM D, YYYY'));
    }

    initializeCharts() {
        this.createRevenueChart();
        this.createSourcesChart();
    }

    createRevenueChart() {
        const ctx = document.getElementById('revenueChart').getContext('2d');
        this.charts.revenue = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Revenue',
                    data: [],
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    createSourcesChart() {
        const ctx = document.getElementById('sourcesChart').getContext('2d');
        this.charts.sources = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Website', 'Mobile App', 'Agent', 'Walk-in'],
                datasets: [{
                    data: [45, 30, 15, 10],
                    backgroundColor: [
                        '#4e73df',
                        '#1cc88a',
                        '#36b9cc',
                        '#f6c23e'
                    ],
                    hoverBackgroundColor: [
                        '#2e59d9',
                        '#17a673',
                        '#2c9faf',
                        '#dda20a'
                    ],
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
    }

    bindEvents() {
        $('#reportFilters').on('submit', this.handleFilterSubmit.bind(this));
        $('#report_type, #group_by').on('change', this.debounce(this.handleFilterChange.bind(this), 300));
    }

    handleFilterSubmit(e) {
        e.preventDefault();
        this.loadReportData();
    }

    handleFilterChange() {
        this.loadReportData();
    }

    async loadReportData() {
        const formData = new FormData(document.getElementById('reportFilters'));
        const params = new URLSearchParams(formData);
        
        try {
            this.setLoadingState(true);
            
            const response = await fetch(`api/../reports.php?${params}`);
            const data = await response.json();
            
            this.updateCharts(data);
            this.updateTables(data);
        } catch (error) {
            console.error('Error loading report data:', error);
            this.showError('Failed to load report data');
        } finally {
            this.setLoadingState(false);
        }
    }

    updateCharts(data) {
        // Update revenue chart
        this.charts.revenue.data.labels = data.chart_data.labels;
        this.charts.revenue.data.datasets[0].data = data.chart_data.revenue;
        this.charts.revenue.update();
        
        // Update sources chart if needed
        if (data.booking_sources) {
            this.charts.sources.data.datasets[0].data = data.booking_sources;
            this.charts.sources.update();
        }
    }

    updateTables(data) {
        // Update tables with new data
        const tableBody = document.querySelector('#reportTable tbody');
        tableBody.innerHTML = data.table_data.map(row => `
            <tr>
                <td>${row.date}</td>
                <td>${row.bookings.toLocaleString()}</td>
                <td>₹${row.revenue.toLocaleString()}</td>
                <td>${row.passengers.toLocaleString()}</td>
                <td><span class="badge bg-${row.occupancy_rate > 70 ? 'success' : (row.occupancy_rate > 40 ? 'warning' : 'danger')}">
                    ${row.occupancy_rate}%
                </span></td>
                <td>₹${row.avg_ticket_price.toLocaleString()}</td>
            </tr>
        `).join('');
    }

    setLoadingState(loading) {
        const mainContent = document.querySelector('main');
        if (loading) {
            mainContent.classList.add('loading');
        } else {
            mainContent.classList.remove('loading');
        }
    }

    showError(message) {
        // Implement toast notification or alert
        console.error(message);
    }

    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// Export functionality
function exportToExcel() {
    const table = document.getElementById('reportTable');
    const wb = XLSX.utils.table_to_book(table, {sheet: "Report Data"});
    XLSX.writeFile(wb, `bus-report-${moment().format('YYYY-MM-DD')}.xlsx`);
}

// Print functionality
function printReport() {
    window.print();
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new ReportsManager();
});