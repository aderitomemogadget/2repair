<?php

function spreadsheetLoadLibrary($legacyLoader)
{
    if (PHP_VERSION_ID >= 80000) {
        require_once '/var/lib/2repair-spreadsheets/vendor/autoload.php';
    } else {
        require_once $legacyLoader;
    }
}

function spreadsheetCreateReader($type)
{
    if (PHP_VERSION_ID >= 80000) {
        $readerTypes = array('Excel2007' => 'Xlsx', 'Excel5' => 'Xls');
        return \PhpOffice\PhpSpreadsheet\IOFactory::createReader(isset($readerTypes[$type]) ? $readerTypes[$type] : $type);
    }

    return PHPExcel_IOFactory::createReader($type);
}

function spreadsheetCreateReaderForFile($path)
{
    if (PHP_VERSION_ID >= 80000) {
        return \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
    }

    return PHPExcel_IOFactory::createReaderForFile($path);
}
