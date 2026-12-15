<script src="../editor/ckeditor_4_5_1/ckeditor.js"></script>
<script src="../editor/ckeditor_4_5_1/ckfinder/ckfinder.js"></script>
<input type="hidden" name="Lang" id="Lang" value="<?= $GLOBALS['admin_lang'] ?>">

<div class="state-grid">
    <section class="state-card">
        <h2>Dados do estado</h2>
        <div class="state-fields">
            <div class="state-wide">
                <label for="Cabecalho">Título</label>
                <input type="text" name="Cabecalho" id="Cabecalho" class="box" value="<?= $Cabecalho ?>">
            </div>
            <div class="state-group">
                <label id="state-group-label" for="state-group-select">Grupo</label>
                <?php cabecalhos_estados($f_estado); ?>
            </div>
            <div>
                <label for="Ordem">Nível</label>
                <input type="text" name="Ordem" id="Ordem" class="box" value="<?= htmlspecialchars((string)($Ordem ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="Cor">Cor</label>
                <div class="state-color">
                    <input type="text" name="Cor" id="Cor" class="box" value="<?= htmlspecialchars((string)($Cor ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <span aria-hidden="true" id="state-swatch"></span>
                </div>
            </div>
        </div>
        <div class="state-options">
            <label class="label_check" for="Visivel">
                <input type="checkbox" name="Visivel" id="Visivel" value="1" <?= $Visivel == 1 ? 'checked' : '' ?>>
                Estado ativo
            </label>
            <label class="label_check" for="f_leitura">
                <input type="checkbox" name="f_leitura" id="f_leitura" value="1" <?= $f_leitura == 1 ? 'checked' : '' ?>>
                Assistência só de leitura
            </label>
        </div>
    </section>
    <section class="state-card">
        <h2>Notificações</h2>
        <div class="state-options">
            <label class="label_check" for="Email">
                <input type="checkbox" name="Email" id="Email" value="1" <?= $Email == 1 ? 'checked' : '' ?>>
                Enviar e-mail
            </label>
            <label class="label_check" for="sms_envia">
                <input type="checkbox" name="sms_envia" id="sms_envia" value="1" <?= $sms_envia == 1 ? 'checked' : '' ?>>
                Enviar SMS
            </label>
        </div>
        <div class="state-sms-label">
            <label for="Sms">Mensagem SMS</label>
            <span id="charNum" aria-live="polite"></span>
        </div>
        <textarea class="box" name="Sms" id="Sms" aria-describedby="charNum" rows="4"><?= $Sms ?></textarea>
    </section>
</div>

<section class="state-card">
    <h2>Mensagens de e-mail</h2>
    <div class="state-mail">
        <div>
            <label for="Texto">Corpo do e-mail</label>
            <textarea class="box" name="Texto" id="Texto" rows="10"><?= $Texto ?></textarea>
            <?php show_editor_small("oEdit1", "Texto", 880, 250); ?>
        </div>
        <div>
            <label for="Texto2">Corpo do e-mail (novo)</label>
            <textarea class="box" name="Texto2" id="Texto2" rows="10"><?= $Texto2 ?></textarea>
            <?php show_editor_small("oEdit1", "Texto2", 880, 250); ?>
        </div>
    </div>
</section>
<section class="state-card">
    <h2><label for="Obs">Observações internas</label></h2>
    <textarea class="box" name="Obs" id="Obs" rows="9"><?= $Obs ?></textarea>
</section>

<script>
(function () {
    const sms = document.getElementById('Sms');
    const count = document.getElementById('charNum');
    const color = document.getElementById('Cor');
    const swatch = document.getElementById('state-swatch');
    const group = document.querySelector('.state-group select');
    if (group) group.id = 'state-group-select';

    function updateCount() {
        const remaining = 150 - sms.value.length;
        count.textContent = remaining > 0
            ? (remaining === 1 ? 'Resta 1 caráter' : 'Restam ' + remaining + ' caracteres')
            : 'Limite de 150 caracteres atingido';
    }
    function previewColor() {
        const value = color.value.trim();
        const hex = /^#?([a-f0-9]{3}|[a-f0-9]{6})$/i.exec(value);
        swatch.style.backgroundColor = hex ? '#' + hex[1] : (/^[a-z]+$/i.test(value) && CSS.supports('color', value) ? value : '');
    }
    sms.addEventListener('input', updateCount);
    color.addEventListener('input', previewColor);
    updateCount();
    previewColor();
})();
</script>
