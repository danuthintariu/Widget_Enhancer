<?php

if(!defined('PROJECT_VERSION')) exit;

if(!empty($GLOBALS['widget_enhancer_has_assets']))
{
    echo '<link rel="stylesheet" href="' . widget_enhancer::escape(url_for_file('plugins/widget_enhancer/assets/widget_enhancer.css?v=1.0')) . '">';
}

if($app_module_path !== 'widgets/index' || !isset($app_user['id']) || (int)$app_user['group_id'] !== 0 || !widget_enhancer::widgets_available()) return;

$groups_onclick = "location.href='" . url_for('widgets/groups') . "'";
$button_html = button_tag(
    widget_enhancer::escape(widget_enhancer::text('plugin_name')),
    url_for('widget_enhancer/settings/index'),
    false,
    array('class' => 'btn btn-default')
);
$js_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

echo '<script>
jQuery(function($) {
    var groupsOnclick = ' . json_encode($groups_onclick, $js_flags) . ';
    var groupButton = $("button").filter(function() {
        return this.getAttribute("onclick") === groupsOnclick;
    }).first();

    if(!groupButton.length || document.getElementById("we-widget-enhancer-button")) return;

    var button = $(' . json_encode($button_html, $js_flags) . ');
    button.attr("id", "we-widget-enhancer-button");
    groupButton.after(document.createTextNode(" "), button);
});
</script>';
