<div id="main">
    <div class="page-heading">
        <div class="page-title">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>Permission Table</h3>
                    <p class="text-subtitle text-muted">Control which roles and user level can access sidebar menus.</p>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Permission</li>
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

    <section class="section">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Sidebar access by role</h5>
            </div>
            <div class="card-body">
                <?php
                $subjects = [];

                foreach ($roles as $role) {
                    $subjects[] = [
                        'type' => 'role',
                        'id' => $role->roleid,
                        'label' => $role->rolename,
                    ];
                }

                if ($userLevel) {
                    $subjects[] = [
                        'type' => 'level',
                        'id' => $userLevel->levelid,
                        'label' => $userLevel->levelname . ' (level)',
                    ];
                }
                ?>

                <form action="/permission/save" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Sidebar menu</th>
                                    <?php foreach ($subjects as $subject) { ?>
                                        <th><?= $subject['label'] ?></th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sidebarItems as $item) { ?>
                                    <tr>
                                        <td>
                                            <strong><?= $item['label'] ?></strong><br>
                                            <small class="text-muted"><?= $item['route'] ?></small>
                                        </td>
                                        <?php foreach ($subjects as $subject) { 
                                            $checked = isset($grants[$subject['type']][$subject['id']][$item['key']]);
                                        ?>
                                            <td class="text-center">
                                                <input
                                                    type="checkbox"
                                                    name="permissions[<?= $subject['type'] ?>][<?= $subject['id'] ?>][]"
                                                    value="<?= $item['key'] ?>"
                                                    <?= $checked ? 'checked' : '' ?>
                                                >
                                            </td>
                                        <?php } ?>
                                    </tr>
                                <?php } ?>
                                <?php if (count($sidebarItems) === 0) { ?>
                                    <tr>
                                        <td colspan="<?= count($subjects) + 1 ?>" class="text-center">No sidebar items configured.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">Save permissions</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

