<?php

/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
error_reporting(E_ALL);
ini_set('display_errors',1);

$body = [
    "key" => "Key Example",
    "method" => "mb",
    "type"	=> "sale",
    "value"	=> 17.5,
    "currency"	=> "EUR",
    "expiration_time" =>"2018-12-31 12:00",
    "capture" => [
        "transaction_key" => "Transaction Key Example",
        "descriptive" => "Descriptive Example",
        "capture_date" => "2018-12-31",
        "account" => [
            "id" => "22ea3cc9-424b-489a-91b7-8955f643dc93",
        ],
    ],
    "customer" => [
        "name" => "Customer Example",
        "email" => "customer@example.com",
        "key" => "Key Example",
        "phone_indicative" => "+351",
        "phone" => "911234567",
        "fiscal_number" =>"PT123456789",
    ],
    "sdd_mandate" => [
    "name" => "Name Example",
    "email" => "sdd_email@example.com",
    "account_holder" => "Account Holder Example",
    "key" => "SDD Key Example",
    "iban" => "PT50002700000001234567833",
    "phone" => "911234567",
    "max_num_debits" =>"12",
    ],
];

$AccountId='7885de09-5880-426d-819b-0ad8419950e5';
$ApiKey='f61f136f-6ff7-4e37-9520-9f64e3cf7a07';

$headers = [
    "AccountId: 5fe2e102-dfee-4880-bd87-1d9a6ec6fdd2",
    "ApiKey: b0ea270d-9f50-4bbc-af58-44fed3df4b2b",
    'Content-Type: application/json',
];
$headers = [
    "AccountId: ".$AccountId,
    "ApiKey: ".$ApiKey,
    'Content-Type: application/json',
];

$curlOpts = [
    CURLOPT_URL => "https://api.prod.easypay.pt/2.0/single",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => 1,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_POSTFIELDS => json_encode($body),
    CURLOPT_HTTPHEADER => $headers,
];

$curl = curl_init();
curl_setopt_array($curl, $curlOpts);
$response_body = curl_exec($curl);
curl_close($curl);
$response = json_decode($response_body, true);
echo '<pre>';
print_r($response);