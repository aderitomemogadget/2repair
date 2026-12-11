<?php
	// Este endpoint apenas atualiza a pre-visualizacao do carrinho.
	$_POST['finalizar'] = 0;
	$_POST['submitform'] = 0;
	unset($_POST['novo_endereco']);
	$path=dirname( __FILE__ ) . '/../core/';
	include $path.'core_files.php';
	carrinho_purchase();
?>
