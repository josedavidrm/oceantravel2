<div class="card-visual">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:0.75rem;opacity:0.7;text-transform:uppercase;letter-spacing:1px;">OceanTravel Pay</span>
        <span style="font-size:1.2rem;">💳</span>
    </div>
    <div class="card-number" id="card-number-display-<?= uniqid() ?>" style="letter-spacing:3px;margin:1rem 0 0.5rem;">
        •••• •••• •••• ••••
    </div>
    <div class="card-info">
        <div>
            <div style="font-size:0.65rem;opacity:0.6;text-transform:uppercase;">Titular</div>
            <div class="card-name-display" style="font-size:0.85rem;">NOMBRE APELLIDO</div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:0.65rem;opacity:0.6;text-transform:uppercase;">Vence</div>
            <div class="card-exp-display" style="font-size:0.85rem;">MM/AA</div>
        </div>
    </div>
</div>

<div class="form-group">
    <label>Número de tarjeta <span style="color:var(--danger);">*</span></label>
    <input type="text" name="card_number" class="form-control input-card-number"
           placeholder="1234 5678 9012 3456" maxlength="19" autocomplete="cc-number">
</div>
<div class="form-group">
    <label>Nombre del titular <span style="color:var(--danger);">*</span></label>
    <input type="text" name="card_name" class="form-control input-card-name"
           placeholder="Como aparece en la tarjeta" style="text-transform:uppercase;"
           oninput="this.closest('.pago-form').querySelector('.card-name-display').textContent = this.value.toUpperCase() || 'NOMBRE APELLIDO'">
</div>
<div class="form-row">
    <div class="form-group">
        <label>Fecha de vencimiento <span style="color:var(--danger);">*</span></label>
        <input type="text" name="card_exp" class="form-control input-card-exp"
               placeholder="MM/AA" maxlength="5" autocomplete="cc-exp">
    </div>
    <div class="form-group">
        <label>CVV <span style="color:var(--danger);">*</span></label>
        <input type="password" name="card_cvv" class="form-control input-card-cvv"
               placeholder="•••" maxlength="4" autocomplete="cc-csc">
    </div>
</div>
<p style="font-size:0.78rem;color:var(--text-secondary);">
    🔒 Tus datos están protegidos con encriptación SSL de 256 bits.
</p>