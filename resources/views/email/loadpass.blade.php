
<div id="auth">
        
<div class="row h-100">
    <div class="col-lg-5 col-12">
        <div id="auth-left">
            <div class="auth-logo">
                <a href="/home"  class="font-bold" style="font-size: 38px;"><img src="<?= asset('storage/' . $system->systemlogo) ?>" style="width: 70px; height: 70px;"> <?= $system->systemname ?> </a>
            </div>
            <h1 class="auth-title">Check Your Mailbox</h1>
            <p class="auth-subtitle mb-5">We have sent <b>Activation Link</b> to your email.</p>
<div class="text-center mt-5 text-lg fs-4">
    <p class="text-gray-600">
      Didn't receive the email?
    </p>
    
    <form action="/resend-activation" method="POST" class="resend-form">
      @csrf
      <input type="hidden" name="email" value="{{ session('register_email') }}">
      <button type="submit" class="font-bold btn btn-link" style="text-decoration: none; font-size: 25px;">
    Resend the activation email
</button>
    </form>
    @if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

</div>
        </div>
    </div>
    <div class="col-lg-7 d-none d-lg-block">
        <div id="auth-right">

        </div>
    </div>
</div>

    </div>
