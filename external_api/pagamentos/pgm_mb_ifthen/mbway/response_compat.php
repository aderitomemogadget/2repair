<?php

function ifthen_mbway_pedido_id($response)
{
    if (!is_string($response)) {
        return '';
    }

    $openingTag = '<IdPedido>';
    $start = strpos($response, $openingTag);
    if ($start === false) {
        return '';
    }

    $start += strlen($openingTag);
    $end = strpos($response, '</IdPedido>', $start);
    return $end === false ? '' : substr($response, $start, $end - $start);
}
