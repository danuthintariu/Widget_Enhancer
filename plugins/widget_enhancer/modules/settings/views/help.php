<?php

if(!defined('PROJECT_VERSION')) exit;
?>

<?= ajax_modal_template_header(widget_enhancer::escape(widget_enhancer::text('plugin_name') . ' — ' . widget_enhancer::text('help'))) ?>

<div class="modal-body">
    <p><?= widget_enhancer::escape(widget_enhancer::text('help_overview')) ?></p>

    <h4><?= widget_enhancer::escape(widget_enhancer::text('help_configuration_title')) ?></h4>
    <p><?= widget_enhancer::escape(widget_enhancer::text('help_configuration')) ?></p>

    <h4><?= widget_enhancer::escape(widget_enhancer::text('help_title_link_title')) ?></h4>
    <p><?= widget_enhancer::escape(widget_enhancer::text('help_title_link')) ?></p>

    <h4><?= widget_enhancer::escape(widget_enhancer::text('help_quickview_title')) ?></h4>
    <p><?= widget_enhancer::escape(widget_enhancer::text('help_quickview')) ?></p>

    <h4><?= widget_enhancer::escape(widget_enhancer::text('help_fields_title')) ?></h4>
    <p><?= widget_enhancer::escape(widget_enhancer::text('help_fields')) ?></p>

    <hr>
    <p><strong><?= widget_enhancer::escape(widget_enhancer::text('version')) ?>:</strong> v<?= widget_enhancer::escape(widget_enhancer::VERSION) ?></p>
    <p><strong><?= widget_enhancer::escape(widget_enhancer::text('author')) ?>:</strong> Danut Hintariu</p>
    <p><strong><?= widget_enhancer::escape(widget_enhancer::text('github')) ?>:</strong> <a href="https://github.com/danuthintariu/Widget_Enhancer" target="_blank" rel="noopener noreferrer">github.com/danuthintariu/Widget_Enhancer</a></p>
    <h4><?= widget_enhancer::escape(widget_enhancer::text('whats_new')) ?></h4>
    <p><?= widget_enhancer::escape(widget_enhancer::text('whats_new_description')) ?></p>
</div>

<?= ajax_modal_template_footer_simple() ?>
