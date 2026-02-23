<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Donate History</h3>
                    <p class="text-subtitle text-muted">See where and when you donated blood.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Donate History</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Your donation history</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="/history/donate" class="row g-2 mb-3">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start date</label>
                        <input type="date" id="start_date" name="start_date" class="form-control" value="<?= $startDate ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End date</label>
                        <input type="date" id="end_date" name="end_date" class="form-control" value="<?= $endDate ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">Apply</button>
                        <a href="/history/donate" class="btn btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Verified at</th>
                                <th>Event</th>
                                <th>Event date</th>
                                <th>Time</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donations as $donate) { ?>
                                <tr>
                                    <td><?= $donate->verified ?></td>
                                    <td><?= $donate->eventname ?></td>
                                    <td><?= $donate->date ?></td>
                                    <td><?= $donate->time_start ?> - <?= $donate->time_end ?></td>
                                    <td><?= $donate->placename ?>, <?= $donate->city ?>, <?= $donate->province ?></td>
                                </tr>
                            <?php } ?>
                            <?php if ($donations->count() === 0) { ?>
                                <tr>
                                    <td colspan="5" class="text-center">No donation history found.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <?= $donations->links() ?>
                </div>
            </div>
        </div>
    </section>
</div>

