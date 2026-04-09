<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/autoloader.php';

session_start();
Usuario::verificarSesion('empleado');

$db            = Database::getInstance()->getConnection();
$habitacionObj = new Habitacion();

$stmt = $db->prepare("SELECT id_hotel FROM empleados_hotel WHERE id_usuario = ? AND activo = 1 LIMIT 1");
$stmt->execute([$_SESSION['id_usuario']]);
$asignacion = $stmt->fetch();
if (!$asignacion) { header('Location: ' . SITE_URL . '/pages/acceso-denegado.php'); exit; }

$idHotel = $asignacion['id_hotel'];


if (isset($_GET['id']) && isset($_GET['estado'])) {
    $habitacionObj->cambiarEstado((int)$_GET['id'], $_GET['estado']);
    header('Location: ' . SITE_URL . '/pages/empleado/habitaciones.php?updated=1');
    exit;
}

$habitaciones = $habitacionObj->listarPorHotel($idHotel);
$resumen      = $habitacionObj->getResumenEstados($idHotel);


$stmtInc = $db->prepare("
    SELECT id_habitacion, COUNT(*) AS total, MAX(prioridad) AS prioridad_max
    FROM incidencias
    WHERE id_hotel = ? AND estado IN ('abierta','en_proceso') AND id_habitacion IS NOT NULL
    GROUP BY id_habitacion
");
$stmtInc->execute([$idHotel]);
$incPorHab = [];
foreach ($stmtInc->fetchAll() as $inc) {
    $incPorHab[$inc['id_habitacion']] = $inc;
}


$stmtDet = $db->prepare("
    SELECT i.*, hab.numero AS num_hab
    FROM incidencias i
    LEFT JOIN habitaciones hab ON hab.id_habitacion = i.id_habitacion
    WHERE i.id_hotel = ? AND i.estado IN ('abierta','en_proceso')
    ORDER BY FIELD(i.prioridad,'alta','media','baja'), i.fecha_reporte DESC
");
$stmtDet->execute([$idHotel]);
$incDetalle = $stmtDet->fetchAll();

$totalInc = count($incPorHab);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habitaciones — Panel Empleado</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
    <style>
        .room-item { position:relative; }
        .inc-badge {
            position:absolute; top:-7px; right:-7px;
            width:20px; height:20px; border-radius:50%;
            font-size:0.65rem; font-weight:700;
            display:flex; align-items:center; justify-content:center;
            border:2px solid white; z-index:2; color:white;
        }
        .inc-badge.alta  { background:var(--danger); }
        .inc-badge.media { background:var(--warning); color:var(--ocean-deep); }
        .inc-badge.baja  { background:var(--ocean-bright); }
        .room-item.con-inc { outline:2px solid var(--danger); outline-offset:2px; }
        .room-item.con-inc.media { outline-color:var(--warning); }
        .room-item.con-inc.baja  { outline-color:var(--ocean-bright); }
        .inc-lista { max-height:420px; overflow-y:auto; }
        .inc-row { padding:0.85rem 1rem; border-bottom:1px solid var(--gray-200); }
        .inc-row:last-child { border-bottom:none; }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/includes/sidebar-empleado.php'; ?>
    <div class="admin-main">
        <div class="admin-topbar">
            <span class="topbar-title">Estado de habitaciones</span>
        </div>
        <div class="admin-content">

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success">✅ Estado actualizado.</div>
            <?php endif; ?>

           
            <div class="stats-grid" style="margin-bottom:1.5rem;">
                <div class="stat-card"><div class="stat-icon green">✅</div><div class="stat-info"><strong><?= $resumen['libre'] ?></strong><span>Libres</span></div></div>
                <div class="stat-card"><div class="stat-icon red">🔴</div><div class="stat-info"><strong><?= $resumen['ocupada'] ?></strong><span>Ocupadas</span></div></div>
                <div class="stat-card"><div class="stat-icon amber">🧹</div><div class="stat-info"><strong><?= $resumen['limpieza'] ?></strong><span>Limpieza</span></div></div>
                <div class="stat-card"><div class="stat-icon gray">🔧</div><div class="stat-info"><strong><?= $resumen['mantenimiento'] ?></strong><span>Mantenimiento</span></div></div>
                <div class="stat-card">
                    <div class="stat-info"><strong><?= $totalInc ?></strong><span>Con incidencias</span></div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 300px;gap:1.5rem;">

                
                <div class="card">
                    <div class="card-header">
                        <h3>Todas las habitaciones</h3>
                        <?php if ($totalInc > 0): ?>
                        <span class="badge badge-danger">⚠️ <?= $totalInc ?> con incidencia</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="room-status-grid">
                            <?php foreach ($habitaciones as $hab): ?>
                            <?php
                                $inc = $incPorHab[$hab['id_habitacion']] ?? null;
                                $prio = $inc['prioridad_max'] ?? '';
                            ?>
                            <div class="room-item <?= $hab['estado'] ?> <?= $inc ? 'con-inc ' . $prio : '' ?>"
                                 onclick="cambiarEstado(<?= $hab['id_habitacion'] ?>, '<?= $hab['estado'] ?>')">
                                <?php if ($inc): ?>
                                <div class="inc-badge <?= $prio ?>" title="<?= $inc['total'] ?> incidencia(s) abiertas">
                                    <?= $inc['total'] ?>
                                </div>
                                <?php endif; ?>
                                <div class="room-number"><?= htmlspecialchars($hab['numero']) ?></div>
                                <div class="room-type"><?= htmlspecialchars(substr($hab['tipo_nombre'], 0, 12)) ?></div>
                                <div class="room-status-dot"></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                       
                        <div style="display:flex;gap:1.5rem;margin-top:1.5rem;flex-wrap:wrap;font-size:0.82rem;">
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:12px;height:12px;border-radius:50%;background:var(--success);display:inline-block;"></span> Libre</span>
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:12px;height:12px;border-radius:50%;background:var(--danger);display:inline-block;"></span> Ocupada</span>
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:12px;height:12px;border-radius:50%;background:var(--warning);display:inline-block;"></span> Limpieza</span>
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:12px;height:12px;border-radius:50%;background:var(--gray-400);display:inline-block;"></span> Mantenimiento</span>
                            <span style="display:flex;align-items:center;gap:6px;">
                                <span style="width:12px;height:12px;border-radius:50%;background:var(--danger);display:inline-block;"></span>
                                ⚠️ Con incidencia
                            </span>
                        </div>
                    </div>
                </div>

                
                <div class="card">
                    <div class="card-header">
                        <h3>Incidencias activas</h3>
                        <a href="<?= SITE_URL ?>/pages/empleado/incidencias.php" class="btn btn-sm btn-outline">+ Nueva</a>
                    </div>
                    <?php if (empty($incDetalle)): ?>
                    <div class="card-body" style="text-align:center;color:var(--text-secondary);padding:2rem;">
                        <div style="font-size:2rem;margin-bottom:0.5rem;">✅</div>
                        <p style="font-size:0.88rem;">No hay incidencias activas.</p>
                    </div>
                    <?php else: ?>
                    <div class="inc-lista">
                        <?php foreach ($incDetalle as $inc): ?>
                        <div class="inc-row">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.3rem;">
                                <div style="display:flex;gap:4px;">
                                    <span class="badge <?= $inc['prioridad'] === 'alta' ? 'badge-danger' : ($inc['prioridad'] === 'media' ? 'badge-warning' : 'badge-info') ?>">
                                        <?= ucfirst($inc['prioridad']) ?>
                                    </span>
                                    <?php if ($inc['num_hab']): ?>
                                    <span class="badge badge-info">Hab. <?= htmlspecialchars($inc['num_hab']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <small style="color:var(--text-secondary);font-size:0.7rem;">
                                    <?= date('d/m H:i', strtotime($inc['fecha_reporte'])) ?>
                                </small>
                            </div>
                            <p style="font-size:0.82rem;font-weight:500;margin-bottom:0.2rem;">
                                <?= ucfirst(str_replace('_',' ',$inc['tipo'])) ?>
                            </p>
                            <p style="font-size:0.76rem;color:var(--text-secondary);">
                                <?= htmlspecialchars(mb_substr($inc['descripcion'], 0, 65)) ?>...
                            </p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>


<div id="modalEstado" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:var(--white);border-radius:var(--radius-md);padding:2rem;width:100%;max-width:380px;margin:1rem;">
        <h3 style="margin-bottom:1.5rem;font-family:'Poppins',sans-serif;">Cambiar estado</h3>
        <div style="display:flex;flex-direction:column;gap:0.75rem;">
            <button onclick="confirmarEstado('libre')"         class="btn btn-outline" style="border-color:var(--success);color:var(--success);">✅ Libre</button>
            <button onclick="confirmarEstado('ocupada')"       class="btn btn-outline" style="border-color:var(--danger);color:var(--danger);">🔴 Ocupada</button>
            <button onclick="confirmarEstado('limpieza')"      class="btn btn-outline" style="border-color:var(--warning);color:var(--warning);">🧹 Limpieza</button>
            <button onclick="confirmarEstado('mantenimiento')" class="btn btn-outline">🔧 Mantenimiento</button>
            <button onclick="document.getElementById('modalEstado').style.display='none'" class="btn btn-outline">Cancelar</button>
        </div>
    </div>
</div>

<script>
let habSeleccionada = null;
function cambiarEstado(id, estadoActual) {
    habSeleccionada = id;
    document.getElementById('modalEstado').style.display = 'flex';
}
function confirmarEstado(nuevoEstado) {
    if (habSeleccionada) {
        window.location.href = `<?= SITE_URL ?>/pages/empleado/habitaciones.php?id=${habSeleccionada}&estado=${nuevoEstado}`;
    }
}
</script>
</body>
</html>