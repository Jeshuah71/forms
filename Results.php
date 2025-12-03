<?php
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$full   = $scheme . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$query  = $_SERVER['QUERY_STRING'] ?? '';
$params = $_GET ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Thanks! Here is Your Submission</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{ --suu-red:#DB0000; --suu-black:#000; --g:#d9d9d9; }
    *{box-sizing:border-box}
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;margin:0;color:#222}
    header{background:var(--suu-red); color:#fff; padding:1rem 1.25rem; border-bottom:4px solid var(--suu-black)}
    main{max-width:980px; margin:auto; padding:1.25rem}
    .card{border:1px solid var(--g); border-radius:12px; padding:1rem; margin:1rem 0}
    ul{margin:.25rem 0 .5rem 1.1rem}
    textarea{width:100%; min-height:70px; resize:vertical}
    .btn{background:var(--suu-red); color:#fff; border:0; border-radius:8px; padding:.45rem .75rem; font-weight:700; cursor:pointer}
    footer{margin-top:2rem; background:#000; color:#fff; text-align:center; padding:1rem}
  </style>
</head>
<body>
  <header><h1>Thanks! Here is Your Submission</h1></header>
  <main>
    <section class="card">
      <h2>Submitted Values</h2>
      <ul>
        <?php foreach ($params as $k => $v): ?>
          <li><strong><?= htmlspecialchars($k) ?>:</strong> <?= htmlspecialchars($v) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="card">
      <h2>GET URL (full address)</h2>
      <textarea readonly><?= htmlspecialchars($full) ?></textarea>
    </section>

    <section class="card">
      <h2>GET Query</h2>
      <textarea readonly><?= htmlspecialchars($query) ?></textarea>
      <p><a href="AttendingSUU.php">← Back to form</a></p>
    </section>
  </main>
  <footer>Southern Utah University</footer>
</body>
</html>

