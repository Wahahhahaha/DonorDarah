<div id="main">
        <div class="page-heading">
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Userdata</h3>
                <p class="text-subtitle text-muted">A page where authorized users can manage userdata</p>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Userdata</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>
<?php if(session('success')) { ?>
    <div class="alert alert-success mx-3 mt-2"><?= session('success') ?></div>
<?php } ?>

<?php if(session('error')) { ?>
    <div class="alert alert-danger mx-3 mt-2"><?= session('error') ?></div>
<?php } ?>

@if ($errors->any())
    <div class="alert alert-danger mx-3 mt-2">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<?php
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$crudUserAllowed = false;
if (Schema::hasTable('permission')) {
    $levelId = session('levelid');
    $roleId = session('roleid');

    if ($roleId) {
        $rows = DB::table('permission')
            ->where('subject_type', 'role')
            ->where('subject_id', $roleId)
            ->where('menu_key', 'crud_user')
            ->exists();
        if ($rows) {
            $crudUserAllowed = true;
        }
    }

    if (!$crudUserAllowed && $levelId) {
        $rows = DB::table('permission')
            ->where('subject_type', 'level')
            ->where('subject_id', $levelId)
            ->where('menu_key', 'crud_user')
            ->exists();
        if ($rows) {
            $crudUserAllowed = true;
        }
    }
}
?>

    <div class="card">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" id="userdata-search" class="form-control" placeholder="Search name, username, email, phone">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select id="userdata-role-filter" class="form-control">
                        <option value="">All roles</option>
                        <?php foreach ($role as $r) { ?>
                            <option value="<?= htmlspecialchars(strtolower($r->rolename), ENT_QUOTES, 'UTF-8') ?>">
                                <?= $r->rolename ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <?php if ($crudUserAllowed) { ?>
                <button class="btn btn-primary" data-bs-toggle="modal"
                data-bs-target="#addUser">Add User</button>
                <a href="/userdata/export" class="btn btn-success ms-2">Export Excel</a>
                <button type="button" class="btn btn-secondary ms-2" data-bs-toggle="modal" data-bs-target="#importUser">
                    Import Excel
                </button>
                <?php } ?>
            </div>
            <div class="table-responsive">
                <table class="table" id="userdata-table">
                    <thead>
                        <tr>
<!--                             <th>Profile Picture</th> -->
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Blood Type</th>
                            <th>Birth Date</th>
                            <th>Gender</th>
                            <th>Level</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Password</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $key) { ?>
                            <tr>
<!--                                 <td<?php
                                $default = ($key->gender == 'female') ? '3.jpg' : '2.jpg';

                                $photo = empty($key->picture) || $key->picture == '2.jpg' || $key->picture == '3.jpg'
                                ? asset('assets/compiled/jpg/' . $default)
                                : asset('storage/' . $key->picture);
                            ?>>

                            <img src="<?= $photo ?>"
                            style="width:90px; height:90px; object-fit:cover;"></td> -->
                            <td><?= $key->name ?></td>
                            <td><?= $key->username ?></td>
                            <td><?= $key->email ?></td>
                            <td><?= $key->phonenumber ?></td>
                            <td><?= $key->bloodtype ?></td>
                            <td><?= $key->birthdate ?></td>
                            <td><?= $key->gender ?></td>
                            <td><?= $key->levelname ?></td>
                            <td><?= $key->rolename ?></td>
                            <?php
                            $online = false;

                            if ($key->last_seen) {
                                $lastSeen = strtotime($key->last_seen);
                                $online = (time() - $lastSeen) < 300; // 5 menit
                            } ?>
                            <td>
                                <?php if ($online) { ?>
                                    <span class="badge bg-success">Online</span>
                                <?php } else { ?>
                                    <span class="badge bg-danger">Offline</span>
                                <?php } ?>
                            </td>
                            <td>
                                <?php if ($crudUserAllowed) { ?>
                                    <form action="/userdata/reset/{{ $key->userid }}" method="post">
                                    @csrf
                                    <button class="btn btn-primary">Reset Password</button>
                                </form>
                                <?php } ?>
                            </td>
                            <td>
                                <?php if ($crudUserAllowed) { ?>
                                    <a href="/userdata/delete/<?= $key->userid ?>" class="btn btn-primary">Delete</a>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3" id="userdata-pagination-wrapper">
            <nav>
                <ul class="pagination"></ul>
            </nav>
        </div>
    </div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('userdata-search');
    var roleSelect = document.getElementById('userdata-role-filter');
    var table = document.getElementById('userdata-table');
    var paginationWrapper = document.getElementById('userdata-pagination-wrapper');

    if (!table) {
        return;
    }

    var tbody = table.querySelector('tbody');
    if (!tbody) {
        return;
    }

    var rows = Array.from(tbody.querySelectorAll('tr'));
    var pageSize = 25;
    var currentPage = 1;
    var filteredRows = rows.slice();

    function normalize(str) {
        if (!str) return '';
        return str.toString().toLowerCase();
    }

    function applyFilters() {
        var searchValue = normalize(searchInput ? searchInput.value : '');
        var roleValue = normalize(roleSelect ? roleSelect.value : '');

        filteredRows = [];

        rows.forEach(function (row) {
            var text = normalize(row.textContent || '');
            var roleCell = row.cells[8];
            var rowRole = roleCell ? normalize(roleCell.textContent || '') : '';

            var matchesSearch = true;
            var matchesRole = true;

            if (searchValue) {
                matchesSearch = text.indexOf(searchValue) !== -1;
            }

            if (roleValue) {
                matchesRole = rowRole.indexOf(roleValue) !== -1;
            }

            if (matchesSearch && matchesRole) {
                filteredRows.push(row);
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
        rows.forEach(function (row) {
            row.style.display = 'none';
        });

        if (filteredRows.length === 0) {
            renderPagination(0);
            return;
        }

        var totalPages = Math.ceil(filteredRows.length / pageSize);
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        var start = (currentPage - 1) * pageSize;
        var end = start + pageSize;

        filteredRows.forEach(function (row, index) {
            if (index >= start && index < end) {
                row.style.display = '';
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

            var totalPages = Math.ceil(filteredRows.length / pageSize);
            if (parsed < 1 || parsed > totalPages || parsed === currentPage) {
                return;
            }

            currentPage = parsed;
            render();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', applyFilters);
    }

    applyFilters();
});
</script>

<div class="modal fade" id="addUser" tabindex="-1" role="dialog" aria-labelledby="exampleModalLongTitle" aria-hidden="true">
    <div class="modal-dialog "role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Add User</h4>
                <button type="button" class="close" data-bs-dismiss="modal"aria-label="Close">
                    <i data-feather="x"></i>
                </button>
            </div>
            <form action="/userdata/save" method="post">
                @csrf
                <div class="modal-body">
                    <label for="name">Name: </label>
                    <div class="form-group">
                        <input id="name" type="text" class="form-control" name="name">
                    </div>
                    <label for="description">Username: </label>
                    <div class="form-group">
                        <input id="username" type="text"class="form-control" name="username">
                    </div>
                    <label for="place">Email: </label>
                    <div class="form-group">
                        <input id="email" type="email" class="form-control" name="email">
                    </div>
                    <label for="date">Phonenumber: </label>
                    <div class="form-group">
                        <input id="Phonenumber" type="number" class="form-control" name="phonenumber">
                    </div>
                    <label for="timestart">Blood Type: </label>
                    <div class="form-group">
                        <select name="blood" class="form-control">
                            <option value="" disabled selected>Bloodtype</option>
                            <?php foreach ($blood as $key) { ?>
                                <option value="<?= $key->bloodid ?>">
                                    <?= $key->bloodtype ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <label for="timeend">Birthdate: </label>
                    <div class="form-group">
                        <input id="Birthdate" type="date" class="form-control" name="birthdate">
                    </div>
                    <label for="timeend">Gender: </label>
                    <div class="form-group">
                         <select name="gender"  id="genderSelect" class="form-control">
                            <option value="" disabled selected>Gender</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                        </select>
                    </div>
                    <label for="timestart">Level: </label>
                    <div class="form-group">
                        <select name="level"  id="levelSelect" class="form-control">
                            <option value="" disabled selected>Level</option>
                            <?php foreach ($level as $lvl) { ?>
                                <option value="<?= $lvl->levelid ?>">
                                    <?= $lvl->levelname ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <label for="timestart">Role: </label>
                    <div class="form-group">
                        <select name="role" id="roleSelect" class="form-control" disabled>
                            <option value="" disabled selected>Role</option>
                            <?php foreach ($role as $r) { ?>
                                <option value="<?= $r->roleid ?>">
                                    <?= $r->rolename ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <?php if ($crudUserAllowed) { ?>
                        <button type="submit" class="btn btn-primary ms-1">
                            <span class="d-none d-sm-block">Save</span>
                        </button>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($crudUserAllowed) { ?>
<div class="modal fade" id="importUser" tabindex="-1" role="dialog" aria-labelledby="importUserLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="importUserLabel">Import User Data</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <i data-feather="x"></i>
                </button>
            </div>
            <form action="/userdata/import" method="post" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="importFile">Excel File</label>
                        <input id="importFile" type="file" class="form-control" name="file" accept=".xlsx,.xls" required>
                    </div>
                    <small class="text-muted">
                        Columns order: ID, Name, Username, Email, Phone Number, Blood Type, Birth Date, Gender, Level, Role.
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
