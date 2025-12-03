<?php
const DB_HOST = '127.0.0.1';     
const DB_PORT = 53308;           
const DB_NAME = 'testdb';
const DB_USER = 'suu_user';
const DB_PASS = 'Suu!2025';           

$dsn = 'mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4';

try {
  $pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Throwable $e) {
  echo '<h2>Database connection failed</h2><pre>'.htmlspecialchars($e->getMessage())."</pre>";
  exit;
}

function pageInputs(PDO $pdo, int $page): array {
  $q = "SELECT variable_name, text_for_display, html_input_selector, page_order
        FROM user_inputs_for_all_pages
        WHERE page = ?
        ORDER BY page_order";
  $st = $pdo->prepare($q); $st->execute([$page]); return $st->fetchAll();
}
function optionsFor(PDO $pdo, string $selector): array {
  $q = "SELECT `option` FROM info_for_select_and_radio_input
        WHERE `selector` = ? ORDER BY `option`";
  $st = $pdo->prepare($q); $st->execute([$selector]);
  return array_map(fn($r)=>$r['option'], $st->fetchAll());
}
