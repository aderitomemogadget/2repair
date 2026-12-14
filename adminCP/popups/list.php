<?php
require_once __DIR__.'/settings.inc.php';
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim(substr($_GET['q'], 0, 180)) : '';
$page = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$where = $q === '' ? '' : ' WHERE title LIKE '.popup_sql('%'.$q.'%');
$error = '';
$rows = array();
$total = 0;
try {
    $count = popup_rows('SELECT COUNT(*) AS total FROM site_popups'.$where);
    $total = (int)$count[0]['total'];
    $pages = max(1, (int)ceil($total / 20));
    $page = min($page, $pages);
    $rows = popup_rows('SELECT * FROM site_popups'.$where.' ORDER BY starts_at DESC,id DESC LIMIT '.(($page-1)*20).',20');
} catch (RuntimeException $e) { $error = $e->getMessage(); }
popup_layout_start('Popups');
if ($error) echo '<div class="alert alert-danger">'.popup_html($error).'</div>';
if (isset($_SESSION['popup_saved'])) {
    echo '<div class="alert alert-success">Popup guardado.</div>';
    unset($_SESSION['popup_saved']);
}
?>
<div class="popup-panel popup-toolbar">
    <form method="get" action="list.php"><label for="q">Pesquisar título</label><input id="q" name="q" value="<?php echo popup_html($q); ?>"><button class="btn btn-default" type="submit">Pesquisar</button><a href="list.php">Limpar</a></form>
    <a class="btn btn-primary" href="pagina.php">Criar popup</a>
</div>
<div class="popup-panel popup-scroll"><table class="popup-table">
<thead><tr><th>Título</th><th>Visível</th><th>Situação</th><th>Público</th><th>Início</th><th>Fim</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $row) { ?>
<tr><td><?php echo popup_html($row['title']); ?></td><td><?php echo $row['visible'] ? 'Sim' : 'Não'; ?></td><td><span class="popup-badge"><?php echo popup_html(popup_status($row)); ?></span></td><td><?php echo $row['audience'] === 'logged_in' ? 'Apenas com login' : 'Todos'; ?></td><td><?php echo popup_html($row['starts_at']); ?></td><td><?php echo popup_html($row['ends_at']); ?></td><td><a class="btn btn-default" href="pagina.php?id=<?php echo (int)$row['id']; ?>">Editar</a></td></tr>
<?php } ?>
<?php if (!$rows && !$error) echo '<tr><td colspan="7">Nenhum popup encontrado.</td></tr>'; ?>
</tbody></table></div>
<?php if (!$error && $pages > 1) { ?>
<nav class="popup-pages" aria-label="Páginas de popups">
<?php for ($p=max(1,$page-3);$p<=min($pages,$page+3);$p++) { ?>
<a class="btn <?php echo $p===$page ? 'btn-primary' : 'btn-default'; ?>" <?php if ($p===$page) echo 'aria-current="page"'; ?> href="list.php?pagina=<?php echo $p; ?>&amp;q=<?php echo rawurlencode($q); ?>"><?php echo $p; ?></a>
<?php } ?></nav>
<?php } popup_layout_end(); ?>
