<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/autoloader.php';

session_start();
Usuario::verificarSesion('cliente');

$idHabitacion = (int)($_GET['id_habitacion'] ?? 0);
$entrada      = $_GET['entrada'] ?? '';
$salida       = $_GET['salida']  ?? '';

if (!$idHabitacion || !$entrada || !$salida) {
    header('Location: ' . SITE_URL);
    exit;
}

if ($salida <= $entrada) {
    header('Location: ' . SITE_URL . '/pages/hotel.php?id=' . $idHabitacion . '&error=fechas_invalidas');
    exit;
}

$reservaObj    = new Reserva();
$habitacionObj = new Habitacion();
$hotelObj      = new Hotel();
$db            = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT h.*, th.nombre AS tipo_nombre, th.descripcion AS tipo_desc,
           th.precio_base, th.capacidad, hot.nombre AS hotel_nombre,
           hot.id_hotel, hot.sector, hot.direccion
    FROM habitaciones h
    INNER JOIN tipo_habitacion th ON th.id_tipo = h.id_tipo
    INNER JOIN hoteles hot ON hot.id_hotel = h.id_hotel
    WHERE h.id_habitacion = ?
");
$stmt->execute([$idHabitacion]);
$habitacion = $stmt->fetch();

if (!$habitacion) { header('Location: ' . SITE_URL); exit; }

if (!$reservaObj->verificarDisponibilidad($idHabitacion, $entrada, $salida)) {
    header('Location: ' . SITE_URL . '/pages/hotel.php?id=' . $habitacion['id_hotel'] . '&error=no_disponible');
    exit;
}

$calculo   = $reservaObj->calcularPrecio($idHabitacion, $entrada, $salida);
$idPromo   = null;
$promoData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aplicar_promo'])) {
    $promoResult = $reservaObj->validarPromocion($_POST['codigo_promo'] ?? '');
    if ($promoResult['success']) {
        $idPromo   = $promoResult['promocion']['id_promocion'];
        $promoData = $promoResult['promocion'];
        $calculo   = $reservaObj->calcularPrecio($idHabitacion, $entrada, $salida, $idPromo);
    }
    $promoError = $promoResult['success'] ? '' : $promoResult['message'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_reserva'])) {
    $metodo     = $_POST['metodo_pago'] ?? 'transferencia';
    $estadoPago = in_array($metodo, ['pago_movil_c2p', 'tarjeta_credito', 'tarjeta_debito']) ? 'completado' : 'pendiente';

    $result = $reservaObj->crear([
        'id_usuario'    => $_SESSION['id_usuario'],
        'id_habitacion' => $idHabitacion,
        'id_promocion'  => !empty($_POST['id_promocion']) ? (int)$_POST['id_promocion'] : null,
        'fecha_entrada' => $entrada,
        'fecha_salida'  => $salida,
        'num_huespedes' => (int)($_POST['num_huespedes'] ?? 1),
        'notas_cliente' => $_POST['notas_cliente'] ?? '',
    ]);

    if ($result['success']) {
        $db->prepare("INSERT INTO pagos (id_reserva, monto, metodo_pago, estado_pago) VALUES (?, ?, ?, ?)")
           ->execute([$result['id_reserva'], $result['precio_total'], $metodo, $estadoPago]);

        if ($estadoPago === 'completado') {
            $db->prepare("UPDATE reservas SET estado = 'confirmada' WHERE id_reserva = ?")
               ->execute([$result['id_reserva']]);
        }

        header('Location: ' . SITE_URL . '/pages/cliente/confirmacion.php?id=' . $result['id_reserva']);
        exit;
    } else {
        $errorReserva = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar — <?= htmlspecialchars($habitacion['tipo_nombre']) ?> | OceanTravel</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
    <style>
        .metodo-label {
            display:flex; align-items:center; gap:10px;
            padding:0.75rem; border:1.5px solid var(--gray-200);
            border-radius:var(--radius-sm); margin-bottom:0.5rem;
            cursor:pointer; transition:all 0.2s;
        }
        .metodo-label:hover { border-color:var(--ocean-light); background:var(--ocean-pale); }
        .metodo-label.selected { border-color:var(--ocean-bright); background:var(--ocean-pale); }
        .pago-form {
            display:none; margin-top:0.5rem; margin-bottom:0.75rem;
            background:#f8fafc; border:1px solid var(--gray-200);
            border-radius:var(--radius-md); padding:1.25rem;
        }
        .pago-form.visible { display:block; }
        .card-visual {
            background:linear-gradient(135deg,#1a3a5c,#0d6e8a);
            border-radius:12px; padding:1.5rem; color:white;
            margin-bottom:1rem; font-family:'Courier New',monospace;
        }
        .card-visual .card-number { font-size:1.1rem; letter-spacing:3px; margin:1rem 0 0.5rem; }
        .card-visual .card-info { display:flex; justify-content:space-between; font-size:0.8rem; opacity:0.8; }
        .banco-badge {
            display:inline-block; padding:3px 8px; border-radius:4px;
            font-size:0.72rem; font-weight:600; margin:2px;
            background:var(--ocean-bright); color:white;
        }
    </style>
</head>
<body>

<nav class="navbar solid">
    <div class="container navbar-inner">
        <a href="<?= SITE_URL ?>" class="nav-logo">
            <div class="nav-logo-icon">🌊</div>
            <div class="nav-logo-text">Ocean<span>Travel</span></div>
        </a>
        <div class="nav-actions">
            <a href="<?= SITE_URL ?>/pages/hotel.php?id=<?= $habitacion['id_hotel'] ?>" class="btn-nav-outline">← Volver al hotel</a>
        </div>
    </div>
</nav>

<div style="padding-top:calc(var(--navbar-h) + 2rem);padding-bottom:4rem;">
    <div class="container">

        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:2rem;font-size:0.85rem;">
            <span style="color:var(--text-secondary);">1. Seleccionar habitación</span>
            <span style="color:var(--gray-400);">→</span>
            <strong style="color:var(--ocean-bright);">2. Confirmar reserva</strong>
            <span style="color:var(--gray-400);">→</span>
            <span style="color:var(--text-secondary);">3. Confirmación</span>
        </div>

        <?php if (isset($errorReserva)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errorReserva) ?></div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 380px;gap:2rem;">

            <div>
                <form method="POST" action="" id="formReserva">

                    <!-- Detalles -->
                    <div class="card" style="margin-bottom:1.5rem;">
                        <div class="card-header"><h3>Detalles de tu estancia</h3></div>
                        <div class="card-body">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Fecha de entrada</label>
                                    <input type="text" class="form-control" value="<?= date('d/m/Y', strtotime($entrada)) ?>" readonly style="background:var(--gray-100);">
                                </div>
                                <div class="form-group">
                                    <label>Fecha de salida</label>
                                    <input type="text" class="form-control" value="<?= date('d/m/Y', strtotime($salida)) ?>" readonly style="background:var(--gray-100);">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Número de huéspedes</label>
                                <select name="num_huespedes" class="form-control">
                                    <?php for ($i = 1; $i <= $habitacion['capacidad']; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?> persona<?= $i > 1 ? 's' : '' ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Notas o solicitudes especiales (opcional)</label>
                                <textarea name="notas_cliente" class="form-control" rows="3"
                                          placeholder="Ej: habitación en piso alto, cama extra, llegada tardía..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Código promo -->
                    <div class="card" style="margin-bottom:1.5rem;">
                        <div class="card-header"><h3>Código de promoción</h3></div>
                        <div class="card-body">
                            <?php if (isset($promoData)): ?>
                                <div class="alert alert-success">
                                    ✅ Promoción <strong><?= htmlspecialchars($promoData['nombre']) ?></strong> aplicada —
                                    <?= $promoData['tipo_descuento'] === 'porcentaje' ? $promoData['valor_descuento'] . '%' : '$' . $promoData['valor_descuento'] ?> de descuento
                                </div>
                                <input type="hidden" name="id_promocion" value="<?= $idPromo ?>">
                            <?php else: ?>
                                <?php if (isset($promoError) && $promoError): ?>
                                    <div class="alert alert-danger"><?= htmlspecialchars($promoError) ?></div>
                                <?php endif; ?>
                                <div style="display:flex;gap:0.75rem;">
                                    <input type="text" name="codigo_promo" class="form-control"
                                           placeholder="Ingresa tu código de descuento"
                                           style="text-transform:uppercase;">
                                    <button type="submit" name="aplicar_promo" value="1"
                                            class="btn btn-outline" style="white-space:nowrap;">Aplicar</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Método de pago -->
                    <div class="card" style="margin-bottom:1.5rem;">
                        <div class="card-header"><h3>Método de pago</h3></div>
                        <div class="card-body">

                            <!-- Transferencia -->
                            <label class="metodo-label selected" id="label_transferencia">
                                <input type="radio" name="metodo_pago" value="transferencia" checked
                                       style="accent-color:var(--ocean-bright);"
                                       onchange="seleccionarMetodo('transferencia')">
                                🏦 Transferencia bancaria
                            </label>

                            <!-- C2P -->
                            <label class="metodo-label" id="label_pago_movil_c2p">
                                <input type="radio" name="metodo_pago" value="pago_movil_c2p"
                                       style="accent-color:var(--ocean-bright);"
                                       onchange="seleccionarMetodo('pago_movil_c2p')">
                                📱 Pago móvil — C2P
                            </label>
                            <div id="form_pago_movil_c2p" class="pago-form">
                                <p style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:0.75rem;">
                                    <strong>Pago Móvil C2P</strong> — Ingresa tus datos y el código que tu banco enviará a tu teléfono.
                                </p>
                                <div style="margin-bottom:0.75rem;">
                                    <span class="banco-badge">Banesco</span>
                                    <span class="banco-badge">Mercantil</span>
                                    <span class="banco-badge">BDV</span>
                                    <span class="banco-badge">BNC</span>
                                    <span class="banco-badge">BDP</span>
                                    <span class="banco-badge">Banplus</span>
                                </div>
                                <div class="form-group">
                                    <label>Banco <span style="color:var(--danger);">*</span></label>
                                    <select name="c2p_banco" class="form-control" id="c2p_banco">
                                        <option value="">— Seleccionar banco —</option>
                                        <option value="0134">Banesco (0134)</option>
                                        <option value="0105">Mercantil (0105)</option>
                                        <option value="0102">BDV (0102)</option>
                                        <option value="0191">BNC (0191)</option>
                                        <option value="0138">BDP (0138)</option>
                                        <option value="0174">Banplus (0174)</option>
                                        <option value="0108">BBVA Provincial (0108)</option>
                                        <option value="0175">Bicentenario (0175)</option>
                                    </select>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Cédula de identidad <span style="color:var(--danger);">*</span></label>
                                        <input type="text" name="c2p_cedula" class="form-control" id="c2p_cedula"
                                               placeholder="Ej: 12345678" maxlength="10">
                                    </div>
                                    <div class="form-group">
                                        <label>Teléfono registrado <span style="color:var(--danger);">*</span></label>
                                        <input type="text" name="c2p_telefono" class="form-control" id="c2p_telefono"
                                               placeholder="Ej: 04141234567" maxlength="11">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Código de autorización <span style="color:var(--danger);">*</span></label>
                                    <input type="text" name="c2p_codigo" class="form-control" id="c2p_codigo"
                                           placeholder="C2P"
                                           maxlength="8"
                                           style="letter-spacing:4px;font-size:1.1rem;text-align:center;"
                                           oninput="this.value=this.value.replace(/\D/g,'')">
                                    <small style="color:var(--text-secondary);font-size:0.78rem;margin-top:4px;display:block;">
                                    </small>
                                </div>
                                <div class="alert alert-info" style="font-size:0.82rem;margin-top:0.5rem;">
                                    🔒 El débito se procesará por <strong>$<?= number_format($calculo['total'], 2) ?></strong> desde tu cuenta.
                                </div>
                            </div>

                            <!-- Tarjeta crédito -->
                            <label class="metodo-label" id="label_tarjeta_credito">
                                <input type="radio" name="metodo_pago" value="tarjeta_credito"
                                       style="accent-color:var(--ocean-bright);"
                                       onchange="seleccionarMetodo('tarjeta_credito')">
                                💳 Tarjeta de crédito
                            </label>
                            <div id="form_tarjeta_credito" class="pago-form">
                                <div class="card-visual">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <span style="font-size:0.72rem;opacity:0.7;text-transform:uppercase;letter-spacing:1px;">OceanTravel Pay</span>
                                        <span>💳</span>
                                    </div>
                                    <div class="card-number" id="cn_credito">•••• •••• •••• ••••</div>
                                    <div class="card-info">
                                        <div>
                                            <div style="font-size:0.6rem;opacity:0.6;text-transform:uppercase;">Titular</div>
                                            <div id="cn_name_credito">NOMBRE APELLIDO</div>
                                        </div>
                                        <div style="text-align:right;">
                                            <div style="font-size:0.6rem;opacity:0.6;text-transform:uppercase;">Vence</div>
                                            <div id="cn_exp_credito">MM/AA</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Número de tarjeta *</label>
                                    <input type="text" name="card_number_credito" class="form-control"
                                           placeholder="1234 5678 9012 3456" maxlength="19"
                                           oninput="formatCardNumber(this, 'cn_credito')">
                                </div>
                                <div class="form-group">
                                    <label>Nombre del titular *</label>
                                    <input type="text" name="card_name_credito" class="form-control"
                                           placeholder="" style="text-transform:uppercase;"
                                           oninput="document.getElementById('cn_name_credito').textContent = this.value.toUpperCase() || 'NOMBRE APELLIDO'">
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Vencimiento *</label>
                                        <input type="text" name="card_exp_credito" class="form-control"
                                               placeholder="MM/AA" maxlength="5"
                                               oninput="formatExp(this, 'cn_exp_credito')">
                                    </div>
                                    <div class="form-group">
                                        <label>CVV *</label>
                                        <input type="password" name="card_cvv_credito" class="form-control"
                                               placeholder="•••" maxlength="4"
                                               oninput="this.value=this.value.replace(/\D/g,'')">
                                    </div>
                                </div>
                                <p style="font-size:0.78rem;color:var(--text-secondary);"></p>
                            </div>

                            <!-- Tarjeta débito -->
                            <label class="metodo-label" id="label_tarjeta_debito">
                                <input type="radio" name="metodo_pago" value="tarjeta_debito"
                                       style="accent-color:var(--ocean-bright);"
                                       onchange="seleccionarMetodo('tarjeta_debito')">
                                💳 Tarjeta de débito
                            </label>
                            <div id="form_tarjeta_debito" class="pago-form">
                                <div class="card-visual" style="background:linear-gradient(135deg,#1a4a2e,#0d8a4e);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <span style="font-size:0.72rem;opacity:0.7;text-transform:uppercase;letter-spacing:1px;">OceanTravel Pay</span>
                                        <span>💳</span>
                                    </div>
                                    <div class="card-number" id="cn_debito">•••• •••• •••• ••••</div>
                                    <div class="card-info">
                                        <div>
                                            <div style="font-size:0.6rem;opacity:0.6;text-transform:uppercase;">Titular</div>
                                            <div id="cn_name_debito">NOMBRE APELLIDO</div>
                                        </div>
                                        <div style="text-align:right;">
                                            <div style="font-size:0.6rem;opacity:0.6;text-transform:uppercase;">Vence</div>
                                            <div id="cn_exp_debito">MM/AA</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Número de tarjeta *</label>
                                    <input type="text" name="card_number_debito" class="form-control"
                                           placeholder="1234 5678 9012 3456" maxlength="19"
                                           oninput="formatCardNumber(this, 'cn_debito')">
                                </div>
                                <div class="form-group">
                                    <label>Nombre del titular *</label>
                                    <input type="text" name="card_name_debito" class="form-control"
                                           placeholder="Como aparece en la tarjeta" style="text-transform:uppercase;"
                                           oninput="document.getElementById('cn_name_debito').textContent = this.value.toUpperCase() || 'NOMBRE APELLIDO'">
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Vencimiento *</label>
                                        <input type="text" name="card_exp_debito" class="form-control"
                                               placeholder="MM/AA" maxlength="5"
                                               oninput="formatExp(this, 'cn_exp_debito')">
                                    </div>
                                    <div class="form-group">
                                        <label>CVV *</label>
                                        <input type="password" name="card_cvv_debito" class="form-control"
                                               placeholder="•••" maxlength="4"
                                               oninput="this.value=this.value.replace(/\D/g,'')">
                                    </div>
                                </div>
                                <p style="font-size:0.78rem;color:var(--text-secondary);">🔒 Datos protegidos con encriptación SSL 256 bits.</p>
                            </div>

                            <!-- Efectivo -->
                            <label class="metodo-label" id="label_efectivo">
                                <input type="radio" name="metodo_pago" value="efectivo"
                                       style="accent-color:var(--ocean-bright);"
                                       onchange="seleccionarMetodo('efectivo')">
                                💵 Efectivo (en hotel)
                            </label>

                            <div id="info_pendiente" style="margin-top:0.75rem;">
                                <p style="font-size:0.8rem;color:var(--text-secondary);">
                                    ℹ La reserva quedará en estado <strong>pendiente</strong> hasta que se confirme el pago.
                                </p>
                            </div>
                            <div id="info_confirmado" style="display:none;margin-top:0.75rem;">
                                <div class="alert alert-success" style="font-size:0.82rem;">
                                     Tu reserva quedará confirmada automáticamente al completar el pago.<strong></strong> 
                                </div>
                            </div>

                        </div>
                    </div>

                    <input type="hidden" name="confirmar_reserva" value="1">
                    <?php if ($idPromo): ?><input type="hidden" name="id_promocion" value="<?= $idPromo ?>"><?php endif; ?>
                    <button type="submit" class="btn btn-gold btn-block btn-lg">
                        ✅ Confirmar reserva
                    </button>

                </form>
            </div>

            <!-- Resumen -->
            <div>
                <div class="booking-card" style="position:sticky;top:calc(var(--navbar-h) + 1rem);">
                    <h3 style="font-family:'Poppins',sans-serif;font-size:1rem;margin-bottom:1.25rem;">Resumen de tu reserva</h3>
                    <div style="background:var(--ocean-pale);border-radius:var(--radius-md);padding:1rem;margin-bottom:1.25rem;">
                        <strong style="color:var(--ocean-deep);"><?= htmlspecialchars($habitacion['hotel_nombre']) ?></strong><br>
                        <span style="font-size:0.85rem;color:var(--text-secondary);">📍 <?= htmlspecialchars($habitacion['sector'] ?? '') ?></span><br>
                        <span style="font-size:0.85rem;color:var(--text-secondary);">🛏️ <?= htmlspecialchars($habitacion['tipo_nombre']) ?> — Hab. <?= htmlspecialchars($habitacion['numero']) ?></span>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.6rem;font-size:0.88rem;">
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:var(--text-secondary);">Check-in</span>
                            <strong><?= date('d/m/Y', strtotime($entrada)) ?></strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:var(--text-secondary);">Check-out</span>
                            <strong><?= date('d/m/Y', strtotime($salida)) ?></strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:var(--text-secondary);">Noches</span>
                            <strong><?= $calculo['noches'] ?></strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:var(--text-secondary);">Precio/noche</span>
                            <strong>$<?= number_format($calculo['precio_noche'], 2) ?></strong>
                        </div>
                        <?php if ($calculo['multiplicador'] != 1): ?>
                        <div style="display:flex;justify-content:space-between;color:var(--warning);">
                            <span>Temporada especial</span>
                            <span>×<?= $calculo['multiplicador'] ?></span>
                        </div>
                        <?php endif; ?>
                        <div style="border-top:1px solid var(--gray-200);padding-top:0.6rem;display:flex;justify-content:space-between;">
                            <span style="color:var(--text-secondary);">Subtotal</span>
                            <span>$<?= number_format($calculo['subtotal'], 2) ?></span>
                        </div>
                        <?php if ($calculo['descuento'] > 0): ?>
                        <div style="display:flex;justify-content:space-between;color:var(--success);">
                            <span>Descuento</span>
                            <span>-$<?= number_format($calculo['descuento'], 2) ?></span>
                        </div>
                        <?php endif; ?>
                        <div style="border-top:2px solid var(--ocean-deep);padding-top:0.75rem;display:flex;justify-content:space-between;font-size:1.1rem;">
                            <strong>Total</strong>
                            <strong style="color:var(--ocean-bright);">$<?= number_format($calculo['total'], 2) ?></strong>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
const metodosInmediatos = ['pago_movil_c2p','tarjeta_credito','tarjeta_debito'];

function seleccionarMetodo(metodo) {
    document.querySelectorAll('.metodo-label').forEach(l => l.classList.remove('selected'));
    document.getElementById('label_' + metodo).classList.add('selected');
    document.querySelectorAll('.pago-form').forEach(f => f.classList.remove('visible'));
    const form = document.getElementById('form_' + metodo);
    if (form) form.classList.add('visible');
    const inmediato = metodosInmediatos.includes(metodo);
    document.getElementById('info_confirmado').style.display = inmediato ? 'block' : 'none';
    document.getElementById('info_pendiente').style.display  = inmediato ? 'none'  : 'block';
}

function formatCardNumber(input, displayId) {
    let val = input.value.replace(/\D/g, '').substring(0, 16);
    input.value = val.replace(/(.{4})/g, '$1 ').trim();
    const display = document.getElementById(displayId);
    if (display) display.textContent = val.padEnd(16, '•').replace(/(.{4})/g, '$1 ').trim();
}

function formatExp(input, displayId) {
    let val = input.value.replace(/\D/g, '').substring(0, 4);
    if (val.length >= 2) val = val.substring(0, 2) + '/' + val.substring(2);
    input.value = val;
    const display = document.getElementById(displayId);
    if (display) display.textContent = val || 'MM/AA';
}

document.getElementById('c2p_cedula').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '');
});
document.getElementById('c2p_telefono').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '');
});

document.getElementById('formReserva').addEventListener('submit', function(e) {
    const metodo = document.querySelector('input[name="metodo_pago"]:checked')?.value;

    if (metodo === 'pago_movil_c2p') {
        const banco    = document.getElementById('c2p_banco').value;
        const cedula   = document.getElementById('c2p_cedula').value;
        const telefono = document.getElementById('c2p_telefono').value;
        const codigo   = document.getElementById('c2p_codigo').value;
        if (!banco)               { e.preventDefault(); alert('⚠️ Selecciona tu banco.'); return; }
        if (cedula.length < 6)    { e.preventDefault(); alert('⚠️ Ingresa una cédula válida.'); return; }
        if (telefono.length < 10) { e.preventDefault(); alert('⚠️ Ingresa un teléfono válido.'); return; }
        if (codigo.length < 4)    { e.preventDefault(); alert('⚠️ Ingresa el código de autorización enviado por tu banco.'); return; }
    }

    if (metodo === 'tarjeta_credito' || metodo === 'tarjeta_debito') {
        const suf    = metodo === 'tarjeta_credito' ? 'credito' : 'debito';
        const numero = document.querySelector(`[name="card_number_${suf}"]`).value.replace(/\s/g, '');
        const exp    = document.querySelector(`[name="card_exp_${suf}"]`).value;
        const cvv    = document.querySelector(`[name="card_cvv_${suf}"]`).value;
        const nombre = document.querySelector(`[name="card_name_${suf}"]`).value;

        if (numero.length !== 16)         { e.preventDefault(); alert('⚠️ El número de tarjeta debe tener 16 dígitos.'); return; }
        if (!/^\d{2}\/\d{2}$/.test(exp))  { e.preventDefault(); alert('⚠️ Formato de vencimiento inválido. Usa MM/AA.'); return; }
        const [mes, anio] = exp.split('/').map(Number);
        const expDate = new Date(2000 + anio, mes - 1);
        if (expDate < new Date())          { e.preventDefault(); alert('⚠️ La tarjeta está vencida.'); return; }
        if (mes < 1 || mes > 12)           { e.preventDefault(); alert('⚠️ El mes de vencimiento no es válido.'); return; }
        if (cvv.length < 3)                { e.preventDefault(); alert('⚠️ El CVV debe tener 3 o 4 dígitos.'); return; }
        if (nombre.trim().length < 3)      { e.preventDefault(); alert('⚠️ Ingresa el nombre del titular.'); return; }
    }
});
</script>
</body>
</html>