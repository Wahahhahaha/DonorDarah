        <div id="main">
            <header class="mb-3">
            </header>
            
<div class="page-heading">
    <h3>Home</h3>
</div> 
<div class="page-content"> 
    <section class="row">
        <div class="col-12 col-lg-9">
            <div class="row">
                <div class="col">
                    <div class="card"> 
                        <div class="card-body px-4 py-4-5">
                            <div class="row">
                                <div class="col-md-4 col-lg-12 col-xl-12 col-xxl-5 d-flex justify-content-start ">
                                    <div class="stats-icon blue mb-2">
                                        <i class="iconly-boldProfile"></i>
                                    </div>
                                </div>
                                <div class="col-md-8 col-lg-12 col-xl-12 col-xxl-7">
                                    <h6 class="text-muted font-semibold">Donater</h6>
                                    <h6 class="font-extrabold mb-0">
                                        <?= isset($totalDonations) ? number_format($totalDonations, 0, ',', '.') : '-' ?>
                                    </h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card">
                        <div class="card-body px-4 py-4-5">
                            <div class="row">
                                <div class="col-md-4 col-lg-12 col-xl-12 col-xxl-5 d-flex justify-content-start ">
                                    <div class="stats-icon green mb-2">
                                        <i class="iconly-boldAdd-User"></i>
                                    </div>
                                </div>
                                <div class="col-md-8 col-lg-12 col-xl-12 col-xxl-7">
                                    <h6 class="text-muted font-semibold">Recipient</h6>
                                    <h6 class="font-extrabold mb-0">
                                        <?= isset($totalReceives) ? number_format($totalReceives, 0, ',', '.') : '-' ?>
                                    </h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if(isset($isSuperadminOrManager) && $isSuperadminOrManager && isset($dashboardFinance) && isset($dailyChart))
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">Daily Income Chart (Today)</h4>
                            <select id="daily-income-type" class="form-select form-select-sm" style="width: auto;">
                                <option value="bar">Bar</option>
                                <option value="line">Line</option>
                                <option value="area">Area</option>
                            </select>
                        </div>
                        <div class="card-body">
                            <div id="chart-daily-income"></div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

        </div>
        <div class="col-12 col-lg-3">
            <div class="card">
                <div class="card-body py-4 px-4">
                    <div class="d-flex align-items-center">
                        <?php  if (session('userid')==0) { ?>
                        <div class="ms-3 name">
                            <a href="/login"><button class="btn btn-outline-primary">Login</button></a>
                            <br><br>
                            Our bloods can save others!
                        </div>
                    <?php } ?>
                    <?php  if (session('userid')>1) { ?>
                        <div class="avatar avatar-xl">
                            <img src="./assets/compiled/jpg/1.jpg" alt="Face 1">
                        </div>
                        <div class="ms-3 name">
                            <h5 class="font-bold"><?= session('name'); ?></h5>
                            <h6 class="text-muted mb-0">@<?= session('username'); ?></h6>
                        </div>
                    <?php } ?>
                    </div>
                </div>
            </div>

            @if(isset($isSuperadminOrManager) && $isSuperadminOrManager && isset($dashboardFinance))
            <div class="card mt-3">
                <div class="card-header">
                    <h4>Income Summary</h4>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6 class="text-muted">Today</h6>
                        <h5 class="mb-0">Rp {{ number_format($dashboardFinance['today']['income'], 0, ',', '.') }}</h5>
                        <small class="text-muted">{{ $dashboardFinance['today']['transactions'] }} transactions</small>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-muted">Yesterday</h6>
                        <h5 class="mb-0">Rp {{ number_format($dashboardFinance['yesterday']['income'], 0, ',', '.') }}</h5>
                        <small class="text-muted">{{ $dashboardFinance['yesterday']['transactions'] }} transactions</small>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-muted">This Month</h6>
                        <h5 class="mb-0">Rp {{ number_format($dashboardFinance['this_month']['income'], 0, ',', '.') }}</h5>
                        <small class="text-muted">{{ $dashboardFinance['this_month']['transactions'] }} transactions</small>
                    </div>
                    <div>
                        <h6 class="text-muted">Last Month</h6>
                        <h5 class="mb-0">Rp {{ number_format($dashboardFinance['last_month']['income'], 0, ',', '.') }}</h5>
                        <small class="text-muted">{{ $dashboardFinance['last_month']['transactions'] }} transactions</small>
                    </div>
                </div>
            </div>
            @endif
        </div>

        @if(isset($activeEvents) && count($activeEvents))
        <div class="col-12 mt-4" id="home-active-events">
            <h4>Events</h4>
            <div class="row mt-2">
                <?php foreach ($activeEvents as $key) { ?>
                <div class="col-xl-4 col-md-6 col-sm-12 event-item">
                    <div class="card" data-event-date="<?= $key->date ?>">
                        <div class="card-content">
                            <div class="card-body">
                                <h5 class="card-title"><?= $key->eventname ?></h5>
                                <p class="card-text"><?= $key->description ?></p>
                            </div>
                        </div>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">Location : <?= $key->placename ?></li>
                            <li class="list-group-item">Date : <?= $key->date ?></li>
                            <li class="list-group-item"> Time : <?= $key->time_start ?> - <?= $key->time_end ?></li>
                        </ul>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
        @endif
    </section>
</div>
        </div>
    </div>   

@if(isset($isSuperadminOrManager) && $isSuperadminOrManager && isset($dailyChart))
<script>
document.addEventListener('DOMContentLoaded', function () {
    var element = document.querySelector('#chart-daily-income');
    if (!element) return;

    var labels = {!! json_encode($dailyChart['labels']) !!};
    var seriesData = {!! json_encode($dailyChart['series']) !!};
    var select = document.getElementById('daily-income-type');
    var chart = null;

    function render(type) {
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
            series: [{
                name: 'Income',
                data: seriesData
            }],
            xaxis: {
                categories: labels
            },
            dataLabels: {
                enabled: false
            },
            colors: ['#435ebe'],
            stroke: {
                show: true,
                width: 3,
                curve: 'smooth'
            }
        };

        chart = new ApexCharts(element, options);
        chart.render();
    }

    var initialType = select ? select.value : 'bar';
    render(initialType);

    if (select) {
        select.addEventListener('change', function () {
            render(this.value);
        });
    }
});
</script>
@endif
