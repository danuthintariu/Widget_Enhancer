<?php

if(!defined('PROJECT_VERSION')) exit;

if($app_module_action !== 'save') return;

app_check_form_token('widget_enhancer/settings/index');

$widget_id = isset($_GET['widget_id']) ? (int)$_GET['widget_id'] : 0;
$widget = db_fetch_array(db_query("select id from app_widgets where id={$widget_id} and type='summary' limit 1"));
if(!$widget) redirect_to('widget_enhancer/settings/index');

$config = array(
    'enabled' => !empty($_POST['enabled']) ? 1 : 0,
    'title_url' => widget_enhancer::safe_title_url($_POST['title_url'] ?? ''),
    'quickview' => !empty($_POST['quickview']) ? 1 : 0,
    'page_size' => max(10, min(50, (int)($_POST['page_size'] ?? 20))),
    'fields' => array(),
);

$entities = array();
$query = db_query("select distinct entities_id from app_widgets_calc where widget_id={$widget_id} and type='COUNT'");
while($row = db_fetch_array($query)) $entities[] = (int)$row['entities_id'];

$posted = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : array();
foreach($entities as $entity_id)
{
    $allowed = array();
    foreach(widget_enhancer::field_options($entity_id) as $field) $allowed[] = (int)$field['id'];
    $selected = is_array($posted[$entity_id] ?? null) ? $posted[$entity_id] : array();
    $selected = array_map('intval', $selected);
    $config['fields'][(string)$entity_id] = array_slice(array_values(array_unique(array_intersect($selected, $allowed))), 0, 8);
}
widget_enhancer::save($widget_id, $config);
redirect_to('widget_enhancer/settings/index', 'widget_id=' . $widget_id . '&saved=1');
