<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/autoloader.php';

session_start();
Usuario::verificarSesion('empleado');

$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("SELECT id_hotel FROM empleados_hotel WHERE id_usuario = ? AND activo = 1 LIMIT 1");
$stmt->execute([$_SESSION['id_usuario']]);
$asignacion = $stmt->fetch();
if (!$asignacion) { header('Location: ' . SITE_URL . '/pages/acceso-denegado.php'); exit; }

$idHotel = $asignacion['id_hotel'];
$error   = '';
$success = '';


if (isset($_GET['resolver']) && is_numeric($_GET['resolver'])) {
    $db->prepare("UPDATE incidencias SET estado = 'resuelta' WHERE id_incidencia = ? AND id_hotel = ?")
       ->execute([(int)$_GET['resolver'], $idHotel]);
    header('Location: ' . SITE_URL . '/pages/empleado/incidencias.php?success=resuelta');
    exit;
}
if (isset($_GET['en_proceso']) && is_numeric($_GET['en_proceso'])) {
    $db->prepare("UPDATE incidencias SET estado = 'en_proceso' WHERE id_incidencia = ? AND id_hotel = ?")
       ->execute([(int)$_GET['en_proceso'], $idHotel]);
    header('Location: ' . SITE_URL . '/pages/empleado/incidencias.php?success=proceso');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("
        INSERT INTO incidencias (id_hotel, id_habitacion, id_usuario, tipo, descripcion, prioridad, estado)
        VALUES (?, ?, ?, ?, ?, ?, 'abierta')
    ");
    $stmt->execute([
        $idHotel,
        !empty($_POST['id_habitacion']) ? (int)$_POST['id_habitacion'] : null,
        $_SESSION['id_usuario'],
        $_POST['tipo']        ?? 'otro',
        $_POST['descripcion'] ?? '',
        $_POST['prioridad']   ?? 'media',
    ]);
    $success = '✅ Incidencia reportada exitosamente.';
}

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'resuelta') $success = '✅ Incidencia marcada como resuelta.';
    if ($_GET['success'] === 'proceso')  $success = '🔄 Incidencia marcada como en proceso.';
}


$habitaciones = $db->prepare("SELECT id_habitacion, numero, piso FROM habitaciones WHERE id_hotel = ? ORDER BY piso, numero");
$habitaciones->execute([$idHotel]);
$habitaciones = $habitaciones->fetchAll();


$stmt = $db->prepare("
    SELECT i.*, hab.numero AS num_hab, u.nombre AS empleado
    FROM incidencias i
    LEFT JOIN habitaciones hab ON hab.id_habitacion = i.id_habitacion
    INNER JOIN usuarios u ON u.id_usuario = i.id_usuario
    WHERE i.id_hotel = ?
    ORDER BY FIELD(i.estado,'abierta','en_proceso','resuelta'), FIELD(i.prioridad,'alta','media','baja'), i.fecha_reporte DESC
    LIMIT 30
");
$stmt->execute([$idHotel]);
$incidencias = $stmt->fetchAll();

$prioridadBadge = ['baja' => 'badge-info', 'media' => 'badge-warning', 'alta' => 'badge-danger'];
$estadoBadge    = ['abierta' => 'badge-danger', 'en_proceso' => 'badge-warning', 'resuelta' => 'badge-success'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incidencias — Panel Empleado</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/includes/sidebar-empleado.php'; ?>
    <div class="admin-main">
        <div class="admin-topbar">
            <span class="topbar-title">Incidencias</span>
        </div>
        <div class="admin-content">

            <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

                
                <div class="card">
                    <div class="card-header"><h3>Nueva incidencia</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label>Habitación afectada (opcional)</label>
                                <select name="id_habitacion" class="form-control">
                                    <option value="">— Área general del hotel —</option>
                                    <?php foreach ($habitaciones as $h): ?>
                                    <option value="<?= $h['id_habitacion'] ?>">Hab. <?= htmlspecialchars($h['numero']) ?> (Piso <?= $h['piso'] ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tipo de incidencia</label>
                                <select name="tipo" class="form-control">
                                    <option value="mantenimiento">🔧 Mantenimiento</option>
                                    <option value="limpieza">🧹 Limpieza</option>
                                    <option value="queja_cliente">😤 Queja de cliente</option>
                                    <option value="otro">📋 Otro</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Prioridad</label>
                                <select name="prioridad" class="form-control">
                                    <option value="baja">🟢 Baja</option>
                                    <option value="media" selected>🟡 Media</option>
                                    <option value="alta">🔴 Alta</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Descripción *</label>
                                <textarea name="descripcion" class="form-control" rows="4"
                                          placeholder="Describe el problema con detalle..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">
                                📋 Reportar incidencia
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3>Incidencias recientes</h3></div>
                    <div class="card-body" style="padding:0;max-height:600px;overflow-y:auto;">
                        <?php if (empty($incidencias)): ?>
                        <p style="text-align:center;padding:2rem;color:var(--text-secondary);">No hay incidencias registradas.</p>
                        <?php else: ?>
                        <?php foreach ($incidencias as $inc): ?>
                        <div style="padding:1rem;border-bottom:1px solid var(--gray-200);<?= $inc['estado'] === 'resuelta' ? 'opacity:0.55;' : '' ?>">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.4rem;">
                                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                    <span class="badge <?= $prioridadBadge[$inc['prioridad']] ?>"><?= ucfirst($inc['prioridad']) ?></span>
                                    <span class="badge <?= $estadoBadge[$inc['estado']] ?>"><?= ucfirst(str_replace('_',' ',$inc['estado'])) ?></span>
                                    <?php if ($inc['num_hab']): ?>
                                    <span class="badge badge-info">Hab. <?= htmlspecialchars($inc['num_hab']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <small style="color:var(--text-secondary);font-size:0.72rem;"><?= date('d/m/Y H:i', strtotime($inc['fecha_reporte'])) ?></small>
                            </div>
                            <p style="font-size:0.85rem;font-weight:500;margin-bottom:0.25rem;">
                                <?= ucfirst(str_replace('_',' ',$inc['tipo'])) ?>
                            </p>
                            <p style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:0.5rem;">
                                <?= htmlspecialchars(substr($inc['descripcion'], 0, 90)) ?>...
                            </p>

                            <?php if ($inc['estado'] === 'abierta'): ?>
                            <div style="display:flex;gap:6px;">
                                <a href="?en_proceso=<?= $inc['id_incidencia'] ?>"
                                   class="btn btn-sm btn-outline"
                                   style="border-color:var(--warning);color:var(--warning);font-size:0.75rem;"
                                   onclick="return confirm('¿Marcar como en proceso?')">
                                   🔄 En proceso
                                </a>
                                <a href="?resolver=<?= $inc['id_incidencia'] ?>"
                                   class="btn btn-sm btn-outline"
                                   style="border-color:var(--success);color:var(--success);font-size:0.75rem;"
                                   onclick="return confirm('¿Marcar como resuelta?')">
                                   ✅ Resolver
                                </a>
                            </div>
                            <?php elseif ($inc['estado'] === 'en_proceso'): ?>
                            <a href="?resolver=<?= $inc['id_incidencia'] ?>"
                               class="btn btn-sm btn-outline"
                               style="border-color:var(--success);color:var(--success);font-size:0.75rem;"
                               onclick="return confirm('¿Marcar como resuelta?')">
                               ✅ Marcar como resuelta
                            </a>
                            <?php else: ?>
                            <span style="font-size:0.75rem;color:var(--success);">✅ Resuelta</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>