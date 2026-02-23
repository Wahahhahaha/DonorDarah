<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Receive History</h3>
                    <p class="text-subtitle text-muted">Your blood request history and current status.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Receive History</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Blood request history</h5>
            </div>
            <div class="card-body">
                <?php if(session('success')) { ?>
                    <div class="alert alert-success"><?= session('success') ?></div>
                <?php } ?>

                <?php if(session('error')) { ?>
                    <div class="alert alert-danger"><?= session('error') ?></div>
                <?php } ?>
                <form method="GET" action="/history/receive" class="row g-2 mb-3">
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
                        <a href="/history/receive" class="btn btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Blood type</th>
                                <th>Location</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Reason</th>
                                <th>Medical proof</th>
                                <th>Barcode</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req) { ?>
                                <tr>
                                    <td><?= $req->created_at ?></td>
                                    <td><?= $req->bloodtype ?></td>
                                    <td><?= $req->placename ?>, <?= $req->city ?>, <?= $req->province ?></td>
                                    <td><?= $req->quantity_pack ?> pack(s) (<?= $req->quantity_ml ?> ml)</td>
                                    <td>
                                        <?php if ($req->status === 'pending') { ?>
                                            <span class="badge bg-warning">Pending</span>
                                        <?php } elseif ($req->status === 'approved') { ?>
                                            <span class="badge bg-success">Approved</span>
                                        <?php } elseif ($req->status === 'rejected') { ?>
                                            <span class="badge bg-danger">Rejected</span>
                                        <?php } else { ?>
                                            <span class="badge bg-secondary"><?= $req->status ?></span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?= $req->rejection_reason ?: '-' ?>
                                    </td>
                                    <td>
                                        <?php if ($req->medical_proof_path) { ?>
                                            <a href="<?= asset('storage/'.$req->medical_proof_path) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                View
                                            </a>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($req->status === 'approved' && $req->qr_token) { ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bloodQr<?= $req->requestid ?>">
                                                Show QR
                                            </button>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if (count($requests) === 0) { ?>
                                <tr>
                                    <td colspan="8" class="text-center">No blood requests found.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                    <div class="mt-3">
                        <?= $requests->links() ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php foreach ($requests as $req) { ?>
    <?php if ($req->status !== 'approved' || !$req->qr_token) continue; ?>
    <div class="modal fade text-left" id="bloodQr<?= $req->requestid ?>" tabindex="-1" role="dialog" aria-labelledby="bloodQrLabel<?= $req->requestid ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="bloodQrLabel<?= $req->requestid ?>">Blood Request QR</h4>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <i data-feather="x"></i>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <div id="qr-blood-<?= $req->requestid ?>">
                        {!! QrCode::size(300)->generate(url('/blood/collect/'.$req->qr_token)) !!}
                    </div>
                    <p class="mt-3">
                        Show this QR code to staff when collecting blood.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" onclick="downloadQrPng('qr-blood-<?= $req->requestid ?>', 'blood-request-<?= $req->requestid ?>')">
                        Save as PNG
                    </button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
