    <div id="main">
    <div class="page-heading">
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Events</h3>
                <p class="text-subtitle text-muted">A page where users can apply to the event</p>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Event</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
<style>
.event-passed .card {
    opacity: 0.5;
}
.event-passed-label {
    display: inline-block;
    margin-bottom: .25rem;
}
</style>
</div>
<?php
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$crudAllowed = false;
if (Schema::hasTable('permission')) {
    $levelId = session('levelid');
    $roleId = session('roleid');

    if ($roleId) {
        $rows = DB::table('permission')
            ->where('subject_type', 'role')
            ->where('subject_id', $roleId)
            ->where('menu_key', 'crud_event')
            ->exists();
        if ($rows) {
            $crudAllowed = true;
        }
    }

    if (!$crudAllowed && $levelId) {
        $rows = DB::table('permission')
            ->where('subject_type', 'level')
            ->where('subject_id', $levelId)
            ->where('menu_key', 'crud_event')
            ->exists();
        if ($rows) {
            $crudAllowed = true;
        }
    }
}
?>

<?php if(session('success')) { ?>
    <div class="alert alert-success mx-3 mt-2"><?= session('success') ?></div>
<?php } ?>

<?php if(session('error')) { ?>
    <div class="alert alert-danger mx-3 mt-2"><?= session('error') ?></div>
<?php } ?>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" id="event-search" class="form-control" placeholder="Search by name, place, time">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date from</label>
                    <input type="date" id="event-date-from" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date to</label>
                    <input type="date" id="event-date-to" class="form-control">
                </div>
            </div>

            <?php if ($crudAllowed) { ?>
                <button class="btn btn-primary btn-block btn-lg shadow-lg" data-bs-toggle="modal"
                                        data-bs-target="#addEvent">Add Event</button>
                <div class="mb-3 mt-2">
                    <a href="/event/export" class="btn btn-success">Export Excel</a>
                    <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#importEvent">
                        Import Excel
                    </button>
                </div>
            <?php } ?>

            <div class="row" id="event-cards">
            <?php foreach ($data as $key) { ?>
            <?php
                $eventEnd = $key->date . ' ' . $key->time_end;
                $isPassed = strtotime($eventEnd) < time();
                $passedAttr = $isPassed ? '1' : '0';
                $passedClass = $isPassed ? ' event-passed' : '';
            ?>
            <div class="col-xl-4 col-md-6 col-sm-12 event-item<?= $passedClass ?>" data-event-passed="<?= $passedAttr ?>">
                <div class="card"
                     data-event-date="<?= $key->date ?>">
                    <div class="card-content">
                        <div class="card-body">
                            <?php if ($isPassed) { ?>
                                <span class="badge bg-dark event-passed-label">Event passed</span>
                            <?php } ?>
                            <h5 class="card-title"><?= $key->eventname ?></h5>
                            <p class="card-text"><?= $key->description ?></p>
                        </div>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">Location : <?= $key->placename ?></li>
                        <li class="list-group-item">Date : <?= $key->date ?></li>
                        <li class="list-group-item"> Time : <?= $key->time_start ?> - <?= $key->time_end ?></li>
                    </ul>

                    <div class="card-footer d-grid gap-2">
                        <?php if (!$key->qr_token && !$isPassed) { ?>
                        <form action="/event/apply/<?= $key->eventid ?>"class="card-footer d-grid gap-2" method="POST">
                            @csrf
                            <button class="btn btn-primary">Apply</button>
                        </form>
                        <?php } else if ($key->eventapplyid) { ?>
                        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#barcodeEvent<?= $key->eventid ?>">Barcode
                        </button>
                        <?php } ?>
                        <?php if ($crudAllowed) { ?>
                            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editEvent<?= $key->eventid ?>"> Detail
                            </button>
                        <?php } ?>
                    </div>
                </div>

                <?php if ($key->eventapplyid) { ?>
                <div class="modal fade text-left" id="barcodeEvent<?= $key->eventid ?>" tabindex="-1" role="dialog" aria-labelledby="barcodeEventLabel<?= $key->eventid ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title" id="barcodeEventLabel<?= $key->eventid ?>">Event Barcode</h4>
                                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                    <i data-feather="x"></i>
                                </button>
                            </div>
                            <div class="modal-body text-center">
                                <div id="qr-event-<?= $key->eventid ?>">
                                    {!! QrCode::size(300)->generate(url('/attendance/'.$key->qr_token)) !!}
                                </div>
                                <p class="mt-3">
                                    Ask the staff to scan this QR Code after donate
                                </p>
                            </div>
                            <form action="/event/cancel/<?= $key->eventapplyid ?>" method="post">
                                @csrf
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" onclick="downloadQrPng('qr-event-<?= $key->eventid ?>', 'event-<?= $key->eventid ?>')">
                                        Save as PNG
                                    </button>
                                    <button type="submit" class="btn btn-primary ms-1">
                                        <span class="d-none d-sm-block">Cancel your Application</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php } ?>

                <?php if ($crudAllowed) { ?>
                <div class="modal fade text-left" id="editEvent<?= $key->eventid ?>" tabindex="-1" role="dialog" aria-labelledby="editEventLabel<?= $key->eventid ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title" id="editEventLabel<?= $key->eventid ?>">Edit Event</h4>
                                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                    <i data-feather="x"></i>
                                </button>
                            </div>
                            <form action="/event/save/<?= $key->eventid ?>" method="post">
                                @csrf
                                <div class="modal-body">
                                    <label for="edit-name-<?= $key->eventid ?>">Event Name: </label>
                                    <div class="form-group">
                                        <input id="edit-name-<?= $key->eventid ?>" type="text" value="<?= $key->eventname ?>" class="form-control" name="name">
                                    </div>
                                    <label for="edit-description-<?= $key->eventid ?>">Description: </label>
                                    <div class="form-group">
                                        <textarea id="edit-description-<?= $key->eventid ?>" class="form-control" name="description" rows="3"><?= $key->description ?></textarea>
                                    </div>
                                    <label for="edit-place-<?= $key->eventid ?>">Place: </label>
                                    <div class="form-group">
                                        <select id="edit-place-<?= $key->eventid ?>" name="place" class="form-control ">
                                            <option value="" disabled>Place</option>
                                            <?php foreach ($place as $keys) { ?>
                                                <option value="<?= $keys->placeid ?>" <?= $keys->placeid == $key->placeid ? 'selected' : '' ?>>
                                                    <?= $keys->placename ?> , <?= $keys->city ?> , <?= $keys->province ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <label for="edit-date-<?= $key->eventid ?>">Date: </label>
                                    <div class="form-group">
                                        <input id="edit-date-<?= $key->eventid ?>" type="date" value="<?= $key->date ?>" class="form-control" name="date">
                                    </div>
                                    <label for="edit-times-<?= $key->eventid ?>">Time Start: </label>
                                    <div class="form-group">
                                        <input id="edit-times-<?= $key->eventid ?>" type="time" value="<?= $key->time_start ?>" class="form-control" name="times">
                                    </div>
                                    <label for="edit-timee-<?= $key->eventid ?>">Time End: </label>
                                    <div class="form-group">
                                        <input id="edit-timee-<?= $key->eventid ?>" type="time" value="<?= $key->time_end ?>" class="form-control" name="timee">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary ms-1">
                                        <span class="d-none d-sm-block">Save</span>
                                    </button>
                                </div>
                            </form>
                            <form action="/event/delete/<?= $key->eventid ?>" method="POST">
                                @csrf
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-danger">
                                        Delete
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        <?php } ?>
                </div>

            <div class="mt-3" id="event-pagination-wrapper">
                <nav>
                    <ul class="pagination"></ul>
                </nav>
            </div>
<?php if ($crudAllowed) { ?>
<div class="modal fade text-left" id="addEvent" tabindex="-1" role="dialog"aria-labelledby="myModalLabel33"aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Add Event</h4>
                    <button type="button" class="close" data-bs-dismiss="modal"aria-label="Close">
                        <i data-feather="x"></i>
                    </button>
            </div>
                <form action="/event/save/0" method="post">
                    @csrf
                    <div class="modal-body">
                        <label for="name">Event Name: </label>
                            <div class="form-group">
                                <input id="name" type="text" placeholder="Event Name"class="form-control" name="name">
                            </div>
                        <label for="description">Description: </label>
                            <div class="form-group">
                                <textarea id="description" class="form-control" name="description" rows="3" placeholder="Description"></textarea>
                            </div>
                        <label for="place">Place: </label>
                            <div class="form-group">
                                <select name="place" class="form-control ">
                                    <option value="" disabled selected>Place</option>
                                    <?php foreach ($place as $ky) { ?>
                                        <option value="<?= $ky->placeid ?>">
                                            <?= $ky->placename ?> , <?= $ky->city ?> , <?= $ky->province ?>
                                        </option>
                                    <?php } ?>
                            </select>
                            </div>
                        <label for="date">Date: </label>
                            <div class="form-group">
                                <input id="date" type="date" placeholder="Date"class="form-control" name="date">
                            </div>
                        <label for="timestart">Time Start: </label>
                            <div class="form-group">
                                <input id="times" type="time" placeholder="Time start"class="form-control" name="times">
                            </div>
                        <label for="timeend">Time End: </label>
                            <div class="form-group">
                                <input id="timee" type="time" placeholder="Time end"class="form-control" name="timee">
                            </div>
                    </div>
                     <div class="modal-footer">
                        <button type="submit" class="btn btn-primary ms-1">
                            <span class="d-none d-sm-block">Save</span>
                        </button>
                    </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

                </div>
<?php if ($crudAllowed) { ?>
<div class="modal fade text-left" id="importEvent" tabindex="-1" role="dialog" aria-labelledby="importEventLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="importEventLabel">Import Events</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <i data-feather="x"></i>
                </button>
            </div>
            <form action="/event/import" method="post" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="importEventFile">Excel File</label>
                        <input id="importEventFile" type="file" class="form-control" name="file" accept=".xlsx,.xls" required>
                    </div>
                    <small class="text-muted">
                        Columns order: ID, Event Name, Description, Place ID, Place Name, Date, Time Start, Time End.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button"
                        class="btn btn-light-secondary"
                        data-bs-dismiss="modal">
                        <span>Close</span>
                    </button>
                    <button type="submit"
                        class="btn btn-primary ml-1">
                        <span>Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('event-search');
    var fromInput = document.getElementById('event-date-from');
    var toInput = document.getElementById('event-date-to');
    var container = document.getElementById('event-cards');
    var paginationWrapper = document.getElementById('event-pagination-wrapper');
    var togglePassedButton = document.getElementById('toggle-passed-events');

    if (!container) {
        return;
    }

    var items = Array.from(container.querySelectorAll('.event-item'));
    var pageSize = 12;
    var currentPage = 1;
    var filteredItems = items.slice();
    var showPassed = false;

    function normalize(str) {
        if (!str) return '';
        return str.toString().toLowerCase();
    }

    function applyFilters() {
        var searchValue = normalize(searchInput ? searchInput.value : '');
        var fromValue = fromInput ? fromInput.value : '';
        var toValue = toInput ? toInput.value : '';

        filteredItems = [];

        items.forEach(function (item) {
            var card = item.querySelector('.card');
            if (!card) {
                return;
            }

            var text = normalize(card.textContent || '');
            var date = card.getAttribute('data-event-date') || '';
            var isPassed = item.getAttribute('data-event-passed') === '1';

            var matchesSearch = true;
            var matchesDate = true;

            if (searchValue) {
                matchesSearch = text.indexOf(searchValue) !== -1;
            }

            if (fromValue && date && date < fromValue) {
                matchesDate = false;
            }

            if (toValue && date && date > toValue) {
                matchesDate = false;
            }

            if (!showPassed && isPassed) {
                return;
            }

            if (matchesSearch && matchesDate) {
                filteredItems.push(item);
            }
        });

        currentPage = 1;
        render();
    }

    function renderPagination(totalPages) {
        if (!paginationWrapper) {
            return;
        }

        var ul = paginationWrapper.querySelector('.pagination');
        if (!ul) {
            return;
        }

        ul.innerHTML = '';

        if (totalPages <= 1) {
            return;
        }

        function addPage(label, page, disabled, active) {
            var li = document.createElement('li');
            li.className = 'page-item';
            if (disabled) {
                li.classList.add('disabled');
            }
            if (active) {
                li.classList.add('active');
            }

            var a = document.createElement('a');
            a.href = '#';
            a.className = 'page-link';
            a.textContent = label;
            a.setAttribute('data-page', page);

            li.appendChild(a);
            ul.appendChild(li);
        }

        addPage('«', currentPage - 1, currentPage === 1, false);

        for (var i = 1; i <= totalPages; i++) {
            addPage(String(i), i, false, i === currentPage);
        }

        addPage('»', currentPage + 1, currentPage === totalPages, false);
    }

    function render() {
        items.forEach(function (item) {
            item.style.display = 'none';
        });

        if (filteredItems.length === 0) {
            renderPagination(0);
            return;
        }

        var totalPages = Math.ceil(filteredItems.length / pageSize);
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        var start = (currentPage - 1) * pageSize;
        var end = start + pageSize;

        filteredItems.forEach(function (item, index) {
            if (index >= start && index < end) {
                item.style.display = '';
            }
        });

        renderPagination(totalPages);
    }

    if (paginationWrapper) {
        paginationWrapper.addEventListener('click', function (e) {
            if (!e.target.classList.contains('page-link')) {
                return;
            }

            e.preventDefault();
            var page = e.target.getAttribute('data-page');
            if (!page) {
                return;
            }

            var parsed = parseInt(page, 10);
            if (isNaN(parsed)) {
                return;
            }

            var totalPages = Math.ceil(filteredItems.length / pageSize);
            if (parsed < 1 || parsed > totalPages || parsed === currentPage) {
                return;
            }

            currentPage = parsed;
            render();
        });
    }

    if (togglePassedButton) {
        togglePassedButton.addEventListener('click', function () {
            showPassed = !showPassed;
            togglePassedButton.textContent = showPassed ? 'Hide passed events' : 'Show passed events';
            applyFilters();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    if (fromInput) {
        fromInput.addEventListener('change', applyFilters);
    }

    if (toInput) {
        toInput.addEventListener('change', applyFilters);
    }

    applyFilters();
});
</script>

<?php if(session('cooldown')) { ?>
<script>
    const nextAllowed = new Date("{{ session('cooldown') }}").getTime();

    const popup = document.createElement("div");
    popup.style.position = "fixed";
    popup.style.top = "50%";
    popup.style.left = "50%";
    popup.style.transform = "translate(-50%, -50%)";
    popup.style.background = "white";
    popup.style.padding = "20px";
    popup.style.borderRadius = "10px";
    popup.style.boxShadow = "0 0 10px rgba(0,0,0,0.3)";
    popup.style.zIndex = "9999";
    popup.innerHTML = `
        <h3>You must wait before donating again</h3>
        <p id="countdown"></p>
        <button onclick="this.parentElement.remove()">Close</button>
    `;

    document.body.appendChild(popup);

    const countdown = document.getElementById("countdown");

    const timer = setInterval(() => {
        const now = new Date().getTime();
        const distance = nextAllowed - now;

        if (distance <= 0) {
            clearInterval(timer);
            countdown.innerHTML = "You can donate now!";
            return;
        }

        const days = Math.floor(distance / (1000*60*60*24));
        const hours = Math.floor((distance % (1000*60*60*24)) / (1000*60*60));
        const minutes = Math.floor((distance % (1000*60*60)) / (1000*60));

        countdown.innerHTML =
            `${days} days ${hours} hours ${minutes} minutes`;
    }, 1000);
</script>
<?php } ?>
