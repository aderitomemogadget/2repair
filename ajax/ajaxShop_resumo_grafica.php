<?php
	$path=dirname( __FILE__ ) . '/../core/';
	include $path . 'core_files.php';

	$return='';
	if(isset($_POST['codes']) && $_POST['codes'] != '' && isset($_POST['prodid']) && intval($_POST['prodid']) > 0  )
	{
		$return .=print('<div class="row">');
		$return .=print('<div class="col-md-12 row preco_prod">');
		$return .=print(gera_resumo_carrinho_grafica($_POST['prodid'],";".$_POST['codes'],$_POST['quantidade'],$_POST['lar'] ,$_POST['alt'],1));
		$return .=print('</div>');

		$return .=print('<div class="col-md-12 resumo_produto_texto"> <p class="resumo">RESUMO</p>');
		$return .=print(gera_resumo($_POST['prodid'],$_POST['codes'],$_POST['tempo'],$_POST['lar'] ,$_POST['alt']));
		$return .=print('</div>');
		$return .=print('</div>');

	}
	return $return;
?>