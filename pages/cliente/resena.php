<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/autoloader.php';

session_start();
Usuario::verificarSesion('cliente');

$db         = Database::getInstance()->getConnection();
$idReserva  = (int)($_GET['id'] ?? 0);
$error      = '';
$success    = '';

// Verificar que la reserva pertenece al cliente y está completada
$stmt = $db->prepare("
    SELECT r.*, h.nombre AS hotel_nombre, h.id_hotel,
           th.nombre AS tipo_habitacion, hab.numero AS num_habitacion
    FROM reservas r
    INNER JOIN habitaciones hab ON hab.id_habitacion = r.id_habitacion
    INNER JOIN tipo_habitacion th ON th.id_tipo = hab.id_tipo
    INNER JOIN hoteles h ON h.id_hotel = hab.id_hotel
    WHERE r.id_reserva = ? AND r.id_usuario = ? AND r.estado = 'completada'
");
$stmt->execute([$idReserva, $_SESSION['id_usuario']]);
$reserva = $stmt->fetch();

if (!$reserva) {
    header('Location: ' . SITE_URL . '/pages/cliente/mis-reservas.php');
    exit;
}

// Verificar que no haya dejado reseña ya
$stmtCheck = $db->prepare("SELECT id_resena FROM resenas WHERE id_reserva = ? AND id_usuario = ?");
$stmtCheck->execute([$idReserva, $_SESSION['id_usuario']]);
$resenaExiste = $stmtCheck->fetch();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$resenaExiste) {
    $puntuacion = (int)($_POST['puntuacion'] ?? 0);
    $titulo     = trim($_POST['titulo'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');

    if ($puntuacion < 1 || $puntuacion > 5) {
        $error = 'Por favor selecciona una puntuación del 1 al 5.';
    } elseif (empty($comentario)) {
        $error = 'El comentario es obligatorio.';
    } else {
        $stmt = $db->prepare("
            INSERT INTO resenas (id_hotel, id_usuario, id_reserva, puntuacion, titulo, comentario, visible)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([
            $reserva['id_hotel'],
            $_SESSION['id_usuario'],
            $idReserva,
            $puntuacion,
            htmlspecialchars($titulo),
            htmlspecialchars($comentario),
        ]);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dejar reseña — OceanTravel</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
    <style>
        .stars-input { display:flex; gap:8px; flex-direction:row-reverse; justify-content:flex-end; }
        .stars-input input { display:none; }
        .stars-input label {
            font-size:2.5rem; cursor:pointer; color:var(--gray-200);
            transition:color 0.15s;
        }
        .stars-input label:hover,
        .stars-input label:hover ~ label,
        .stars-input input:checked ~ label { color:var(--gold); }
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
            <a href="<?= SITE_URL ?>/pages/cliente/mis-reservas.php" class="btn-nav-outline">← Mis reservas</a>
            <a href="<?= SITE_URL ?>/pages/logout.php" class="btn-nav-outline">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div style="padding-top:calc(var(--navbar-h) + 2rem);padding-bottom:4rem;">
    <div class="container" style="max-width:600px;">

        <?php if ($success): ?>
        <!-- Éxito -->
        <div style="text-align:center;padding:3rem 2rem;">
            <div style="font-size:4rem;margin-bottom:1rem;">🌟</div>
            <h2 style="margin-bottom:0.75rem;">¡Gracias por tu reseña!</h2>
            <p style="color:var(--text-secondary);margin-bottom:1.5rem;">
                Tu opinión sobre <strong><?= htmlspecialchars($reserva['hotel_nombre']) ?></strong> ha sido publicada y ayudará a otros viajeros.
            </p>
            <a href="<?= SITE_URL ?>/pages/cliente/mis-reservas.php" class="btn btn-primary">
                Volver a mis reservas
            </a>
        </div>

        <?php elseif ($resenaExiste): ?>
        <!-- Ya dejó reseña -->
        <div style="text-align:center;padding:3rem 2rem;">
            <div style="font-size:4rem;margin-bottom:1rem;">✅</div>
            <h2 style="margin-bottom:0.75rem;">Ya dejaste una reseña</h2>
            <p style="color:var(--text-secondary);margin-bottom:1.5rem;">
                Ya compartiste tu opinión sobre <strong><?= htmlspecialchars($reserva['hotel_nombre']) ?></strong>. ¡Gracias!
            </p>
            <a href="<?= SITE_URL ?>/pages/cliente/mis-reservas.php" class="btn btn-primary">
                Volver a mis reservas
            </a>
        </div>

        <?php else: ?>
        <!-- Formulario -->
        <div style="margin-bottom:2rem;">
            <h1 style="font-size:1.8rem;margin-bottom:0.3rem;">Dejar reseña</h1>
            <p style="color:var(--text-secondary);">
                🏨 <strong><?= htmlspecialchars($reserva['hotel_nombre']) ?></strong> &nbsp;·&nbsp;
                📅 <?= date('d/m/Y', strtotime($reserva['fecha_entrada'])) ?> → <?= date('d/m/Y', strtotime($reserva['fecha_salida'])) ?>
            </p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST">

                    <div class="form-group">
                        <label style="font-size:0.9rem;font-weight:600;margin-bottom:0.75rem;display:block;">
                            ¿Cómo calificarías tu estadía? *
                        </label>
                        <div class="stars-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="puntuacion" id="star<?= $i ?>" value="<?= $i ?>"
                                   <?= (isset($_POST['puntuacion']) && $_POST['puntuacion'] == $i) ? 'checked' : '' ?>>
                            <label for="star<?= $i ?>" title="<?= $i ?> estrella<?= $i > 1 ? 's' : '' ?>">★</label>
                            <?php endfor; ?>
                        </div>
                        <div id="starLabel" style="font-size:0.82rem;color:var(--text-secondary);margin-top:0.5rem;"></div>
                    </div>

                    <div class="form-group">
                        <label>Título (opcional)</label>
                        <input type="text" name="titulo" class="form-control"
                               placeholder="Ej: Excelente estadía, lo recomiendo"
                               value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>"
                               maxlength="100">
                    </div>

                    <div class="form-group">
                        <label>Comentario *</label>
                        <textarea name="comentario" class="form-control" rows="5" required
                                  placeholder="Cuéntanos tu experiencia: habitaciones, servicio, instalaciones, ubicación..."><?= htmlspecialchars($_POST['comentario'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-gold btn-block btn-lg">
                        ⭐ Publicar reseña
                    </button>

                </form>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
const labels = ['', 'Muy malo 😞', 'Regular 😐', 'Bueno 🙂', 'Muy bueno 😊', 'Excelente 🌟'];
document.querySelectorAll('.stars-input input').forEach(input => {
    input.addEventListener('change', function() {
        document.getElementById('starLabel').textContent = labels[this.value];
    });
});
</script>
</body>
</html>