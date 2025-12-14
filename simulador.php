<?php
// simulador.php
session_start();
include("conexion.php");

if (!isset($_SESSION['usuario'])) {
  header("Location: index.php");
  exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
  echo "Juicio inválido."; exit;
}

// obtener título breve para mostrar
$stmtQ = $conexion->prepare("SELECT titulo FROM juicios WHERE id_juicio = ? LIMIT 1");
$stmtQ->bind_param('i', $id);
$stmtQ->execute();
$ju = $stmtQ->get_result()->fetch_assoc();
$stmtQ->close();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Simulador - <?php echo htmlspecialchars($ju['titulo'] ?? 'Juicio'); ?></title>
<link rel="stylesheet" href="css/dashboard.css">
<script>
const CASE_ID = <?php echo $id; ?>;
let orderIndex = 1;
let currentStageData = null;
let optionsVisible = false;
</script>
</head>
<body class="dashboard">

<div class="navbar glass">
  <h1><i class="fas fa-chess-queen"></i> Simulador: <?php echo htmlspecialchars($ju['titulo'] ?? ''); ?></h1>
  <div>
    <a href="ver_juicio.php?id=<?php echo $id; ?>" class="btn">🔙 Ver juicio</a>
  </div>
</div>

<div class="card glass">
  <?php if (empty($_SESSION['rol'])): ?>
    <h2>Selecciona tu rol para esta simulación</h2>
    <form id="setRoleForm" method="POST" action="set_role.php">
      <input type="hidden" name="case_id" value="<?php echo $id; ?>">
      <label><input type="radio" name="role" value="juez" required> Juez</label><br>
      <label><input type="radio" name="role" value="abogado_acusador"> Abogado acusador / Fiscal</label><br>
      <label><input type="radio" name="role" value="abogado_defensor"> Abogado defensor</label><br>
      <label><input type="radio" name="role" value="testigo"> Testigo / Perito</label><br>
      <label><input type="radio" name="role" value="acusado"> Acusado</label><br><br>
      <button type="submit" class="btn">Comenzar como rol seleccionado</button>
    </form>
    <div id="setRoleFeedback" style="margin-top:10px;color:#ddd;"></div>
  <?php else: ?>
    <p>Rol actual: <strong><?php echo htmlspecialchars($_SESSION['rol']); ?></strong></p>
    <form method="GET" action="set_role.php" style="display:inline">
      <input type="hidden" name="case_id" value="<?php echo $id; ?>">
      <input type="hidden" name="clear" value="1">
      <button class="btn">Cambiar rol</button>
    </form>

    <div id="stage-content">
      <div id="stage-title" style="font-size:1.2rem; font-weight:700;"></div>
      <div id="stage-desc" style="margin-top:8px;"></div>
      <div id="options" style="margin-top:12px;"></div>
      <div id="feedback" style="margin-top:14px; background: rgba(255,255,255,0.03); padding:12px; border-radius:8px;"></div>
      <div style="margin-top:8px;">
        <button id="prevBtn" class="btn" style="display:none;">⬅ Anterior</button>
        <button id="nextBtn" class="btn" style="display:none;">Siguiente ➡</button>
      </div>
      <div style="margin-top:12px;">
        <span id="score">Puntos: 0</span>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Toast container -->
<div id="toasts" aria-live="polite" aria-atomic="true"></div>

<script>
const roleNames = {
  'juez': 'Juez',
  'abogado_acusador': 'Abogado acusador',
  'abogado_defensor': 'Abogado defensor',
  'testigo': 'Testigo',
  'acusado': 'Acusado'
};

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/[&"'<>]/g, s => ({'&':'&amp;','"':'&quot;',"'":"&#39;",'<':'&lt;','>':'&gt;'}[s]));
}

async function loadStage() {
  optionsVisible = false;
  document.getElementById('feedback').style.display = 'none';
  document.getElementById('options').innerHTML = '<p>Cargando etapa...</p>';
  document.getElementById('nextBtn').style.display = 'none';
  document.getElementById('prevBtn').style.display = orderIndex > 1 ? 'inline-block' : 'none';

  try {
    const res = await fetch(`api/get_stage.php?case_id=${CASE_ID}&order=${orderIndex}`);
    const text = await res.text();
    let json;
    try {
      json = JSON.parse(text);
    } catch (e) {
      document.getElementById('stage-title').innerText = 'Error al procesar respuesta';
      document.getElementById('stage-desc').innerText = '';
      document.getElementById('options').innerHTML = '';
      document.getElementById('feedback').innerHTML = 'Respuesta no JSON: ' + text.substring(0, 300);
      document.getElementById('feedback').style.display = 'block';
      return;
    }
    if (json.error) {
      document.getElementById('stage-title').innerText = 'Fin del caso';
      document.getElementById('stage-desc').innerText = '';
      document.getElementById('options').innerHTML = '';
      document.getElementById('feedback').innerHTML = json.error;
      document.getElementById('feedback').style.display = 'block';
      return;
    }

    currentStageData = json;
    document.getElementById('stage-title').innerText = json.stage.titulo;
    document.getElementById('stage-desc').innerText = json.stage.descripcion;
    document.getElementById('nextBtn').style.display = 'inline-block';
    document.getElementById('options').innerHTML = '<em style="color:#999;">Presiona "Siguiente" para ver las opciones.</em>';

  } catch (err) {
    document.getElementById('stage-title').innerText = 'Error de comunicación';
    document.getElementById('stage-desc').innerText = '';
    document.getElementById('options').innerHTML = '';
    document.getElementById('feedback').innerHTML = err.message;
    document.getElementById('feedback').style.display = 'block';
  }
}

function renderOptions() {
  if (!currentStageData) return;
  
  const opts = currentStageData.options || [];
  const optsDiv = document.getElementById('options');
  optsDiv.innerHTML = '';

  const roleBuckets = {};
  const sampleBucket = [];

  opts.forEach(o => {
    if (o.sample) { sampleBucket.push(o); return; }
    const rolesStr = (o.roles_allowed || '').trim();
    if (rolesStr === '') {
      Object.keys(roleNames).forEach(r => {
        roleBuckets[r] = roleBuckets[r] || [];
        roleBuckets[r].push(Object.assign({}, o));
      });
    } else {
      const arr = rolesStr.split(',').map(s => s.trim()).filter(Boolean);
      arr.forEach(r => {
        roleBuckets[r] = roleBuckets[r] || [];
        roleBuckets[r].push(Object.assign({}, o));
      });
    }
  });

  const currentRole = '<?php echo addslashes($_SESSION['rol'] ?? ''); ?>';
  
  Object.keys(roleNames).forEach(rk => {
    const title = document.createElement('h3');
    title.style.margin = '12px 0 8px';
    title.style.fontSize = '1rem';
    title.style.color = (rk === currentRole) ? '#fff' : '#aaa';
    title.innerText = roleNames[rk] + (rk === currentRole ? ' (tu rol)' : '');
    optsDiv.appendChild(title);

    const bucket = roleBuckets[rk] || [];
    if (bucket.length === 0) {
      const p = document.createElement('p'); 
      p.style.color = '#777'; 
      p.style.marginBottom = '8px'; 
      p.innerText = 'Sin opciones.'; 
      optsDiv.appendChild(p);
    } else {
      bucket.forEach(o => {
        const b = document.createElement('button');
        b.className = 'btn-glow';
        b.style.display = 'block';
        b.style.margin = '6px 0';
        b.style.width = '100%';
        b.style.textAlign = 'left';
        b.textContent = o.texto || o.text;
        
        if (rk === currentRole) {
          if (o.allowed === false) { 
            b.disabled = true; 
            b.title = 'No permitido'; 
            b.style.opacity = '0.55'; 
          } else { 
            b.disabled = false;
            b.onclick = () => submitDecision(o.id); 
          }
        } else {
          b.disabled = true; 
          b.title = 'Otro rol'; 
          b.style.opacity = '0.40';
        }
        optsDiv.appendChild(b);
      });
    }
  });

  if (sampleBucket.length > 0) {
    const st = document.createElement('h3'); 
    st.style.margin = '12px 0 8px'; 
    st.style.fontSize = '1rem'; 
    st.innerText = 'Opciones ejemplo'; 
    optsDiv.appendChild(st);
    sampleBucket.forEach(o => {
      const b = document.createElement('button'); 
      b.className = 'btn-glow'; 
      b.style.display = 'block'; 
      b.style.margin = '6px 0'; 
      b.style.width = '100%';
      b.textContent = o.texto || o.text; 
      b.onclick = () => submitSampleDecision(o); 
      optsDiv.appendChild(b);
    });
  }

  optionsVisible = true;
  document.getElementById('nextBtn').style.display = 'none';
}

async function submitDecision(optionId) {
  document.getElementById('feedback').innerHTML = 'Procesando...';
  document.getElementById('feedback').style.display = 'block';
  
  const body = new URLSearchParams();
  body.append('case_id', CASE_ID);
  body.append('stage_id', orderIndex);
  body.append('option_id', optionId);
  
  try {
    const res = await fetch('api/decide.php', { method: 'POST', body: body });
    const text = await res.text();
    let json;
    try { 
      json = JSON.parse(text); 
    } catch (e) {
      document.getElementById('feedback').innerHTML = '<strong>Error:</strong> ' + text.substring(0, 300);
      return;
    }
    if (json.error) {
      document.getElementById('feedback').innerHTML = '<strong>Error:</strong> ' + json.error;
      return;
    }

    if (Array.isArray(json.awarded) && json.awarded.length > 0) {
      json.awarded.forEach(a => {
        showToast(a.name, a.description || '¡Logro!', 6000, a);
      });
    }

    const fb = `<strong>Resultado:</strong> ${json.outcome} <br>
                <strong>Puntos:</strong> ${json.points} <br>
                <strong>Total:</strong> ${json.total_points ?? json.points} <br>
                <strong>Justificación:</strong> ${json.explanation} <br>
                <em>${json.fundamento}</em>`;
    document.getElementById('feedback').innerHTML = fb;
    document.getElementById('score').innerText = 'Puntos: ' + (json.total_points ?? json.points);

    Array.from(document.querySelectorAll('#options button')).forEach(b => b.disabled = true);
    document.getElementById('nextBtn').style.display = 'inline-block';
    optionsVisible = false;
  } catch (err) {
    document.getElementById('feedback').innerHTML = '<strong>Error:</strong> ' + (err.message || err);
  }
}

function submitSampleDecision(option) {
  document.getElementById('feedback').innerHTML = 'Procesando (ejemplo)...';
  document.getElementById('feedback').style.display = 'block';
  const points = option.points || 0;
  const outcome = points > 0 ? 'Adecuada' : 'No recomendable';
  const fb = `<strong>Resultado (ejemplo):</strong> ${outcome} <br>
              <strong>Puntos:</strong> ${points} <br>
              <strong>Justificación:</strong> ${escapeHtml(option.justificacion || '')}`;
  document.getElementById('feedback').innerHTML = fb;
  Array.from(document.querySelectorAll('#options button')).forEach(b => b.disabled = true);
  document.getElementById('nextBtn').style.display = 'inline-block';
}

function showToast(title, description, timeout = 5000, data = null) {
  const container = document.getElementById('toasts');
  if (!container) return;
  const t = document.createElement('div');
  t.className = 'toast';
  t.innerHTML = `<div class="title">${escapeHtml(title)}</div><div class="desc">${escapeHtml(description)}</div>`;
  if (data) {
    t.style.cursor = 'pointer';
    t.addEventListener('click', () => openAchievementModal(data));
  }
  container.appendChild(t);
  void t.offsetWidth;
  t.classList.add('show');
  setTimeout(() => {
    t.classList.remove('show');
    setTimeout(() => t.remove(), 300);
  }, timeout);
}

function openAchievementModal(data) {
  let modal = document.getElementById('achievementModal');
  if (!modal) {
    modal = document.createElement('div');
    modal.id = 'achievementModal';
    modal.style.cssText = 'position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;z-index:10000;';
    modal.innerHTML = `<div style="background:#111;padding:20px;border-radius:10px;max-width:560px;width:90%;color:#fff;">
      <h2 id="ach_title"></h2>
      <p id="ach_desc"></p>
      <p id="ach_threshold"></p>
      <div style="text-align:right;"><button id="ach_close" class="btn">Cerrar</button></div>
    </div>`;
    document.body.appendChild(modal);
    document.getElementById('ach_close').addEventListener('click', () => modal.style.display = 'none');
  }
  document.getElementById('ach_title').innerText = data.name || 'Logro';
  document.getElementById('ach_desc').innerText = data.description || '';
  document.getElementById('ach_threshold').innerText = data.threshold ? ('Umbral: ' + data.threshold + ' pts') : '';
  modal.style.display = 'flex';
}

// Botones de navegación
document.getElementById('prevBtn')?.addEventListener('click', () => {
  if (orderIndex > 1) { orderIndex--; loadStage(); }
});

document.getElementById('nextBtn')?.addEventListener('click', () => {
  if (!optionsVisible && currentStageData) {
    renderOptions();
  } else {
    orderIndex++; loadStage();
  }
});

// Formulario de rol
const roleForm = document.getElementById('setRoleForm');
if (roleForm) {
  roleForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(roleForm);
    try {
      const res = await fetch(roleForm.action, { 
        method: 'POST', 
        body: fd, 
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } 
      });
      const json = await res.json();
      if (json && json.ok) {
        const role = json.role;
        const container = roleForm.parentElement;
        container.innerHTML = `<p>Rol: <strong>${escapeHtml(role)}</strong></p>
          <form method="GET" action="set_role.php" style="display:inline">
            <input type="hidden" name="case_id" value="${CASE_ID}">
            <input type="hidden" name="clear" value="1">
            <button class="btn">Cambiar rol</button>
          </form>
          <div id="stage-content" style="margin-top:20px;">
            <div id="stage-title" style="font-size:1.3rem;font-weight:700;margin-bottom:12px;"></div>
            <div id="stage-desc" style="margin-bottom:16px;color:#ddd;"></div>
            <div id="options" style="margin:16px 0;"></div>
            <div id="feedback" style="margin-top:16px;background:rgba(255,255,255,0.08);padding:14px;border-radius:8px;display:none;"></div>
            <div style="margin-top:16px;">
              <button id="prevBtn" class="btn" style="display:none;">⬅ Anterior</button>
              <button id="nextBtn" class="btn" style="display:none;">Siguiente ➡</button>
            </div>
            <div style="margin-top:12px;"><span id="score">Puntos: 0</span></div>
          </div>`;
        
        // Re-attach listeners
        document.getElementById('prevBtn')?.addEventListener('click', () => {
          if (orderIndex > 1) { orderIndex--; loadStage(); }
        });
        document.getElementById('nextBtn')?.addEventListener('click', () => {
          if (!optionsVisible && currentStageData) {
            renderOptions();
          } else {
            orderIndex++; loadStage();
          }
        });
        
        loadStage();
      } else {
        document.getElementById('setRoleFeedback').innerText = 'Error al asignar rol.';
      }
    } catch (err) {
      document.getElementById('setRoleFeedback').innerText = 'Error: ' + err.message;
    }
  });
}

// Carga inicial si hay rol en sesión
<?php if (!empty($_SESSION['rol'])): ?>
  try {
    loadStage();
  } catch (e) {
    console.error('Error inicial:', e);
  }
<?php endif; ?>
</script>

<!-- FontAwesome CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
</body>
</html>
