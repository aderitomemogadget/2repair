<?php
require_once __DIR__.'/settings.inc.php';
$id = isset($_GET['id']) ? max(0, (int)$_GET['id']) : 0;
$data = popup_defaults();
$errors = array();
$missing = false;
if ($id) {
    try { $data = popup_find($id); }
    catch (RuntimeException $e) { $errors[]=$e->getMessage(); $missing=true; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$missing) {
    if (!seguranca_validar_token('admin_popups', isset($_POST['csrf']) ? $_POST['csrf'] : null)) {
        http_response_code(403);
        $errors[]='A sessão do formulário expirou. Atualiza a página e tenta novamente.';
    } else {
        $oldImage = $data['image'];
        list($data, $errors) = popup_validate($_POST);
        $data['id'] = $id;
        $data['image'] = isset($_POST['remove_image']) && $_POST['remove_image'] === '1' ? '' : $oldImage;
        $file = isset($_FILES['image']) ? $_FILES['image'] : array('error'=>UPLOAD_ERR_NO_FILE);
        $hasUpload = isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
        if ($data['body'] === '' && $data['image'] === '' && !$hasUpload) $errors[]='Preenche o texto ou escolhe uma imagem.';
        $newImage = '';
        if (!$errors) {
            try {
                if ($data['test_user_email'] !== '') $data['test_user_id'] = popup_test_user($data['test_user_email']);
                $newImage = popup_upload($file);
                if ($newImage !== '') $data['image'] = $newImage;
                popup_save($id, $data);
                $_SESSION['popup_saved'] = true;
                header('Location: list.php');
                exit;
            } catch (RuntimeException $e) {
                if ($newImage !== '') {
                    unlink(dirname(dirname(__DIR__)).'/files/popups/'.$newImage);
                    $data['image'] = $oldImage;
                }
                $errors[]=$e->getMessage();
            }
        }
    }
}
popup_layout_start($id ? 'Editar popup' : 'Criar popup');
foreach ($errors as $error) echo '<div class="alert alert-danger">'.popup_html($error).'</div>';
if ($missing) { echo '<a href="list.php">Voltar à lista</a>'; popup_layout_end(); exit; }
?>
<form class="popup-panel popup-form" method="post" action="pagina.php<?php echo $id ? '?id='.$id : ''; ?>" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?php echo popup_html(seguranca_token('admin_popups')); ?>">
<input type="hidden" name="MAX_FILE_SIZE" value="5242880">
<div class="popup-field"><label for="title">Título</label><input id="title" name="title" maxlength="180" required value="<?php echo popup_html($data['title']); ?>"></div>
<div class="popup-field"><label for="body">Texto</label><textarea id="body" name="body" rows="7" aria-describedby="body-help"><?php echo popup_html($data['body']); ?></textarea><small id="body-help">Texto simples; as quebras de linha serão mantidas.</small></div>
<div class="popup-field"><label for="image">Imagem (opcional)</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG ou WebP · até 5 MB · até 6000 × 6000 px. Preenche texto ou imagem.</small>
<?php if (popup_image_url($data['image'])) { ?>
<img class="popup-image" src="<?php echo popup_html(popup_image_url($data['image'])); ?>" alt="Imagem atual do popup"><label class="popup-check"><input type="checkbox" name="remove_image" value="1"> Retirar imagem atual</label>
<?php } ?></div>
<div class="popup-grid">
<div class="popup-field"><label for="presentation">Apresentação</label><select id="presentation" name="presentation"><?php foreach (array('standard'=>'Clássico — imagem por cima do texto', 'image_left'=>'Imagem à esquerda e texto à direita', 'image_right'=>'Texto à esquerda e imagem à direita') as $value=>$label) { ?><option value="<?php echo $value; ?>" <?php if ($data['presentation']===$value) echo 'selected'; ?>><?php echo popup_html($label); ?></option><?php } ?></select><small>No telemóvel a imagem aparece por cima do texto. Sem imagem, apresenta apenas o título e o texto.</small></div>
<div class="popup-field"><label for="display_frequency">Visualização</label><select id="display_frequency" name="display_frequency"><option value="once_session" <?php if ($data['display_frequency']==='once_session') echo 'selected'; ?>>Apenas uma vez por sessão</option><option value="always" <?php if ($data['display_frequency']==='always') echo 'selected'; ?>>Sempre que visita a homepage</option></select><small>Aplica-se ao público escolhido, com ou sem login, e também ao modo teste. A sessão corresponde ao separador do navegador.</small></div>
<div class="popup-field"><label for="starts_at">Data e hora de início</label><input type="datetime-local" id="starts_at" name="starts_at" required value="<?php echo popup_html(str_replace(' ', 'T', substr($data['starts_at'],0,16))); ?>"></div>
<div class="popup-field"><label for="ends_at">Data e hora de fim</label><input type="datetime-local" id="ends_at" name="ends_at" required value="<?php echo popup_html(str_replace(' ', 'T', substr($data['ends_at'],0,16))); ?>"></div>
<div class="popup-field"><label for="audience">Público</label><select id="audience" name="audience"><option value="all" <?php if ($data['audience']==='all') echo 'selected'; ?>>Todos</option><option value="logged_in" <?php if ($data['audience']==='logged_in') echo 'selected'; ?>>Apenas com login</option></select></div>
<div class="popup-field"><label class="popup-check"><input type="checkbox" name="visible" value="1" <?php if ($data['visible']) echo 'checked'; ?>> Visível</label><small>Oculto por defeito. A visibilidade respeitará o período definido.</small></div>
</div>
<fieldset class="popup-test"><legend>Testar antes de publicar</legend><div class="popup-grid">
<div class="popup-field"><label class="popup-check"><input type="checkbox" name="test_mode" value="1" <?php if ($data['test_mode']) echo 'checked'; ?>> Modo teste</label><small>Mostra apenas à conta escolhida, mesmo oculto ou fora das datas. Não aparece aos restantes visitantes.</small></div>
<div class="popup-field"><label for="test_user_email">Utilizador de teste (email da conta)</label><input type="email" id="test_user_email" name="test_user_email" value="<?php echo popup_html($data['test_user_email']); ?>" autocomplete="off"><small>Usa uma conta de cliente ativa e entra nessa conta no site. Só é obrigatório no modo teste.</small></div>
</div></fieldset>
<div class="popup-actions"><button class="btn btn-primary" type="submit">Guardar popup</button><a class="btn btn-default" href="list.php">Cancelar</a></div>
</form>
<?php popup_layout_end(); ?>
