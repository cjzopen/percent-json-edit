<?php
session_start();
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$overridesPath = __DIR__ . '/industry-percent-overrides.json';
$radarPath = __DIR__ . '/radar-score.json';

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

if ($action === 'getIndustry') {
  $industry = isset($_GET['industry']) ? $_GET['industry'] : '';
  $all = load_json_file($overridesPath);
  if (!isset($all[$industry])) {
    echo json_encode(array('error' => '找不到產業')); exit;
  }
  $data = $all[$industry];
  $radar = compute_radar_for_industry($data);
  echo json_encode(array('data' => $data, 'radar' => $radar));
  exit;
}

if ($action === 'saveIndustry' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!is_logged_in()) { echo json_encode(array('error'=>'請先登入')); exit; }
  $industry = isset($_POST['industry']) ? $_POST['industry'] : '';
  $jsonData = isset($_POST['data']) ? $_POST['data'] : '';
  if (!$industry || !$jsonData) { echo json_encode(array('error'=>'參數不足')); exit; }
  $parsed = json_decode($jsonData, true);
  if ($parsed === null) { echo json_encode(array('error'=>'資料解析錯誤')); exit; }

  $all = load_json_file($overridesPath);
  if (!isset($all[$industry])) { echo json_encode(array('error'=>'找不到產業')); exit; }
  // parsed is mapping like {"36": ["1%","2%"], ...}
  $multi = array('47', '49', '50', '51', '52', '53');
  // validate sums for non-multi questions
  foreach ($parsed as $q => $arr) {
    if (!is_array($arr)) continue;
    $qStr = strval($q);
    if (in_array($qStr, $multi, true)) continue; // skip multi
    $sum = 0.0;
    foreach ($arr as $v) {
      $sum += parse_percent_string(is_string($v) ? $v : strval($v));
    }
    // tolerance 0.5
    if (abs($sum - 100.0) > 0.5) {
      echo json_encode(array('error' => "驗證失敗：題號 {$q} 的百分比加總為 {$sum}%，非複選題應等於 100%"));
      exit;
    }
  }

  // normalize and write
  foreach ($parsed as $q => $arr) {
    if (!is_array($arr)) continue;
    $norm = array();
    foreach ($arr as $v) {
      $v = trim($v);
      if ($v === '') $v = '0%';
      if (substr($v, -1) !== '%') $v = $v . '%';
      $norm[] = $v;
    }
    $all[$industry][$q] = $norm;
  }

  // save overrides with 2-space indent
  save_json_file_2space($overridesPath, $all);

  // recompute radar scores for all industries
  $radarAll = load_json_file($overridesPath);
  $outRadar = array();
  foreach ($radarAll as $ind => $data) {
    $outRadar[$ind] = compute_radar_for_industry($data);
  }
  // ensure __DEFAULT__ matches '其他' when present (兩者同步)
  if (isset($outRadar['其他'])) {
    $outRadar['__DEFAULT__'] = $outRadar['其他'];
  } elseif (isset($outRadar['__DEFAULT__']) && !isset($outRadar['其他'])) {
    $outRadar['其他'] = $outRadar['__DEFAULT__'];
  }
  // write radar-score.json with 2-space indent
  save_json_file_2space($radarPath, $outRadar);

  echo json_encode(array('ok' => true));
  exit;
}

echo json_encode(array('error'=>'未知動作'));
