<?php
require __DIR__.'/db.php';
$majors = optionsFor($pdo, 'major');    
$today  = (new DateTime('today'))->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Attending SUU — Page 1</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--red:#DB0000;--black:#000;--gray:#575351;--b:#d9d9d9}
  *{box-sizing:border-box} body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0;color:#222}
  header{background:var(--red);color:#fff;border-bottom:4px solid var(--black);padding:1rem 1.25rem}
  main{max-width:980px;margin:1.25rem auto;padding:0 1.25rem}
  .card{border:1px solid var(--b);border-radius:12px;padding:1rem;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.05)}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem}
  label{display:block;margin:.25rem 0 .3rem;color:#444;font-weight:600}
  input,select{width:100%;padding:.7rem .8rem;border:1px solid var(--b);border-radius:10px}
  input:focus,select:focus{outline:3px solid #ffd0d0;border-color:var(--red)}
  .btns{display:flex;gap:.6rem;margin-top:.75rem}
  .btn{padding:.6rem 1rem;border-radius:999px;border:1px solid var(--b);background:#fff;font-weight:700;cursor:pointer}
  .btn.primary{background:var(--red);color:#fff;border:0}
  footer{margin-top:2rem;background:var(--black);color:#fff;text-align:center;padding:1rem}
</style>
</head>
<body>
<header><h1>Attending SUU — Page 1</h1></header>
<main>
  <form class="card" action="AttendingSUUMoreInfo.php" method="get" novalidate>
    <div class="grid">
      <div>
        <label for="first_name">First Name</label>
        <input id="first_name" name="first_name" type="text" required>
      </div>
      <div>
        <label for="last_name">Last Name</label>
        <input id="last_name" name="last_name" type="text" required>
      </div>
      <div>
        <label for="move_in_date">Move in Date</label>
        <input id="move_in_date" name="move_in_date" type="date" value="<?=htmlspecialchars($today)?>">
      </div>
    </div>

    <div style="margin-top:1rem">
      <label for="major">Which major are you planing on selecting?</label>
      <select id="major" name="major" required>
        <option value="" selected disabled>Choose your major…</option>
        <?php foreach ($majors as $m): ?>
          <option value="<?=htmlspecialchars($m)?>"><?=htmlspecialchars($m)?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="btns">
      <button type="reset" class="btn">Reset</button>
      <button type="submit" class="btn primary">Submit</button>
    </div>
  </form>
</main>
<footer>Southern Utah University</footer>
</body>
</html>
