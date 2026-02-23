<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Sponsorship</h3>
                    <p class="text-subtitle text-muted">Support this platform with your donation.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Sponsorship</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-0">Donation Information</h5>
                </div>
                <?php if (session('userid') > 1) { ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#donateModal">
                    Donate
                </button>
                <?php } ?>
            </div>
            <div class="card-body">
                <p class="mb-2">You can send your sponsorship donation to this bank account:</p>
                <div class="border rounded p-3 mb-3">
                    <strong><?= $system->systembank ?></strong>
                </div>
                <?php if (session('userid') <= 1) { ?>
                <div class="alert alert-info mb-0">
                    Please <a href="/login">login</a> to upload your transfer proof.
                </div>
                <?php } ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Your Sponsorship Donations</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Note</th>
                                <th>Proof</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donations as $donation) { ?>
                            <tr>
                                <td><?= $donation->created_at ?></td>
                                <td><?= number_format($donation->amount, 2) ?></td>
                                <td><?= $donation->note ?></td>
                                <td>
                                    <?php if ($donation->proof_path) { ?>
                                    <a href="<?= asset('storage/' . $donation->proof_path) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        View
                                    </a>
                                    <?php } ?>
                                </td>
                            </tr>
                            <?php } ?>
                            <?php if ($donations->count() === 0) { ?>
                            <tr>
                                <td colspan="4" class="text-center">No sponsorship donations found.</td>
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

<?php if (session('userid') > 1) { ?>
<div class="modal fade" id="donateModal" tabindex="-1" aria-labelledby="donateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="/sponsorship/donate" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="donateModalLabel">New Sponsorship Donation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount</label>
                        <input type="number" step="0.01" min="1" class="form-control" id="amount" name="amount" required>
                    </div>
                    <div class="mb-3">
                        <label for="note" class="form-label">Note (optional)</label>
                        <textarea class="form-control" id="note" name="note" rows="3" placeholder="Write a short message or description"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="proof" class="form-label">Transfer Proof</label>
                        <input type="file" class="form-control" id="proof" name="proof" accept=".jpg,.jpeg,.png" required>
                        <small class="text-muted">Upload a screenshot or photo of your transfer (JPG/PNG, max 4MB).</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Donation</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

