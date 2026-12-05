<?php

if(!defined('PROJECT_VERSION')) exit;

class widget_enhancer
{
    const CONFIG_PREFIX = 'WIDGET_ENHANCER_';
    const VERSION = '1.0';

    public static function widgets_status()
    {
        static $status = null;
        if($status !== null) return $status;

        if(version_compare(PROJECT_VERSION, '3.7', '<')) return $status = 'unsupported_version';
        if(!class_exists('widgets', false)) return $status = 'missing_widgets';

        $required = array('app_widgets', 'app_widgets_calc', 'app_widgets_groups');
        $found = array();
        $query = db_query("SHOW TABLES LIKE 'app_widgets%'");
        while($row = db_fetch_array($query))
        {
            $table = reset($row);
            if(in_array($table, $required, true)) $found[$table] = true;
        }

        return $status = (count($found) === count($required) ? 'available' : 'missing_widgets');
    }

    public static function widgets_available()
    {
        return self::widgets_status() === 'available';
    }

    private static function english_strings()
    {
        static $english = null;
        if($english === null)
        {
            $we_lang = array();
            require __DIR__ . '/../languages/english.php';
            $english = is_array($we_lang) ? $we_lang : array();
        }
        return $english;
    }

    public static function text($key)
    {
        global $we_lang;
        if(is_array($we_lang ?? null) && isset($we_lang[$key]) && trim((string)$we_lang[$key]) !== '')
        {
            return $we_lang[$key];
        }
        $english = self::english_strings();
        return $english[$key] ?? $key;
    }

    public static function escape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function key($widget_id)
    {
        return self::CONFIG_PREFIX . (int)$widget_id;
    }

    public static function get_config($widget_id)
    {
        $widget_id = (int)$widget_id;
        $query = db_query("select configuration_value from app_configuration where configuration_name='" . self::key($widget_id) . "' limit 1");
        $row = db_fetch_array($query);
        $stored = $row ? json_decode($row['configuration_value'], true) : array();
        if(!is_array($stored)) $stored = array();

        $merged = array_merge(array(
            'enabled' => 0,
            'title_url' => '',
            'quickview' => 1,
            'fields' => array(),
            'page_size' => 20,
        ), $stored);
        if(!is_array($merged['fields'])) $merged['fields'] = array();
        return $merged;
    }

    public static function list_enabled()
    {
        $configs = array();
        $query = db_query("select c.configuration_name, c.configuration_value, w.id, w.name, w.title, w.is_active, w.type, w.users_groups\n            from app_configuration c inner join app_widgets w on c.configuration_name=concat('" . self::CONFIG_PREFIX . "',w.id)\n            where w.type='summary' and w.is_active=1 and c.configuration_name like '" . self::CONFIG_PREFIX . "%'");

        while($row = db_fetch_array($query))
        {
            $config = json_decode($row['configuration_value'], true);
            if(!is_array($config) || empty($config['enabled'])) continue;
            if(!self::can_see_widget($row)) continue;
            $widget_id = (int)$row['id'];
            $entries = array();
            $calc_query = db_query("select id, name, entities_id, type from app_widgets_calc\n                where widget_id={$widget_id} and is_hidden=0 order by sort_order, name");
            while($calc = db_fetch_array($calc_query))
            {
                $entries[] = array(
                    'id' => (int)$calc['id'],
                    'name' => $calc['name'],
                    'entity' => (int)$calc['entities_id'],
                    'type' => $calc['type'],
                );
            }
            $configs[] = array(
                'widget' => $widget_id,
                'title_url' => self::safe_title_url($config['title_url'] ?? ''),
                'quickview' => !empty($config['quickview']),
                'calcs' => $entries,
            );
        }
        return $configs;
    }

    public static function can_see_widget($widget)
    {
        global $app_user;
        if(!isset($app_user['id'])) return false;
        if((int)$app_user['group_id'] === 0) return true;
        $groups = array_map('trim', explode(',', (string)($widget['users_groups'] ?? '')));
        return in_array((string)(int)$app_user['group_id'], $groups, true);
    }

    public static function can_view_entity($entity_id)
    {
        global $app_user, $app_users_access;
        if((int)$app_user['group_id'] === 0) return true;
        $schema = $app_users_access[$entity_id] ?? users::get_entities_access_schema($entity_id, $app_user['group_id']);
        return users::has_access('view', $schema) || users::has_access('view_assigned', $schema);
    }

    public static function safe_title_url($input)
    {
        $url = trim((string)$input);
        if($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) return '';
        if(strpos($url, '//') === 0 || strpos($url, '\\') !== false) return '';
        if(preg_match('~^https?://~i', $url))
        {
            $parts = parse_url($url);
            $host = strtolower((string)($parts['host'] ?? ''));
            $current = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
            if($host === '' || $host !== strtolower(explode(':', $current)[0])) return '';
            if(isset($parts['user']) || isset($parts['pass'])) return '';
            $path = $parts['path'] ?? '/';
            $url = $path . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
        }
        if(!preg_match('~^/(?!/)~', $url)) return '';
        return $url;
    }

    public static function save($widget_id, $config)
    {
        $key = self::key($widget_id);
        $encoded = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $found = db_fetch_array(db_query("select id from app_configuration where configuration_name='" . $key . "' limit 1"));
        $data = array('configuration_name' => $key, 'configuration_value' => $encoded);
        if($found)
        {
            db_perform('app_configuration', $data, 'update', "id=" . (int)$found['id']);
        }
        else
        {
            db_perform('app_configuration', $data);
        }
    }

    public static function display_field_name($field)
    {
        $name = trim((string)($field['name'] ?? ''));
        return $name !== '' ? $name : fields_types::get_title($field['type']);
    }

    public static function field_options($entity_id)
    {
        $query = db_query("select id, name, type, is_heading from app_fields where entities_id=" . (int)$entity_id . " order by is_heading desc, sort_order, name");
        $results = array();
        $heading_id = (int)fields::get_heading_id($entity_id);
        while($row = db_fetch_array($query))
        {
            if((int)$row['id'] === $heading_id) continue;
            if(in_array($row['type'], array('fieldtype_section', 'fieldtype_action', 'fieldtype_map', 'fieldtype_signature', 'fieldtype_attachments', 'fieldtype_image', 'fieldtype_audio', 'fieldtype_video',
                'fieldtype_input_protected', 'fieldtype_input_encrypted', 'fieldtype_textarea_encrypted',
                'fieldtype_input_file', 'fieldtype_dropbox', 'fieldtype_yandex_disk',
                'fieldtype_google_drive', 'fieldtype_onlyoffice', 'fieldtype_digital_signature'), true)) continue;
            $row['name'] = self::display_field_name($row);
            $results[] = $row;
        }
        return $results;
    }

    public static function safe_field_text($field, $item, $entity_id, $path)
    {
        $type = $field['type'];
        $value = items::prepare_field_value_by_type($field, $item);
        if(!is_scalar($value) && $value !== null) return '';
        $buffer_level = ob_get_level();
        try
        {
            ob_start();
            $rendered = fields_types::output(array(
                'class' => $type,
                'value' => $value,
                'field' => $field,
                'item' => $item,
                'is_listing' => true,
                'reports_id' => 0,
                'path' => $path,
                'redirect_to' => '',
            ));
            while(ob_get_level() > $buffer_level) ob_end_clean();
        }
        catch(Throwable $e)
        {
            while(ob_get_level() > $buffer_level) ob_end_clean();
            return '';
        }
        if(!is_scalar($rendered)) return '';
        $rendered = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', (string)$rendered);
        $plain = html_entity_decode(strip_tags($rendered), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', $plain);
        return function_exists('mb_substr') ? mb_substr(trim($plain), 0, 300, 'UTF-8') : substr(trim($plain), 0, 300);
    }

    private static function role_source($entity_id)
    {
        global $app_entities_cache;

        // The native items/module_top.php reads roles from the parent item for child records.
        $ancestor = (int)($app_entities_cache[$entity_id]['parent_id'] ?? 0);
        $item_expression = 'e.parent_item_id';
        if(!$ancestor)
        {
            $ancestor = (int)$entity_id;
            $item_expression = 'e.id';
        }
        while($ancestor)
        {
            $fields = array();
            $query = db_query("select id from app_fields where entities_id={$ancestor} and type='fieldtype_user_roles' order by id");
            while($field = db_fetch_array($query)) $fields[] = (int)$field['id'];
            if($fields) return array('entity' => $ancestor, 'fields' => $fields, 'item' => $item_expression);

            $parent = (int)($app_entities_cache[$ancestor]['parent_id'] ?? 0);
            if(!$parent) break;
            $item_expression = "(select we_parent_{$ancestor}.parent_item_id from app_entity_{$ancestor} we_parent_{$ancestor} where we_parent_{$ancestor}.id={$item_expression})";
            $ancestor = $parent;
        }

        return false;
    }

    private static function role_join($entity_id, $source, $user_id)
    {
        $source_entity = (int)$source['entity'];
        $fields = implode(',', $source['fields']);
        $item_expression = $source['item'];

        // Restrict the derived table to the current user's roles, then join once to the records.
        return " left join (
            select ri.items_id, ra.id, ra.access_schema, ra.fields_access
            from app_user_roles_to_items ri
            inner join app_user_roles_access ra on ra.fields_id=ri.fields_id and ra.user_roles_id=ri.roles_id and ra.entities_id={$entity_id}
            where ri.entities_id={$source_entity} and ri.users_id={$user_id} and ri.fields_id in ({$fields})
                and not exists (
                    select 1 from app_user_roles_to_items ri2
                    inner join app_user_roles_access ra2 on ra2.fields_id=ri2.fields_id and ra2.user_roles_id=ri2.roles_id and ra2.entities_id={$entity_id}
                    where ri2.entities_id=ri.entities_id and ri2.users_id=ri.users_id and ri2.items_id=ri.items_id
                        and ri2.fields_id in ({$fields})
                        and (ri2.fields_id>ri.fields_id or (ri2.fields_id=ri.fields_id and
                            (ri2.id>ri.id or (ri2.id=ri.id and ra2.id>ra.id))))
                )
        ) we_role on we_role.items_id={$item_expression}";
    }

    public static function records($widget_id, $calc_id, $page)
    {
        global $app_user, $app_users_access, $app_entities_cache, $sql_query_having;

        $widget_id = (int)$widget_id;
        $calc_id = (int)$calc_id;
        $page = max(1, min(10000, (int)$page));
        $widget = db_fetch_array(db_query("select * from app_widgets where id={$widget_id} and type='summary' and is_active=1 limit 1"));
        if(!$widget || !self::can_see_widget($widget)) throw new RuntimeException('ACCESS_DENIED');
        $config = self::get_config($widget_id);
        if(empty($config['enabled']) || empty($config['quickview'])) throw new RuntimeException('DISABLED');

        $calc = db_fetch_array(db_query("select * from app_widgets_calc where id={$calc_id} and widget_id={$widget_id} and type='COUNT' and is_hidden=0 limit 1"));
        if(!$calc) throw new RuntimeException('UNSUPPORTED_CALC');

        $entity_id = (int)$calc['entities_id'];
        if(!$entity_id || !isset($app_entities_cache[$entity_id])) throw new RuntimeException('ACCESS_DENIED');

        $report_id = reports::get_reports_id_by_type($entity_id, 'widget_calc' . $calc_id);
        if(!$report_id) throw new RuntimeException('FILTER_REPORT_NOT_FOUND');

        $sql_query_having = array();
        $select = fieldtype_formula::prepare_query_select($entity_id, '', false, array('reports_id' => $report_id));
        $where = reports::add_filters_query($report_id, '', 'e');
        $role_source = (int)$app_user['group_id'] > 0 ? self::role_source($entity_id) : false;
        $join = '';
        $extra_select = '';

        if($role_source)
        {
            // Apply the same per-record role precedence as Rukovoditel before counting or paging.
            $join = self::role_join($entity_id, $role_source, (int)$app_user['id']);
            $extra_select = ', we_role.fields_access as we_role_fields_access';
            $group_schema = users::get_entities_access_schema($entity_id, $app_user['group_id']);
            $group_view = users::has_access('view', $group_schema);
            $group_assigned = users::has_access('view_assigned', $group_schema);
            $role_view = "find_in_set('view',we_role.access_schema)>0";
            $role_assigned = "find_in_set('view_assigned',we_role.access_schema)>0";

            // Native assigned-record filtering, also used when a role grants view_assigned.
            $assigned_sql = items::add_access_query($entity_id, '', true);
            $assigned = "e.id in (select e.id from app_entity_{$entity_id} e where e.id>0 {$assigned_sql})";

            $group_condition = $group_view ? '1=1' : ($group_assigned ? $assigned : '1=0');
            $where .= records_visibility::add_access_query($entity_id);
            $where .= items::add_access_query_for_parent_entities($entity_id);
            $where .= " and (case when we_role.id is null then ({$group_condition}) else
                ({$role_view} or ({$role_assigned} and {$assigned})) end)";
        }
        else
        {
            if(!self::can_view_entity($entity_id)) throw new RuntimeException('ACCESS_DENIED');
            $where = items::add_access_query($entity_id, $where);
            $where .= items::add_access_query_for_parent_entities($entity_id);
        }

        $having = isset($sql_query_having[$entity_id]) ? reports::prepare_filters_having_query($sql_query_having[$entity_id]) : '';
        $base = " from app_entity_{$entity_id} e {$join} where e.id>0 {$where}";
        $size = max(10, min(50, (int)($config['page_size'] ?? 20)));

        if(strlen($having))
        {
            $count_query = "select count(*) as total from (select e.id {$select} {$base} {$having}) we_count";
        }
        else
        {
            $count_query = "select count(*) as total {$base}";
        }
        $count_row = db_fetch_array(db_query($count_query));
        $total = (int)($count_row['total'] ?? 0);
        $pages = max(1, (int)ceil($total / $size));
        $page = min($page, $pages);
        $offset = ($page - 1) * $size;
        $query = db_query("select e.* {$select} {$extra_select} {$base} {$having} order by e.id desc limit {$offset}, {$size}");

        $group_field_access = users::get_fields_access_schema($entity_id, $app_user['group_id']);
        $configured = $config['fields'][(string)$entity_id] ?? array();
        if(!is_array($configured)) $configured = array();
        $heading_id = (int)fields::get_heading_id($entity_id);
        $configured = array_slice(array_values(array_unique(array_filter(array_map('intval', $configured),
            static function($id) use ($heading_id) { return $id !== $heading_id; }))), 0, 8);
        if(!$configured && !array_key_exists((string)$entity_id, $config['fields']))
        {
            foreach(self::field_options($entity_id) as $field)
            {
                if($field['is_heading'] || in_array($field['type'], array('fieldtype_date_added','fieldtype_date_updated'), true)) continue;
                $configured[] = (int)$field['id'];
                if(count($configured) >= 3) break;
            }
        }

        $fields = array();
        if($configured)
        {
            $fields_query = db_query("select * from app_fields where entities_id={$entity_id} and id in (" . implode(',', $configured) . ")");
            while($field = db_fetch_array($fields_query)) $fields[(int)$field['id']] = $field;
        }

        $result = array();
        while($item = db_fetch_array($query))
        {
            $field_access = $group_field_access;
            if($role_source && isset($item['we_role_fields_access']))
            {
                $role_fields = json_decode($item['we_role_fields_access'], true);
                // Native users::get_fields_access_schema() falls back to the group for an empty role schema.
                if(is_array($role_fields) && $role_fields) $field_access = $role_fields;
            }

            $path = items::get_path_info($entity_id, (int)$item['id'], $item)['full_path'];
            $name = $heading_id && (($field_access[$heading_id] ?? '') !== 'hide')
                ? trim(strip_tags((string)items::get_heading_field($entity_id, (int)$item['id'], $item))) : '';
            if($name === '') $name = sprintf(self::text('record_number'), (int)$item['id']);
            $values = array();
            foreach($configured as $id)
            {
                if(!isset($fields[$id]) || ($field_access[$id] ?? '') === 'hide') continue;
                $value = self::safe_field_text($fields[$id], $item, $entity_id, $path);
                if($value !== '') $values[] = array('label' => self::display_field_name($fields[$id]), 'value' => $value);
            }
            $result[] = array('title' => $name, 'url' => url_for('items/info', 'path=' . $path), 'fields' => $values);
        }

        return array('total' => $total, 'page' => $page, 'pages' => $pages, 'records' => $result);
    }
}
