<?php

    die();


$includes_path="../includes/";
include $includes_path."includes.inc.php";

set_time_limit(0);
ini_set("display_errors",1);


 



//$hConn=OpenConnection(erp_Server,erp_UserName,erp_db_password);
//$obj=new clsRecordset;

 /* $db_link=OpenConnection(erp_Server,erp_UserName,erp_db_password);
 $rs = new clsRecordset;
        $sql="select count(*) as existe from  tab_lista_ftp_image where ref = 'ADIFB127';";
        
        $rs->Open($db_link,erp_DBName,$sql);
        //print_r($rs);
          $exe_sql =  $rs->aFields["existe"];
          $rs->close();
        echo "pode_exc:".$exe_sql ;
die();
*/
// Dados do servidor
$servidor = "www.sorefoz.pt"; // Endereço
$usuario = "loj9259"; // Usuário
$senha = "Kyunhu#23"; // Senha

// Abre a conexão com o servidor FTP
$ftp = ftp_connect($servidor); // Retorno: true ou false

// Faz o login no servidor FTP
$login = ftp_login($ftp, $usuario, $senha); // Retorno: true ou false

if (isset($login)) {
    echo "conectado<br>";
}else{
    echo "não conectado";
}


$lista = ftp_nlist($ftp, '/');//ftp_rawlist($ftp, '/');
if($_GET['lista']==1){
ftp_pasv($ftp, true) or die("Unable switch to passive mode");

 /*foreach($lista as $key=>$dat) {
            echo $key."=>".$dat."<br>";
       }
*/

$buff = ftp_rawlist($ftp, '/');
print_r($buff);
die();

print_r($lista);
ftp_close($ftp);
die();
}


//slv_lst_arq_ftp($lista);


/*
if (in_array($ficheiro, $lista)) {
        echo 'existe <br>';

         if( ftp_get($ftp, "../bizizi1/img_upload/produtos_1/2.jpg",$ficheiro, FTP_BINARY)){
            echo "File transfer successful";
            }else{
                echo "deu ruim copio não";
            }
        

} else {
    echo 'deu ruim.... não existe';
}
*/


ftp_close($ftp);
die();

function slv_lst_arq_ftp($lista){
//global $Server,$UserName,$db_password,$DBName;
    $db_link=OpenConnection(erp_Server,erp_UserName,erp_db_password);

   

    $sql="CREATE  TABLE IF NOT EXISTS tab_lista_ftp_image (
                      ID int NOT NULL AUTO_INCREMENT,
                      prod int,
                      ref varchar(200),
                      arquivo varchar(255), 
                      copia int(1) DEFAULT 0,
                       PRIMARY KEY (ID)
                      );";
        $res = ExecQuery($db_link,erp_DBName,$sql);
       // die($sql);
     
             foreach($lista as $key=>$dat) {  

                $dados = str_replace('/', '', $dat);
                $ref = explode(".",$dados);
                       
                        /*
                        if($key == 5 ){
                        //print_r($lista);

                        echo '<pre>';
                        echo($dat);
                        echo '</pre>';

                        echo '<pre>';
                        echo($dados);
                        echo '</pre>';

                        echo '<pre>';
                        print_r($ref);
                        echo '</pre>';
                        die();

                        }*/

                        if($ref[0] != ''){
                                $rs = new clsRecordset;
                                $sql="select count(*) as existe from  tab_lista_ftp_image where ref = '".$ref[0]."';";
                                
                                $rs->Open($db_link,erp_DBName,$sql);

                                $rs->Open($db_link,erp_DBName,$sql);
                                //print_r($rs);
                                  $exe_sql =  $rs->aFields["existe"];
                                  $rs->close();

                                    if($exe_sql == 0 ){

                                            $sql2 = "INSERT INTO tab_lista_ftp_image SET 
                                                       arquivo = '".$dat."' 
                                                       , ref = '".$ref[0]."' 
                                                       , copia = 0 ; ";
                                            $res = ExecQuery($db_link,erp_DBName,$sql2);
                                    }
                            }   
            }


            $sql3 = " UPDATE tab_lista_ftp_image as a SET a.copia = 1, 
                    a.prod = (select ID from produtos_1 where ref <> '' AND ref = a.ref )
                    WHERE a.ref = (select ref from produtos_1 where ref <> '' AND ref = a.ref )  and a.copia = 0";
            $res = ExecQuery($db_link,erp_DBName,$sql3);
               

}

function confere_product1(){
 global $Server,$UserName,$db_password,$DBName;
    $db_link = OpenConnection($Server,$UserName,$db_password);

}


function copia_ftp($ID, $arquivo,$prod){

$servidor = "bicimotor.pt"; // Endereço
$usuario = "imagens@bicimotor.pt"; // Usuário
$senha = "we2zUZblXg-m"; // Senha

$db_link=OpenConnection(erp_Server,erp_UserName,erp_db_password);

// Abre a conexão com o servidor FTP
$ftp = ftp_connect($servidor); // Retorno: true ou false

// Faz o login no servidor FTP
$login = ftp_login($ftp, $usuario, $senha); // Retorno: true ou false

if (isset($login)) {
    echo "conectado<br>";
}else{
    echo "não conectado";
}

       $dados = str_replace('/', '', $arquivo);
       $ref = explode(".",$dados);

       $ficheiro = $arquivo;//"/010203060.jpg"; 
       $prod_desc = $prod."_1".'.'.$ref[1];

        if( ftp_get($ftp, "../bizizi1/img_upload/produtos_1/".$prod_desc." ",$ficheiro, FTP_BINARY)){
            echo "File transfer successful".$ficheiro ;

           


            }else{
                echo "deu ruim copio não";
            }

             $sql1 = "  update produtos_1 set img_ext = '".$ref[1]."' where ID = {$prod} ; ";
            $res = ExecQuery($db_link,erp_DBName,$sql1);

            
            $sql2 = " UPDATE tab_lista_ftp_image as a SET a.copia = 3 WHERE ID = ".$ID." ;";
            $res = ExecQuery($db_link,erp_DBName,$sql2);


ftp_close($ftp);


}

?>