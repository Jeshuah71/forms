<?php
require __DIR__.'/db.php';

/* ----------------------- 1) Read chain ids ----------------------- */
$p1id = isset($_GET['p1id']) ? (int)$_GET['p1id'] : (int)($_GET['student_page1_id'] ?? 0);
$p2id = isset($_GET['p2id']) ? (int)$_GET['p2id'] : (int)($_GET['student_page2_id'] ?? 0);
$p3id = isset($_GET['p3id']) ? (int)$_GET['p3id'] : 0;

/* ----------------------- 2) If Page 3 arrived, store it ----------------------- */
/* Page 3 variable names as defined in user_inputs_for_all_pages (page=3) */
$hasP3Submission =
  isset($_GET['birthday_as_week_year']) ||
  isset($_GET['color_enjoyed']) ||
  isset($_GET['favorite_day_this_month']) ||
  isset($_GET['school_email']) ||
  isset($_GET['personal_email']);

if ($hasP3Submission && $p3id === 0 && $p2id > 0) {
  $ins = $pdo->prepare(
    "INSERT INTO student_page3_submissions
       (student_page2_id, birthday_as_week_year, color_enjoyed, favorite_day_this_month, school_email, personal_email)
     VALUES
       (:p2, :bday, :color, :favday, :sedu, :pemail)"
  );
  $ins->execute([
    ':p2'    => $p2id,
    ':bday'  => trim($_GET['birthday_as_week_year'] ?? '') ?: null,
    ':color' => trim($_GET['color_enjoyed'] ?? '') ?: null,
    ':favday'=> ($_GET['favorite_day_this_month'] ?? '') === '' ? null : (int)$_GET['favorite_day_this_month'],
    ':sedu'  => trim($_GET['school_email'] ?? '') ?: null,
    ':pemail'=> trim($_GET['personal_email'] ?? '') ?: null,
  ]);
  $p3id = (int)$pdo->lastInsertId();
}
if ($p3id === 0 && $p2id > 0) {
  $st = $pdo->prepare("SELECT id FROM student_page3_submissions WHERE student_page2_id=? ORDER BY id DESC LIMIT 1");
  $st->execute([$p2id]);
  $p3id = (int)($st->fetchColumn() ?: 0);
}

/* ----------------------- 3) Fetch Page 4 inputs from metadata ----------------------- */
$inputsP4 = pageInputs($pdo, 4);
/* We'll just map by variable_name so rendering is trivial */
$labels = [];
foreach ($inputsP4 as $r) {
  $labels[$r['variable_name']] = $r['text_for_display'];
}

$p4Rows = [];
if ($p3id > 0) {
  $st = $pdo->prepare("SELECT * FROM student_page4_submissions WHERE student_page3_id=? ORDER BY id DESC");
  $st->execute([$p3id]);
  $p4Rows = $st->fetchAll();
}
$latestP4 = $p4Rows[0] ?? [];

/* Page 4 defaults (nice UX) */
$defaultTime = isset($latestP4['prefered_time_to_meet_advisor']) && $latestP4['prefered_time_to_meet_advisor'] !== ''
  ? $latestP4['prefered_time_to_meet_advisor']
  : (new DateTime('now'))->format('H:i');
$todayWeek   = isset($latestP4['favorite_week_of_year']) && $latestP4['favorite_week_of_year'] !== ''
  ? $latestP4['favorite_week_of_year']
  : (new DateTime('now'))->format('o-\WW'); // e.g., 2025-W44
$ratingDefault = $latestP4['suu_website_rating'] ?? 5;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Attending SUU — Page 4</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--red:#DB0000;--black:#000;--b:#d9d9d9}
  *{box-sizing:border-box} body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0;color:#222}
  header{background:var(--red);color:#fff;border-bottom:4px solid var(--black);padding:1rem 1.25rem}
  main{max-width:980px;margin:1.25rem auto;padding:0 1.25rem}
  .card{border:1px solid var(--b);border-radius:12px;padding:1rem;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.05)}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem}
  label{display:block;margin:.25rem 0 .3rem;color:#444;font-weight:600}
  input,select{width:100%;padding:.7rem .8rem;border:1px solid var(--b);border-radius:10px}
  input:focus{outline:3px solid #ffd0d0;border-color:var(--red)}
  .btns{display:flex;gap:.6rem;margin-top:.75rem}
  .btn{padding:.6rem 1rem;border-radius:999px;border:1px solid var(--b);background:#fff;font-weight:700;cursor:pointer}
  .btn.primary{background:var(--red);color:#fff;border:0}
  footer{margin-top:2rem;background:var(--black);color:#fff;text-align:center;padding:1rem}
  .alert{background:#fdecec;border:1px solid #f8bcbc;color:#8a0000;padding:.6rem .8rem;border-radius:10px;margin-bottom:1rem}
  .stack{display:flex;flex-direction:column;gap:.35rem}
</style>
</head>
<body>
<header><h1>Attending SUU — Page 4</h1></header>

<main>
  <?php if ($hasP3Submission && $p3id === 0): ?>
    <div class="alert">Insert warning: Page 3 could not be stored. Confirm your p2id is valid.</div>
  <?php elseif ($p3id > 0 && $hasP3Submission): ?>
    <div class="alert" style="background:#e8f7ec;border-color:#b6e2c1;color:#0b5b28">Page 3 saved successfully (ID <?= htmlspecialchars($p3id) ?>). Enter Page 4 below.</div>
  <?php endif; ?>

  <form class="card" action="AttendingSUUStudentInfo.php" method="get" novalidate>
    <!-- keep the chain -->
    <input type="hidden" name="p1id" value="<?= htmlspecialchars($p1id) ?>">
    <input type="hidden" name="p2id" value="<?= htmlspecialchars($p2id) ?>">
    <input type="hidden" name="p3id" value="<?= htmlspecialchars($p3id) ?>">

    <div class="grid">
      <div>
        <label for="secret_code"><?= htmlspecialchars($labels['secret_code'] ?? 'Secret Code:') ?></label>
        <input id="secret_code" name="secret_code" type="password">
      </div>
      <div>
        <label for="secret_code_verification"><?= htmlspecialchars($labels['secret_code_verification'] ?? 'Verify Secret Code:') ?></label>
        <input id="secret_code_verification" name="secret_code_verification" type="password">
      </div>
    </div>

    <div class="grid">
      <div>
        <label for="suu_website_rating"><?= htmlspecialchars($labels['suu_website_rating'] ?? 'Website Rating:') ?></label>
        <input id="suu_website_rating" name="suu_website_rating" type="range" min="0" max="10" step="1" value="<?= htmlspecialchars($ratingDefault) ?>">
      </div>
      <div>
        <label for="prefered_time_to_meet_advisor"><?= htmlspecialchars($labels['prefered_time_to_meet_advisor'] ?? 'Time to meet an advisor:') ?></label>
        <input id="prefered_time_to_meet_advisor" name="prefered_time_to_meet_advisor" type="time" value="<?= htmlspecialchars($defaultTime) ?>">
      </div>
    </div>

    <div class="grid">
      <div>
        <label for="favorite_webpage"><?= htmlspecialchars($labels['favorite_webpage'] ?? 'Favorite Webpage:') ?></label>
        <input id="favorite_webpage" name="favorite_webpage" type="url" placeholder="https://example.com">
      </div>
      <div>
        <label for="favorite_week_of_year"><?= htmlspecialchars($labels['favorite_week_of_year'] ?? 'Favorite week of the year:') ?></label>
        <input id="favorite_week_of_year" name="favorite_week_of_year" type="week" value="<?= htmlspecialchars($todayWeek) ?>">
      </div>
    </div>

    <div class="btns">
      <button type="reset" class="btn">Reset</button>
      <button type="submit" class="btn primary">Submit</button>
    </div>
  </form>

  <?php if ($p4Rows): ?>
    <section class="card" style="margin-top:1rem">
      <h2>Saved Page 4 Entries</h2>
      <p>Showing submissions for this student chain (latest first).</p>
      <div class="stack">
        <?php foreach ($p4Rows as $row): ?>
          <div style="border:1px solid var(--b);border-radius:10px;padding:.75rem">
            <strong>Submission #<?= htmlspecialchars($row['id'] ?? '') ?></strong>
            <ul>
              <li><?= htmlspecialchars($labels['suu_website_rating'] ?? 'Website Rating') ?>: <?= htmlspecialchars($row['suu_website_rating'] ?? '') ?></li>
              <li><?= htmlspecialchars($labels['prefered_time_to_meet_advisor'] ?? 'Advisor Time') ?>: <?= htmlspecialchars($row['prefered_time_to_meet_advisor'] ?? '') ?></li>
              <li><?= htmlspecialchars($labels['favorite_webpage'] ?? 'Favorite Webpage') ?>: <?= htmlspecialchars($row['favorite_webpage'] ?? '') ?></li>
              <li><?= htmlspecialchars($labels['favorite_week_of_year'] ?? 'Favorite week of the year') ?>: <?= htmlspecialchars($row['favorite_week_of_year'] ?? '') ?></li>
              <li>Secret Code Hash: <?= htmlspecialchars(substr(hash('sha256', (string)($row['secret_code'] ?? '')),0,32)) ?></li>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>

<footer>Southern Utah University</footer>
</body>
</html>
