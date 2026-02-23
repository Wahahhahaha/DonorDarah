<div id="main">
<div class="page-heading">
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Account Profile</h3>
                <p class="text-subtitle text-muted">A page where users can change profile information</p>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Profile</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <section class="section">
        <div class="row">
                @if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif
            <div class="col-12 col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-center align-items-center flex-column">
                            <div class="avatar avatar-2xl">
                                <?php
                                $default = ($data->gender == 'female') ? '3.jpg' : '2.jpg';

                                $photo = empty($data->picture) || $data->picture == '2.jpg' || $data->picture == '3.jpg'
                                ? asset('assets/compiled/jpg/' . $default)
                                : asset('storage/' . $data->picture);
                                ?>

                                <img src="<?= $photo ?>"
                                style="width:90px; height:90px; object-fit:cover;">

                            </div>
                            <h3 class="mt-3"><?= $data->name ?></h3>
                            <p class="text-small"><?= $data->username ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-center align-items-center flex-column">
                            <h3 class="mt-3">Reset Password</h3>
                        </div>
                            <div class="card-body">
                            <form action="/changepassword" method="post">
                                @csrf
                                <div class="form-group">
                                <label for="cp" class="form-label">Current Password</label>
                                <input type="password" name="cp" id="cp" class="form-control">
                            </div>
                                <div class="form-group">
                                <label for="np" class="form-label">New Password</label>
                                <input type="password" name="np" id="np" class="form-control">
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            </div>

            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <form action="/profile/update" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="username" class="form-label">Picture</label>
                                <input class="form-control form-control-sm" id="formFile" type="file" name="picture">
                            </div>
                            <div class="form-group">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" name="username" id="username" class="form-control" placeholder="Your Username" value="<?= $data->username ?>">
                            </div>
                            <div class="form-group">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Your Name" value="<?= $data->name ?>">
                            </div>
                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <input type="text" name="email" id="email" class="form-control" placeholder="Your Email" value="<?= $data->email ?>">
                            </div>
                            <div class="form-group">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="text" name="phone" id="phone" class="form-control" placeholder="Your Phone" value="<?= $data->phonenumber ?>">
                            </div>
                            <div class="form-group">
                                <label for="blood" class="form-label">Bloodtype</label>
                                 <select class="form-control" disabled>
                                    <?php foreach($blood as $key) { ?>
                                        <option value="<?= $key->bloodid ?>"
                                            <?= $key->bloodid == $data->bloodid ? 'selected' : '' ?>>
                                            <?= $key->bloodtype ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <input type="hidden" name="blood" value="<?= $key->bloodid ?>">
                            </div>
                            <div class="form-group">
                                <label for="birthday" class="form-label">Birthday</label>
                                <input type="date" name="birthday" id="birthday" class="form-control" value="<?= $data->birthdate ?>" readonly="readonly">
                            </div>
                            <div class="form-group">
                                <label for="gender" class="form-label">Gender</label>
                                <input type="text" name="gender" id="gender" class="form-control" value="<?= $data->gender ?>" readonly="readonly">
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
        </div>
    </div>
