<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/autoloader.php';

session_start();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . SITE_URL); exit; }

$hotelObj  = new Hotel();
$resenaObj = new Resena();

$hotel = $hotelObj->getDetalle($id);
if (!$hotel) { header('Location: ' . SITE_URL); exit; }

$resenas = $resenaObj->getResenasHotel($id, 6);

$entrada   = $_GET['entrada']  ?? '';
$salida    = $_GET['salida']   ?? '';
$huespedes = (int)($_GET['huespedes'] ?? 2);

$errorMsg = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'fechas_invalidas')
        $errorMsg = '⚠️ La fecha de salida debe ser posterior a la fecha de entrada.';
    if ($_GET['error'] === 'no_disponible')
        $errorMsg = '😔 Lo sentimos, esa habitación no está disponible para las fechas seleccionadas.';
}

$habitacionObj    = new Habitacion();
$habitacionesDisp = [];
if ($entrada && $salida) {
    $habitacionesDisp = $habitacionObj->buscarDisponibles($id, $entrada, $salida, $huespedes);
}

$fotos      = $hotel['fotos'];
$totalFotos = count($fotos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($hotel['nombre']) ?> — OceanTravel</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
    <style>
        .slider-wrap { position:relative; width:100%; height:460px; overflow:hidden; border-radius:var(--radius-md); background:var(--ocean-deep); }
        .slider-track { display:flex; height:100%; transition:transform 0.45s ease; }
        .slider-slide { min-width:100%; height:100%; position:relative; flex-shrink:0; cursor:zoom-in; }
        .slider-slide img { width:100%; height:100%; object-fit:cover; display:block; }
        .slider-slide .slide-overlay { position:absolute; inset:0; background:linear-gradient(to top,rgba(10,22,40,0.4) 0%,transparent 60%); pointer-events:none; }
        .slider-btn { position:absolute; top:50%; transform:translateY(-50%); background:rgba(255,255,255,0.9); border:none; border-radius:50%; width:44px; height:44px; font-size:1.3rem; cursor:pointer; z-index:10; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 12px rgba(0,0,0,0.25); transition:background 0.2s,transform 0.2s; }
        .slider-btn:hover { background:var(--white); transform:translateY(-50%) scale(1.1); }
        .slider-btn.prev { left:1rem; }
        .slider-btn.next { right:1rem; }
        .slider-dots { position:absolute; bottom:1rem; left:50%; transform:translateX(-50%); display:flex; gap:6px; z-index:10; }
        .slider-dot { width:8px; height:8px; border-radius:50%; background:rgba(255,255,255,0.5); cursor:pointer; border:none; transition:background 0.2s,transform 0.2s; }
        .slider-dot.active { background:var(--white); transform:scale(1.3); }
        .slider-counter { position:absolute; top:1rem; right:1rem; background:rgba(0,0,0,0.5); color:white; font-size:0.78rem; padding:4px 10px; border-radius:50px; z-index:10; }
        .slider-thumbs { display:flex; gap:8px; margin-top:8px; overflow-x:auto; padding-bottom:4px; scrollbar-width:thin; }
        .slider-thumbs::-webkit-scrollbar { height:4px; }
        .slider-thumbs::-webkit-scrollbar-thumb { background:var(--gray-200); border-radius:2px; }
        .slider-thumb { min-width:72px; height:52px; border-radius:6px; overflow:hidden; cursor:pointer; border:2px solid transparent; flex-shrink:0; transition:border-color 0.2s,transform 0.2s; }
        .slider-thumb img { width:100%; height:100%; object-fit:cover; }
        .slider-thumb.active { border-color:var(--ocean-bright); transform:scale(1.06); }
        .detail-layout { display:grid; grid-template-columns:1fr 360px; gap:2rem; margin-top:2rem; }
        .booking-card { position:sticky; top:calc(var(--navbar-h) + 1rem); background:var(--white); border:1px solid var(--gray-200); border-radius:var(--radius-lg); padding:1.5rem; box-shadow:var(--shadow-md); }
        .hab-card { border:1.5px solid var(--gray-200); border-radius:var(--radius-md); padding:1.25rem; margin-bottom:1rem; transition:border-color 0.2s; }
        .hab-card:hover { border-color:var(--ocean-light); }
        .servicio-chip { display:inline-flex; align-items:center; gap:6px; padding:0.4rem 0.8rem; background:var(--gray-100); border-radius:50px; font-size:0.82rem; color:var(--text-secondary); margin:0.25rem; }
    </style>
</head>
<body>

<nav class="navbar solid" id="navbar">
    <div class="container navbar-inner">
        <a href="<?= SITE_URL ?>" class="nav-logo">
            <div class="nav-logo-icon">🌊</div>
            <div class="nav-logo-text">Ocean<span>Travel</span></div>
        </a>
        <div class="nav-links">
            <a href="<?= SITE_URL ?>/#hoteles">Hoteles</a>
            <a href="<?= SITE_URL ?>/#promociones">Promociones</a>
            <a href="<?= SITE_URL ?>/#contacto">Contacto</a>
        </div>
        <div class="nav-actions">
            <?php if (isset($_SESSION['id_usuario'])): ?>
                <a href="<?= SITE_URL ?>/pages/cliente/mis-reservas.php" class="btn-nav-outline">Mis reservas</a>
                <a href="<?= SITE_URL ?>/pages/logout.php" class="btn-nav-outline">Salir</a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/pages/login.php" class="btn-nav-outline">Iniciar sesión</a>
                <a href="<?= SITE_URL ?>/pages/registro.php" class="btn-nav-gold">Registrarse</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if ($errorMsg): ?>
<div class="container" style="padding-top:calc(var(--navbar-h) + 1rem);">
    <div class="alert alert-danger"><?= $errorMsg ?></div>
</div>
<?php endif; ?>

<!-- Slider -->
<div style="padding-top:<?= $errorMsg ? '0.5rem' : 'var(--navbar-h)' ?>;">
    <div class="container" style="padding-top:1.5rem;">

        <?php if (!empty($fotos)): ?>
        <div class="slider-wrap" id="sliderWrap">
            <div class="slider-track" id="sliderTrack">
                <?php foreach ($fotos as $foto): ?>
                <div class="slider-slide" onclick="abrirModal('<?= UPLOAD_URL ?>hoteles/<?= $id ?>/<?= htmlspecialchars($foto['url_foto']) ?>')">
                    <img src="<?= UPLOAD_URL ?>hoteles/<?= $id ?>/<?= htmlspecialchars($foto['url_foto']) ?>"
                         alt="<?= htmlspecialchars($hotel['nombre']) ?>">
                    <div class="slide-overlay"></div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($totalFotos > 1): ?>
            <button class="slider-btn prev" onclick="event.stopPropagation();moverSlider(-1)">&#8249;</button>
            <button class="slider-btn next" onclick="event.stopPropagation();moverSlider(1)">&#8250;</button>
            <div class="slider-dots" id="sliderDots">
                <?php for ($i = 0; $i < min($totalFotos, 10); $i++): ?>
                <button class="slider-dot <?= $i === 0 ? 'active' : '' ?>"
                        onclick="event.stopPropagation();irAFoto(<?= $i ?>)"></button>
                <?php endfor; ?>
            </div>
            <div class="slider-counter" id="sliderCounter">1 / <?= $totalFotos ?></div>
            <?php endif; ?>
        </div>

        <?php if ($totalFotos > 1): ?>
        <div class="slider-thumbs" id="sliderThumbs">
            <?php foreach ($fotos as $i => $foto): ?>
            <div class="slider-thumb <?= $i === 0 ? 'active' : '' ?>" onclick="irAFoto(<?= $i ?>)">
                <img src="<?= UPLOAD_URL ?>hoteles/<?= $id ?>/<?= htmlspecialchars($foto['url_foto']) ?>" alt="Foto <?= $i + 1 ?>">
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div style="height:460px;background:linear-gradient(135deg,var(--ocean-deep),var(--ocean-bright));border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;">
            <span style="font-size:5rem;">🏨</span>
        </div>
        <?php endif; ?>

    </div>
</div>


<div class="container" style="padding-bottom:4rem;">
    <div class="detail-layout">

        <div>
            <div style="margin:1.5rem 0;">
                <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:0.5rem;">
                    <span style="color:var(--gold);font-size:1.1rem;"><?= str_repeat('★', $hotel['estrellas']) ?><?= str_repeat('☆', 5 - $hotel['estrellas']) ?></span>
                    <span class="badge badge-info"><?= htmlspecialchars($hotel['sector'] ?? $hotel['ciudad']) ?></span>
                    <span class="badge badge-success">Disponible</span>
                </div>
                <h1 style="font-size:2rem;margin-bottom:0.5rem;"><?= htmlspecialchars($hotel['nombre']) ?></h1>
                <div style="display:flex;align-items:center;gap:1rem;color:var(--text-secondary);font-size:0.88rem;flex-wrap:wrap;">
                    <span>📍 <?= htmlspecialchars($hotel['direccion']) ?></span>
                    <?php if ($hotel['telefono']): ?>
                    <span>📞 <?= htmlspecialchars($hotel['telefono']) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($hotel['total_resenas'] > 0): ?>
                <div style="display:flex;align-items:center;gap:8px;margin-top:0.75rem;">
                    <span style="color:var(--gold);font-size:1.1rem;">★</span>
                    <strong><?= number_format($hotel['puntuacion_promedio'], 1) ?></strong>
                    <span style="color:var(--text-secondary);font-size:0.85rem;">(<?= $hotel['total_resenas'] ?> reseñas)</span>
                </div>
                <?php endif; ?>
            </div>

            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header"><h3>Sobre el hotel</h3></div>
                <div class="card-body">
                    <p style="color:var(--text-secondary);line-height:1.8;"><?= nl2br(htmlspecialchars($hotel['descripcion'])) ?></p>
                </div>
            </div>

            <?php if (!empty($hotel['servicios'])): ?>
            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header"><h3>Servicios y amenidades</h3></div>
                <div class="card-body">
                    <?php foreach ($hotel['servicios'] as $s): ?>
                        <span class="servicio-chip">✓ <?= htmlspecialchars($s['nombre']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($habitacionesDisp)): ?>
            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header">
                    <h3>Habitaciones disponibles</h3>
                    <small style="color:var(--text-secondary);">
                        <?= date('d/m/Y', strtotime($entrada)) ?> → <?= date('d/m/Y', strtotime($salida)) ?>
                    </small>
                </div>
                <div class="card-body">
                    <?php foreach ($habitacionesDisp as $hab): ?>
                    <div class="hab-card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                            <div>
                                <h4><?= htmlspecialchars($hab['tipo_nombre']) ?></h4>
                                <p style="font-size:0.85rem;color:var(--text-secondary);margin:0.3rem 0;">
                                    👥 Hasta <?= $hab['capacidad'] ?> personas &nbsp;·&nbsp;
                                    🛏️ Hab. <?= htmlspecialchars($hab['numero']) ?> &nbsp;·&nbsp;
                                    🏢 Piso <?= $hab['piso'] ?>
                                </p>
                                <?php if ($hab['tipo_descripcion']): ?>
                                <p style="font-size:0.83rem;color:var(--text-secondary);"><?= htmlspecialchars($hab['tipo_descripcion']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:1.4rem;font-weight:600;color:var(--ocean-deep);">$<?= number_format($hab['precio_base'], 2) ?></div>
                                <div style="font-size:0.78rem;color:var(--text-secondary);">por noche</div>
                                <button class="btn btn-primary btn-sm" style="margin-top:0.5rem;"
                                        onclick="seleccionarHabitacion(<?= $hab['id_habitacion'] ?>, '<?= htmlspecialchars($hab['tipo_nombre']) ?>', <?= $hab['precio_base'] ?>)">
                                    Reservar
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($resenas)): ?>
            <div class="card">
                <div class="card-header"><h3>Reseñas de huéspedes</h3></div>
                <div class="card-body">
                    <div class="reviews-grid">
                        <?php foreach ($resenas as $r): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="review-avatar"><?= strtoupper(substr($r['nombre'], 0, 1)) ?></div>
                                <div class="review-meta">
                                    <strong><?= htmlspecialchars($r['nombre'] . ' ' . $r['apellido']) ?></strong>
                                    <span><?= date('d/m/Y', strtotime($r['fecha_resena'])) ?></span>
                                </div>
                            </div>
                            <div class="review-stars"><?= str_repeat('★', $r['puntuacion']) ?><?= str_repeat('☆', 5 - $r['puntuacion']) ?></div>
                            <?php if ($r['titulo']): ?><strong style="font-size:0.88rem;"><?= htmlspecialchars($r['titulo']) ?></strong><?php endif; ?>
                            <p class="review-text"><?= htmlspecialchars($r['comentario']) ?></p>
                            <?php if ($r['respuesta_hotel']): ?>
                            <div style="background:var(--ocean-pale);border-left:3px solid var(--ocean-bright);padding:0.6rem 0.75rem;border-radius:0 var(--radius-sm) var(--radius-sm) 0;margin-top:0.75rem;font-size:0.82rem;">
                                <strong style="color:var(--ocean-bright);">OceanTravel:</strong>
                                <span style="color:var(--text-secondary);"> <?= htmlspecialchars($r['respuesta_hotel']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        
        <div>
            <div class="booking-card">
                <div style="margin-bottom:1.25rem;">
                    <span style="font-size:1.6rem;font-weight:600;color:var(--ocean-deep);">
                        Desde $<?= number_format(min(array_column($hotel['habitaciones'] ?: [['precio_base'=>0]], 'precio_base')), 0) ?>
                    </span>
                    <span style="font-size:0.85rem;color:var(--text-secondary);"> / noche</span>
                </div>
                <form method="GET" action="" id="formBuscar">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="form-group">
                        <label>Fecha de entrada</label>
                        <input type="date" name="entrada" id="fechaEntrada" class="form-control"
                               value="<?= htmlspecialchars($entrada) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Fecha de salida</label>
                        <input type="date" name="salida" id="fechaSalida" class="form-control"
                               value="<?= htmlspecialchars($salida) ?>"
                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Huéspedes</label>
                        <select name="huespedes" class="form-control">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?= $i ?>" <?= $huespedes == $i ? 'selected' : '' ?>>
                                    <?= $i ?> persona<?= $i > 1 ? 's' : '' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        🔍 Ver habitaciones disponibles
                    </button>
                </form>
                <?php if ($hotel['telefono'] || $hotel['email_contacto']): ?>
                <div style="border-top:1px solid var(--gray-200);margin-top:1.25rem;padding-top:1.25rem;">
                    <p style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:0.75rem;">¿Preguntas? Contáctanos directamente:</p>
                    <?php if ($hotel['telefono']): ?>
                    <a href="tel:<?= $hotel['telefono'] ?>" style="display:flex;align-items:center;gap:8px;font-size:0.85rem;color:var(--ocean-bright);margin-bottom:0.4rem;">
                        📞 <?= htmlspecialchars($hotel['telefono']) ?>
                    </a>
                    <?php endif; ?>
                    <?php if ($hotel['email_contacto']): ?>
                    <a href="mailto:<?= $hotel['email_contacto'] ?>" style="display:flex;align-items:center;gap:8px;font-size:0.85rem;color:var(--ocean-bright);">
                        ✉️ <?= htmlspecialchars($hotel['email_contacto']) ?>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>


<div id="modalFoto" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.93);z-index:9999;align-items:center;justify-content:center;">
    <img id="modalFotoImg" src="" style="max-width:92%;max-height:92vh;border-radius:var(--radius-md);" onclick="event.stopPropagation()">
    <button onclick="document.getElementById('modalFoto').style.display='none'"
            style="position:fixed;top:1.5rem;right:1.5rem;background:rgba(255,255,255,0.15);border:none;color:white;font-size:1.4rem;width:42px;height:42px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;">✕</button>
    <div style="position:fixed;inset:0;z-index:-1;" onclick="document.getElementById('modalFoto').style.display='none'"></div>
</div>

<script>
let sliderActual = 0;
const totalSlides = <?= $totalFotos ?>;

function moverSlider(dir) {
    sliderActual = (sliderActual + dir + totalSlides) % totalSlides;
    actualizarSlider();
}

function irAFoto(i) {
    sliderActual = i;
    actualizarSlider();
}

function actualizarSlider() {
    document.getElementById('sliderTrack').style.transform = `translateX(-${sliderActual * 100}%)`;
    document.querySelectorAll('.slider-dot').forEach((d, i) => d.classList.toggle('active', i === sliderActual));
    document.querySelectorAll('.slider-thumb').forEach((t, i) => t.classList.toggle('active', i === sliderActual));
    const counter = document.getElementById('sliderCounter');
    if (counter) counter.textContent = `${sliderActual + 1} / ${totalSlides}`;
    const thumb = document.querySelectorAll('.slider-thumb')[sliderActual];
    if (thumb) thumb.scrollIntoView({ behavior:'smooth', block:'nearest', inline:'center' });
}


let touchX = 0;
const sw = document.getElementById('sliderWrap');
if (sw) {
    sw.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; });
    sw.addEventListener('touchend',   e => {
        const d = touchX - e.changedTouches[0].clientX;
        if (Math.abs(d) > 50) moverSlider(d > 0 ? 1 : -1);
    });
}

// Teclado
document.addEventListener('keydown', e => {
    if (e.key === 'ArrowLeft')  moverSlider(-1);
    if (e.key === 'ArrowRight') moverSlider(1);
    if (e.key === 'Escape') document.getElementById('modalFoto').style.display = 'none';
});

function abrirModal(src) {
    document.getElementById('modalFotoImg').src = src;
    document.getElementById('modalFoto').style.display = 'flex';
}

document.getElementById('fechaEntrada').addEventListener('change', function() {
    const s = document.getElementById('fechaSalida');
    if (this.value) {
        const m = new Date(this.value);
        m.setDate(m.getDate() + 1);
        s.min = m.toISOString().split('T')[0];
        if (s.value && s.value <= this.value) s.value = m.toISOString().split('T')[0];
    }
});

document.getElementById('formBuscar').addEventListener('submit', function(e) {
    const en = document.getElementById('fechaEntrada').value;
    const sa = document.getElementById('fechaSalida').value;
    if (en && sa && sa <= en) { e.preventDefault(); alert('⚠️ La fecha de salida debe ser posterior a la fecha de entrada.'); }
});

function seleccionarHabitacion(id, nombre, precio) {
    <?php if (!isset($_SESSION['id_usuario'])): ?>
        if (confirm('Necesitas iniciar sesión para hacer una reserva. ¿Ir al login?')) {
            window.location.href = '<?= SITE_URL ?>/pages/login.php';
        }
        return;
    <?php endif; ?>
    const en = document.getElementById('fechaEntrada').value;
    const sa = document.getElementById('fechaSalida').value;
    if (!en || !sa) { alert('⚠️ Por favor selecciona las fechas primero.'); return; }
    if (sa <= en)   { alert('⚠️ La fecha de salida debe ser posterior a la fecha de entrada.'); return; }
    window.location.href = `<?= SITE_URL ?>/pages/cliente/reservar.php?id_habitacion=${id}&entrada=${en}&salida=${sa}`;
}
</script>
</body>
</html>