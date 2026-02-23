<div id="main">
    <div class="page-heading">
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Website Setting</h3>
                <p class="text-subtitle text-muted">A page where authorized users can change website information</p>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Setting</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>
        <div class="row match-height">
            <div class="col-12">
                <div class="card">
                    <div class="card-content">
                        <div class="card-body">
                            <form class="form" action="/setting/update" method="POST" enctype="multipart/form-data">
                                @csrf   
                                <div class="row">
                                    <div class="col-md-6 col-12">

                                            <input type="hidden" name="systemid" value="<?= $system->systemid ?>">

                                        <div class="form-group">
                                            <label for="first-name-column">Website Name</label>
                                            <input type="text" id="first-name-column" class="form-control"
                                                value="<?= $system->systemname ?>" name="name">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label for="city-column">Website Address</label>
                                            <input type="text" id="city-column" class="form-control" value="<?= $system->systemaddress ?>" name="address">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label for="country-floating">Website Manager</label>
                                            <input type="text" id="country-floating" class="form-control"
                                                name="manager" value="<?= $system->systemmanager ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label for="company-column">Website Contact</label>
                                            <input type="text" id="company-column" class="form-control"
                                                name="contact" value="<?= $system->systemcontact ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label for="last-name-column">Website Logo</label>
                                            <input type="file" class="image-preview-filepond" name="logo">
                                        </div>
                                    </div>

                                     <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label> Current Logo </label>
                                            <img src="<?= asset('storage/' . $system->systemlogo) ?>" style="width: 100px;">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label for="last-name-column">Website Bank</label>
                                            <input type="text" class="form-control" name="bank" value="<?= $system->systembank ?>">
                                        </div>
                                    </div>
                                    <div class="col-12 d-flex justify-content-end">
                                        <button type="submit" class="btn btn-primary me-1 mb-1">Save</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
