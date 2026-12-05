<?php

if(!defined('PROJECT_VERSION')) exit;

$selected_id = isset($_GET['widget_id']) ? (int)$_GET['widget_id'] : 0;
$selected = $selected_id ? db_fetch_array(db_query("select id, name from app_widgets where id={$selected_id} and type='summary' limit 1")) : false;

if(!$selected)
{
    echo ajax_modal_template_header(widget_enhancer::escape(widget_enhancer::text('plugin_name')));
    echo '<div class="modal-body"><div class="alert alert-info">' . widget_enhancer::escape(TEXT_NO_RECORDS_FOUND) . '</div></div>';
    echo ajax_modal_template_footer_simple();
    return;
}

$config = widget_enhancer::get_config($selected_id);
$entities = array();
$query = db_query("select distinct c.entities_id, e.name from app_widgets_calc c inner join app_entities e on c.entities_id=e.id where c.widget_id={$selected_id} and c.type='COUNT' order by e.name");
while($row = db_fetch_array($query)) $entities[] = $row;
?>

<?= ajax_modal_template_header(widget_enhancer::escape($selected['name'])) ?>

<?= form_tag('we_settings_form', widget_enhancer::escape(url_for('widget_enhancer/settings/index', 'action=save&widget_id=' . $selected_id)), array('id' => 'we-settings-form', 'class' => 'form-horizontal')) ?>
<div class="modal-body">
    <div class="form-body">
        <div class="form-group">
            <label class="control-label col-md-4" for="we-enabled"><?= widget_enhancer::escape(widget_enhancer::text('enabled')) ?></label>
            <div class="col-md-8"><input id="we-enabled" type="checkbox" name="enabled" value="1" <?= !empty($config['enabled']) ? 'checked' : '' ?>></div>
        </div>
        <div class="form-group">
            <label class="control-label col-md-4" for="we-title-url"><?= widget_enhancer::escape(widget_enhancer::text('title_url')) ?></label>
            <div class="col-md-8">
                <input id="we-title-url" class="form-control" type="text" name="title_url" maxlength="2000" value="<?= widget_enhancer::escape($config['title_url'] ?? '') ?>" placeholder="/index.php?module=items/items&amp;path=21">
                <p class="help-block"><?= widget_enhancer::escape(widget_enhancer::text('title_help')) ?></p>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-md-4" for="we-quickview"><?= widget_enhancer::escape(widget_enhancer::text('quickview')) ?></label>
            <div class="col-md-8"><input id="we-quickview" type="checkbox" name="quickview" value="1" <?= !empty($config['quickview']) ? 'checked' : '' ?>></div>
        </div>
        <div id="we-quickview-options" <?= empty($config['quickview']) ? 'style="display:none"' : '' ?>>
            <div class="form-group">
                <label class="control-label col-md-4" for="we-page-size"><?= widget_enhancer::escape(widget_enhancer::text('page_size')) ?></label>
                <div class="col-md-8"><input id="we-page-size" class="form-control input-small" type="number" name="page_size" min="10" max="50" value="<?= (int)($config['page_size'] ?? 20) ?>"></div>
            </div>

            <h4 class="form-section"><?= widget_enhancer::escape(widget_enhancer::text('fields')) ?></h4>
            <p class="text-muted"><?= widget_enhancer::escape(widget_enhancer::text('fields_note')) ?></p>

            <?php if(!$entities): ?>
                <div class="alert alert-info"><?= widget_enhancer::escape(widget_enhancer::text('no_fields')) ?></div>
            <?php endif; ?>

            <?php foreach($entities as $entity): ?>
                <?php
                    $entity_id = (int)$entity['entities_id'];
                    $selected_fields = $config['fields'][(string)$entity_id] ?? array();
                    if(!is_array($selected_fields)) $selected_fields = array();
                    $selected_fields = array_values(array_diff(array_unique(array_map('intval', $selected_fields)), array((int)fields::get_heading_id($entity_id))));
                    $field_count = min(count($selected_fields), 8);
                    $counter_text = str_replace(
                        array('{selected}', '{limit}'),
                        array((string)$field_count, '8'),
                        widget_enhancer::text('selected_fields_count')
                    );
                ?>
                <div class="we-fields-group">
                    <h4 id="we-fields-heading-<?= $entity_id ?>" class="we-entity-name"><?= widget_enhancer::escape($entity['name']) ?></h4>
                    <select
                        id="we-fields-<?= $entity_id ?>"
                        class="form-control chosen-select input-xlarge we-field-select"
                        name="fields[<?= $entity_id ?>][]"
                        multiple="multiple"
                        data-max-fields="8"
                        data-placeholder="<?= widget_enhancer::escape(widget_enhancer::text('select_fields_placeholder')) ?>"
                        aria-labelledby="we-fields-heading-<?= $entity_id ?>"
                        aria-describedby="we-fields-count-<?= $entity_id ?> we-fields-notice-<?= $entity_id ?>"
                    >
                    <?php foreach(widget_enhancer::field_options($entity_id) as $field): ?>
                        <option value="<?= (int)$field['id'] ?>" <?= in_array((int)$field['id'], $selected_fields, true) ? 'selected' : '' ?>><?= widget_enhancer::escape($field['name']) ?></option>
                    <?php endforeach; ?>
                    </select>
                    <p class="help-block" id="we-fields-count-<?= $entity_id ?>" aria-live="polite"
                       data-counter-template="<?= widget_enhancer::escape(widget_enhancer::text('selected_fields_count')) ?>"><?= widget_enhancer::escape($counter_text) ?></p>
                    <p class="help-block" id="we-fields-notice-<?= $entity_id ?>" aria-live="polite"></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?= ajax_modal_template_footer(widget_enhancer::escape(widget_enhancer::text('save'))) ?>
</form>

<script>
(function () {
    'use strict';

    const toggle = document.getElementById('we-quickview');
    const options = document.getElementById('we-quickview-options');
    if (!toggle || !options) return;

    function updateQuickViewOptions() {
        options.style.display = toggle.checked ? '' : 'none';
    }

    toggle.addEventListener('change', updateQuickViewOptions);
    updateQuickViewOptions();
})();

(function () {
    'use strict';

    function initializeFieldSelectors() {
        document.querySelectorAll('.we-field-select').forEach(function (select) {
            const limit = Number(select.getAttribute('data-max-fields')) || 8;
            const suffix = select.id.slice('we-fields-'.length);
            const counter = document.getElementById('we-fields-count-' + suffix);
            const notice = document.getElementById('we-fields-notice-' + suffix);
            const counterTemplate = counter ? counter.getAttribute('data-counter-template') : '';
            const maximumMessage = <?= json_encode(widget_enhancer::text('field_limit_reached'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?>;
            const selectedValues = () => Array.from(select.selectedOptions, option => option.value);
            let lastValid = selectedValues();

            function updateCounter() {
                if (counter) {
                    counter.textContent = counterTemplate
                        .replace('{selected}', String(selectedValues().length))
                        .replace('{limit}', String(limit));
                }
            }

            select.addEventListener('change', function () {
                const current = selectedValues();
                if (current.length > limit) {
                    const permitted = new Set(lastValid);
                    Array.from(select.options).forEach(option => {
                        option.selected = permitted.has(option.value);
                    });
                    if (window.jQuery) window.jQuery(select).trigger('chosen:updated');
                    if (notice) notice.textContent = maximumMessage;
                } else {
                    lastValid = current;
                    if (notice) notice.textContent = '';
                }
                updateCounter();
            });

            if (window.jQuery && window.jQuery.fn.chosen) {
                const $select = window.jQuery(select);
                if (!$select.data('chosen')) {
                    const width = (typeof is_mobile !== 'undefined' && is_mobile) ? '100%' : '480px';
                    $select.chosen({
                        width: width,
                        search_contains: true,
                        max_selected_options: limit,
                        placeholder_text_multiple: select.getAttribute('data-placeholder') || '',
                    });
                    if (window.jQuery.fn.chosenSortable) $select.chosenSortable();
                }
                const chosen = $select.data('chosen');
                if (chosen) chosen.max_selected_options = limit;
                $select.on('chosen:maxselected', function () {
                    if (notice) notice.textContent = maximumMessage;
                });
            }
            updateCounter();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeFieldSelectors, {once: true});
    } else {
        initializeFieldSelectors();
    }
})();
</script>
