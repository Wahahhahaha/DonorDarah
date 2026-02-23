<div id="auth">
        
<div class="row h-100">
    <div class="col-lg-5 col-12">
        <div id="auth-left">
            <div class="auth-logo">
                <a href="/home"  class="font-bold" style="font-size: 38px;"><img src="<?= asset('storage/' . $system->systemlogo) ?>" style="width: 70px; height: 70px;"> <?= $system->systemname ?> </a>
            </div>
            <h1 class="auth-title">Sign Up</h1>
            <p class="auth-subtitle mb-5">Input your data to register to our website.</p>

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="/registerdata" method="post">
                @csrf
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="text" class="form-control form-control-xl" placeholder="Name" name="n">
                    <div class="form-control-icon">
                        <i class="bi bi-postcard"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="text" class="form-control form-control-xl" placeholder="Username" name="u">
                    <div class="form-control-icon">
                        <i class="bi bi-person"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="email" class="form-control form-control-xl" placeholder="Email" name="e">
                    <div class="form-control-icon">
                        <i class="bi bi-envelope"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="password" class="form-control form-control-xl" placeholder="Password" name="p">
                    <div class="form-control-icon">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="tel" class="form-control form-control-xl" placeholder="Phone number" name="t">
                    <div class="form-control-icon">
                        <i class="bi bi-phone"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <select name="blood" class="form-control form-control-xl">
                        <option value="" disabled selected>Bloodtype</option>
                    <?php foreach ($blood as $key) { ?>
                        <option value="<?= $key->bloodid ?>">
                        <?= $key->bloodtype ?>
                    </option>
                    <?php } ?>
                    </select>
                    <div class="form-control-icon">
                        <i class="bi bi-droplet"></i>
                    </div>
                </div>

                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="date" class="form-control form-control-xl" placeholder="Date of Birth" name="d">
                    <div class="form-control-icon">
                        <i class="bi bi-calendar-minus"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <select name="gender" class="form-control form-control-xl">
                        <option value="" disabled selected>Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                <div class="form-control-icon">
                    <i class="bi bi-gender-ambiguous"></i>
                </div>
            </div>


    {{-- CAPTCHA OFFLINE --}}
@if(config('captcha_mode.mode') === 'offline' && in_array('register', config('captcha_mode.enabled_on', [])))

    @if(session('captcha_type_register') === 'math')
    <div class="mb-3">
        <label class="form-label">What is {{ $a }} + {{ $b }} ?</label>
        <input type="text" class="form-control form-control-lg" name="captcha" placeholder="Answer" required>
        @error('captcha')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>
    @endif

@endif

{{-- CAPTCHA ONLINE --}}
@if(config('captcha_mode.mode') === 'online' && in_array('register', config('captcha_mode.enabled_on', [])))
<div class="mb-3">
    <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
    @error('g-recaptcha-response')
        <div class="text-danger small">{{ $message }}</div>
    @enderror
</div>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif

                <button class="btn btn-primary btn-block btn-lg shadow-lg mt-5">Sign Up</button>
                <div class="text-center mt-5 text-lg fs-4">
                <p class='text-gray-600'>Already have an account? <a href="/login" class="font-bold">Log
                        in</a>.</p>
            </div>
            </form>
            </div>
    </div>
    <div class="col-lg-7 d-none d-lg-block">
        <div id="auth-right">

        </div>
    </div>
</div>

