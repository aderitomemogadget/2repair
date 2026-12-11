<?php

/**
 * First we check some params from the GET request
 */

if (!isset($_GET['t_key']) || !isset($_GET['id'])) {
    echo "Error: Not enough params";
    exit();
}

/**
 * You have to fetch your account id, the id you use to authenticate yourself with 2.0 APIs
 * @url https://api.prod.easypay.pt/docs#section/Authentication
 * For safety you should check that it matches
 */

if ($api_auth['account_id'] != $_GET['id']) {
    echo "Error: Data mismatch";
    exit();
}

/**
 * If all checks out start to build the response
 */

// Simple mysqli connection as documented at https://www.php.net/manual/en/mysqli-result.fetch-row.php

$mysqli = new mysqli("localhost", "my_user", "my_password", "world");

/* check connection */
if (mysqli_connect_errno()) {
    printf("Connect failed: %s\n", mysqli_connect_error());
    exit();
}

$xml = '<?xml version="1.0" encoding="ISO-8859-1" ?>' . PHP_EOL;
//Output XML
$xml.= '<get_detail>' . PHP_EOL;

global $result;

try {

    //Fetch Payment Details from your notifications table and order details, you may need more than one query
    $query = 'SELECT * FROM easypay_notifications_table
            WHERE  t_key = ' . $_GET['t_key'];

    $result = $mysqli->query($query);

    $obj = $result->fetch_object();

    //Header
    $xml.= '<ep_status>'      . 'ok'               .'</ep_status>' . PHP_EOL;
    $xml.= '<ep_message>'     . 'success'          .'</ep_message>' . PHP_EOL;
    $xml.= '<ep_value>'       . $obj->ep_value     .'</ep_value>' . PHP_EOL;
    $xml.= '<t_key>'          . $obj->t_key        .'</t_key>' . PHP_EOL;
    //Order Information
    $xml.= '<order_info>' . PHP_EOL;

    $xml.= '<total_taxes>'            . $obj->taxes . '</total_taxes>' . PHP_EOL;
    $xml.= '<total_including_taxes>'  . $obj->total . '</total_including_taxes>' . PHP_EOL;
    $xml.= '<bill_name>'              . $obj->billing_first_name  . ' ' . $obj->billing_first_name . '</bill_name>'  . PHP_EOL;
    $xml.= '<shipp_name>'             . $obj->shipping_first_name . ' ' . $obj->shipping_last_name . '</shipp_name>' . PHP_EOL;
    $xml.= '<bill_address_1>'         . $obj->billing_address_1     . '</bill_address_1>' . PHP_EOL;
    $xml.= '<shipp_adress_1>'         . $obj->shipping_address_1    . '</shipp_adress_1>' . PHP_EOL;
    $xml.= '<bill_address_2>'         . $obj->billing_address_2     . '</bill_address_2>' . PHP_EOL;
    $xml.= '<shipp_adress_2>'         . $obj->shipping_address_2    . '</shipp_adress_2>' . PHP_EOL;
    $xml.= '<bill_city>'              . $obj->billing_city          . '</bill_city>' . PHP_EOL;
    $xml.= '<shipp_city>'             . $obj->shipping_city         . '</shipp_city>' . PHP_EOL;
    $xml.= '<bill_zip_code>'          . $obj->billing_postcode      . '</bill_zip_code>' . PHP_EOL;
    $xml.= '<shipp_zip_code>'         . $obj->shipping_postcode     . '</shipp_zip_code>' . PHP_EOL;
    $xml.= '<bill_country>'           . $obj->billing_country       . '</bill_country>' . PHP_EOL;
    $xml.= '<shipp_country>'          . $obj->shipping_country      . '</shipp_country>' . PHP_EOL;

    $xml.= '</order_info>' . PHP_EOL;

    // Now we get all the items in the order insert them into the XML response
    $xml.= '<order_detail>' . PHP_EOL;
    foreach ( $order->get_items() as $item ) {
        $xml.= '<item>' . PHP_EOL;
        $xml.= '<item_description>'   . $item['name']       . '</item_description>' . PHP_EOL;
        $xml.= '<item_quantity>'      . $item['qty']        . '</item_quantity>' . PHP_EOL;
        $xml.= '<item_total>'         . $item['line_total'] . '</item_total>' . PHP_EOL;
        $xml.= '</item>' . PHP_EOL;
    }
    $xml.= '</order_detail>' . PHP_EOL;

} catch (Exception $ex) {
    $xml.= '<ep_status>'      . 'err'                .'</ep_status>' . PHP_EOL;
    $xml.= '<ep_message>'     . $ex->getMessage()    .'</ep_message>' . PHP_EOL;
    $xml.= '<ep_entity>'      . $obj->ep_entity      .'</ep_entity>' . PHP_EOL;
    $xml.= '<ep_reference>'   . $obj->ep_reference   .'</ep_reference>' . PHP_EOL;
    $xml.= '<ep_value>'       . $obj->ep_value       .'</ep_value>' . PHP_EOL;
}

$xml.= '</get_detail>' . PHP_EOL;
echo $xml;