<?php

if(!defined('PROJECT_VERSION')) exit;

if(isset($app_user) && (int)$app_user['group_id'] === 0)
{
    $menu_section = is_ext_installed() ? 'extension' : 'menu';
    $app_plugin_menu[$menu_section][] = array(
        'title' => widget_enhancer::text('plugin_name'),
        'url' => url_for('widget_enhancer/settings/index'),
        'class' => 'fa-th-large',
    );
}
