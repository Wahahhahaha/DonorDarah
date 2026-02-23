<div id="main">
    <div class="page-heading">
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>QR Scanner</h3>
                <p class="text-subtitle text-muted">A page where staff can scan user barcode</p>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/home">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Scanner</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>
    @if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif
    <div id="reader" style="width: 400px; margin:auto;"></div>

    <div id="result" class="mt-3"></div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>

<script>
let scanner = new Html5QrcodeScanner(
    "reader",
    { fps: 10, qrbox: 250 }
);

function onScanSuccess(decodedText) {

    // STOP scanner dulu
    scanner.clear();

    fetch('/staff/verify', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            token: decodedText.split('/').pop()
        })
    })
    .then(res => res.json())
    .then(data => {

        let color = 'black';

        if(data.status === 'success') color = 'green';
        if(data.status === 'warning') color = 'orange';
        if(data.status === 'error') color = 'red';

        document.getElementById('result').innerHTML =
            `<h4 style="color:${color}">${data.message}</h4>`;

        // restart scanner setelah 2 detik
        setTimeout(() => {
            scanner.render(onScanSuccess);
        }, 2000);
    });
}

scanner.render(onScanSuccess);
</script>
