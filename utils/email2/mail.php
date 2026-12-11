<?php
    ini_set("register_globals","1");
    ini_set("max_execution_time","160000");
    ini_set("max_input_time","160000");
    ini_set("memory_limit","10024M");
    ini_set("post_max_size","8M");
    ini_set("upload_max_filesize","8M");
    include "../../conf/conf.php";


    require '../../external_api/PHPMailer-master/src/PHPMailer.php';
    require '../../external_api/PHPMailer-master/src/Exception.php';
    require '../../external_api/PHPMailer-master/src/SMTP.php';
    require '../../external_api/PHPMailer-master/src/OAuth.php';

$mail = new PHPMailer(true);
try {
    //Server settings
    $mail->SMTPDebug = 2;                               // Enable verbose debug output
    $mail->isSMTP();                                    // Set mailer to use SMTP

    $mail->Host     = $GLOBALS['Default_SMTP'];
	$mail->SMTPAuth = true;
	$mail->Username = $GLOBALS['Default_SMTP_login'];
	$mail->Password = $GLOBALS['Default_SMTP_pass'];
	$mail->From     = $GLOBALS['Default_SMTP_Email'];

    $mail->SMTPSecure = 'tls';                          // Enable TLS encryption, `ssl` also accepted
    $mail->Port = 587;                                  // TCP port to connect to

    //Recipients
    $mail->setFrom($GLOBALS['Default_SMTP_Email'], 'TESTE');
    $mail->addAddress('aderitofernandes@gmail.com', 'Adérito Fernandes');     // Add a recipient

    //Content
    $mail->isHTML(true);                                  // Set email format to HTML
    $mail->Subject = 'Here is the subject';
    $mail->Body    = 'This is the HTML message body <b>in bold!</b>';
    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo 'Message could not be sent.';
    echo 'Mailer Error: ' . $mail->ErrorInfo;
}
