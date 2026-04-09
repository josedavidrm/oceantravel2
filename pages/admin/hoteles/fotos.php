<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/autoloader.php';

session_start();
Usuario::verificarSesion('admin');

$hotelObj = new Hotel();
$db       = Database::getInstance()->getConnection();
$id       = (int)($_GET['id'] ?? 0);

$hotel = $hotelObj->getById($id);
if (!$hotel) {
    header('Location: ' . SITE_URL . '/pages/admin/hoteles/index.php');
    exit;
}

$error   = '';
$success = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['fotos']['name'][0])) {
    $resultados = $hotelObj->subirMultiplesFotos($id, $_FILES['fotos']);
    $exitos  = count(array_filter($resultados, fn($r) => $r['success']));
    $errores = count($resultados) - $exitos;
    if ($exitos > 0)  $success = "✅ $exitos foto(s) subida(s) correctamente.";
    if ($errores > 0) $error   = "⚠️ $errores foto(s) no se pudieron subir (verifica el formato o tamaño).";
}

$fotos = $hotelObj->getFotos($id);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fotos — <?= htmlspecialchars($hotel['nombre']) ?> | OceanTravel Admin</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
    <style>
        .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .foto-item {
            position: relative;
            border-radius: var(--radius-md);
            overflow: hidden;
            border: 2px solid var(--gray-200);
            background: var(--gray-100);
            aspect-ratio: 4/3;
            transition: border-color 0.2s;
        }
        .foto-item.portada { border-color: var(--gold); }
        .foto-item img { width:100%; height:100%; object-fit:cover; display:block; }
        .foto-badge {
            position: absolute; top: 8px; left: 8px;
            background: var(--gold); color: var(--ocean-deep);
            font-size: 0.68rem; font-weight: 700;
            padding: 2px 8px; border-radius: 50px;
        }
        .foto-overlay {
            position: absolute; inset: 0;
            background: rgba(0,0,0,0.55);
            display: flex; align-items: center; justify-content: center;
            gap: 8px; opacity: 0;
            transition: opacity 0.2s;
        }
        .foto-item:hover .foto-overlay { opacity: 1; }
        .foto-overlay button {
            width: 38px; height: 38px; border-radius: 50%; border: none;
            cursor: pointer; font-size: 1rem;
            display: flex; align-items: center; justify-content: center;
        }
        .upload-area {
            border: 2px dashed var(--gray-200);
            border-radius: var(--radius-md);
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
        }
        .upload-area:hover { border-color: var(--ocean-light); background: var(--ocean-pale); }
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 0.75rem;
            margin-top: 1rem;
        }
        .preview-item {
            aspect-ratio: 4/3;
            border-radius: var(--radius-sm);
            overflow: hidden;
            border: 2px solid var(--ocean-light);
        }
        .preview-item img { width:100%; height:100%; object-fit:cover; }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-topbar">
            <span class="topbar-title">Fotos — <?= htmlspecialchars($hotel['nombre']) ?></span>
            <div class="topbar-actions">
                <a href="<?= SITE_URL ?>/pages/hotel.php?id=<?= $id ?>" target="_blank" class="btn btn-sm btn-outline">👁️ Ver en sitio</a>
                <a href="<?= SITE_URL ?>/pages/admin/hoteles/index.php" class="btn btn-sm btn-outline">← Volver</a>
            </div>
        </div>

        <div class="admin-content">

            <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;">

        
                <div class="card">
                    <div class="card-header">
                        <h3>Fotos del hotel (<?= count($fotos) ?>)</h3>
                        <small style="color:var(--text-secondary);">Clic en ⭐ para portada · 🗑️ para eliminar</small>
                    </div>
                    <div class="card-body">
                        <?php if (empty($fotos)): ?>
                        <div style="text-align:center;padding:3rem;color:var(--text-secondary);">
                            <div style="font-size:3rem;margin-bottom:1rem;">🖼️</div>
                            <p>No hay fotos aún. Sube la primera foto del hotel.</p>
                        </div>
                        <?php else: ?>
                        <div class="fotos-grid">
                            <?php foreach ($fotos as $foto): ?>
                            <div class="foto-item <?= $foto['es_portada'] ? 'portada' : '' ?>" id="fotoItem-<?= $foto['id_foto'] ?>">
                                <img src="<?= UPLOAD_URL ?>hoteles/<?= $id ?>/<?= htmlspecialchars($foto['url_foto']) ?>"
                                     alt="Foto hotel">
                                <?php if ($foto['es_portada']): ?>
                                <div class="foto-badge">⭐ Portada</div>
                                <?php endif; ?>
                                <div class="foto-overlay">
                                    <?php if (!$foto['es_portada']): ?>
                                    <button title="Hacer portada"
                                            style="background:var(--gold);color:var(--ocean-deep);"
                                            onclick="hacerPortada(<?= $foto['id_foto'] ?>, <?= $id ?>)">⭐</button>
                                    <?php endif; ?>
                                    <button title="Ver foto grande"
                                            style="background:rgba(255,255,255,0.9);color:var(--ocean-deep);"
                                            onclick="verFoto('<?= UPLOAD_URL ?>hoteles/<?= $id ?>/<?= htmlspecialchars($foto['url_foto']) ?>')">🔍</button>
                                    <button title="Eliminar foto"
                                            style="background:var(--danger);color:white;"
                                            onclick="eliminarFoto(<?= $foto['id_foto'] ?>)">🗑️</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

             
                <div>
                    <div class="card">
                        <div class="card-header"><h3>Subir fotos</h3></div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="formFotos">
                                <div class="upload-area" onclick="document.getElementById('fotosInput').click()">
                                    <div style="font-size:2.5rem;margin-bottom:0.75rem;">🖼️</div>
                                    <p style="font-weight:500;margin-bottom:0.3rem;">Clic aquí para seleccionar fotos</p>
                                    <span style="font-size:0.8rem;color:var(--gray-400);">JPG, PNG, WebP — Máx. 5MB cada una</span>
                                </div>
                                <input type="file" id="fotosInput" name="fotos[]" multiple
                                       accept="image/jpeg,image/png,image/webp"
                                       style="display:none" onchange="previsualizarFotos(this)">

                                <div id="previewGrid" class="preview-grid"></div>
                                <div id="contadorFotos" style="display:none;font-size:0.82rem;color:var(--text-secondary);margin-top:0.5rem;"></div>

                                <button type="submit" id="btnSubir" class="btn btn-primary btn-block" style="margin-top:1rem;display:none;">
                                    ⬆️ Subir fotos seleccionadas
                                </button>
                            </form>

                            <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--gray-200);">
                                <p style="font-size:0.8rem;color:var(--text-secondary);margin-bottom:0.5rem;font-weight:500;">Recomendaciones:</p>
                                <ul style="font-size:0.8rem;color:var(--text-secondary);padding-left:1.2rem;line-height:1.8;">
                                    <li>Usa fotos horizontales (16:9 o 4:3)</li>
                                    <li>Mínimo 1200px de ancho</li>
                                    <li>La primera foto se usa como portada si no hay una</li>
                                    <li>Puedes subir varias fotos a la vez</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<div id="modalFoto" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.92);z-index:9999;align-items:center;justify-content:center;">
    <img id="modalFotoImg" src="" style="max-width:90%;max-height:90vh;border-radius:var(--radius-md);">
    <button onclick="document.getElementById('modalFoto').style.display='none'"
            style="position:fixed;top:1.5rem;right:1.5rem;background:rgba(255,255,255,0.15);border:none;color:white;font-size:1.4rem;width:42px;height:42px;border-radius:50%;cursor:pointer;">✕</button>
    <div style="position:fixed;inset:0;z-index:-1;" onclick="document.getElementById('modalFoto').style.display='none'"></div>
</div>

<script>
function previsualizarFotos(input) {
    const grid    = document.getElementById('previewGrid');
    const contador = document.getElementById('contadorFotos');
    const btnSubir = document.getElementById('btnSubir');
    grid.innerHTML = '';

    const files = [...input.files];
    if (files.length === 0) {
        contador.style.display = 'none';
        btnSubir.style.display = 'none';
        return;
    }

    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'preview-item';
            div.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            grid.appendChild(div);
        };
        reader.readAsDataURL(file);
    });

    contador.textContent = `${files.length} foto(s) seleccionada(s)`;
    contador.style.display = 'block';
    btnSubir.style.display = 'block';
    btnSubir.textContent = `⬆️ Subir ${files.length} foto(s)`;
}

function verFoto(src) {
    document.getElementById('modalFotoImg').src = src;
    document.getElementById('modalFoto').style.display = 'flex';
}

function eliminarFoto(idFoto) {
    if (!confirm('¿Eliminar esta foto? Esta acción no se puede deshacer.')) return;
    fetch('<?= SITE_URL ?>/pages/admin/ajax/fotos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'eliminar', id_foto: idFoto })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const el = document.getElementById('fotoItem-' + idFoto);
            if (el) el.remove();
        } else {
            alert('Error al eliminar la foto.');
        }
    });
}

function hacerPortada(idFoto, idHotel) {
    fetch('<?= SITE_URL ?>/pages/admin/ajax/fotos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'portada', id_foto: idFoto, id_hotel: idHotel })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
        else alert('Error al cambiar la portada.');
    });
}


const uploadArea = document.querySelector('.upload-area');
uploadArea.addEventListener('dragover',  e => { e.preventDefault(); uploadArea.style.borderColor = 'var(--ocean-bright)'; });
uploadArea.addEventListener('dragleave', () => { uploadArea.style.borderColor = ''; });
uploadArea.addEventListener('drop', e => {
    e.preventDefault();
    uploadArea.style.borderColor = '';
    const input = document.getElementById('fotosInput');
    input.files = e.dataTransfer.files;
    previsualizarFotos(input);
});
</script>
</body>
</html>