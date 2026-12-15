<?php

function rma_criar_pdf_moderno(array $config = array())
{
    if (PHP_VERSION_ID < 80000) {
        require_once __DIR__ . '/vendor/autoload.php';
    } else {
        require_once '/var/lib/2repair-rma-pdf/vendor/autoload.php';
        // O PHP-FPM em producao tem uma pasta privada de escrita para o mPDF.
        $tmp = '/var/lib/2repair-rma-pdf/tmp';
        $config['tempDir'] = is_dir($tmp) && is_writable($tmp)
            ? $tmp : '/var/lib/2repair-rma-pdf/runtime-tmp';
    }

    return new \Mpdf\Mpdf($config);
}

function rma_criar_pdf($modo = '', $formato = 'A4')
{
    if (PHP_VERSION_ID >= 80000) {
        return rma_criar_pdf_moderno(array('mode' => $modo, 'format' => $formato));
    }

    if (!class_exists('mPDF', false)) {
        require_once __DIR__ . '/mpdf/mpdf.php';
    }

    return new mPDF($modo, $formato);
}
