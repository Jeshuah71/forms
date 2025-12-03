<?php
require __DIR__ . '/db.php';

/* Resolve / create the Page 1 id */
$page1Id = (int)($_GET['student_page1_id'] ?? 0);

// Read possible Page 1 values (from Page 1 form)
$first = trim($_GET['first_name'] ?? '');
$last  = trim($_GET['last_name'] ?? '');
$move  = trim($_GET['move_in_date'] ?? '');
$major = trim($_GET['major'] ?? '');

// Insert Page 1 once if we don't already have an id
if ($page1Id <= 0 && ($first !== '' || $last !== '' || $major !== '' || $move !== '')) {
  $ins = $pdo->prepare(
    "INSERT INTO student_page1_submissions
       (first_name, last_name, move_in_date, major)
     VALUES (:fn, :ln, :md, :mj)"
  );
  $ins->execute([
    ':fn' => $first,
    ':ln' => $last,
    ':md' => $move ?: null,
    ':mj' => $major ?: null,
  ]);
  $page1Id = (int)$pdo->lastInsertId();
}

// Save a cookie so Page 3 can still recover the id if needed
if ($page1Id > 0) {
  setcookie('suu_page1_id', (string)$page1Id, time()+3600, '/');
}

/* Build Page 2 from metadata */
$inputsP2 = pageInputs($pdo, 2);
$checkboxRows = array_values(array_filter($inputsP2, fn($r) => $r['html_input_selector'] === 'checkbox'));
$degreeRow    = array_values(array_filter($inputsP2, fn($r) => $r['variable_name'] === 'degree_selected'))[0] ?? null;
$houseRow     = array_values(array_filter($inputsP2, fn($r) => $r['variable_name'] === 'hogwarts_house'))[0] ?? null;
$charRow      = array_values(array_filter($inputsP2, fn($r) => $r['variable_name'] === 'favorite_harry_potter_character'))[0] ?? null;

$houses     = optionsFor($pdo, 'hogwarts_house');
$characters = optionsFor($pdo, 'favorite_harry_potter_character');

$degreeOptions = optionsFor($pdo, 'degree_selected');
if (!$degreeOptions) {
  $degreeOptions = [
    'BS in Computer Science',
    'BS in Cybersecurity',
    'Computer Science Certificate',
    'Cybersecurity Masters',
    'My degree is not listed',
  ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Attending SUU — More Info (Page 2)</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--red:#DB0000;--black:#000;--b:#d9d9d9}
  *{box-sizing:border-box} body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0}
  header{background:var(--red);color:#fff;border-bottom:4px solid var(--black);padding:1rem 1.25rem}
  main{max-width:980px;margin:1.25rem auto;padding:0 1.25rem}
  .card{border:1px solid var(--b);border-radius:12px;padding:1rem;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.05);margin-bottom:1rem}
  h2{margin:.25rem 0 .75rem}
  .stack>*{margin:.35rem 0}
  fieldset{border:0;padding:0;margin:0}
  legend{font-weight:700;margin-bottom:.4rem}
  label{display:inline-flex;align-items:center;gap:.5rem}
  .btns{display:flex;gap:.6rem;margin-top:.75rem}
  .btn{padding:.6rem 1rem;border-radius:999px;border:1px solid var(--b);background:#fff;font-weight:700;cursor:pointer}
  footer{margin-top:2rem;background:var(--black);color:#fff;text-align:center;padding:1rem}
  .warn{background:#fff4f4;border:1px solid #f3b3b3;color:#700;padding:.6rem .8rem;border-radius:10px;margin-bottom:1rem}
</style>
</head>
<body>
<header><h1>Attending SUU — Page 2 (More Info)</h1></header>

<main>
  <?php if ($page1Id <= 0): ?>
    <div class="warn">
      We couldn’t find your Page 1 record. Please go back and submit Page 1 first.
    </div>
  <?php endif; ?>

  <form class="card" action="AttendingSUUEvenMore.php" method="get" id="page2Form">
    <!-- CRITICAL: carry Page 1 id forward and mark this submit -->
    <input type="hidden" name="student_page1_id" value="<?= htmlspecialchars($page1Id) ?>">
    <input type="hidden" name="__from_page2" value="1">

    <h2>SUU Checklist</h2>
    <div class="stack">
      <?php foreach ($checkboxRows as $r): ?>
        <?php $name = htmlspecialchars($r['variable_name']); ?>
        <label>
          <input type="checkbox" name="<?=$name?>" value="yes">
          <?=htmlspecialchars($r['text_for_display'])?>
        </label>
      <?php endforeach; ?>
    </div>

    <?php if ($degreeRow): ?>
      <fieldset style="margin-top:1rem">
        <legend><?=htmlspecialchars($degreeRow['text_for_display'])?></legend>
        <div class="stack">
          <?php foreach ($degreeOptions as $opt): ?>
            <label><input type="radio" name="degree_selected" value="<?=htmlspecialchars($opt)?>"> <?=htmlspecialchars($opt)?></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endif; ?>

    <?php if ($houseRow): ?>
      <div style="margin-top:1rem">
        <label for="hogwarts_house" style="display:block;margin-bottom:.3rem;font-weight:700">
          <?=htmlspecialchars($houseRow['text_for_display'])?>
        </label>
        <select id="hogwarts_house" name="hogwarts_house" style="width:100%;padding:.7rem .8rem;border:1px solid var(--b);border-radius:10px">
          <option value="" selected disabled>Choose your house…</option>
          <?php foreach ($houses as $h): ?>
            <option value="<?=htmlspecialchars($h)?>"><?=htmlspecialchars($h)?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <?php if ($charRow): ?>
      <fieldset style="margin-top:1rem">
        <legend><?=htmlspecialchars($charRow['text_for_display'])?></legend>
        <div class="stack">
          <?php foreach ($characters as $c): ?>
            <label><input type="radio" name="favorite_harry_potter_character" value="<?=htmlspecialchars($c)?>"> <?=htmlspecialchars($c)?></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endif; ?>

    <div class="btns">
      <button type="reset" class="btn">Reset</button>
      <button type="submit" class="btn" style="background:var(--red);color:#fff;border:0">Submit</button>
    </div>
  </form>

  <div class="card">
    <strong>Completion Score:</strong> <span id="score">0</span>
  </div>
</main>

<footer>Southern Utah University</footer>

<script>
(function(){
  const form = document.getElementById('page2Form');
  const out  = document.getElementById('score');
  const recalc = () => {
    const filled =
      [...form.querySelectorAll('input[type=checkbox]:checked')].length +
      (form.querySelector('input[name=degree_selected]:checked')?1:0) +
      (form.querySelector('#hogwarts_house')?.value ? 1:0) +
      (form.querySelector('input[name=favorite_harry_potter_character]:checked')?1:0);
    out.textContent = String(filled);
  };
  form.addEventListener('change', recalc);
  recalc();
})();
</script>
</body>
</html>
