<div id="auth">
        
<div class="row h-100">
    <div class="col-lg-5 col-12">
        <div id="auth-left">
            <div class="auth-logo">
                <a href="/home"  class="font-bold" style="font-size: 38px;"><img src="<?= asset('storage/' . $system->systemlogo) ?>" style="width: 70px; height: 70px;"> <?= $system->systemname ?> </a>
            </div>
            <h1 class="auth-title">Log in</h1>
            <p class="auth-subtitle mb-5">Log in with your data that you entered during registration.</p>

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="/loginact" method="post">
                @csrf
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="text" class="form-control form-control-xl" placeholder="Username" name="u">
                    <div class="form-control-icon">
                        <i class="bi bi-person"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                    <input type="password" class="form-control form-control-xl" placeholder="Password" name="p">
                    <div class="form-control-icon">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                </div>

                @if(isset($attempts) && $attempts >= 3)
                    <div class="form-group mb-4">
                        @if(config('captcha_mode.mode') === 'offline')
                            <label for="captcha" class="mb-2">What is {{ $a }} + {{ $b }}?</label>
                            <input type="number" class="form-control form-control-xl" name="captcha" placeholder="Answer" required>
                        @elseif(config('captcha_mode.mode') === 'online')
                             <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
                             <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                        @endif
                    </div>
                @endif

                <button class="btn btn-primary btn-block btn-lg shadow-lg mt-5">Log in</button>
            </form>
            <div class="text-center mt-5 text-lg fs-4">
                <p class="text-gray-600">Don't have an account? <a href="/register" class="font-bold">Sign
                        up</a>.</p>
                <p><a class="font-bold" href="/forgetpassword/email">Forgot password?</a></p>
            </div>
        </div>
    </div>
    <div class="col-lg-7 d-none d-lg-block">
        <div id="auth-right">

        </div>
    </div>
</div>

    </div>
