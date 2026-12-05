<?php

if(!defined('PROJECT_VERSION')) exit;

if(!defined('AVAILABLE_PLUGINS') || !in_array('widget_enhancer', array_map('trim', explode(',', AVAILABLE_PLUGINS)), true))
{
    redirect_to('dashboard/access_forbidden');
}
if(!isset($app_user['id']) || (int)$app_user['group_id'] !== 0)
{
    redirect_to('dashboard/access_forbidden');
}
if(!widget_enhancer::widgets_available() &&
    ($app_module_path === 'widget_enhancer/settings/form' || $app_module_action === 'save'))
{
    redirect_to('widget_enhancer/settings/index');
}
$app_title = app_set_title(widget_enhancer::text('plugin_name'));
