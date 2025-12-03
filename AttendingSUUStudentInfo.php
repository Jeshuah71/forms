<?php
require __DIR__.'/db.php';

/* 1) Read ids (the chain) and any Page 4 values */
$p1id = isset($_GET['p1id']) ? (int)$_GET['p1id'] : (int)($_GET['student_page1_id'] ?? 0);
$p2id = isset($_GET['p2id']) ? (int)$_GET['p2id'] : (int)($_GET['student_page2_id'] ?? 0);
$p3id = isset($_GET['p3id']) ? (int)$_GET['p3id'] : 0;

/* Page 4 values (from metadata) */
$hasP4Submission =
  isset($_GET['secret_code']) ||
  isset($_GET['secret_code_verification']) ||
  isset($_GET['suu_website_rating']) ||
  isset($_GET['prefered_time_to_meet_advisor']) ||
  isset($_GET['favorite_webpage']) ||
  isset($_GET['favorite_week_of_year']);

$p4id = 0;
if ($hasP4Submission && $p3id > 0) {
  $ins = $pdo->prepare(
    "INSERT INTO student_page4_submissions
       (student_page3_id, secret_code, secret_code_verification, suu_website_rating,
        prefered_time_to_meet_advisor, favorite_webpage, favorite_week_of_year)
     VALUES
       (:p3, :sc, :scv, :rate, :time, :url, :week)"
  );
  $ins->execute([
    ':p3'   => $p3id,
    ':sc'   => trim($_GET['secret_code'] ?? '') ?: null,
    ':scv'  => trim($_GET['secret_code_verification'] ?? '') ?: null,
    ':rate' => ($_GET['suu_website_rating'] ?? '') === '' ? null : (int)$_GET['suu_website_rating'],
    ':time' => trim($_GET['prefered_time_to_meet_advisor'] ?? '') ?: null,
    ':url'  => trim($_GET['favorite_webpage'] ?? '') ?: null,
    ':week' => trim($_GET['favorite_week_of_year'] ?? '') ?: null,
  ]);
  $p4id = (int)$pdo->lastInsertId();
}

/* Fill missing ids when possible so we always show the same student chain */
if ($p1id <= 0 && $p2id > 0) {
  $st = $pdo->prepare("SELECT student_page1_id FROM student_page2_submissions WHERE id=?");
  $st->execute([$p2id]); $p1id = (int)($st->fetchColumn() ?: 0);
}
if ($p2id <= 0 && $p3id > 0) {
  $st = $pdo->prepare("SELECT student_page2_id FROM student_page3_submissions WHERE id=?");
  $st->execute([$p3id]); $p2id = (int)($st->fetchColumn() ?: 0);
}
if ($p3id <= 0 && $p2id > 0) {
  $st = $pdo->prepare("SELECT id FROM student_page3_submissions WHERE student_page2_id=? ORDER BY id DESC LIMIT 1");
  $st->execute([$p2id]); $p3id = (int)($st->fetchColumn() ?: 0);
}

/* 2) Pull the full record chain (p1→p2→p3→p4) */
$row1 = $row2 = $row3 = $row4 = [];

if ($p1id > 0) {
  $st = $pdo->prepare("SELECT * FROM student_page1_submissions WHERE id=?");
  $st->execute([$p1id]); $row1 = $st->fetch() ?: [];
}
if ($p2id > 0) {
  $st = $pdo->prepare("SELECT * FROM student_page2_submissions WHERE id=? AND student_page1_id=?");
  $st->execute([$p2id,$p1id]); $row2 = $st->fetch() ?: [];
}
if ($p3id > 0) {
  $st = $pdo->prepare("SELECT * FROM student_page3_submissions WHERE id=? AND student_page2_id=?");
  $st->execute([$p3id,$p2id]); $row3 = $st->fetch() ?: [];
}
if ($p4id > 0) {
  $st = $pdo->prepare("SELECT * FROM student_page4_submissions WHERE id=? AND student_page3_id=?");
  $st->execute([$p4id,$p3id]); $row4 = $st->fetch() ?: [];
} else {
  /* maybe user reloaded without inserting; show latest for that p3 */
  if ($p3id > 0) {
    $st = $pdo->prepare("SELECT * FROM student_page4_submissions WHERE student_page3_id=? ORDER BY id DESC LIMIT 1");
    $st->execute([$p3id]); $row4 = $st->fetch() ?: [];
    $p4id = (int)($row4['id'] ?? 0);
  }
}

/* helpful for screenshots */
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$fullURL = $scheme.'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
$query   = $_SERVER['QUERY_STRING'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Your SUU Student Data</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--red:#DB0000;--black:#000;--b:#d9d9d9}
  *{box-sizing:border-box} body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0}
  header{background:var(--red);color:#fff;border-bottom:4px solid var(--black);padding:1rem 1.25rem}
  main{max-width:1100px;margin:1.25rem auto;padding:0 1.25rem;display:grid;gap:1rem;grid-template-columns:1fr 1fr}
  .card{border:1px solid var(--b);border-radius:12px;padding:1rem;background:#fff}
  h2{margin:.25rem 0 .75rem}
  ul{margin:.25rem 0 .5rem 1.1rem}
  textarea{width:100%;min-height:70px;resize:vertical}
  .span2{grid-column:1/-1}
  footer{margin-top:2rem;background:#000;color:#fff;text-align:center;padding:1rem}
</style>
</head>
<body>
<header><h1>Your SUU Student Data</h1></header>

<main>
  <section class="card">
    <h2>Record IDs</h2>
    <p>Page 1 ID: <?= htmlspecialchars($p1id ?: 'not provided') ?> | Page 2 ID: <?= htmlspecialchars($p2id ?: 'not provided') ?> | Page 3 ID: <?= htmlspecialchars($p3id ?: 'not provided') ?> | Page 4 ID: <?= htmlspecialchars($p4id ?: 'pending/newest') ?></p>
  </section>

  <section class="card">
    <h2>Summary</h2>
    <?php if ($row1): ?>
      <p><strong>Name:</strong> <?= htmlspecialchars(($row1['first_name'] ?? '').' '.($row1['last_name'] ?? '')) ?></p>
      <p><strong>Move in date:</strong> <?= htmlspecialchars($row1['move_in_date'] ?? '') ?></p>
      <p><strong>Major:</strong> <?= htmlspecialchars($row1['major'] ?? '') ?></p>
    <?php else: ?>
      <p>No Page 1 record found for this student yet.</p>
    <?php endif; ?>
    <h3>Checklist</h3>
    <ul>
      <li>Completed registration: <?= ($row2['completed_registration'] ?? 0) ? 'yes' : 'no' ?></li>
      <li>Found Dorm room: <?= ($row2['found_dorm_room'] ?? 0) ? 'yes' : 'no' ?></li>
      <li>Found cafeteria: <?= ($row2['found_cafeteria'] ?? 0) ? 'yes' : 'no' ?></li>
      <li>Made a friend: <?= ($row2['made_a_friend'] ?? 0) ? 'yes' : 'no' ?></li>
      <li>Paid tuition: <?= ($row2['paid_tuition'] ?? 0) ? 'yes' : 'no' ?></li>
      <li>Degree Selected: <?= htmlspecialchars($row2['degree_selected'] ?? '') ?></li>
    </ul>
    <p><strong>Hogwarts House:</strong> <?= htmlspecialchars($row2['hogwarts_house'] ?? '') ?></p>
    <p><strong>Favorite HP Character:</strong> <?= htmlspecialchars($row2['favorite_hp_character'] ?? '') ?></p>
  </section>

  <section class="card">
    <h2>Page 3 Answers</h2>
    <?php if ($row3): ?>
      <ul>
        <li>Birthday (month/year): <?= htmlspecialchars($row3['birthday_as_week_year'] ?? '') ?></li>
        <li>Color enjoyed: <?= htmlspecialchars($row3['color_enjoyed'] ?? '') ?></li>
        <li>Favorite day this month: <?= htmlspecialchars($row3['favorite_day_this_month'] ?? '') ?></li>
        <li>School Email: <?= htmlspecialchars($row3['school_email'] ?? '') ?></li>
        <li>Personal Email: <?= htmlspecialchars($row3['personal_email'] ?? '') ?></li>
      </ul>
    <?php else: ?>
      <p>No Page 3 answers saved yet.</p>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Page 4 Answers</h2>
    <?php if ($row4): ?>
      <ul>
        <li>Website Rating: <?= htmlspecialchars($row4['suu_website_rating'] ?? '') ?></li>
        <li>Time to meet an advisor: <?= htmlspecialchars($row4['prefered_time_to_meet_advisor'] ?? '') ?></li>
        <li>Favorite webpage: <?= htmlspecialchars($row4['favorite_webpage'] ?? '') ?></li>
        <li>Favorite week of the year: <?= htmlspecialchars($row4['favorite_week_of_year'] ?? '') ?></li>
        <li>Secret Code Hash: <?= htmlspecialchars(substr(hash('sha256', (string)($row4['secret_code'] ?? '')),0,32)) ?></li>
      </ul>
    <?php else: ?>
      <p>No Page 4 submission found yet.</p>
    <?php endif; ?>
  </section>

  <section class="card span2">
    <h2>GET URL (full address)</h2>
    <textarea readonly><?= htmlspecialchars($fullURL) ?></textarea>
    <h2>GET Query</h2>
    <textarea readonly><?= htmlspecialchars($query) ?></textarea>
    <p><a href="AttendingSUU.php">← Back to Page 1</a></p>
  </section>
</main>

<footer>Southern Utah University</footer>
</body>
</html>
