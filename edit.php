<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
session_start();
if (!is_logged_in()) {
  header('Location: login.php');
  exit;
}
$overrides = load_json_file(__DIR__ . '/industry-percent-overrides.json');
$industries = array_keys($overrides);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="robots" content="noindex, nofollow">
  <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1">
  <title>Percent Editor</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  meta
</head>
<body>
  <div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center">
      <h1 class="h4">產業百分比編輯器</h1>
      <div>登入：<strong><?php echo htmlspecialchars($_SESSION['user']); ?></strong> — <a href="login.php?action=logout">登出</a></div>
    </div>

    <div class="row mt-3">
      <div class="col-md-4">
        <label class="form-label">選擇產業</label>
        <select id="industrySelect" class="form-select">
          <?php foreach ($industries as $ind): ?>
          <option value="<?php echo htmlspecialchars($ind); ?>"><?php echo htmlspecialchars($ind); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <form id="editorForm" class="mt-4">
      <div id="questions" class="row"></div>
      <div class="mt-3">
        <button type="button" id="saveBtn" class="btn btn-primary">儲存</button>
      </div>
    </form>
    <div class="mt-3">
      <div id="messages"></div>
    </div>

    <h2 class="h5 mt-4">Radar Score 預覽 (36,37,42~45平均,46,48)</h2>
    <pre id="radarPreview"></pre>
  </div>

  <script>
  function qs(q, el){return (el||document).querySelector(q)}
  function qsa(q, el){return Array.prototype.slice.call((el||document).querySelectorAll(q));}

  var industrySelect = qs('#industrySelect');
  var questionsDiv = qs('#questions');
  var radarPreview = qs('#radarPreview');
  var messages = qs('#messages');

  var MULTI = ['47','49','50','51','52','53'];

  function parsePct(s){
    s = (s||'').toString().trim();
    if (s === '') return 0;
    if (s.slice(-1) === '%') s = s.slice(0,-1);
    s = s.replace(/,/g,'');
    var f = parseFloat(s);
    return isNaN(f) ? 0 : f;
  }

  function loadIndustry(name){
    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'api.php?action=getIndustry&industry=' + encodeURIComponent(name));
    xhr.onload = function(){
      var res = JSON.parse(xhr.responseText);
      if (res.error){ showMessage(res.error, 'danger'); return; }
      renderQuestions(res.data);
      radarPreview.innerText = JSON.stringify(res.radar);
    };
    xhr.send();
  }

  function renderQuestions(data){
    questionsDiv.innerHTML = '';
    var keys = Object.keys(data).sort(function(a,b){return parseInt(a,10)-parseInt(b,10)});
    keys.forEach(function(q){
      var arr = data[q];
      var col = document.createElement('div'); col.className='col-12 mb-2';
      var card = document.createElement('div'); card.className='card p-2';
      var title = document.createElement('h6');
      var qnum = parseInt(q,10);
      var displayIndex = getDisplayIndex(qnum);
      title.innerText = '第' + displayIndex + '題（原題號 ' + q + '）';
      card.appendChild(title);
      var row = document.createElement('div'); row.className='d-flex flex-wrap';
      for (var i=0;i<arr.length;i++){
        var wrap = document.createElement('div'); wrap.className='me-3 mb-2';
        var label = document.createElement('label'); label.className='form-label me-1'; label.innerText = (i+1)+':';
        var inp = document.createElement('input'); inp.type='text'; inp.name = q + '[]'; inp.value = arr[i]; inp.className='form-control d-inline-block'; inp.style.width='120px';
        wrap.appendChild(label); wrap.appendChild(inp); row.appendChild(wrap);
      }
      card.appendChild(row);
      col.appendChild(card);
      questionsDiv.appendChild(col);
    });
  }

  function getDisplayIndex(qnum){
    return qnum - 35;
  }

  function showMessage(msg, type){
    messages.innerHTML = '<div class="alert alert-' + (type||'info') + '">' + (msg||'') + '</div>';
  }

  industrySelect.addEventListener('change', function(){ loadIndustry(this.value); });

  qs('#saveBtn').addEventListener('click', function(){
    // collect inputs grouped by question
    var inputs = qsa('input[name$="[]"]');
    var grouped = {};
    inputs.forEach(function(inp){
      var name = inp.name.replace('[]','');
      grouped[name] = grouped[name] || [];
      grouped[name].push(inp.value);
    });

    // client-side validation: for non-multi questions, sums should be ~100
    var invalids = [];
    Object.keys(grouped).forEach(function(q){
      if (MULTI.indexOf(q) !== -1) return; // skip multi
      var arr = grouped[q];
      var sum = arr.reduce(function(acc, val){ return acc + parsePct(val); }, 0);
      if (Math.abs(sum - 100) > 0.5) invalids.push({q:q, sum:sum});
    });
    if (invalids.length > 0){
      showMessage('驗證失敗：非複選題的百分比加總需為 100%。第一個錯誤題號: ' + invalids[0].q + ' (加總=' + invalids[0].sum.toFixed(1) + '%)', 'danger');
      return;
    }

    var formData = new FormData();
    formData.append('action','saveIndustry');
    formData.append('industry', industrySelect.value);
    formData.append('data', JSON.stringify(grouped));

    var xhr = new XMLHttpRequest();
    xhr.open('POST','api.php');
    xhr.onload = function(){
      var res = JSON.parse(xhr.responseText);
      if (res.error){ showMessage(res.error, 'danger'); }
      else { showMessage('已儲存', 'success'); loadIndustry(industrySelect.value); }
    };
    xhr.send(formData);
  });

  // load initial
  loadIndustry(industrySelect.value);
  </script>
</body>
</html>
