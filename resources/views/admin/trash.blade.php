<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Trash</h3>
                    <p class="text-subtitle text-muted">A page that stores deleted or edited records</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Trash</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="get" action="/trash" class="row g-2 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Action</label>
                    <select name="action" class="form-control">
                        <option value="">All</option>
                        <option value="delete" <?= request('action') === 'delete' ? 'selected' : '' ?>>Delete</option>
                        <option value="edit" <?= request('action') === 'edit' ? 'selected' : '' ?>>Edit</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Module</label>
                    <select name="module" class="form-control">
                        <option value="">All</option>
                        <option value="event" <?= request('module') === 'event' ? 'selected' : '' ?>>Event</option>
                        <option value="user" <?= request('module') === 'user' ? 'selected' : '' ?>>User</option>
                        <option value="role" <?= request('module') === 'role' ? 'selected' : '' ?>>Role</option>
                        <option value="place" <?= request('module') === 'place' ? 'selected' : '' ?>>Place</option>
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
                    <a href="/trash" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table" id="table1" data-order="desc-first-col">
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
                            <th>Restore</th>
                            <th>Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item) { ?>
                            <?php
                                $description = $item->payload;

                                if ($item->action === 'delete' && $item->payload) {
                                    $decoded = json_decode($item->payload, true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        if ($item->table_name === 'event' && isset($decoded['eventname'])) {
                                            $description = 'Deleted event "' . $decoded['eventname'] . '"';
                                        } elseif ($item->table_name === 'user' && isset($decoded['user']['username'])) {
                                            $description = 'Deleted user "' . $decoded['user']['username'] . '"';
                                        } elseif ($item->table_name === 'place' && isset($decoded['placename'])) {
                                            $description = 'Deleted place "' . $decoded['placename'] . '"';
                                        } elseif ($item->table_name === 'role' && isset($decoded['rolename'])) {
                                            $description = 'Deleted role "' . $decoded['rolename'] . '"';
                                        }
                                    }
                                } elseif ($item->action === 'edit' && $item->payload && $item->table_name === 'event') {
                                    $decoded = json_decode($item->payload, true);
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
                                <td><?= $item->created_at ?></td>
                                <td><?= $item->username ?? '-' ?></td>
                                <td><?= ucfirst($item->action) ?></td>
                                <td><?= ucfirst($item->table_name) ?></td>
                                <td><?= $item->record_id ?></td>
                                <td><?= $item->ip_address ?></td>
                                <td><?= $item->latitude ?></td>
                                <td><?= $item->longitude ?></td>
                                <td><?= $description ?></td>
                                <td>
                                    <?php if (in_array($item->action, ['delete', 'edit'])) { ?>
                                        <form method="post" action="/trash/restore/<?= $item->id ?>" style="display:inline-block;">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">Restore</button>
                                        </form>
                                </td>
                                <td>
                                        <form method="post" action="/trash/delete/<?= $item->id ?>" style="display:inline-block; margin-left:4px;">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">Delete Permanently</button>
                                        </form>
                                    <?php } else { ?>
                                        -
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
