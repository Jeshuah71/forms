<?php
require __DIR__ . '/db.php';

$err = '';
$notice = '';

$page1Id = (int)($_GET['student_page1_id'] ?? 0);
$p2id    = (int)($_GET['p2id'] ?? 0);
if ($page1Id <= 0 && isset($_COOKIE['suu_page1_id'])) {
  $page1Id = (int)$_COOKIE['suu_page1_id'];
}

/* Helper for checkboxes → tinyint(1) */
$cb = fn($name) => (isset($_GET[$name]) && $_GET[$name] === 'yes') ? 1 : 0;


if (isset($_GET['__from_page2'])) {
  if ($page1Id > 0) {
    try {
      $deg   = (string)($_GET['degree_selected'] ?? '');
      $house = (string)($_GET['hogwarts_house'] ?? '');
      $favHp = (string)($_GET['favorite_harry_potter_character'] ?? '');

      $stmt = $pdo->prepare("
        INSERT INTO student_page2_submissions
          (student_page1_id,
           completed_registration, found_dorm_room, found_cafeteria, made_a_friend, paid_tuition,
           degree_selected, hogwarts_house, favorite_hp_character, created_at)
        VALUES
          (:p1,
           :cr, :fdr, :fc, :maf, :pt,
           :deg, :house, :fav, NOW())
      ");

      $stmt->execute([
        ':p1'   => $page1Id,
        ':cr'   => $cb('completed_registration'),
        ':fdr'  => $cb('found_dorm_room'),
        ':fc'   => $cb('found_cafeteria'),
        ':maf'  => $cb('made_a_friend'),
        ':pt'   => $cb('paid_tuition'),
        ':deg'  => $deg,               
        ':house'=> $house,             
        ':fav'  => $favHp,             
      ]);

      $p2id = (int)$pdo->lastInsertId();
      $notice = 'Page 2 saved successfully.';
    } catch (Throwable $e) {
      $err = 'Insert error: ' . $e->getMessage();
    }
  } else {
    $err = "Insert skipped: missing student_page1_id. Please go back to Page 1.";
  }
}

/* Allow a user to continue an existing chain if they already have Page 2 data */
if ($p2id <= 0 && $page1Id > 0) {
  $maybe = $pdo->prepare("SELECT id FROM student_page2_submissions WHERE student_page1_id=? ORDER BY id DESC LIMIT 1");
  $maybe->execute([$page1Id]);
  $p2id = (int)($maybe->fetchColumn() ?: 0);
}

$inputsP3 = pageInputs($pdo, 3);
$labels = [];
foreach ($inputsP3 as $r) {
  $labels[$r['variable_name']] = $r['text_for_display'];
}

$maxDay = (int)date('j');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Attending SUU — Page 3 (Even More)</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--red:#DB0000;--black:#000;--b:#d9d9d9}
  *{box-sizing:border-box} body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0}
  header{background:var(--red);color:#fff;border-bottom:4px solid var(--black);padding:1rem 1.25rem}
  main{max-width:980px;margin:1.25rem auto;padding:0 1.25rem}
  .card{border:1px solid var(--b);border-radius:12px;padding:1rem;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.05);margin-bottom:1rem}
  label{display:block;margin:.4rem 0 .25rem;font-weight:600}
  input{width:100%;padding:.7rem .8rem;border:1px solid var(--b);border-radius:10px}
  .alert{padding:.7rem .9rem;border-radius:10px;margin:.75rem 0}
  .err{background:#fde8e8;border:1px solid #f5b0b0;color:#7a0000}
  .ok{background:#e8f7ec;border:1px solid #b6e2c1;color:#0b5b28}
  .btns{display:flex;gap:.6rem;margin-top:.75rem}
  .btn{padding:.6rem 1rem;border-radius:999px;border:1px solid var(--b);background:#fff;font-weight:700;cursor:pointer}
  .primary{background:var(--red);color:#fff;border:0}
  footer{margin-top:2rem;background:var(--black);color:#fff;text-align:center;padding:1rem}
</style>
</head>
<body>
<header><h1>Attending SUU — Page 3 (Even More)</h1></header>

<main>
  <?php if ($err): ?>
    <div class="alert err"><?= htmlspecialchars($err) ?></div>
  <?php elseif ($notice): ?>
    <div class="alert ok"><?= htmlspecialchars($notice) ?></div>
  <?php endif; ?>

  <form class="card" method="get" action="AttendingSUUPage4.php" id="page3Form" novalidate>
    <input type="hidden" name="p1id" value="<?= htmlspecialchars($page1Id) ?>">
    <input type="hidden" name="p2id" value="<?= htmlspecialchars($p2id) ?>">

    <div style="margin-bottom:.5rem">
      <label for="birthday_as_week_year">
        <?= htmlspecialchars($labels['birthday_as_week_year'] ?? 'Birthday (month and year):') ?>
      </label>
      <input id="birthday_as_week_year" name="birthday_as_week_year" type="month">
    </div>

    <div style="margin-bottom:.5rem">
      <label for="color_enjoyed">
        <?= htmlspecialchars($labels['color_enjoyed'] ?? 'Select a color you enjoy:') ?>
      </label>
      <input id="color_enjoyed" name="color_enjoyed" type="color">
    </div>

    <div style="margin-bottom:.5rem">
      <label for="favorite_day_this_month">
        <?= htmlspecialchars($labels['favorite_day_this_month'] ?? 'What day was your favorite this month?') ?>
      </label>
      <input id="favorite_day_this_month" name="favorite_day_this_month" type="number" min="1" max="<?= $maxDay ?>" value="1">
      <small>Number field is capped to today’s day automatically.</small>
    </div>

    <div style="margin-bottom:.5rem">
      <label for="school_email">
        <?= htmlspecialchars($labels['school_email'] ?? 'Enter your school email (.edu):') ?>
      </label>
      <input id="school_email" name="school_email" type="email" placeholder="you@suu.edu">
    </div>

    <div style="margin-bottom:.75rem">
      <label for="personal_email">
        <?= htmlspecialchars($labels['personal_email'] ?? 'Enter your personal email (not .edu):') ?>
      </label>
      <input id="personal_email" name="personal_email" type="email" placeholder="you@gmail.com">
    </div>

    <div class="btns">
      <button type="reset" class="btn">Reset</button>
      <button type="submit" class="btn primary">Submit</button>
    </div>
  </form>
</main>

<footer>Southern Utah University</footer>

<script>
(function(){
  const edu = document.getElementById('school_email');
  const per = document.getElementById('personal_email');
  const form= document.getElementById('page3Form');
  form.addEventListener('submit', (e)=>{
    const eduOk = !edu.value || /\.edu$/i.test(edu.value.trim());
    const perOk = !per.value || !/\.edu$/i.test(per.value.trim());
    if (!eduOk || !perOk) {
      e.preventDefault();
      alert('Please use a .edu address for school email and a non-.edu for personal email.');
    }
  });
})();
</script>
</body>
</html>
