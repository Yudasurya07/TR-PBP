<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sesi Diperlukan · SIAKAD</title>
    <style>
        :root{font-family:Inter,"Segoe UI",Arial,sans-serif;color:#293a31;background:#f6f8f7}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 50% 40%,#eef5ef 0,#f6f8f7 55%)}
        .card{width:min(100%,410px);padding:32px;border:1px solid #e7ece8;border-radius:13px;background:#fff;box-shadow:0 14px 45px rgba(37,64,47,.08)}
        .mark{display:grid;place-items:center;width:44px;height:44px;border-radius:12px;background:#2e7658;color:#fff;font-size:22px;font-weight:700}
        .eyebrow{margin:20px 0 6px;color:#82938a;font-size:10px;font-weight:700;letter-spacing:.12em}
        h1{margin:0 0 8px;color:#2d4035;font-size:21px;font-weight:680}
        p{margin:0 0 22px;color:#6c7b72;font-size:13px;line-height:1.55}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:40px;border-radius:8px;background:#2e7658;color:#fff;font-size:13px;font-weight:650;text-decoration:none}
        .btn:hover{background:#235d46}
    </style>
</head>
<body>
    <main class="card">
        <div class="mark">S</div>
        <p class="eyebrow">PORTAL AKADEMIK</p>
        <h1>Akses halaman memerlukan login</h1>
        <p>{{ $message }}</p>
        <a class="btn" href="/">← Kembali ke halaman masuk</a>
    </main>
</body>
</html>
