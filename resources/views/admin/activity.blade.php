<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Activity Logs</h3>
                    <p class="text-subtitle text-muted">A page that shows all important system activities</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Activity Logs</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="get" action="/activity" class="row g-2 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control">
                        <option value="">All</option>
                        <?php foreach ($roleFilters as $value => $label) { ?>
                            <option value="<?= $value ?>" <?= request('role') === $value ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date From</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="col-md-12 mt-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="/activity" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table" id="activity-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Module</th>
                            <th>Record</th>
                            <th>IP Address</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log) { ?>
                            <?php
                                $description = $log->payload;

                                if ($log->action === 'delete' && $log->payload) {
                                    $decoded = json_decode($log->payload, true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        if ($log->table_name === 'event' && isset($decoded['eventname'])) {
                                            $description = 'Deleted event "' . $decoded['eventname'] . '"';
                                        } elseif ($log->table_name === 'user' && isset($decoded['user']['username'])) {
                                            $description = 'Deleted user "' . $decoded['user']['username'] . '"';
                                        } elseif ($log->table_name === 'place' && isset($decoded['placename'])) {
                                            $description = 'Deleted place "' . $decoded['placename'] . '"';
                                        } elseif ($log->table_name === 'role' && isset($decoded['rolename'])) {
                                            $description = 'Deleted role "' . $decoded['rolename'] . '"';
                                        }
                                    }
                                } elseif ($log->action === 'edit' && $log->payload && $log->table_name === 'event') {
                                    $decoded = json_decode($log->payload, true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && isset($decoded['before']) && isset($decoded['after'])) {
                                        $before = $decoded['before'];
                                        $after = $decoded['after'];
                                        $changes = [];

                                        if (isset($before['eventname'], $after['eventname']) && $before['eventname'] !== $after['eventname']) {
                                            $changes[] = 'name from "' . $before['eventname'] . '" to "' . $after['eventname'] . '"';
                                        }

                                        if (isset($before['description'], $after['description']) && $before['description'] !== $after['description']) {
                                            $changes[] = 'description from "' . $before['description'] . '" to "' . $after['description'] . '"';
                                        }

                                        if (isset($before['date'], $after['date']) && $before['date'] !== $after['date']) {
                                            $changes[] = 'date from ' . $before['date'] . ' to ' . $after['date'];
                                        }

                                        if (isset($before['time_start'], $after['time_start']) && $before['time_start'] !== $after['time_start']) {
                                            $changes[] = 'start time from ' . $before['time_start'] . ' to ' . $after['time_start'];
                                        }

                                        if (isset($before['time_end'], $after['time_end']) && $before['time_end'] !== $after['time_end']) {
                                            $changes[] = 'end time from ' . $before['time_end'] . ' to ' . $after['time_end'];
                                        }

                                        $name = isset($before['eventname']) ? $before['eventname'] : (isset($after['eventname']) ? $after['eventname'] : 'event');

                                        if ($changes) {
                                            $description = 'Updated event "' . $name . '" (' . implode(', ', $changes) . ')';
                                        } else {
                                            $description = 'Updated event "' . $name . '"';
                                        }
                                    }
                                }
                            ?>
                            <tr>
                                <td><?= $log->created_at ?></td>
                                <td><?= $log->username ?? '-' ?></td>
                                <td><?= ucfirst($log->action) ?></td>
                                <td><?= $log->table_name ?></td>
                                <td><?= $log->record_id ?></td>
                                <td><?= $log->ip_address ?></td>
                                <td><?= $log->latitude ?></td>
                                <td><?= $log->longitude ?></td>
                                <td><?= $description ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-3" id="activity-pagination-wrapper">
                <nav>
                    <ul class="pagination"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var table = document.getElementById('activity-table');
    var wrapper = document.getElementById('activity-pagination-wrapper');

    if (!table || !wrapper) {
        return;
    }

    var tbody = table.querySelector('tbody');
    if (!tbody) {
        return;
    }

    var rows = Array.from(tbody.querySelectorAll('tr'));
    var pageSize = 25;
    var currentPage = 1;

    function renderPagination(totalPages) {
        var ul = wrapper.querySelector('.pagination');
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
        rows.forEach(function (row) {
            row.style.display = 'none';
        });

        if (rows.length === 0) {
            renderPagination(0);
            return;
        }

        var totalPages = Math.ceil(rows.length / pageSize);
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        var start = (currentPage - 1) * pageSize;
        var end = start + pageSize;

        rows.forEach(function (row, index) {
            if (index >= start && index < end) {
                row.style.display = '';
            }
        });

        renderPagination(totalPages);
    }

    wrapper.addEventListener('click', function (e) {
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

        var totalPages = Math.ceil(rows.length / pageSize);
        if (parsed < 1 || parsed > totalPages || parsed === currentPage) {
            return;
        }

        currentPage = parsed;
        render();
    });

    render();
});
</script>
