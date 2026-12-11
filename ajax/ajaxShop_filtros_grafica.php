<?php
	$path=dirname( __FILE__ ) . '/../core/';
	include $path . 'core_files.php';

	//$return='';
	if(isset($_POST['codes']) && $_POST['codes'] != '' && isset($_POST['prodid']) && intval($_POST['prodid']) > 0 && isset($_POST['desejado']) )
	{
		global $DB_host,$DB_user,$DB_pass,$DB_name;
		$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
		// vamos buscar as categrorias e valores que o utilizador pretende e verificar em quantos combos eles se encontram presentes
		$opcoes_escolhidas=explode(';',$_POST['desejado']);
		$condicao='';
		foreach ($opcoes_escolhidas as $opt)
		{
			$condicao.=' and (obj_combo2 like "%;'.$opt.';" OR obj_combo2 like ";'.$opt.';%" OR obj_combo2 like "%;'.$opt.';%" )';
		}
		$combos[]='';
		$obj=new DataObj;
		$sql="Select DISTINCT obj_id, obj_combo2 from products_objs_combo where obj_ativo='1' and obj_val='1' and obj_type_id=".$_POST['prodid']." ".$condicao.$count;
		$obj->db_open($db_link,$DB_name,$sql);
		while(!$obj->EOF())
		{
			$combos[]=$obj->db_data['obj_combo2'];
			$obj->db_next();
			$i++;
		}
		$obj->db_close();
		// agora construimos os arrays com os valores que cada categoria pode ter
		$valores_cat[][]='';
		for($i=1;$i<=count($combos);$i++)
		{
			$valores= explode(";", $combos[$i]);
			for($j=1;$j<=count($valores);$j++)
			{
				$valores_cat_tmp=explode("-",$valores[$j]);
				if(!array_search('1', $valores_cat[$valores_cat_tmp[0]]))$valores_cat[$valores_cat_tmp[0]][]=$valores_cat_tmp[1];  // isto terá que ser mellhorado
			}
		}
		$rs=new DataObj;
		$sql="Select ID_ORG from products where ID=".$_POST['prodid'];
		$rs->db_open($db_link,$DB_name,$sql);
		if(!$rs->EOF())
		{
			$fam_id=$rs->db_data['ID_ORG'];
		}
		else
		{
			$fam_id=0;
			$return.= print('Aconteceu um erro!');
		}
		$rs->db_close();
		$return.= print(filtros_ficha_produto_grafica($_POST['prodid'],$fam_id, $_POST['desejado'], $valores_cat));
	}
	return $return;
?>