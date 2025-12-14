<?php
// generate_document.php - generar documento simple desde plantilla
session_start(); include('conexion.php'); if (!isset($_SESSION['usuario'])) { header('Location: index.php'); exit(); }

$template = $_POST['template'] ?? null;
$case_id = intval($_POST['case_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $template) {
    $tplFile = __DIR__ . '/templates/' . basename($template);
    if (!file_exists($tplFile)) { $error = 'Plantilla no encontrada.'; }
    else {
        $content = file_get_contents($tplFile);
        // reemplazar marcadores simples: {{JUICIO_TITULO}}, {{USUARIO}}, {{FECHA}}
        $juicioTitulo = '';
        if ($case_id) {
            $s = $conexion->prepare('SELECT titulo FROM juicios WHERE id_juicio = ? LIMIT 1');
            $s->bind_param('i',$case_id); $s->execute(); $r = $s->get_result()->fetch_assoc(); $juicioTitulo = $r['titulo'] ?? ''; $s->close();
        }
        $bodyContent = $_POST['body'] ?? '';
        $replacements = [
          '{{USUARIO}}' => htmlspecialchars($_SESSION['usuario'] ?? ''),
          '{{FECHA}}' => date('d/m/Y'),
          '{{JUICIO_TITULO}}' => htmlspecialchars($juicioTitulo),
          '{{BODY}}' => nl2br(htmlspecialchars($bodyContent))
        ];
        $out = strtr($content, $replacements);
        // guardar en uploads
        $fileName = 'document_' . time() . '.html';
        $path = __DIR__ . '/uploads/' . $fileName;
        if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0777, true);
        file_put_contents($path, $out);
        header('Location: uploads/' . $fileName);
        exit();
    }
}

// lista de plantillas
$templates = [];
$tplDir = __DIR__ . '/templates';
if (is_dir($tplDir)) { foreach (glob($tplDir.'/*.html') as $f) $templates[] = basename($f); }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Generador de Documentos</title><link rel="stylesheet" href="css/dashboard.css"></head>
<body class="dashboard"><div class="navbar glass"><h1>Generador de Documentos</h1><div><a href="dashboard.php" class="btn">Volver</a></div></div>
<div class="container"><div class="card glass"><h2>Crear documento</h2>
  <?php if(!empty($error)): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post" id="genForm">
    <label>Plantilla</label>
    <select name="template" id="templateSelect" required>
      <option value="">Seleccione plantilla</option>
      <?php foreach($templates as $t): ?><option value="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></option><?php endforeach; ?>
    </select>
    <label>Juicio (opcional)</label>
    <input name="case_id" id="caseInput" placeholder="ID de juicio" value="">

    <label>Contenido (se reemplaza en {{BODY}})</label>
    <textarea name="body" id="bodyInput" rows="6" placeholder="Escribe aquí el cuerpo del documento (opcional)"></textarea>

    <div style="margin-top:10px;">
      <button class="btn" id="previewBtn" type="button">Vista previa</button>
      <button class="btn" type="submit">Generar y guardar</button>
    </div>
  </form>

  <!-- Modal preview -->
  <div id="previewModal" style="display:none; position:fixed; left:0; top:0; right:0; bottom:0; background:rgba(0,0,0,0.7); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#fff; width:90%; max-width:900px; height:80%; overflow:auto; border-radius:8px; padding:12px; position:relative;">
      <div style="text-align:right;"><button id="closePreview" class="btn">Cerrar</button></div>
      <iframe id="previewFrame" style="width:100%; height:calc(100% - 40px); border:0; background:#fff"></iframe>
    </div>
  </div>

  <script>
    document.getElementById('previewBtn').addEventListener('click', async function(){
      const tpl = document.getElementById('templateSelect').value;
      const caseId = document.getElementById('caseInput').value;
      const body = document.getElementById('bodyInput').value;
      if (!tpl) { alert('Selecciona una plantilla'); return; }
      const form = new FormData();
      form.append('template', tpl);
      form.append('case_id', caseId);
      form.append('body', body);
      const res = await fetch('api/render_template.php', { method: 'POST', body: form });
      const json = await res.json();
      if (json.error) { alert('Error: ' + json.error); return; }
      const iframe = document.getElementById('previewFrame');
      iframe.srcdoc = json.html;
      document.getElementById('previewModal').style.display = 'flex';
    });
    document.getElementById('closePreview').addEventListener('click', function(){ document.getElementById('previewModal').style.display = 'none'; });
  </script>
</div></div></body></html>