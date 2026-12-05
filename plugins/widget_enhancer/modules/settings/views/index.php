<?php

if(!defined('PROJECT_VERSION')) exit;

$widgets_status = widget_enhancer::widgets_status();
$widgets = array();
if($widgets_status === 'available')
{
    $query = db_query("select id, name, title, is_active, display_chart, chart_type from app_widgets where type='summary' order by name, id");
    while($row = db_fetch_array($query)) $widgets[] = $row;
}
?>

<ul class="page-breadcrumb breadcrumb">
    <li><?= widget_enhancer::escape(widget_enhancer::text('plugin_name')) ?></li>
</ul>

<h3 class="page-title">
    <?= widget_enhancer::escape(widget_enhancer::text('plugin_name')) ?>
    <a class="help-icon" title="<?= widget_enhancer::escape(widget_enhancer::text('help')) ?>"
       href="<?= widget_enhancer::escape(url_for('widget_enhancer/settings/help')) ?>"
       onclick="open_dialog(this.href); return false;" aria-label="<?= widget_enhancer::escape(widget_enhancer::text('help')) ?>"><i class="fa fa-question-circle" aria-hidden="true"></i></a>
    <small><a class="text-muted" href="<?= widget_enhancer::escape(url_for('widget_enhancer/settings/help')) ?>"
              onclick="open_dialog(this.href); return false;" title="<?= widget_enhancer::escape(widget_enhancer::text('version_details')) ?>">v<?= widget_enhancer::escape(widget_enhancer::VERSION) ?></a></small>
</h3>
<p><?= widget_enhancer::escape(widget_enhancer::text('intro')) ?></p>

<?php if(isset($_GET['saved'])): ?>
    <div class="alert alert-success"><?= widget_enhancer::escape(widget_enhancer::text('saved')) ?></div>
<?php endif; ?>

<?php if($widgets_status !== 'available'): ?>
    <div class="alert alert-warning"><?= widget_enhancer::escape(widget_enhancer::text($widgets_status)) ?></div>
<?php elseif(!$widgets): ?>
    <div class="alert alert-info"><?= widget_enhancer::escape(widget_enhancer::text('no_widgets')) ?></div>
<?php else: ?>
<div class="table-scrollable">
    <table id="we-widget-list" class="table table-striped table-bordered table-hover">
        <thead>
            <tr>
                <th width="100%"><?= widget_enhancer::escape(widget_enhancer::text('widget')) ?></th>
                <th class="we-settings-column"><?= widget_enhancer::escape(widget_enhancer::text('settings')) ?></th>
                <th class="we-status-column text-center"><?= widget_enhancer::escape(widget_enhancer::text('status')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($widgets as $widget): ?>
            <?php $widget_config = widget_enhancer::get_config((int)$widget['id']); ?>
            <tr>
                <td><?= widget_enhancer::escape($widget['name']) ?></td>
                <td class="we-settings-column">
                    <?= button_tag(widget_enhancer::escape(widget_enhancer::text('configure')), url_for('widget_enhancer/settings/form', 'widget_id=' . (int)$widget['id']), true, array('class' => 'btn btn-default btn-sm')) ?>
                </td>
                <td class="we-status-column text-center">
                    <?php if(!empty($widget_config['enabled'])): ?>
                        <span class="text-success">
                            <i class="fa fa-check-circle" aria-hidden="true"></i>
                            <?= widget_enhancer::escape(widget_enhancer::text('status_enabled')) ?>
                        </span>
                    <?php else: ?>
                        <span class="text-muted">
                            <i class="fa fa-circle-o" aria-hidden="true"></i>
                            <?= widget_enhancer::escape(widget_enhancer::text('status_disabled')) ?>
                        </span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="text-muted"><?= widget_enhancer::escape(widget_enhancer::text('disable_note')) ?></p>
<?php endif; ?>
