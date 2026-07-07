<?php if (!isset($title)) $title = "Matsi App"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?></title>
<style>
  :root{
    --primary:#2563eb; --primary-dark:#1d4ed8; --bg:#f4f6fb; --card:#ffffff;
    --text:#1e293b; --muted:#64748b; --border:#e2e8f0; --good:#16a34a; --bad:#dc2626;
  }
  *{box-sizing:border-box;}
  html, body{height:100%;}
  body{
    font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background:var(--bg);
    color:var(--text); margin:0; padding:0 0 70px 0; min-height:100vh;
  }
  header.topbar{
    background:linear-gradient(135deg,var(--primary),var(--primary-dark));
    color:#fff; padding:22px 32px; margin-bottom:24px;
  }
  header.topbar h1{margin:0; font-size:22px;}
  header.topbar a{color:#dbeafe; text-decoration:none; font-size:14px;}
  .container{width:100%; max-width:none; margin:0 auto; padding:0 32px;}
  .copyright{
    position:fixed; right:16px; bottom:12px; font-size:14px; font-weight:600; color:var(--muted);
    background:rgba(255,255,255,.85); padding:5px 14px; border-radius:999px;
    border:1px solid var(--border); z-index:100;
  }
  .card{
    background:var(--card); border:1px solid var(--border); border-radius:12px;
    padding:24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,.04);
  }
  h2{margin-top:0; font-size:19px;}
  h3{font-size:16px; color:var(--primary-dark);}
  label{display:block; font-size:13px; color:var(--muted); margin-bottom:4px; margin-top:10px;}
  input[type=number], input[type=text], select{
    width:100%; padding:8px 10px; border:1px solid var(--border); border-radius:8px;
    font-size:14px;
  }
  .row{display:flex; gap:12px; flex-wrap:wrap;}
  .row > div{flex:1; min-width:120px;}
  button, .btn{
    background:var(--primary); color:#fff; border:none; padding:10px 18px;
    border-radius:8px; font-size:14px; cursor:pointer; text-decoration:none; display:inline-block;
  }
  button:hover, .btn:hover{background:var(--primary-dark);}
  .btn-outline{background:#fff; color:var(--primary); border:1px solid var(--primary);}
  table{border-collapse:collapse; width:100%; margin:12px 0; font-size:13px;}
  table.tbl th, table.tbl td{
    border:1px solid var(--border); padding:6px 9px; text-align:center;
  }
  table.tbl th{background:#eef2ff; color:var(--primary-dark);}
  tr.basis-row td:first-child, tr.basis-row td:nth-child(2){font-weight:600; background:#f8fafc;}
  .pivot{background:#fef08a !important; font-weight:700;}
  .tag{
    display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px;
    font-weight:600;
  }
  .tag-good{background:#dcfce7; color:var(--good);}
  .tag-bad{background:#fee2e2; color:var(--bad);}
  .grid-vars{display:grid; grid-template-columns:repeat(auto-fill,minmax(90px,1fr)); gap:8px;}
  .muted{color:var(--muted); font-size:13px;}
  .desc-text{font-size:16px; line-height:1.5;}
  .nav-cards{display:flex; gap:20px; flex-wrap:wrap;}
  .nav-cards a.card{flex:1; min-width:260px; text-decoration:none; color:var(--text); transition:.15s;}
  .nav-cards a.card:hover{border-color:var(--primary); transform:translateY(-2px);}
  .nav-cards h2{color:var(--primary-dark);}
  svg{background:#fff; border:1px solid var(--border); border-radius:10px;}
  .err{background:#fee2e2; color:var(--bad); padding:10px 14px; border-radius:8px; margin-bottom:14px; font-size:14px;}
  .footer-nav{margin-top:24px;}
  code{background:#f1f5f9; padding:1px 5px; border-radius:4px;}
</style>
</head>
<body>
<header class="topbar">
  <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
    <h1>📊 Matsi App &mdash; Metode Simpleks &amp; Grafik</h1>
    <a href="index.php">&larr; Kembali ke Beranda</a>
  </div>
</header>
<div class="container">
