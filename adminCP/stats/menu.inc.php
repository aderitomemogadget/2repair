<style>
A.brancoa{			FONT-SIZE:11px;COLOR:#fff;FONT-FAMILY:verdana;TEXT-DECORATION:none}
A.brancoa:active{	FONT-SIZE:11px;COLOR:#fff;FONT-FAMILY:verdana;TEXT-DECORATION:none}
A.brancoa:link{		FONT-SIZE:11px;COLOR:#fff;FONT-FAMILY:verdana;TEXT-DECORATION:none}
A.brancoa:hover{	FONT-SIZE:11px;COLOR:#ccc;FONT-FAMILY:verdana;TEXT-DECORATION:none}

@keyframes blink {
	0% { opacity: 1; }
	50% { opacity: 0; }
	100% { opacity: 1; }
}

.text_piscar {
	animation: blink 2s infinite;
}
</style>
<table class="titulo_janela" width="100%" border=0 cellspacing=0 cellpadding=0 height="50">
<tr>
	<td height="20" class="branco" align="center">
		<a class="brancoa" href="index.php">HOJE</a> | <a class="brancoa" href="geral.php?grafico=<?=$grafico?>&ano=<?=$ano?>&mes=<?=$mes?>&d=<?=$d?>&f_data1=<?=$f_data1?>&f_data2=<?=$f_data2?>">RESUMO GERAL</a>
		| <a class="brancoa" href="produtos.php?grafico=<?=$grafico?>&ano=<?=$ano?>&mes=<?=$mes?>&d=<?=$d?>&f_data1=<?=$f_data1?>&f_data2=<?=$f_data2?>">VENDAS</a> | <a class="brancoa" href="all.php?grafico=<?=$grafico?>&ano=<?=$ano?>&mes=<?=$mes?>&d=<?=$d?>&f_data1=<?=$f_data1?>&f_data2=<?=$f_data2?>">VER TUDO</a>
	</td>
</tr>
</table>

<?php
if($GLOBALS['save_stats'] == 0){
	?>
	<table class="subtitulo_janela" width="100%" border=0 cellspacing=0 cellpadding=5 height="50">
		<tr>
			<td height="20" class="branco" align="center"><b class="text_piscar">Esta área está inativa, caso pretenda ativar pf. contacte a memogadget, alternativamente sugerimos a incorporação do google analitics</b></td>
		</tr>
	</table>
	<?
}
