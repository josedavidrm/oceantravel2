<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/autoloader.php';

session_start();
Usuario::verificarSesion('admin');

$db   = Database::getInstance()->getConnection();
$mes  = (int)($_GET['mes']  ?? date('m'));
$anio = (int)($_GET['anio'] ?? date('Y'));

if ($mes < 1 || $mes > 12) $mes  = (int)date('m');
if ($anio < 2020 || $anio > 2030) $anio = (int)date('Y');

$meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
          'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$mesNombre = $meses[$mes];

// Hoteles más reservados
$stmtH = $db->prepare("
    SELECT h.nombre, h.sector, h.estrellas,
           COUNT(r.id_reserva) AS total_reservas,
           COALESCE(SUM(r.precio_total),0) AS ingresos_hotel,
           COUNT(CASE WHEN r.estado='confirmada' THEN 1 END) AS confirmadas,
           COUNT(CASE WHEN r.estado='completada' THEN 1 END) AS completadas,
           COUNT(CASE WHEN r.estado='cancelada'  THEN 1 END) AS canceladas
    FROM hoteles h
    LEFT JOIN habitaciones hab ON hab.id_hotel = h.id_hotel
    LEFT JOIN reservas r ON r.id_habitacion = hab.id_habitacion
        AND MONTH(r.fecha_entrada)=? AND YEAR(r.fecha_entrada)=?
    GROUP BY h.id_hotel ORDER BY total_reservas DESC
");
$stmtH->execute([$mes, $anio]);
$reporteHoteles = $stmtH->fetchAll();

// Ingresos del mes
$stmtI = $db->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN r.estado IN ('confirmada','completada') THEN r.precio_total END),0) AS ingresos_totales,
        COUNT(CASE WHEN r.estado IN ('confirmada','completada') THEN 1 END) AS reservas_pagadas,
        COUNT(CASE WHEN r.estado='pendiente'  THEN 1 END) AS reservas_pendientes,
        COUNT(CASE WHEN r.estado='cancelada'  THEN 1 END) AS reservas_canceladas,
        COUNT(r.id_reserva) AS total_reservas,
        COALESCE(AVG(CASE WHEN r.estado IN ('confirmada','completada') THEN r.precio_total END),0) AS ticket_promedio
    FROM reservas r WHERE MONTH(r.fecha_entrada)=? AND YEAR(r.fecha_entrada)=?
");
$stmtI->execute([$mes, $anio]);
$ingresos = $stmtI->fetch();

// Métodos de pago
$stmtM = $db->prepare("
    SELECT 
        CASE WHEN p.metodo_pago IN ('pago_movil','pago_movil_c2p')
             THEN 'pago_movil_c2p'
             ELSE p.metodo_pago END AS metodo_pago,
        COUNT(*) AS cantidad, 
        COALESCE(SUM(p.monto),0) AS total
    FROM pagos p
    INNER JOIN reservas r ON r.id_reserva=p.id_reserva
    WHERE p.estado_pago='completado'
      AND MONTH(r.fecha_entrada)=? AND YEAR(r.fecha_entrada)=?
    GROUP BY CASE WHEN p.metodo_pago IN ('pago_movil','pago_movil_c2p')
                  THEN 'pago_movil_c2p'
                  ELSE p.metodo_pago END
    ORDER BY total DESC
");
$stmtM->execute([$mes, $anio]);
$metodosPago = $stmtM->fetchAll();


$ultimos6 = [];
for ($i = 5; $i >= 0; $i--) {
    $m = (int)date('m', strtotime("-$i months"));
    $a = (int)date('Y', strtotime("-$i months"));
    $s = $db->prepare("SELECT COALESCE(SUM(precio_total),0) FROM reservas WHERE estado IN ('confirmada','completada') AND MONTH(fecha_entrada)=? AND YEAR(fecha_entrada)=?");
    $s->execute([$m, $a]);
    $ultimos6[] = ['mes' => ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'][$m], 'anio' => $a, 'total' => (float)$s->fetchColumn(), 'm' => $m];
}
$maxBar = max(array_column($ultimos6, 'total')) ?: 1;

$nombreMetodo = [
    'transferencia'   => 'Transferencia',
    'pago_movil'      => 'Pago móvil C2P',
    'pago_movil_c2p'  => 'Pago móvil C2P',
    'tarjeta_credito' => 'T. Crédito',
    'tarjeta_debito'  => 'T. Débito',
    'efectivo'        => 'Efectivo',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes — OceanTravel Admin</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
    <style>
        .bar-wrap { display:flex; align-items:flex-end; gap:10px; height:160px; padding-bottom:8px; }
        .bar-col  { display:flex; flex-direction:column; align-items:center; flex:1; height:100%; justify-content:flex-end; gap:4px; }
        .bar      { width:100%; border-radius:5px 5px 0 0; background:linear-gradient(180deg,var(--ocean-light),var(--ocean-bright)); min-height:3px; }
        .bar-col.act .bar { background:linear-gradient(180deg,var(--gold-light),var(--gold)); }
        .bar-lbl  { font-size:0.68rem; color:var(--text-secondary); }
        .bar-val  { font-size:0.65rem; color:var(--ocean-bright); font-weight:600; }
        .bar-col.act .bar-val { color:var(--gold-dark); }
        .prog { height:6px; border-radius:3px; background:var(--gray-200); overflow:hidden; flex:1; }
        .prog-fill { height:100%; border-radius:3px; background:linear-gradient(90deg,var(--ocean-bright),var(--ocean-light)); }
        .rank-n { width:26px; height:26px; border-radius:50%; background:var(--ocean-pale); color:var(--ocean-bright); font-size:0.78rem; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .rank-n.g { background:rgba(201,169,110,0.2); color:var(--gold-dark); }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-topbar">
            <span class="topbar-title">Reportes</span>
        </div>
        <div class="admin-content">

            <!-- Filtro -->
            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-body">
                    <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                        <div class="form-group" style="margin:0;">
                            <label>Mes</label>
                            <select name="mes" class="form-control">
                                <?php for ($m=1;$m<=12;$m++): ?>
                                <option value="<?= $m ?>" <?= $m===$mes?'selected':'' ?>><?= $meses[$m] ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Año</label>
                            <select name="anio" class="form-control">
                                <?php for ($a=2024;$a<=2027;$a++): ?>
                                <option value="<?= $a ?>" <?= $a===$anio?'selected':'' ?>><?= $a ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">🔍 Generar reporte</button>
                        <span style="font-size:0.85rem;color:var(--text-secondary);align-self:center;">
                            Mostrando: <strong><?= $mesNombre ?> <?= $anio ?></strong>
                        </span>
                    </form>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid" style="margin-bottom:1.5rem;">
                <div class="stat-card"><div class="stat-icon green">💰</div><div class="stat-info"><strong>$<?= number_format($ingresos['ingresos_totales'],2) ?></strong><span>Ingresos del mes</span></div></div>
                <div class="stat-card"><div class="stat-icon blue">📋</div><div class="stat-info"><strong><?= $ingresos['total_reservas'] ?></strong><span>Reservas totales</span></div></div>
                <div class="stat-card"><div class="stat-icon gold">✅</div><div class="stat-info"><strong><?= $ingresos['reservas_pagadas'] ?></strong><span>Confirmadas</span></div></div>
                <div class="stat-card"><div class="stat-icon green">📊</div><div class="stat-info"><strong>$<?= number_format($ingresos['ticket_promedio'],2) ?></strong><span>Ticket promedio</span></div></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

                <!-- Gráfica -->
                <div class="card">
                    <div class="card-header"><h3>Ingresos últimos 6 meses</h3></div>
                    <div class="card-body">
                        <div class="bar-wrap">
                            <?php foreach ($ultimos6 as $p):
                                $h = $maxBar > 0 ? round(($p['total']/$maxBar)*150) : 3;
                                $act = $p['m']===$mes && $p['anio']===$anio;
                            ?>
                            <div class="bar-col <?= $act?'act':'' ?>">
                                <div class="bar-val">$<?= number_format($p['total'],0) ?></div>
                                <div class="bar" style="height:<?= max($h,3) ?>px"></div>
                                <div class="bar-lbl"><?= $p['mes'] ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Métodos de pago -->
                <div class="card">
                    <div class="card-header"><h3>Métodos de pago</h3></div>
                    <div class="card-body">
                        <?php if (empty($metodosPago)): ?>
                        <p style="color:var(--text-secondary);text-align:center;padding:2rem 0;">Sin pagos este mes.</p>
                        <?php else:
                            $maxM = max(array_column($metodosPago,'total')) ?: 1; ?>
                        <?php foreach ($metodosPago as $mp): ?>
                        <div style="margin-bottom:1rem;">
                            <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px;">
                                <span><?= $nombreMetodo[$mp['metodo_pago']] ?? $mp['metodo_pago'] ?></span>
                                <strong>$<?= number_format($mp['total'],2) ?> <span style="color:var(--text-secondary);font-weight:400;">(<?= $mp['cantidad'] ?>)</span></strong>
                            </div>
                            <div class="prog"><div class="prog-fill" style="width:<?= round(($mp['total']/$maxM)*100) ?>%"></div></div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <!-- Hoteles más reservados -->
            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header"><h3>Hoteles más reservados — <?= $mesNombre ?> <?= $anio ?></h3></div>
                <div class="card-body">
                    <?php
                    $maxR = max(array_column($reporteHoteles,'total_reservas')) ?: 1;
                    if ($maxR === 0): ?>
                    <p style="text-align:center;color:var(--text-secondary);padding:2rem;">No hay reservas en este período.</p>
                    <?php else: ?>
                    <?php foreach ($reporteHoteles as $i => $h): ?>
                    <div style="display:flex;align-items:center;gap:12px;padding:0.85rem 0;border-bottom:1px solid var(--gray-200);">
                        <div class="rank-n <?= $i===0?'g':'' ?>"><?= $i+1 ?></div>
                        <div style="flex:1;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <div>
                                    <strong style="font-size:0.9rem;"><?= htmlspecialchars($h['nombre']) ?></strong>
                                    <span style="font-size:0.76rem;color:var(--text-secondary);margin-left:6px;"><?= htmlspecialchars($h['sector']??'') ?></span>
                                    <span style="color:var(--gold);font-size:0.72rem;margin-left:4px;"><?= str_repeat('★',$h['estrellas']) ?></span>
                                </div>
                                <div style="text-align:right;">
                                    <strong style="color:var(--success);font-size:0.88rem;">$<?= number_format($h['ingresos_hotel'],2) ?></strong><br>
                                    <span style="font-size:0.72rem;color:var(--text-secondary);"><?= $h['total_reservas'] ?> reservas</span>
                                </div>
                            </div>
                            <div class="prog"><div class="prog-fill" style="width:<?= $h['total_reservas']>0?round(($h['total_reservas']/$maxR)*100):0 ?>%"></div></div>
                            <div style="display:flex;gap:6px;margin-top:5px;">
                                <span class="badge badge-success" style="font-size:0.65rem;">✅ <?= $h['confirmadas'] ?></span>
                                <span class="badge badge-info"    style="font-size:0.65rem;">🏁 <?= $h['completadas'] ?></span>
                                <span class="badge badge-danger"  style="font-size:0.65rem;">❌ <?= $h['canceladas'] ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Resumen ingresos -->
            <div class="card">
                <div class="card-header"><h3>Resumen de ingresos — <?= $mesNombre ?> <?= $anio ?></h3></div>
                <div class="card-body">
                    <?php if (!$ingresos['ingresos_totales']): ?>
                    <p style="text-align:center;color:var(--text-secondary);padding:2rem;">No hay reservas confirmadas en este período.</p>
                    <?php else: ?>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1.25rem;">
                        <div style="text-align:center;padding:1.25rem;background:var(--ocean-pale);border-radius:var(--radius-md);">
                            <div style="font-size:1.6rem;font-weight:600;color:var(--ocean-bright);">$<?= number_format($ingresos['ingresos_totales'],2) ?></div>
                            <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Total ingresos</div>
                        </div>
                        <div style="text-align:center;padding:1.25rem;background:rgba(46,160,100,0.08);border-radius:var(--radius-md);">
                            <div style="font-size:1.6rem;font-weight:600;color:var(--success);"><?= $ingresos['reservas_pagadas'] ?></div>
                            <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Reservas pagadas</div>
                        </div>
                        <div style="text-align:center;padding:1.25rem;background:rgba(240,165,0,0.08);border-radius:var(--radius-md);">
                            <div style="font-size:1.6rem;font-weight:600;color:var(--warning);"><?= $ingresos['reservas_pendientes'] ?></div>
                            <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Pendientes de pago</div>
                        </div>
                        <div style="text-align:center;padding:1.25rem;background:rgba(201,169,110,0.1);border-radius:var(--radius-md);">
                            <div style="font-size:1.6rem;font-weight:600;color:var(--gold-dark);">$<?= number_format($ingresos['ticket_promedio'],2) ?></div>
                            <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Ticket promedio</div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>
</body>
</html>