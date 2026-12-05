<?php

if(!defined('PROJECT_VERSION')) exit;

if(!defined('AVAILABLE_PLUGINS') || !in_array('widget_enhancer', array_map('trim', explode(',', AVAILABLE_PLUGINS)), true) || !isset($app_user['id']))
{
    http_response_code(403);
    exit();
}
if(!widget_enhancer::widgets_available())
{
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => 'UNSUPPORTED_WIDGETS'));
    exit();
}
