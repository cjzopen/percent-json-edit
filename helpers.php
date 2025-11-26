<?php
function load_json_file($path){
  if (!file_exists($path)) return array();
  $s = file_get_contents($path);
  $d = json_decode($s, true);
  return $d === null ? array() : $d;
}

function save_json_file_2space($path, $data){
  // pretty print then convert 4-space indents to 2-space
  $s = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
  // replace sequences of 4 spaces with 2 spaces repeatedly
  while (strpos($s, "    ") !== false) {
    $s = str_replace("    ", "  ", $s);
  }
  // ensure trailing newline
  if (substr($s, -1) !== "\n") $s .= "\n";
  file_put_contents($path, $s);
}

function parse_percent_string($s){
  // handles values like "1.0%", "64%", "0%"
  $s = trim($s);
  $s = rtrim($s, "%");
  $s = str_replace(',', '', $s);
  return floatval($s);
}

function compute_question_score($optionStrings){
  // optionStrings: array of percentage strings
  $sum = 0.0;
  foreach ($optionStrings as $i => $val) {
    $idx = $i + 1; // nth option = n points
    $pct = parse_percent_string($val);
    $sum += $idx * $pct;
  }
  // avoid division by zero: percentages should sum to 100
  $score = $sum / 100.0;
  return round($score);
}

function compute_radar_for_industry($industryData){
  // industryData: array mapping question numbers to option arrays
  // target questions: 36,37, avg(42..45),46,48
  $out = array();
  $q36 = isset($industryData['36']) ? compute_question_score($industryData['36']) : 0;
  $q37 = isset($industryData['37']) ? compute_question_score($industryData['37']) : 0;
  $scores_42_45 = array();
  for ($q=42;$q<=45;$q++){
    $k = (string)$q;
    if (isset($industryData[$k])) $scores_42_45[] = compute_question_score($industryData[$k]);
  }
  $avg_42_45 = 0;
  if (count($scores_42_45) > 0) {
    $avg_42_45 = round(array_sum($scores_42_45) / count($scores_42_45));
  }
  $q46 = isset($industryData['46']) ? compute_question_score($industryData['46']) : 0;
  $q48 = isset($industryData['48']) ? compute_question_score($industryData['48']) : 0;
  $out[] = intval($q36);
  $out[] = intval($q37);
  $out[] = intval($avg_42_45);
  $out[] = intval($q46);
  $out[] = intval($q48);
  return $out;
}
