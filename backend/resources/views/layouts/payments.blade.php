<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · SIAKAD</title>
    @livewireStyles
    <style>
        :root{font-family:Inter,"Segoe UI",Arial,sans-serif;color:#293a31;background:#f6f8f7;font-size:14px}*{box-sizing:border-box}body{margin:0;background:#f6f8f7}.payment-nav{height:64px;background:#fff;border-bottom:1px solid #e6ece8}.payment-nav-inner{max-width:1080px;height:100%;margin:auto;padding:0 24px;display:flex;align-items:center;justify-content:space-between}.payment-brand{display:flex;align-items:center;gap:10px;color:#2d4035;text-decoration:none;font-weight:700;letter-spacing:.04em}.payment-brand-mark{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:#2e7658;color:#fff;font-size:18px}.payment-nav a.nav-link{color:#75847a;text-decoration:none;font-size:12px}.payment-main{max-width:1080px;margin:0 auto;padding:32px 24px 48px}.payment-kicker{margin:0 0 7px;color:#819289;font-size:10px;font-weight:700;letter-spacing:.12em}.payment-title{margin:0;color:#293a31;font-size:26px;font-weight:680;letter-spacing:-.03em}.payment-subtitle{margin:7px 0 24px;color:#7f8e85;font-size:12px}.payment-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(270px,.8fr);gap:16px;align-items:start}.payment-card{padding:21px;border:1px solid #e7ece9;border-radius:11px;background:#fff;box-shadow:0 3px 14px rgba(30,55,43,.035)}.payment-card h2{margin:0 0 6px;color:#384a3e;font-size:15px;font-weight:650}.payment-help{margin:0 0 17px;color:#8a9890;font-size:11px;line-height:1.55}.payment-balance{display:grid;gap:5px;margin-bottom:18px;padding:15px;border:1px solid #e1ebe4;border-radius:8px;background:#f3f8f4}.payment-balance span{color:#78877e;font-size:10px}.payment-balance strong{color:#315f43;font-size:22px}.payment-balance small{color:#91a096;font-size:10px}.form-label{display:block;margin:12px 0 6px;color:#59685f;font-size:10px;font-weight:650}.form-control,.form-select{display:block;width:100%;min-height:38px;padding:8px 10px;border:1px solid #e0e8e2;border-radius:7px;background:#fff;color:#35453b;font:inherit;font-size:11px}.form-control:focus,.form-select:focus{outline:2px solid #d5e7db;border-color:#76a486}.form-error{display:block;margin-top:5px;color:#a94e49;font-size:10px}.form-hint{margin-top:5px;color:#95a199;font-size:9px}.payment-button{display:flex;width:100%;min-height:40px;align-items:center;justify-content:center;gap:8px;margin-top:17px;border:0;border-radius:7px;background:#2e7658;color:#fff;font-size:11px;font-weight:650}.payment-button:hover{background:#235d46}.payment-button:disabled{opacity:.6;cursor:wait}.bank-info{display:grid;gap:11px}.bank-row{display:flex;justify-content:space-between;gap:12px;padding-bottom:10px;border-bottom:1px solid #f0f3f1;font-size:10px}.bank-row span{color:#8c9991}.bank-row strong{color:#43534a;text-align:right;font-weight:620}.alert-box{margin-bottom:15px;padding:11px 13px;border-radius:7px;font-size:11px;line-height:1.5}.alert-success{border:1px solid #d8ebdd;background:#f0f8f1;color:#3d7650}.alert-info{border:1px solid #e2ebe5;background:#f6f9f6;color:#6d7f73}.payment-history{margin-top:17px}.payment-table{width:100%;border-collapse:collapse;font-size:10px}.payment-table th{padding:10px 8px;border-bottom:1px solid #edf1ee;color:#8d9992;font-size:9px;text-align:left}.payment-table td{padding:11px 8px;border-bottom:1px solid #f0f3f1;color:#6b7970;vertical-align:middle}.payment-table tr:last-child td{border-bottom:0}.payment-status{display:inline-flex;padding:4px 8px;border-radius:20px;background:#f1f4f2;color:#697a6e;font-size:9px;font-weight:650}.status-pending{background:#fbf3e4;color:#936c2e}.status-valid{background:#e9f5ed;color:#34704d}.status-ditolak{background:#faeceb;color:#9c4c49}.payment-footer{margin-top:24px;color:#a1aaa5;font-size:9px;text-align:center}.proof-preview{margin-top:8px;color:#77877c;font-size:10px}.wire-loading{color:#87958c;font-size:10px}.payment-error-summary{margin-bottom:12px;padding:10px;border-radius:6px;background:#fbefee;color:#9c4c49;font-size:10px}@media(max-width:720px){.payment-main{padding:24px 15px}.payment-nav-inner{padding:0 15px}.payment-grid{grid-template-columns:1fr}.payment-title{font-size:22px}.payment-card{padding:16px}.payment-table{min-width:540px}.payment-history{overflow:auto}}
    </style>
    <style>
        .review-card{padding:17px 0;border-top:1px solid #edf1ee}.review-details{display:grid;grid-template-columns:1.2fr 1fr .8fr;gap:14px}.review-details>div{display:grid;gap:4px}.review-details span{color:#929e96;font-size:8px;font-weight:700;letter-spacing:.06em}.review-details strong{color:#46564d;font-size:11px;font-weight:640}.review-details small{color:#929e96;font-size:9px}.review-actions{display:flex;align-items:center;gap:8px;margin-top:12px}.review-link{margin-right:auto;color:#397451;font-size:10px;font-weight:650;text-decoration:none}.review-no-proof{margin-right:auto;color:#a0aaa4;font-size:9px}.review-button{min-height:30px;padding:0 11px;border:1px solid #e4eae6;border-radius:6px;background:#fff;color:#67766d;font-size:10px}.review-button:disabled{opacity:.5}.review-approve{border-color:#2e7658;background:#2e7658;color:#fff}.review-approve:hover{background:#235d46}.review-reject:hover{border-color:#d8b8b5;color:#9c4c49}.review-history{margin-top:16px}.payment-empty{padding:22px 4px;color:#8e9b93;font-size:10px}.review-table-wrap{overflow:auto}.review-table{min-width:650px}@media(max-width:650px){.review-details{grid-template-columns:1fr 1fr}.review-details>div:last-child{grid-column:1/-1}.review-actions{flex-wrap:wrap}.review-link,.review-no-proof{width:100%;margin-bottom:4px}}
    </style>
    <style>
        .payment-nav-actions{display:flex;align-items:center;gap:18px}
        .payment-nav-actions .nav-link:first-child{color:#397451}
        .payment-subnav{background:#fbfcfb;border-bottom:1px solid #e6ece8}
        .payment-subnav-inner{max-width:1080px;margin:0 auto;padding:8px 24px;display:flex;align-items:center;gap:6px;overflow-x:auto}
        .payment-subnav-link{display:inline-flex;flex:0 0 auto;align-items:center;min-height:32px;padding:0 11px;border-radius:7px;color:#66766c;font-size:11px;font-weight:550;text-decoration:none;white-space:nowrap}
        .payment-subnav-link:hover{color:#235d46;background:#eef5f0}
        .payment-subnav-link.active{color:#235d46;background:#e8f2ec;font-weight:650}
        .payment-back-link{display:inline-flex;align-items:center;gap:7px;min-height:34px;margin:0 0 16px;padding:0 12px;border:1px solid #e2e9e4;border-radius:7px;background:#fff;color:#5d6c63;font-size:11px;font-weight:600;text-decoration:none}
        .payment-back-link:hover{color:#235d46;border-color:#c6d9cc;background:#f7faf7}
        .invoice-download{display:inline-flex;align-items:center;gap:6px;margin-top:5px;color:#34704d;font-size:10px;font-weight:650;text-decoration:none}
        .invoice-download:hover{text-decoration:underline}
        .demo-payment-info{margin-top:14px;padding:13px;border:1px solid #e5e9d8;border-radius:8px;background:#fbfcf7}
        .demo-payment-heading{display:flex;align-items:center;gap:8px;margin-bottom:10px;color:#47564b;font-size:11px}
        .demo-badge{padding:4px 7px;border-radius:4px;background:#fff0d1;color:#88621d;font-size:8px;font-weight:750;letter-spacing:.08em}
        .demo-payment-details{display:grid;gap:8px}
        .demo-qr-wrap{display:flex;align-items:center;gap:12px;margin:6px auto 0}
        .demo-qr-wrap img{width:118px;height:118px;padding:5px;border:1px solid #e8ede8;border-radius:5px;background:#fff}
        .demo-qr-wrap span{max-width:130px;color:#829087;font-size:9px;line-height:1.5}
        .demo-payment-warning{margin:11px 0 0;color:#9a6d2d;font-size:9px;line-height:1.5}
        @media(max-width:520px){.payment-nav-actions{gap:10px}.payment-nav-actions .nav-link{font-size:10px!important}.payment-subnav-inner{padding:8px 15px}}
        @media print{.payment-nav,.payment-subnav,.payment-back-link,.payment-footer,.invoice-download{display:none!important}}
    </style>
    <style>
        .payment-nav a:focus-visible,.payment-subnav-link:focus-visible,.payment-back-link:focus-visible{outline:3px solid #76a486;outline-offset:3px}
        .payment-rejection-reason{display:block;max-width:180px;margin-top:5px;color:#9c4c49;line-height:1.45;overflow-wrap:anywhere}
        @media(max-width:520px){.payment-nav{height:auto;min-height:64px}.payment-nav-inner{height:auto;min-height:64px;flex-wrap:wrap;gap:8px;padding-top:10px;padding-bottom:10px}.payment-nav-actions{gap:8px}.payment-nav-actions .nav-link{white-space:nowrap}}
    </style>
</head>
<body>
    @php
        $currentRole = auth()->user()?->role ?? request()->attributes->get('academic_user')?->role;
        $isAdminPayment = $currentRole === 'admin';
        $backUrl = $isAdminPayment ? '/?section=overview' : '/?page=billing';
        $backLabel = $isAdminPayment ? 'Kembali ke ikhtisar admin' : 'Kembali ke keuangan';
        $subnavItems = $isAdminPayment
            ? [
                ['label' => 'Ikhtisar', 'href' => '/?section=overview', 'active' => false],
                ['label' => 'Akun pengguna', 'href' => '/?section=accounts', 'active' => false],
                ['label' => 'Data akademik', 'href' => '/?section=academic', 'active' => false],
                ['label' => 'Pengajuan cuti', 'href' => '/?section=leave', 'active' => false],
                ['label' => 'Profil & Akun', 'href' => '/?section=profile', 'active' => false],
                ['label' => 'Pembayaran', 'href' => '/admin/pembayaran', 'active' => true],
            ]
            : [
                ['label' => 'Ringkasan', 'href' => '/?page=overview', 'active' => false],
                ['label' => 'Perkuliahan', 'href' => '/?page=courses', 'active' => false],
                ['label' => 'Nilai', 'href' => '/?page=grades', 'active' => false],
                ['label' => 'Presensi', 'href' => '/?page=attendance', 'active' => false],
                ['label' => 'Keuangan', 'href' => '/?page=billing', 'active' => false],
                ['label' => 'Pembayaran', 'href' => '/pembayaran', 'active' => true],
                ['label' => 'Cuti kuliah', 'href' => '/?page=leave', 'active' => false],
                ['label' => 'Tugas akhir', 'href' => '/?page=final-project', 'active' => false],
                ['label' => 'Profil & Akun', 'href' => '/?page=profile', 'active' => false],
            ];
    @endphp
    <header class="payment-nav">
        <div class="payment-nav-inner">
            <a class="payment-brand" href="{{ $isAdminPayment ? '/?section=overview' : '/?page=overview' }}">
                <span class="payment-brand-mark">S</span>
                <span>SIAKAD <span style="display:block;color:#8a9890;font-size:9px;font-weight:400;letter-spacing:0">{{ $isAdminPayment ? 'Portal admin' : 'Portal akademik' }}</span></span>
            </a>
            <div class="payment-nav-actions">
                <a class="nav-link" href="{{ $backUrl }}">← {{ $backLabel }}</a>
                <a class="nav-link" href="/logout">Keluar <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </header>
    <nav class="payment-subnav" aria-label="{{ $isAdminPayment ? 'Navigasi admin' : 'Navigasi mahasiswa' }}">
        <div class="payment-subnav-inner">
            @foreach ($subnavItems as $item)
                <a class="payment-subnav-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
    <main class="payment-main">
        <a class="payment-back-link" href="{{ $backUrl }}">
            <span aria-hidden="true">←</span> {{ $backLabel }}
        </a>
        {{ $slot }}
    </main>
    <footer class="payment-footer">© {{ date('Y') }} SIAKAD · Informasi pembayaran akademik</footer>
    @livewireScripts
</body>
</html>
