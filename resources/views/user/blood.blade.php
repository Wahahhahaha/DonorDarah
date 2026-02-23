<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Blood Stock</h3>
                    <p class="text-subtitle text-muted">Check available blood stock and request blood.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Blood Stock</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <section class="row">
        @if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
        <div class="col-12 mb-3">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="/bloodstock" class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <label for="filter_place" class="form-label">Filter by location</label>
                            <select id="filter_place" name="place" class="form-control">
                                <option value="">All locations</option>
                                <?php foreach ($places as $place) { ?>
                                    <option value="<?= $place->placeid ?>" <?= ($selectedPlaceId == $place->placeid) ? 'selected' : '' ?>>
                                        <?= $place->placename ?> , <?= $place->city ?> , <?= $place->province ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary mt-4">Apply Filter</button>
                        </div>
                        <div class="col-md-3 text-md-end mt-3 mt-md-4">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#requestBlood">
                                Request Blood
                            </button>
                        </div>
                    </form>
                    <?php if ($selectedPlace) { ?>
                        <p class="mt-3 mb-0">Showing stock for: <strong><?= $selectedPlace->placename ?>, <?= $selectedPlace->city ?>, <?= $selectedPlace->province ?></strong></p>
                    <?php } else { ?>
                        <p class="mt-3 mb-0">Showing stock for: <strong>All locations</strong></p>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="row">
                <?php foreach ($bloods as $blood) { ?>
                    <div class="col-6 col-md-3 mb-3">
                        <div class="card">
                            <div class="card-body px-4 py-4-5">
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <h6 class="font-extrabold mb-1" style="color:red; font-size: 1.5rem;">
                                            <?= $blood->bloodtype ?>
                                        </h6>
                                        <h6 class="text-muted font-semibold mb-0">
                                            <?= $blood->total_quantity ?> unit(s)
                                        </h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="modal fade text-left" id="requestBlood" tabindex="-1" role="dialog" aria-labelledby="requestBloodLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="requestBloodLabel">Request Blood</h4>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                    </div>
                    <form action="/bloodstock/request" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body">
                            <label for="bloodid">Blood type</label>
                            <div class="form-group">
                                <select id="bloodid" name="bloodid" class="form-control" required>
                                    <option value="" disabled selected>Select blood type</option>
                                    <?php foreach ($bloods as $blood) { ?>
                                        <option value="<?= $blood->bloodid ?>">
                                            <?= $blood->bloodtype ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <label for="quantity_pack">Quantity</label>
                            <div class="form-group">
                                <select id="quantity_pack" name="quantity_pack" class="form-control" required>
                                    <option value="" disabled selected>Select quantity</option>
                                    <option value="1">1 pack (400 ml)</option>
                                    <option value="2">2 packs (800 ml)</option>
                                    <option value="3">3 packs (1200 ml)</option>
                                    <option value="4">4 packs (1600 ml)</option>
                                    <option value="5">5 packs (2000 ml)</option>
                                </select>
                                <small class="text-muted">1 pack equals 400 ml.</small>
                            </div>

                            <?php if ($selectedPlace) { ?>
                                <label class="mt-2">Location</label>
                                <div class="form-group">
                                    <input type="text" class="form-control" value="<?= $selectedPlace->placename ?>, <?= $selectedPlace->city ?>, <?= $selectedPlace->province ?>" disabled>
                                    <input type="hidden" name="placeid" value="<?= $selectedPlace->placeid ?>">
                                </div>
                            <?php } else { ?>
                                <label for="request_place">Location</label>
                                <div class="form-group">
                                    <input type="text" id="request_place_search" class="form-control mb-2" placeholder="Search location">
                                    <select id="request_place" name="placeid" class="form-control" required>
                                        <option value="" disabled selected>Select location</option>
                                        <?php foreach ($places as $place) { ?>
                                            <option value="<?= $place->placeid ?>">
                                                <?= $place->placename ?> , <?= $place->city ?> , <?= $place->province ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            <?php } ?>

                            <label for="details" class="mt-2">Details</label>
                            <div class="form-group">
                                <textarea id="details" name="details" class="form-control" placeholder="Describe the medical situation and any important details" rows="3" required></textarea>
                            </div>

                            <label for="medical_proof" class="mt-2">Medical proof (image or PDF)</label>
                            <div class="form-group">
                                <input id="medical_proof" type="file" class="form-control" name="medical_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                                <small class="text-muted">Upload medical document as JPG, PNG, or PDF (max 5 MB).</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary ms-1">
                                <span class="d-none d-sm-block">Submit Request</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('request_place_search');
    var select = document.getElementById('request_place');

    if (searchInput && select) {
        searchInput.addEventListener('input', function () {
            var filter = this.value.toLowerCase();

            for (var i = 0; i < select.options.length; i++) {
                var option = select.options[i];

                if (!option.value) {
                    continue;
                }

                var text = option.text.toLowerCase();
                option.style.display = text.indexOf(filter) > -1 ? '' : 'none';
            }
        });
    }
});
</script>
