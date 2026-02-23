<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Financial Reports</h3>
                    <p class="text-subtitle text-muted">View income and expenses for a selected period.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Reports</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="card-title">Filter</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="/reports" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label for="type" class="form-label">Report type</label>
                        <select id="type" name="type" class="form-select">
                            <option value="daily" <?= $report['type'] === 'daily' ? 'selected' : '' ?>>Daily</option>
                            <option value="monthly" <?= $report['type'] === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                            <option value="yearly" <?= $report['type'] === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                        </select>
                    </div>

                    <div class="col-md-3" id="filter-daily-from">
                        <label for="date_from" class="form-label">Date from</label>
                        <input type="date" id="date_from" name="date_from" class="form-control" value="<?= $report['date_from'] ?? '' ?>">
                    </div>

                    <div class="col-md-3" id="filter-daily-to">
                        <label for="date_to" class="form-label">Date to</label>
                        <input type="date" id="date_to" name="date_to" class="form-control" value="<?= $report['date_to'] ?? '' ?>">
                    </div>

                    <div class="col-md-3" id="filter-monthly-from">
                        <label for="month_from" class="form-label">Month from</label>
                        <input type="month" id="month_from" name="month_from" class="form-control" value="<?= $report['month_from'] ?? '' ?>">
                    </div>

                    <div class="col-md-3" id="filter-monthly-to">
                        <label for="month_to" class="form-label">Month to</label>
                        <input type="month" id="month_to" name="month_to" class="form-control" value="<?= $report['month_to'] ?? '' ?>">
                    </div>

                    <div class="col-md-3" id="filter-yearly-from">
                        <label for="year_from" class="form-label">Year from</label>
                        <input type="number" id="year_from" name="year_from" class="form-control" value="<?= $report['year_from'] ?? '' ?>" min="2000" max="2100">
                    </div>

                    <div class="col-md-3" id="filter-yearly-to">
                        <label for="year_to" class="form-label">Year to</label>
                        <input type="number" id="year_to" name="year_to" class="form-control" value="<?= $report['year_to'] ?? '' ?>" min="2000" max="2100">
                    </div>

                    <div class="col-md-3 d-flex">
                        <button type="submit" class="btn btn-primary me-2 flex-grow-1">Apply</button>
                        <a href="/reports" class="btn btn-light">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Income vs Outcome</h5>
                <select id="report-chart-type" class="form-select form-select-sm" style="width: auto;">
                    <option value="bar">Bar</option>
                    <option value="line">Line</option>
                    <option value="area">Area</option>
                </select>
            </div>
            <div class="card-body">
                <div id="report-income-outcome-chart"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Reports</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($report['periods'])) { ?>
                                <?php foreach ($report['periods'] as $row) { ?>
                                    <?php $query = http_build_query($row['query'] ?? []); ?>
                                    <tr>
                                        <td><?= $row['label'] ?></td>
                                        <td>
                                            <a href="/reports/print?<?= $query ?>" target="_blank" class="btn btn-secondary btn-sm me-1">Print</a>
                                            <a href="/reports/pdf?<?= $query ?>" target="_blank" class="btn btn-danger btn-sm me-1">PDF</a>
                                            <a href="/reports/excel?<?= $query ?>" target="_blank" class="btn btn-success btn-sm">Excel</a>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="2" class="text-center">No periods found for selected filter.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    (function () {
        function updateFilters() {
            var type = document.getElementById('type').value;

            var dailyFrom = document.getElementById('filter-daily-from');
            var dailyTo = document.getElementById('filter-daily-to');
            var monthlyFrom = document.getElementById('filter-monthly-from');
            var monthlyTo = document.getElementById('filter-monthly-to');
            var yearlyFrom = document.getElementById('filter-yearly-from');
            var yearlyTo = document.getElementById('filter-yearly-to');

            dailyFrom.style.display = type === 'daily' ? 'block' : 'none';
            dailyTo.style.display = type === 'daily' ? 'block' : 'none';

            monthlyFrom.style.display = type === 'monthly' ? 'block' : 'none';
            monthlyTo.style.display = type === 'monthly' ? 'block' : 'none';

            yearlyFrom.style.display = type === 'yearly' ? 'block' : 'none';
            yearlyTo.style.display = type === 'yearly' ? 'block' : 'none';
        }

        document.getElementById('type').addEventListener('change', updateFilters);
        updateFilters();
    })();

    document.addEventListener('DOMContentLoaded', function () {
        var el = document.querySelector('#report-income-outcome-chart');
        if (!el || typeof ApexCharts === 'undefined') return;

        var labels = <?= json_encode($report['chart_labels'] ?? []) ?>;
        var incomeSeries = <?= json_encode($report['chart_income'] ?? []) ?>;
        var expenseSeries = <?= json_encode($report['chart_expense'] ?? []) ?>;
        var select = document.getElementById('report-chart-type');
        var chart = null;

        function renderChart(type) {
            if (!type) {
                type = 'bar';
            }

            if (chart) {
                chart.destroy();
            }

            var options = {
                chart: {
                    type: type,
                    height: 300
                },
                series: [
                    {
                        name: 'Income',
                        data: incomeSeries
                    },
                    {
                        name: 'Outcome',
                        data: expenseSeries
                    }
                ],
                xaxis: {
                    categories: labels
                },
                dataLabels: {
                    enabled: false
                },
                colors: ['#198754', '#dc3545'],
                stroke: {
                    show: true,
                    width: 3,
                    curve: 'smooth'
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            if (typeof val !== 'number') return val;
                            return 'Rp ' + val.toLocaleString('id-ID');
                        }
                    }
                }
            };

            chart = new ApexCharts(el, options);
            chart.render();
        }

        var initialType = select ? select.value : 'bar';
        renderChart(initialType);

        if (select) {
            select.addEventListener('change', function () {
                renderChart(this.value);
            });
        }
    });
</script>
