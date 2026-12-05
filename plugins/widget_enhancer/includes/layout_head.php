<?php

if(!defined('PROJECT_VERSION')) exit;

if(!isset($app_user['id']) || !widget_enhancer::widgets_available()) return;
$configs = widget_enhancer::list_enabled();
$GLOBALS['widget_enhancer_has_assets'] = $configs || $app_module_path === 'widget_enhancer/settings/index';
if(!$configs) return;

$payload = json_encode(array(
    'widgets' => $configs,
    'endpoint' => url_for('widget_enhancer/data/list'),
    'strings' => array(
        'close' => widget_enhancer::text('close'),
        'loading' => widget_enhancer::text('loading'),
        'empty' => widget_enhancer::text('empty'),
        'load_error' => widget_enhancer::text('load_error'),
        'previous' => widget_enhancer::text('previous'),
        'next' => widget_enhancer::text('next'),
        'records' => widget_enhancer::text('records'),
        'record' => widget_enhancer::text('record'),
    ),
), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);

echo '<script>window.widgetEnhancerConfig=' . $payload . ';</script>';
echo '<script src="' . widget_enhancer::escape(url_for_file('plugins/widget_enhancer/assets/widget_enhancer.js?v=1.0')) . '"></script>';
