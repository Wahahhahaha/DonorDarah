<?php
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$crudRoleAllowed = false;
if (Schema::hasTable('permission')) {
    $levelId = session('levelid');
    $roleId = session('roleid');

    if ($roleId) {
        $rows = DB::table('permission')
            ->where('subject_type', 'role')
            ->where('subject_id', $roleId)
            ->where('menu_key', 'crud_role')
            ->exists();
        if ($rows) {
            $crudRoleAllowed = true;
        }
    }

    if (!$crudRoleAllowed && $levelId) {
        $rows = DB::table('permission')
            ->where('subject_type', 'level')
            ->where('subject_id', $levelId)
            ->where('menu_key', 'crud_role')
            ->exists();
        if ($rows) {
            $crudRoleAllowed = true;
        }
    }
}
?>

<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Manage Role</h3>
                    <p class="text-subtitle text-muted">All roles for employer accounts.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Manage Role</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

<?php if ($crudRoleAllowed) { ?>
    <button class="btn btn-primary btn-block btn-lg shadow-lg mb-10" data-bs-toggle="modal" data-bs-target="#addRole">Add Role</button>
    <div class="mb-3">
        <a href="/role/export" class="btn btn-success mt-2">Export Excel</a>
        <button type="button" class="btn btn-secondary mt-2" data-bs-toggle="modal" data-bs-target="#importRole">
            Import Excel
        </button>
    </div>
<?php } ?>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">All roles</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Search</label>
                        <input type="text" id="manage-role-search" class="form-control" placeholder="Search role name">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0" id="manage-role-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Role name</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no=1;
                            foreach ($roles as $role) { ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                            <td><?= $role->rolename ?></td>
                            <td>
                                <?php if ($crudRoleAllowed) { ?>
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRole<?= $role->roleid ?>"> Detail
                                    </button>
                                <?php } ?>
                            </td>
                                </tr>
                            <?php } ?>
                            <?php if (count($roles) === 0) { ?>
                                <tr>
                                    <td colspan="3" class="text-center">No role data found.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3" id="manage-role-pagination-wrapper">
                    <nav>
                        <ul class="pagination"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('manage-role-search');
    var table = document.getElementById('manage-role-table');
    var paginationWrapper = document.getElementById('manage-role-pagination-wrapper');

    if (!table || !paginationWrapper) {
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

        filteredRows = [];

        rows.forEach(function (row) {
            var text = normalize(row.textContent || '');
            var matchesSearch = true;

            if (searchValue) {
                matchesSearch = text.indexOf(searchValue) !== -1;
            }

            if (matchesSearch) {
                filteredRows.push(row);
            }
        });

        currentPage = 1;
        render();
    }

    function renderPagination(totalPages) {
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

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    applyFilters();
});
</script>

<?php if ($crudRoleAllowed) { ?>
<div class="modal fade text-left" id="addRole" tabindex="-1" role="dialog"aria-labelledby="myModalLabel33"aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Add Role</h4>
                    <button type="button" class="close" data-bs-dismiss="modal"aria-label="Close">
                        <i data-feather="x"></i>
                    </button>
            </div>
                <form action="/role/save/0" method="post">
                    @csrf
                    <div class="modal-body">
                        <label for="name">Role Name: </label>
                            <div class="form-group">
                                <input id="name" type="text" placeholder="Role Name"class="form-control" name="name">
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

<?php foreach ($roles as $met) { ?>
    <div class="modal fade text-left" id="editRole<?= $met->roleid ?>" tabindex="-1" role="dialog"aria-labelledby="myModalLabel33"aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel33">Edit Role</h4>
                        <button type="button" class="close" data-bs-dismiss="modal"aria-label="Close">
                            <i data-feather="x"></i>
                        </button>
                </div>
                    <form action="/role/save/<?= $met->roleid ?>" method="post">
                        @csrf
                        <div class="modal-body">Role Name: </label>
                            <div class="form-group">
                                <input id="name" type="text" value="<?= $met->rolename ?>" class="form-control" name="name">
                            </div>
                        </div>
                            <div class="modal-footer">
                                <?php if ($crudRoleAllowed) { ?>
                                    <button type="submit" class="btn btn-primary ms-1">
                                        <span class="d-none d-sm-block">Save</span>
                                    </button>
                                <?php } ?>
                        </form>
                                <?php if ($crudRoleAllowed) { ?>
                                    <form action="/role/delete/<?= $met->roleid ?>" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-danger">
                                            Delete
                                        </button>
                                    </form>
                                <?php } ?>
                            </div>
                         </div>
                    </div>
                </div>
                <?php } ?>

<?php } ?>

<?php if ($crudRoleAllowed) { ?>
<div class="modal fade text-left" id="importRole" tabindex="-1" role="dialog" aria-labelledby="importRoleLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="importRoleLabel">Import Roles</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <i data-feather="x"></i>
                </button>
            </div>
            <form action="/role/import" method="post" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="importRoleFile">Excel File</label>
                        <input id="importRoleFile" type="file" class="form-control" name="file" accept=".xlsx,.xls" required>
                    </div>
                    <small class="text-muted">
                        Columns order: ID, Role Name.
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
