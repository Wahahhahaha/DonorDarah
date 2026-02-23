<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Blood Request</h3>
                    <p class="text-subtitle text-muted">A page where authorized staff can verify blood requests.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Blood Verification</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <?php if(session('success')) { ?>
                    <div class="alert alert-success"><?= session('success') ?></div>
                <?php } ?>

                <?php if(session('error')) { ?>
                    <div class="alert alert-danger"><?= session('error') ?></div>
                <?php } ?>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Blood type</th>
                                <th>Location</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Reason</th>
                                <th>Medical proof</th>
                                <th>Detail</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req) { ?>
                                <tr>
                                    <td><?= $req->created_at ?></td>
                                    <td><?= $req->name ?></td>
                                    <td>
                                        <?= $req->email ?><br>
                                        <?= $req->phonenumber ?>
                                    </td>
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
                                        <?= $req->details ?: '-' ?>
                                    </td>
                                    <td>
                                        <?php if ($req->status === 'pending') { ?>
                                            <form action="/staff/blood/<?= $req->requestid ?>/approve" method="post" style="display:inline-block;">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success mb-1">Approve</button>
                                            </form>
                                            <button type="button"
                                                class="btn btn-sm btn-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rejectModal"
                                                data-request-id="<?= $req->requestid ?>">
                                                Reject
                                            </button>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            <?php if (count($requests) === 0) { ?>
                                <tr>
                                    <td colspan="11" class="text-center">No blood requests found.</td>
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

    <div class="modal fade text-left" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="post" id="rejectForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="rejectModalLabel">Reject blood request</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="reject_reason">Rejection reason</label>
                            <textarea id="reject_reason" name="reason" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-danger">
                            Reject
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var rejectModal = document.getElementById('rejectModal');
    if (!rejectModal) return;

    rejectModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        if (!button) return;

        var requestId = button.getAttribute('data-request-id');
        var form = document.getElementById('rejectForm');
        if (form && requestId) {
            form.action = '/staff/blood/' + requestId + '/reject';
        }

        var reasonInput = document.getElementById('reject_reason');
        if (reasonInput) {
            reasonInput.value = '';
        }
    });
});
</script>
