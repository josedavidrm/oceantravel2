<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/autoloader.php';

session_start();

if (isset($_SESSION['id_usuario'])) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fechaNac = $_POST['fecha_nacimiento'] ?? '';
    $cedula   = strtoupper(trim($_POST['cedula'] ?? ''));

    // Validar cédula
    if (empty($cedula)) {
        $error = 'La cédula de identidad es obligatoria.';
    } elseif (!preg_match('/^[VE]-\d{6,8}$/', $cedula)) {
        $error = 'Cédula inválida. Formato: V-12345678 o E-12345678.';
    }

    // Validar mayoría de edad
    if (!$error) {
        if (empty($fechaNac)) {
            $error = 'La fecha de nacimiento es obligatoria.';
        } else {
            $edad = (new DateTime())->diff(new DateTime($fechaNac))->y;
            if ($edad < 18) {
                $error = "Debes ser mayor de 18 años para registrarte. Tienes $edad años.";
            }
        }
    }

    if (!$error) {
        $usuario = new Usuario();
        $result  = $usuario->registrar([
            'nombre'           => $_POST['nombre']     ?? '',
            'apellido'         => $_POST['apellido']   ?? '',
            'email'            => $_POST['email']      ?? '',
            'contrasena'       => $_POST['contrasena'] ?? '',
            'telefono'         => $_POST['telefono']   ?? '',
            'cedula'           => $cedula,
            'fecha_nacimiento' => $fechaNac,
            'rol'              => 'cliente',
        ]);

        if ($result['success']) {
            $success = '¡Cuenta creada exitosamente! Ya puedes iniciar sesión.';
        } else {
            $error = $result['message'];
        }
    }
}

$maxFechaNac = date('Y-m-d', strtotime('-18 years'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta — OceanTravel</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/styles.css">
</head>
<body>

<div class="auth-page centered">
    <div class="auth-card">

        <div class="nav-logo" style="margin-bottom:1.5rem;">
            <div class="nav-logo-icon">🌊</div>
            <div class="nav-logo-text">Ocean<span>Travel</span></div>
        </div>

        <h2 class="auth-title">Crear cuenta</h2>
        <p class="auth-subtitle">Únete y reserva tu estadía en Margarita</p>

        <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="">

            <div class="auth-row">
                <div class="auth-field">
                    <label>Nombre *</label>
                    <div class="input-icon">
                        <input type="text" name="nombre" placeholder="Juan"
                               value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="auth-field">
                    <label>Apellido *</label>
                    <div class="input-icon">
                        <input type="text" name="apellido" placeholder="Pérez"
                               value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="auth-field">
                <label>Cédula de identidad *</label>
                <div class="input-icon">
                    <input type="text" name="cedula" id="cedula"
                           placeholder="V-12345678"
                           value="<?= htmlspecialchars($_POST['cedula'] ?? '') ?>"
                           style="text-transform:uppercase;" required
                           oninput="formatearCedula(this)">
                </div>
                <small style="color:rgba(255,255,255,0.35);font-size:0.72rem;">Venezolano: V-12345678 · Extranjero: E-12345678</small>
            </div>

            <div class="auth-field">
                <label>
                    Fecha de nacimiento *
                    <span style="color:rgba(255,255,255,0.35);font-weight:400;font-size:0.8em;"> (Mayor de 18 años)</span>
                </label>
                <div class="input-icon">
                    <input type="date" name="fecha_nacimiento" id="fechaNac"
                           max="<?= $maxFechaNac ?>"
                           value="<?= htmlspecialchars($_POST['fecha_nacimiento'] ?? '') ?>"
                           required>
                </div>
                <small id="edadMsg" style="font-size:0.72rem;margin-top:3px;display:block;"></small>
            </div>

            <div class="auth-field">
                <label>Correo electrónico *</label>
                <div class="input-icon">
                    <input type="email" name="email" placeholder="tu@correo.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="auth-field">
                <label>Teléfono (opcional)</label>
                <div class="input-icon">
                    <input type="tel" name="telefono" placeholder="+58 424-0000000"
                           value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
                </div>
            </div>

            <div class="auth-field">
                <label>Contraseña * <span style="color:rgba(255,255,255,0.35);font-weight:400;font-size:0.8em;">(mínimo 8 caracteres)</span></label>
                <div class="input-icon">
                    <input type="password" name="contrasena"
                           placeholder="Mínimo 8 caracteres" required minlength="8">
                </div>
            </div>

            <button type="submit" class="btn-auth" style="margin-top:0.5rem;">
                Crear mi cuenta
            </button>

        </form>
        <?php endif; ?>

        <div class="auth-divider"><span>¿Ya tienes cuenta?</span></div>
        <p class="auth-alt">
            <a href="<?= SITE_URL ?>/pages/login.php">Iniciar sesión</a>
        </p>

    </div>
</div>

<script>
document.getElementById('fechaNac').addEventListener('change', function() {
    const msg = document.getElementById('edadMsg');
    if (!this.value) { msg.textContent = ''; return; }
    const edad = Math.floor((new Date() - new Date(this.value)) / (365.25 * 24 * 60 * 60 * 1000));
    if (edad < 18) {
        msg.style.color = '#ff6b6b';
        msg.textContent = `⚠️ Tienes ${edad} años. Debes ser mayor de 18 años.`;
    } else {
        msg.style.color = '#2ea064';
        msg.textContent = `✅ Edad verificada: ${edad} años.`;
    }
});

function formatearCedula(input) {
    let val = input.value.toUpperCase().replace(/[^VE0-9-]/g, '');
    if (val.length >= 1 && /^[VE]/.test(val) && val[1] !== '-') {
        val = val[0] + '-' + val.slice(1).replace(/-/g, '');
    }
    input.value = val;
}
</script>
</body>
</html>