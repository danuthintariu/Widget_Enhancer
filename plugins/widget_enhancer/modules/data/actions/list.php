<?php

if(!defined('PROJECT_VERSION')) exit;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if(!IS_AJAX)
{
    http_response_code(400);
    echo json_encode(array('error' => 'AJAX_REQUIRED'));
    exit();
}

try
{
    $result = widget_enhancer::records(
        isset($_GET['widget_id']) ? (int)$_GET['widget_id'] : 0,
        isset($_GET['calc_id']) ? (int)$_GET['calc_id'] : 0,
        isset($_GET['page']) ? (int)$_GET['page'] : 1
    );
    echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
}
catch(Throwable $error)
{
    $code = $error->getMessage();
    $known = array('ACCESS_DENIED', 'DISABLED', 'UNSUPPORTED_CALC', 'FILTER_REPORT_NOT_FOUND');
    if(!in_array($code, $known, true)) $code = 'SERVER_ERROR';
    http_response_code($code === 'ACCESS_DENIED' ? 403 : ($code === 'SERVER_ERROR' ? 500 : 404));
    echo json_encode(array('error' => $code));
    if($code === 'SERVER_ERROR') error_log('[Widget Enhancer] ' . $error->getMessage());
}
exit();
