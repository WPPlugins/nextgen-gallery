<?php
class A_Gallery_Display_Factory extends Mixin
{
    function displayed_gallery($properties = array(), $mapper = false, $context = false)
    {
        return new C_Displayed_Gallery($properties, $mapper, $context);
    }
    function display_type($properties = array(), $mapper = false, $context = false)
    {
        return new \C_Display_Type($properties, $mapper, $context);
    }
}
/**
 * A Display Type is a component which renders a collection of images
 * in a "gallery".
 *
 * Properties:
 * - entity_types (gallery, album)
 * - name        (nextgen_basic-thumbnails)
 * - title       (NextGEN Basic Thumbnails)
 * - aliases    [basic_thumbnail, basic_thumbnails]
 *
 * @mixin Mixin_Display_Type_Instance_Methods
 * @implements I_Display_Type
 */
class C_Display_Type extends C_DataMapper_Model
{
    var $_mapper_interface = 'I_Display_Type_Mapper';
    var $__settings = array();
    public function define($properties = array(), $mapper = false, $context = false)
    {
        parent::define($mapper, $properties, $context);
        $this->add_mixin('Mixin_Display_Type_Instance_Methods');
        $this->implement('I_Display_Type');
    }
    /**
     * Initializes a display type with properties
     *
     * @param array|stdClass|C_Display_Type $properties
     * @param FALSE|C_Display_Type_Mapper   $mapper
     * @param FALSE|string|array            $context
     */
    public function initialize($properties = array(), $mapper = false, $context = false)
    {
        // If no mapper was specified, then get the mapper.
        if (!$mapper) {
            $mapper = $this->get_registry()->get_utility($this->_mapper_interface);
        }
        // Construct the model.
        parent::initialize($mapper, $properties);
    }
    /**
     * Allows a setting to be retrieved directly, rather than through the
     * settings property
     *
     * @param string $property
     * @return mixed
     */
    public function &__get($property)
    {
        if ($property == 'settings') {
            if (isset($this->_stdObject->settings)) {
                // $this->__settings = array_merge($this->_stdObject->settings, $this->__settings);
            }
            return $this->_stdObject->settings;
        }
        if (isset($this->_stdObject->settings[$property]) && $this->_stdObject->settings[$property] != null) {
            return $this->_stdObject->settings[$property];
        } else {
            return parent::__get($property);
        }
    }
    public function &__set($property, $value)
    {
        if ($property == 'settings') {
            $retval = $this->_stdObject->settings = $value;
        } else {
            $retval = $this->_stdObject->settings[$property] = $value;
        }
        return $retval;
    }
    public function __isset($property_name)
    {
        if ($property_name == 'settings') {
            return isset($this->_stdObject->settings);
        }
        return isset($this->_stdObject->settings[$property_name]) || parent::__isset($property_name);
    }
}
/**
 * Provides methods available for class instances
 */
class Mixin_Display_Type_Instance_Methods extends Mixin
{
    /**
     * Determines if this display type is compatible with a displayed gallery source
     *
     * @param stdClass $source
     * @return bool
     */
    public function is_compatible_with_source($source)
    {
        return C_Displayed_Gallery_Source_Manager::get_instance()->is_compatible($source, $this);
    }
    public function get_order()
    {
        return NGG_DISPLAY_PRIORITY_BASE;
    }
    public function validation()
    {
        $this->object->validates_presence_of('entity_types');
        $this->object->validates_presence_of('name');
        $this->object->validates_presence_of('title');
        return $this->object->is_valid();
    }
}
/**
 * @mixin Mixin_Display_Type_Controller
 * @property \Imagely\NGG\DisplayType\Controller $parent_controller_wrapper
 */
class C_Display_Type_Controller extends C_MVC_Controller
{
    protected static $_instances = array();
    public $parent_controller_wrapper;
    function define($context = false)
    {
        parent::define($context);
        $this->add_mixin('Mixin_Display_Type_Controller');
        $this->implement('I_Display_Type_Controller');
        $this->object->parent_controller_wrapper = new \Imagely\NGG\DisplayType\Controller();
    }
    /**
     * @param string|bool $context
     * @return C_Display_Type_Controller
     */
    public static function get_instance($context = false)
    {
        if (!isset(self::$_instances[$context])) {
            self::$_instances[$context] = new C_Display_Type_Controller($context);
        }
        return self::$_instances[$context];
    }
}
/**
 * @property C_Display_Type_Controller $object
 */
class Mixin_Display_Type_Controller extends Mixin
{
    function enqueue_displayed_gallery_trigger_buttons_resources($displayed_gallery = false)
    {
        return $this->object->parent_controller_wrapper->enqueue_displayed_gallery_trigger_buttons_resources($displayed_gallery);
    }
    function enqueue_lightbox_resources(C_Displayed_Gallery $displayed_gallery)
    {
        $this->object->parent_controller_wrapper->enqueue_lightbox_resources($displayed_gallery);
    }
    function is_cachable()
    {
        return $this->object->parent_controller_wrapper->is_cachable();
    }
    function enqueue_frontend_resources($displayed_gallery, $use_parent_controller = true)
    {
        if ($use_parent_controller) {
            $this->object->parent_controller_wrapper->enqueue_frontend_resources($displayed_gallery);
        }
    }
    /**
     * This function does nothing but remains for compatibility with NextGEN Pro which may invoke it.
     *
     * @TODO: Remove this method once Pro's minimum NGG version has been updated.
     */
    public function enqueue_ngg_styles()
    {
    }
    /**
     * @param null|array $params
     * @return array|null
     */
    function prepare_display_parameters($displayed_gallery, $params = null)
    {
        return $this->object->parent_controller_wrapper->prepare_display_parameters($displayed_gallery, $params);
    }
    /**
     * @return string
     */
    function index_action($displayed_gallery, $return = false)
    {
        return '';
    }
    /**
     * @return string
     */
    function get_effect_code($displayed_gallery)
    {
        return $this->object->parent_controller_wrapper->get_effect_code($displayed_gallery, false);
    }
    /**
     * @TODO Remove this when Pro no longer requires it
     * @deprecated
     * @param string $handle
     * @param string $object_name
     * @param mixed  $object_value
     * @param bool   $define
     * @param bool   $override
     * @return bool
     */
    public function _add_script_data($handle, $object_name, $object_value, $define = true, $override = false)
    {
        return \Imagely\NGG\Display\DisplayManager::add_script_data($handle, $object_name, $object_value, $define, $override);
    }
    function get_entity_statistics($entities, $named_size, $style_images = false)
    {
        return $this->object->parent_controller_wrapper->get_entity_statistics($entities, $named_size, $style_images);
    }
    function create_view($template, $params = array(), $context = null)
    {
        if (isset($params['displayed_gallery'])) {
            if (isset($params['displayed_gallery']->display_settings)) {
                $template = $this->get_display_type_view_abspath($template, $params);
            }
        }
        return $this->call_parent('create_view', $template, $params, $context);
    }
    /**
     * @param string $template
     * @param array  $params
     * @return string $template
     */
    function get_display_type_view_abspath($template, $params)
    {
        return $this->object->parent_controller_wrapper->get_display_type_view_abspath($template, $params);
    }
    /**
     * @param C_Displayed_Gallery $displayed_gallery
     * @return C_Displayed_Gallery mixed
     */
    function get_alternate_displayed_gallery($displayed_gallery)
    {
        return $this->object->parent_controller_wrapper->get_alternative_displayed_gallery($displayed_gallery);
    }
    function prepare_legacy_parameters($images, $displayed_gallery, $params = array())
    {
        return $this->object->parent_controller_wrapper->prepare_legacy_parameters($images, $displayed_gallery, $params);
    }
}
/**
 * Provides a datamapper to perform CRUD operations for Display Types
 *
 * @mixin Mixin_Display_Type_Mapper
 * @implements I_Display_Type_Mapper
 */
class C_Display_Type_Mapper extends C_CustomPost_DataMapper_Driver
{
    public static $_instances = array();
    public function define($context = false, $not_used = false)
    {
        $object_name = 'display_type';
        // Add the object name to the context of the object as well
        // This allows us to adapt the driver itself, if required.
        if (!is_array($context)) {
            $context = [$context];
        }
        array_push($context, $object_name);
        parent::define($object_name, $context);
        $this->add_mixin('Mixin_Display_Type_Mapper');
        $this->implement('I_Display_Type_Mapper');
        $this->set_model_factory_method($object_name);
        // Define columns.
        $this->define_column('ID', 'BIGINT', 0);
        $this->define_column('name', 'VARCHAR(255)');
        $this->define_column('title', 'VARCHAR(255)');
        $this->define_column('preview_image_relpath', 'VARCHAR(255)');
        $this->define_column('default_source', 'VARCHAR(255)');
        $this->define_column('view_order', 'BIGINT', NGG_DISPLAY_PRIORITY_BASE);
        $this->add_serialized_column('settings');
        $this->add_serialized_column('entity_types');
    }
    public function initialize($context = false)
    {
        parent::initialize();
    }
    /**
     * Gets a singleton of the mapper
     *
     * @param string|bool $context
     * @return C_Display_Type_Mapper
     */
    public static function get_instance($context = false)
    {
        if (!isset(self::$_instances[$context])) {
            self::$_instances[$context] = new C_Display_Type_Mapper($context);
        }
        return self::$_instances[$context];
    }
    /**
     * Locates a Display Type by names
     *
     * @param string $name
     * @param bool   $model
     * @return null|object
     */
    public function find_by_name($name, $model = false)
    {
        $retval = null;
        $this->object->select();
        $this->object->where(['name = %s', $name]);
        $results = $this->object->run_query(false, $model);
        if (!$results) {
            foreach ($this->object->find_all(false, $model) as $entity) {
                if ($entity->name == $name || isset($entity->aliases) && is_array($entity->aliases) && in_array($name, $entity->aliases)) {
                    $retval = $entity;
                    break;
                }
            }
        } else {
            $retval = $results[0];
        }
        return $retval;
    }
    /**
     * Finds display types used to display specific types of entities
     *
     * @param string|array $entity_type e.g. image, gallery, album
     * @param bool         $model (optional)
     * @return array
     */
    public function find_by_entity_type($entity_type, $model = false)
    {
        $find_entity_types = is_array($entity_type) ? $entity_type : [$entity_type];
        $retval = null;
        foreach ($this->object->find_all(false, $model) as $display_type) {
            foreach ($find_entity_types as $entity_type) {
                if (isset($display_type->entity_types) && in_array($entity_type, $display_type->entity_types)) {
                    $retval[] = $display_type;
                    break;
                }
            }
        }
        return $retval;
    }
}
/**
 * Provides instance methods for the display type mapper
 */
class Mixin_Display_Type_Mapper extends Mixin
{
    /**
     * Uses the title attribute as the post title
     *
     * @param stdClass $entity
     * @return string
     */
    public function get_post_title($entity)
    {
        return $entity->title;
    }
    /**
     * Sets default values needed for display types
     *
     * @param object $entity (optional)
     */
    public function set_defaults($entity)
    {
        if (!isset($entity->settings)) {
            $entity->settings = [];
        }
        $this->_set_default_value($entity, 'preview_image_relpath', '');
        $this->_set_default_value($entity, 'default_source', '');
        $this->_set_default_value($entity, 'view_order', NGG_DISPLAY_PRIORITY_BASE);
        $this->_set_default_value($entity, 'settings', 'use_lightbox_effect', true);
        $this->_set_default_value($entity, 'hidden_from_ui', false);
        // todo remove later.
        $this->_set_default_value($entity, 'hidden_from_igw', false);
        $this->_set_default_value($entity, 'aliases', []);
        return $this->call_parent('set_defaults', $entity);
    }
}
/**
 * Associates a Display Type with a collection of images
 *
 * * Properties:
 * - source             (gallery, album, recent_images, random_images, etc)
 * - container_ids      (gallery ids, album ids, tag ids, etc)
 * - display_type       (name of the display type being used)
 * - display_settings   (settings for the display type)
 * - exclusions         (excluded entity ids)
 * - entity_ids         (specific images/galleries to include, sorted)
 * - order_by
 * - order_direction
 *
 * @mixin Mixin_Displayed_Gallery_Instance_Methods
 * @implements I_Displayed_Gallery
 */
class C_Displayed_Gallery extends C_DataMapper_Model
{
    public $_mapper_interface = 'I_Displayed_Gallery_Mapper';
    // The "alternative" approach to using "ORDER BY RAND()" works by finding X image PID in a kind of shotgun-blast
    // like scattering in a second query made via $wpdb that is then fed into the query built by _get_image_entities().
    // This variable is used to cache the results of that inner quasi-random PID retrieval so that multiple calls
    // to $displayed_gallery->get_entities() don't return different results for each invocation. This is important
    // for NextGen Pro's galleria module in order to 'localize' the results of get_entities() to JSON.
    protected static $_random_image_ids_cache = array();
    public function define($properties = array(), $mapper = false, $context = false)
    {
        parent::define($mapper, $properties, $context);
        $this->add_mixin('Mixin_Displayed_Gallery_Instance_Methods');
        $this->implement('I_Displayed_Gallery');
    }
    /**
     * Initializes a display type with properties
     *
     * @param array|stdClass|C_Displayed_Gallery $properties
     * @param FALSE|C_Displayed_Gallery_Mapper   $mapper
     * @param FALSE|string|array                 $context
     */
    public function initialize($properties = array(), $mapper = false, $context = false)
    {
        if (!$mapper) {
            $mapper = $this->get_registry()->get_utility($this->_mapper_interface);
        }
        parent::initialize($mapper, $properties);
    }
    public function get_entities($limit = false, $offset = false, $id_only = false, $returns = 'included')
    {
        $retval = [];
        $source_obj = $this->object->get_source();
        $max = $this->object->get_maximum_entity_count();
        if (!$limit || is_numeric($limit) && $limit > $max) {
            $limit = $max;
        }
        // Ensure that all parameters have values that are expected.
        if ($this->object->_parse_parameters()) {
            // Is this an image query?
            if (in_array('image', $source_obj->returns)) {
                $retval = $this->object->_get_image_entities($source_obj, $limit, $offset, $id_only, $returns);
            } elseif (in_array('gallery', $source_obj->returns)) {
                $retval = $this->object->_get_album_and_gallery_entities($source_obj, $limit, $offset, $id_only, $returns);
            }
        }
        return $retval;
    }
    /**
     * Gets all images in the displayed gallery
     *
     * @param stdClass $source_obj
     * @param int      $limit
     * @param int      $offset
     * @param boolean  $id_only
     * @param string   $returns
     */
    public function _get_image_entities($source_obj, $limit, $offset, $id_only, $returns)
    {
        // TODO: This method is very long, and therefore more difficult to read. Find a way to reduce in length or segment.
        $settings = \Imagely\NGG\Settings\Settings::get_instance();
        $mapper = \Imagely\NGG\DataMappers\Image::get_instance();
        $image_key = $mapper->get_primary_key_column();
        $select = $id_only ? $image_key : $mapper->get_table_name() . '.*';
        if (strtoupper($this->object->order_direction) == 'DSC') {
            $this->object->order_direction = 'DESC';
        }
        $sort_direction = in_array(strtoupper($this->object->order_direction), ['ASC', 'DESC']) ? $this->object->order_direction : $settings->galSortDir;
        $sort_by = in_array(strtolower($this->object->order_by), array_merge($mapper->get_column_names(), ['rand()'])) ? $this->object->order_by : $settings->get('galSort');
        // Quickly sanitize.
        global $wpdb;
        $this->object->container_ids = $this->object->container_ids ? array_map([$wpdb, '_escape'], $this->object->container_ids) : [];
        $this->object->entity_ids = $this->object->entity_ids ? array_map([$wpdb, '_escape'], $this->object->entity_ids) : [];
        $this->object->exclusions = $this->object->exclusions ? array_map([$wpdb, '_escape'], $this->object->exclusions) : [];
        // Here's what this method is doing:
        // 1) Determines what results need returned
        // 2) Determines from what container ids the results should come from
        // 3) Applies ORDER BY clause
        // 4) Applies LIMIT/OFFSET clause
        // 5) Executes the query and returns the result.
        // We start with the most difficult query. When returns is "both", we
        // need to return a list of both included and excluded entity ids, and
        // mark specifically which entities are excluded.
        if ($returns == 'both') {
            // We need to add two dynamic columns, one called "sortorder" and
            // the other called "exclude".
            $if_true = 1;
            $if_false = 0;
            $excluded_set = $this->object->entity_ids;
            if (!$excluded_set) {
                $if_true = 0;
                $if_false = 1;
                $excluded_set = $this->object->exclusions;
            }
            $sortorder_set = $this->object->sortorder ? $this->object->sortorder : $excluded_set;
            // Add sortorder column.
            if ($sortorder_set) {
                $select = $this->object->_add_find_in_set_column($select, $image_key, $sortorder_set, 'new_sortorder', true);
                // A user might want to sort the results by the order of
                // images that they specified to be included. For that,
                // we need some trickery by reversing the order direction.
                $sort_direction = $this->object->order_direction == 'ASC' ? 'DESC' : 'ASC';
                $sort_by = 'new_sortorder';
            }
            // Add exclude column.
            if ($excluded_set) {
                $select = $this->object->_add_find_in_set_column($select, $image_key, $excluded_set, 'exclude');
                $select .= ", IF (exclude = 0 AND @exclude = 0, {$if_true}, {$if_false}) AS 'exclude'";
            }
            // Select what we want.
            $mapper->select($select);
        }
        // When returns is "included", the query is relatively simple. We
        // just provide a where clause to limit how many images we're returning
        // based on the entity_ids, exclusions, and container_ids parameters.
        if ($returns == 'included') {
            // If the sortorder propery is available, then we need to override
            // the sortorder.
            if ($this->object->sortorder) {
                $select = $this->object->_add_find_in_set_column($select, $image_key, $this->object->sortorder, 'new_sortorder', true);
                $sort_direction = $this->object->order_direction == 'ASC' ? 'DESC' : 'ASC';
                $sort_by = 'new_sortorder';
            }
            $mapper->select($select);
            // Filter based on entity_ids selection.
            if ($this->object->entity_ids) {
                $mapper->where(["{$image_key} IN %s", $this->object->entity_ids]);
            }
            // Filter based on exclusions selection.
            if ($this->object->exclusions) {
                $mapper->where(["{$image_key} NOT IN %s", $this->object->exclusions]);
            }
            // Ensure that no images marked as excluded at the gallery level are returned.
            if (empty($this->object->skip_excluding_globally_excluded_images)) {
                $mapper->where(['exclude = %d', 0]);
            }
        } elseif ($returns == 'excluded') {
            // If the sortorder propery is available, then we need to override
            // the sortorder.
            if ($this->object->sortorder) {
                $select = $this->object->_add_find_in_set_column($select, $image_key, $this->object->sortorder, 'new_sortorder', true);
                $sort_direction = $this->object->order_direction == 'ASC' ? 'DESC' : 'ASC';
                $sort_by = 'new_sortorder';
            }
            // Mark each result as excluded.
            $select .= ', 1 AS exclude';
            $mapper->select($select);
            // Is this case, entity_ids become the exclusions.
            $exclusions = $this->object->entity_ids;
            // Remove the exclusions always takes precedence over entity_ids, so
            // we adjust the list of ids.
            if ($this->object->exclusions) {
                foreach ($this->object->exclusions as $excluded_entity_id) {
                    if (($index = array_search($excluded_entity_id, $exclusions)) !== false) {
                        unset($exclusions[$index]);
                    }
                }
            }
            // Filter based on exclusions selection.
            if ($exclusions) {
                $mapper->where(["{$image_key} NOT IN %s", $exclusions]);
            } elseif ($this->object->exclusions) {
                $mapper->where(["{$image_key} IN %s", $this->object->exclusions]);
            }
            // Ensure that images marked as excluded are returned as well.
            $mapper->where(['exclude = 1']);
        }
        // Filter based on containers_ids. Container ids is a little more
        // complicated as it can contain gallery ids or tags.
        if ($this->object->container_ids) {
            // Container ids are tags.
            if ($source_obj->name == 'tags') {
                $term_ids = $this->object->get_term_ids_for_tags($this->object->container_ids);
                $mapper->where(["{$image_key} IN %s", get_objects_in_term($term_ids, 'ngg_tag')]);
            } else {
                $mapper->where(['galleryid IN %s', $this->object->container_ids]);
            }
        }
        // Filter based on excluded container ids.
        if ($this->object->excluded_container_ids) {
            // Container ids are tags.
            if ($source_obj->name == 'tags') {
                $term_ids = $this->object->get_term_ids_for_tags($this->object->excluded_container_ids);
                $mapper->where(["{$image_key} NOT IN %s", get_objects_in_term($term_ids, 'ngg_tag')]);
            } else {
                // Container ids are gallery ids.
                $mapper->where(['galleryid NOT IN %s', $this->object->excluded_container_ids]);
            }
        }
        // Adjust the query more based on what source was selected.
        if (in_array($this->object->source, ['recent', 'recent_images'])) {
            $sort_direction = 'DESC';
            $sort_by = apply_filters('ngg_recent_images_sort_by_column', 'imagedate');
        } elseif ($this->object->source == 'random_images' && empty($this->object->entity_ids)) {
            // A gallery with source=random and a non-empty entity_ids is treated as being source=images & image_ids=(entity_ids)
            // In this case however source is random but no image ID are pre-filled.
            //
            // Here we must transform our query from "SELECT * FROM ngg_pictures WHERE gallery_id = X" into something
            // like "SELECT * FROM ngg_pictures WHERE pid IN (SELECT pid FROM ngg_pictures WHERE gallery_id = X ORDER BY RAND())".
            $table_name = $mapper->get_table_name();
            $where_clauses = [];
            $old_where_sql = '';
            // $this->get_entities_count() works by calling count(get_entities()) which means that for random galleries
            // there will be no limit passed to this method -- adjust the $limit now based on the maximum_entity_count.
            $max = $this->object->get_maximum_entity_count();
            if (!$limit || is_numeric($limit) && $limit > $max) {
                $limit = $max;
            }
            foreach ($mapper->_where_clauses as $where) {
                $where_clauses[] = '(' . $where . ')';
            }
            if ($where_clauses) {
                $old_where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
            }
            $noExtras = '/*NGG_NO_EXTRAS_TABLE*/';
            // TODO: remove this constant. It was only introduced for a short period of time before the setting was
            // TODO: added to Other Options > Misc to allow users easier configuration.
            if (\Imagely\NGG\Settings\Settings::get_instance()->get('use_alternate_random_method') || defined('NGG_DISABLE_ORDER_BY_RAND') && NGG_DISABLE_ORDER_BY_RAND) {
                // Check if the random image PID have been cached and use them (again) if already found.
                $id = $this->object->ID();
                if (!empty(self::$_random_image_ids_cache[$id])) {
                    $image_ids = self::$_random_image_ids_cache[$id];
                } else {
                    global $wpdb;
                    // Prevent infinite loops: retrieve the image count and if needed just pull in every image available.
                    // PHP-CS flags this but it is a false positive, the $old_where_sql is an already prepared SQL string.
                    //
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $total = $wpdb->get_var("SELECT COUNT(`pid`) FROM {$wpdb->nggpictures} {$old_where_sql}");
                    $image_ids = [];
                    if ($total <= $limit) {
                        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                        $image_ids = $wpdb->get_col("SELECT `pictures`.`pid` FROM {$wpdb->nggpictures} `pictures` {$old_where_sql} LIMIT {$total}");
                    } else {
                        // Start retrieving random ID from the DB and hope they exist; continue looping until our count is full.
                        $segments = ceil($limit / 4);
                        while (count($image_ids) < $limit) {
                            $newID = $this->_query_random_ids_for_cache($segments, $old_where_sql);
                            $image_ids = array_merge(array_unique($image_ids), $newID);
                        }
                    }
                    // Prevent overflow.
                    if (count($image_ids) > $limit) {
                        array_splice($image_ids, $limit);
                    }
                    // Give things an extra shake.
                    shuffle($image_ids);
                    // Cache these ID in memory so that any attempts to call get_entities() more than once will result
                    // in the same images being retrieved for the duration of that page execution.
                    self::$_random_image_ids_cache[$id] = $image_ids;
                }
                $image_ids = implode(',', $image_ids);
                // Replace the existing WHERE clause with one where aready retrieved "random" PID are included.
                $mapper->_where_clauses = [" {$noExtras} `{$image_key}` IN ({$image_ids}) {$noExtras}"];
            } else {
                // Replace the existing WHERE clause with one that selects from a sub-query that is randomly ordered.
                $sub_where = "SELECT `{$image_key}` FROM `{$table_name}` i {$old_where_sql} ORDER BY RAND() LIMIT {$limit}";
                $mapper->_where_clauses = [" {$noExtras} `{$image_key}` IN (SELECT `{$image_key}` FROM ({$sub_where}) o) {$noExtras}"];
            }
        }
        // Apply a sorting order.
        if ($sort_by) {
            $mapper->order_by($sort_by, $sort_direction);
        }
        // Apply a limit.
        if ($limit) {
            if ($offset) {
                $mapper->limit($limit, $offset);
            } else {
                $mapper->limit($limit);
            }
        }
        $results = $mapper->run_query();
        if (!is_admin() && in_array('image', $source_obj->returns)) {
            foreach ($results as $entity) {
                if (!empty($entity->description)) {
                    $entity->description = \Imagely\NGG\Display\I18N::translate($entity->description, 'pic_' . $entity->pid . '_description');
                }
                if (!empty($entity->alttext)) {
                    $entity->alttext = \Imagely\NGG\Display\I18N::translate($entity->alttext, 'pic_' . $entity->pid . '_alttext');
                }
            }
        }
        return $results;
    }
    /**
     * @param int    $limit
     * @param string $where_sql Must be the full "WHERE x=y" string
     * @return int[]
     */
    public function _query_random_ids_for_cache($limit = 10, $where_sql = '')
    {
        global $wpdb;
        $mod = rand(3, 9);
        if (empty($where_sql)) {
            $where_sql = 'WHERE 1=1';
        }
        // The following query uses $where_sql which is an already prepared clause generated by the DataMapper
        //
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_col("SELECT `pictures`.`pid` from {$wpdb->nggpictures} `pictures`\n                    JOIN (SELECT CEIL(MAX(`pid`) * RAND()) AS `pid` FROM {$wpdb->nggpictures}) AS `x` ON `pictures`.`pid` >= `x`.`pid`\n                    {$where_sql}\n                    AND `pictures`.`pid` MOD {$mod} = 0\n                    LIMIT {$limit}");
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    /**
     * Gets all gallery and album entities from albums specified, if any
     *
     * @param stdClass $source_obj
     * @param int      $limit
     * @param int      $offset
     * @param boolean  $id_only
     * @param array    $returns
     */
    public function _get_album_and_gallery_entities($source_obj, $limit = false, $offset = false, $id_only = false, $returns = 'included')
    {
        // Albums queries and difficult and inefficient to perform due to the
        // database schema. To complicate things, we're returning two different
        // types of entities - galleries, and sub-albums.
        // The user prefixes entity_id's with an 'a' to distinguish album ids
        // from gallery ids. E.g. entity_ids=[1, "a2", 3].
        $album_mapper = \Imagely\NGG\DataMappers\Album::get_instance();
        $gallery_mapper = \Imagely\NGG\DataMappers\Gallery::get_instance();
        $album_key = $album_mapper->get_primary_key_column();
        $gallery_key = $gallery_mapper->get_primary_key_column();
        $select = $id_only ? $album_key . ', sortorder' : $album_mapper->get_table_name() . '.*';
        $retval = [];
        // If no exclusions are specified, are entity_ids are specified,
        // and we're to return is "included", then we have a relatively easy
        // query to perform - we just fetch each entity listed in
        // the entity_ids field.
        if ($returns == 'included' && $this->object->entity_ids && empty($this->object->exclusions)) {
            $retval = $this->object->_entities_to_galleries_and_albums($this->object->entity_ids, $id_only, [], $limit, $offset);
        } else {
            // Start the query.
            $album_mapper->select($select);
            // Fetch the albums, and find the entity ids of the sub-albums and galleries.
            $entity_ids = [];
            $excluded_ids = [];
            // Filter by container ids. If container_ids === '0' we retrieve all existing gallery_ids and use
            // them as the available entity_ids for comparability with 1.9x.
            $container_ids = $this->object->container_ids;
            if ($container_ids) {
                if ($container_ids !== ['0'] && $container_ids !== ['']) {
                    $container_ids = array_map('intval', $container_ids);
                    $album_mapper->where(["{$album_key} IN %s", $container_ids]);
                    // This order_by is necessary for albums to be ordered correctly given the WHERE .. IN() above.
                    $order_string = implode(',', $container_ids);
                    $album_mapper->order_by("FIELD('id', {$order_string})");
                    foreach ($album_mapper->run_query() as $album) {
                        $entity_ids = array_merge($entity_ids, (array) $album->sortorder);
                    }
                } elseif ($container_ids === ['0'] || $container_ids === ['']) {
                    foreach ($gallery_mapper->select($gallery_key)->run_query() as $gallery) {
                        $entity_ids[] = $gallery->{$gallery_key};
                    }
                }
            }
            // Break the list of entities into two groups, included entities
            // and excluded entity ids
            // --
            // If a specific list of entity ids have been specified, then
            // we know what entity ids are meant to be included. We can compute
            // the intersect and also determine what entity ids are to be
            // excluded.
            if ($this->object->entity_ids) {
                // Determine the real list of included entity ids. Exclusions
                // always take precedence.
                $included_ids = $this->object->entity_ids;
                foreach ($this->object->exclusions as $excluded_id) {
                    if (($index = array_search($excluded_id, $included_ids)) !== false) {
                        unset($included_ids[$index]);
                    }
                }
                $excluded_ids = array_diff($entity_ids, $included_ids);
            } elseif ($this->object->exclusions) {
                $included_ids = array_diff($entity_ids, $this->object->exclusions);
                $excluded_ids = array_diff($entity_ids, $included_ids);
            } else {
                $included_ids = $entity_ids;
            }
            // We've built our two groups. Let's determine how we'll focus on them
            // --
            // We're interested in only the included ids.
            if ($returns == 'included') {
                $retval = $this->object->_entities_to_galleries_and_albums($included_ids, $id_only, [], $limit, $offset);
            } elseif ($returns == 'excluded') {
                $retval = $this->object->_entities_to_galleries_and_albums($excluded_ids, $id_only, $excluded_ids, $limit, $offset);
            } else {
                $retval = $this->object->_entities_to_galleries_and_albums($entity_ids, $id_only, $excluded_ids, $limit, $offset);
            }
        }
        return $retval;
    }
    /**
     * Takes a list of entities, and returns the mapped galleries and sub-albums
     *
     * @param array $entity_ids
     * @param bool  $id_only
     * @param array $exclusions
     * @param int   $limit
     * @param int   $offset
     * @return array
     */
    public function _entities_to_galleries_and_albums($entity_ids, $id_only = false, $exclusions = array(), $limit = false, $offset = false)
    {
        $retval = [];
        $gallery_ids = [];
        $album_ids = [];
        $album_mapper = \Imagely\NGG\DataMappers\Album::get_instance();
        $gallery_mapper = \Imagely\NGG\DataMappers\Gallery::get_instance();
        $image_mapper = \Imagely\NGG\DataMappers\Image::get_instance();
        $album_key = $album_mapper->get_primary_key_column();
        $gallery_key = $gallery_mapper->get_primary_key_column();
        $album_select = ($id_only ? $album_key : $album_mapper->get_table_name() . '.*') . ', 1 AS is_album, 0 AS is_gallery, name AS title, albumdesc AS galdesc';
        $gallery_select = ($id_only ? $gallery_key : $gallery_mapper->get_table_name() . '.*') . ', 1 AS is_gallery, 0 AS is_album';
        // Modify the sort order of the entities.
        if ($this->object->sortorder) {
            $sortorder = array_intersect($this->object->sortorder, $entity_ids);
            $entity_ids = array_merge($sortorder, array_diff($entity_ids, $sortorder));
        }
        // Segment entity ids into two groups - galleries and albums.
        foreach ($entity_ids as $entity_id) {
            if (substr($entity_id, 0, 1) == 'a') {
                $album_ids[] = intval(substr($entity_id, 1));
            } else {
                $gallery_ids[] = intval($entity_id);
            }
        }
        // Adjust query to include an exclude property.
        if ($exclusions) {
            $album_select = $this->object->_add_find_in_set_column($album_select, $album_key, $this->object->exclusions, 'exclude');
            $album_select = $this->object->_add_if_column($album_select, 'exclude', 0, 1);
            $gallery_select = $this->object->_add_find_in_set_column($gallery_select, $gallery_key, $this->object->exclusions, 'exclude');
            $gallery_select = $this->object->_add_if_column($gallery_select, 'exclude', 0, 1);
        }
        // Add sorting parameter to the gallery and album queries.
        if ($gallery_ids) {
            $gallery_select = $this->object->_add_find_in_set_column($gallery_select, $gallery_key, $gallery_ids, 'ordered_by', true);
        } else {
            $gallery_select .= ', 0 AS ordered_by';
        }
        if ($album_ids) {
            $album_select = $this->object->_add_find_in_set_column($album_select, $album_key, $album_ids, 'ordered_by', true);
        } else {
            $album_select .= ', 0 AS ordered_by';
        }
        // Fetch entities.
        $galleries = $gallery_mapper->select($gallery_select)->where(["{$gallery_key} IN %s", $gallery_ids])->order_by('ordered_by', 'DESC')->run_query();
        $counts = $image_mapper->select('galleryid, COUNT(*) as counter')->where([['galleryid IN %s', $gallery_ids], ['exclude = %d', 0]])->group_by('galleryid')->run_query(false, false, true);
        $albums = $album_mapper->select($album_select)->where(["{$album_key} IN %s", $album_ids])->order_by('ordered_by', 'DESC')->run_query();
        // Reorder entities according to order specified in entity_ids.
        foreach ($entity_ids as $entity_id) {
            if (substr($entity_id, 0, 1) == 'a') {
                $album = array_shift($albums);
                if ($album) {
                    $retval[] = $album;
                }
            } else {
                $gallery = array_shift($galleries);
                if ($gallery) {
                    foreach ($counts as $id => $gal_count) {
                        if ($gal_count->galleryid == $gallery->gid) {
                            $gallery->counter = intval($gal_count->counter);
                            unset($counts[$id]);
                        }
                    }
                    $retval[] = $gallery;
                }
            }
        }
        // Sort the entities.
        if ($this->object->order_by && $this->object->order_by != 'sortorder') {
            usort($retval, [&$this, '_sort_album_result']);
        }
        if ($this->object->order_direction == 'DESC') {
            $retval = array_reverse($retval);
        }
        // Limit the entities.
        if ($limit) {
            $retval = array_slice($retval, $offset, $limit);
        }
        return $retval;
    }
    /**
     * Returns the total number of entities in this displayed gallery
     *
     * @param string $returns
     * @return int
     */
    public function get_entity_count($returns = 'included')
    {
        $retval = 0;
        // !!!TODO: don't use count() here on the PHP end.
        // Is this an image query?
        $source_obj = $this->object->get_source();
        if (in_array('image', $source_obj->returns)) {
            $retval = count($this->object->_get_image_entities($source_obj, false, false, true, $returns));
        } elseif (in_array('gallery', $source_obj->returns)) {
            $retval = count($this->object->_get_album_and_gallery_entities($source_obj, false, false, true, $returns));
        }
        $max = $this->get_maximum_entity_count();
        if ($retval > $max) {
            $retval = $max;
        }
        return $retval;
    }
    // Honor the gallery 'maximum_entity_count' setting ONLY when dealing with random & recent galleries. All
    // others will always obey the *global* 'maximum_entity_count' setting.
    public function get_maximum_entity_count()
    {
        $max = intval(\Imagely\NGG\Settings\Settings::get_instance()->get('maximum_entity_count', 500));
        $sources = C_Displayed_Gallery_Source_Manager::get_instance();
        $source_obj = $this->object->get_source();
        if (in_array($source_obj, [$sources->get('random'), $sources->get('random_images'), $sources->get('recent'), $sources->get('recent_images')])) {
            $max = intval($this->object->maximum_entity_count);
        }
        return $max;
    }
    /**
     * Returns all included entities for the displayed gallery
     *
     * @param int     $limit
     * @param int     $offset
     * @param boolean $id_only
     * @return array
     */
    public function get_included_entities($limit = false, $offset = false, $id_only = false)
    {
        return $this->object->get_entities($limit, $offset, $id_only, 'included');
    }
    /**
     * Adds a FIND_IN_SET call to the select portion of the query, and
     * optionally defines a dynamic column
     *
     * @param string  $select
     * @param string  $key
     * @param array   $array
     * @param string  $alias
     * @param boolean $add_column
     * @return string
     */
    public function _add_find_in_set_column($select, $key, $array, $alias, $add_column = false)
    {
        $array = array_map('intval', $array);
        $set = implode(',', array_reverse($array));
        if (!$select) {
            $select = '1';
        }
        $select .= ", @{$alias} := FIND_IN_SET({$key}, '{$set}')";
        if ($add_column) {
            $select .= " AS {$alias}";
        }
        return $select;
    }
    public function _add_if_column($select, $alias, $true = 1, $false = 0)
    {
        if (!$select) {
            $select = '1';
        }
        $select .= ", IF(@{$alias} = 0, {$true}, {$false}) AS {$alias}";
        return $select;
    }
    /**
     * Parses the list of parameters provided in the displayed gallery, and
     * ensures everything meets expectations
     *
     * @return boolean
     */
    public function _parse_parameters()
    {
        $valid = false;
        // Ensure that the source is valid.
        if (C_Displayed_Gallery_Source_Manager::get_instance()->get($this->object->source)) {
            $valid = true;
        }
        // Ensure that exclusions, entity_ids, and sortorder have valid elements.
        // IE likes to send empty array as an array with a single element that
        // has no value.
        if ($this->object->exclusions && !$this->object->exclusions[0]) {
            $this->object->exclusions = [];
        }
        if ($this->object->entity_ids && !$this->object->entity_ids[0]) {
            $this->object->entity_ids = [];
        }
        if ($this->object->sortorder && !$this->object->sortorder[0]) {
            $this->object->sortorder = [];
        }
        return $valid;
    }
    /**
     * Returns a list of term ids for the list of tags
     *
     * @global wpdb $wpdb
     * @param array $tags
     * @return array
     */
    public function get_term_ids_for_tags($tags = false)
    {
        global $wpdb;
        // If no tags were provided, get them from the container_ids.
        if (!$tags || !is_array($tags)) {
            $tags = $this->object->container_ids;
        }
        // Convert container ids to a string suitable for WHERE IN.
        $container_ids = [];
        if (is_array($tags) && !in_array('all', array_map('strtolower', $tags))) {
            foreach ($tags as $ndx => $container) {
                $container = esc_sql(str_replace('%', '%%', $container));
                $container_ids[] = "'{$container}'";
            }
            $container_ids = implode(',', $container_ids);
        }
        // Construct query.
        $query = "SELECT {$wpdb->term_taxonomy}.term_id FROM {$wpdb->term_taxonomy}\n                  INNER JOIN {$wpdb->terms} ON {$wpdb->term_taxonomy}.term_id = {$wpdb->terms}.term_id\n                  WHERE {$wpdb->term_taxonomy}.term_id = {$wpdb->terms}.term_id\n                  AND {$wpdb->term_taxonomy}.taxonomy = %s";
        if (!empty($container_ids)) {
            $query .= " AND ({$wpdb->terms}.slug IN ({$container_ids}) OR {$wpdb->terms}.name IN ({$container_ids}))";
        }
        $query .= " ORDER BY {$wpdb->terms}.term_id";
        // This is a false positive
        //
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $query = $wpdb->prepare($query, 'ngg_tag');
        // Get all term_ids for each image tag slug.
        $term_ids = [];
        // This is a false positive
        //
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $results = $wpdb->get_results($query);
        if (is_array($results) && !empty($results)) {
            foreach ($results as $row) {
                $term_ids[] = $row->term_id;
            }
        }
        return $term_ids;
    }
    /**
     * Sorts the results of an album query
     *
     * @param stdClass $a
     * @param stdClass $b
     * @return int
     */
    public function _sort_album_result($a, $b)
    {
        $key = $this->object->order_by;
        if (!isset($a->{$key}) || !isset($b->{$key})) {
            return 0;
        }
        return strcmp($a->{$key}, $b->{$key});
    }
    /**
     * Gets the display type object used in this displayed gallery
     *
     * @return \Imagely\NGG\DataTypes\DisplayType
     */
    public function get_display_type()
    {
        return \Imagely\NGG\DataMappers\DisplayType::get_instance()->find_by_name($this->object->display_type);
    }
    /**
     * Gets albums queried in this displayed gallery
     *
     * @return array
     */
    public function get_albums()
    {
        $retval = [];
        if ($source = $this->object->get_source()) {
            if (in_array('album', $source->returns)) {
                $mapper = \Imagely\NGG\DataMappers\Album::get_instance();
                $album_key = $mapper->get_primary_key_column();
                if ($this->object->container_ids) {
                    $mapper->select()->where(["{$album_key} IN %s", $this->object->container_ids]);
                }
                $retval = $mapper->run_query();
            }
        }
        return $retval;
    }
    /**
     * Returns a transient for the displayed gallery
     *
     * @return string
     */
    public function to_transient()
    {
        $params = $this->object->get_entity();
        unset($params->transient_id);
        $key = \Imagely\NGG\Util\Transient::create_key('displayed_galleries', $params);
        if (is_null(\Imagely\NGG\Util\Transient::fetch($key, null))) {
            \Imagely\NGG\Util\Transient::update($key, $params, NGG_DISPLAYED_GALLERY_CACHE_TTL);
        }
        $this->object->transient_id = $key;
        if (!$this->object->id()) {
            $this->object->id($key);
        }
        return $key;
    }
    /**
     * Applies the values of a transient to this object
     *
     * @param string $transient_id
     * @return bool
     */
    public function apply_transient($transient_id = null)
    {
        $retval = false;
        if (!$transient_id && isset($this->object->transient_id)) {
            $transient_id = $this->object->transient_id;
        }
        if ($transient_id && ($transient = \Imagely\NGG\Util\Transient::fetch($transient_id, false))) {
            // Ensure that the transient is an object, not array.
            if (is_array($transient)) {
                $obj = new stdClass();
                foreach ($transient as $key => $value) {
                    $obj->{$key} = $value;
                }
                $transient = $obj;
            }
            $this->object->_stdObject = $transient;
            // Ensure that the display settings are an array.
            $this->object->display_settings = $this->_object_to_array($this->object->display_settings);
            // Ensure that we have the most accurate transient id.
            $this->object->transient_id = $transient_id;
            if (!$this->object->id()) {
                $this->object->id($transient_id);
            }
            $retval = true;
        } else {
            unset($this->object->transient_id);
            unset($this->object->_stdObject->transient_id);
            $this->object->to_transient();
        }
        return $retval;
    }
    public function _object_to_array($object)
    {
        $retval = $object;
        if (is_object($retval)) {
            $retval = get_object_vars($object);
        }
        if (is_array($retval)) {
            foreach ($retval as $key => $val) {
                if (is_object($val)) {
                    $retval[$key] = $this->_object_to_array($val);
                }
            }
        }
        return $retval;
    }
}
/**
 * Provides instance methods useful for working with the C_Displayed_Gallery model
 */
class Mixin_Displayed_Gallery_Instance_Methods extends Mixin
{
    public function validation()
    {
        // Valid sources.
        $this->object->validates_presence_of('source');
        // Valid display type?
        $this->object->validates_presence_of('display_type');
        if ($display_type = $this->object->get_display_type()) {
            foreach ($this->object->display_settings as $key => $val) {
                $display_type->settings[$key] = $val;
            }
            $this->object->display_settings = $display_type->settings;
            if (!$display_type->validate()) {
                foreach ($display_type->get_errors() as $property => $errors) {
                    foreach ($errors as $error) {
                        $this->object->add_error($error, $property);
                    }
                }
            }
            $this->object->display_type = $display_type->name;
            // Is the display type compatible with the source? E.g., if we're
            // using a display type that expects images, we can't be feeding it
            // galleries and albums.
            if ($source = $this->object->get_source()) {
                if (!$display_type->is_compatible_with_source($source)) {
                    $this->object->add_error(__('Source not compatible with selected display type', 'nggallery'), 'display_type');
                }
            }
            // Only some sources should have their own maximum_entity_count.
            if (!empty($this->object->display_settings['maximum_entity_count']) && in_array($this->object->source, ['tag', 'tags', 'random_images', 'recent_images', 'random', 'recent'])) {
                $this->object->maximum_entity_count = $this->object->display_settings['maximum_entity_count'];
            }
            // If no maximum_entity_count has been given, then set a maximum.
            if (!isset($this->object->maximum_entity_count)) {
                $settings = \Imagely\NGG\Settings\Settings::get_instance();
                $this->object->maximum_entity_count = $settings->get('maximum_entity_count', 500);
            }
        } else {
            $this->object->add_error('Invalid display type', 'display_type');
        }
        return $this->object->is_valid();
    }
    public function get_entity()
    {
        $entity = $this->call_parent('get_entity');
        unset($entity->post_author);
        unset($entity->post_date);
        unset($entity->post_date_gmt);
        unset($entity->post_title);
        unset($entity->post_excerpt);
        unset($entity->post_status);
        unset($entity->comment_status);
        unset($entity->ping_status);
        unset($entity->post_name);
        unset($entity->to_ping);
        unset($entity->pinged);
        unset($entity->post_modified);
        unset($entity->post_modified_gmt);
        unset($entity->post_parent);
        unset($entity->guid);
        unset($entity->post_type);
        unset($entity->post_mime_type);
        unset($entity->comment_count);
        unset($entity->filter);
        unset($entity->post_content_filtered);
        return $entity;
    }
    /**
     * Gets the corresponding source instance
     *
     * @return stdClass
     */
    public function get_source()
    {
        return C_Displayed_Gallery_Source_Manager::get_instance()->get($this->object->source);
    }
    /**
     * Returns the galleries queries in this displayed gallery
     *
     * @return array
     */
    public function get_galleries()
    {
        $retval = [];
        if ($source = $this->object->get_source()) {
            if (in_array('image', $source->returns)) {
                $mapper = \Imagely\NGG\DataMappers\Gallery::get_instance();
                $gallery_key = $mapper->get_primary_key_column();
                $mapper->select();
                if ($this->object->container_ids) {
                    $mapper->where(["{$gallery_key} IN %s", $this->object->container_ids]);
                }
                $retval = $mapper->run_query();
            }
        }
        return $retval;
    }
}
class C_Displayed_Gallery_Source_Manager
{
    private $_sources = array();
    private $_entity_types = array();
    private $_registered_defaults = array();
    /* @var C_Displayed_Gallery_Source_Manager */
    static $_instance = null;
    /**
     * @return C_Displayed_Gallery_Source_Manager
     */
    static function get_instance()
    {
        if (!isset(self::$_instance)) {
            $klass = get_class();
            self::$_instance = new $klass();
        }
        return self::$_instance;
    }
    public function register_defaults()
    {
        // Entity types must be registered first!!!
        $this->register_entity_type('gallery', 'galleries');
        $this->register_entity_type('image', 'images');
        $this->register_entity_type('album', 'albums');
        // Galleries.
        $galleries = new stdClass();
        $galleries->name = 'galleries';
        $galleries->title = __('Galleries', 'nggallery');
        $galleries->aliases = ['gallery', 'images', 'image'];
        $galleries->returns = ['image'];
        $this->register($galleries->name, $galleries);
        // Albums.
        $albums = new stdClass();
        $albums->name = 'albums';
        $albums->title = __('Albums', 'nggallery');
        $albums->aliases = ['album'];
        $albums->returns = ['album', 'gallery'];
        $this->register($albums->name, $albums);
        // Tags.
        $tags = new stdClass();
        $tags->name = 'tags';
        $tags->title = __('Tags', 'nggallery');
        $tags->aliases = ['tag', 'image_tags', 'image_tag'];
        $tags->returns = ['image'];
        $this->register($tags->name, $tags);
        // Random Images.
        $random = new stdClass();
        $random->name = 'random_images';
        $random->title = __('Random Images', 'nggallery');
        $random->aliases = ['random', 'random_image'];
        $random->returns = ['image'];
        $this->register($random->name, $random);
        // Recent Images.
        $recent = new stdClass();
        $recent->name = 'recent_images';
        $recent->title = __('Recent Images', 'nggallery');
        $recent->aliases = ['recent', 'recent_image'];
        $recent->returns = ['image'];
        $this->register($recent->name, $recent);
        $this->_registered_defaults = true;
    }
    public function register($name, $properties)
    {
        // We'll use an object to represent the source.
        $object = $properties;
        if (!is_object($properties)) {
            $object = new stdClass();
            foreach ($properties as $k => $v) {
                $object->{$k} = $v;
            }
        }
        // Set default properties.
        $object->name = $name;
        if (!isset($object->title)) {
            $object->title = $name;
        }
        if (!isset($object->returns)) {
            $object->returns = [];
        }
        if (!isset($object->aliases)) {
            $object->aliases = [];
        }
        // Add internal reference.
        $this->_sources[$name] = $object;
        foreach ($object->aliases as $name) {
            $this->_sources[$name] = $object;
        }
    }
    public function register_entity_type()
    {
        $aliases = func_get_args();
        $name = array_shift($aliases);
        $this->_entity_types[] = $name;
        foreach ($aliases as $alias) {
            $this->_entity_types[$alias] = $name;
        }
    }
    public function deregister($name)
    {
        if ($source = $this->get($name)) {
            unset($this->_sources[$name]);
            foreach ($source->aliases as $alias) {
                unset($this->_sources[$alias]);
            }
        }
    }
    public function deregister_entity_type($name)
    {
        unset($this->_entity_types[$name]);
    }
    public function get($name_or_alias)
    {
        if (!$this->_registered_defaults) {
            $this->register_defaults();
        }
        $retval = null;
        if (isset($this->_sources[$name_or_alias])) {
            $retval = $this->_sources[$name_or_alias];
        }
        return $retval;
    }
    public function get_entity_type($name)
    {
        if (!$this->_registered_defaults) {
            $this->register_defaults();
        }
        $found = array_search($name, $this->_entity_types);
        if ($found) {
            return $this->_entity_types[$found];
        } else {
            return null;
        }
    }
    public function get_all()
    {
        if (!$this->_registered_defaults) {
            $this->register_defaults();
        }
        $retval = [];
        foreach (array_values($this->_sources) as $source_obj) {
            if (!in_array($source_obj, $retval)) {
                $retval[] = $source_obj;
            }
        }
        usort($retval, [$this, '_sort_by_name']);
        return $retval;
    }
    public function _sort_by_name($a, $b)
    {
        return strcmp($a->name, $b->name);
    }
    public function get_all_entity_types()
    {
        if (!$this->_registered_defaults) {
            $this->register_defaults();
        }
        return array_unique(array_values($this->_entity_types));
    }
    public function is_registered($name)
    {
        return !is_null($this->get($name));
    }
    public function is_valid_entity_type($name)
    {
        return !is_null($this->get_entity_type($name));
    }
    public function deregister_all()
    {
        $this->_sources = [];
        $this->_entity_types = [];
        $this->_registered_defaults = false;
    }
    public function is_compatible($source, $display_type)
    {
        $retval = false;
        if ($source = $this->get($source->name)) {
            // Get the real entity type names for the display type.
            $display_type_entity_types = [];
            foreach ($display_type->entity_types as $type) {
                $result = $this->get_entity_type($type);
                if ($result) {
                    $display_type_entity_types[] = $result;
                }
            }
            foreach ($source->returns as $entity_type) {
                if (in_array($entity_type, $display_type_entity_types, true)) {
                    $retval = true;
                    break;
                }
            }
        }
        return $retval;
    }
}
// This class is used exclusively by class.nextgen_pro_lightbox_trigger.php and should be removed when the minimum
// supported Pro version is updated.
/**
 * @deprecated
 */
abstract class C_Displayed_Gallery_Trigger
{
    public static function is_renderable($name, $displayed_gallery)
    {
        return true;
    }
    public function get_css_class()
    {
        return 'far fa-circle';
    }
    public function get_attributes()
    {
        return ['class' => $this->get_css_class()];
    }
    public function render()
    {
        $attributes = [];
        foreach ($this->get_attributes() as $k => $v) {
            $k = esc_attr($k);
            $v = esc_attr($v);
            $attributes[] = "{$k}='{$v}'";
        }
        $attributes = implode(' ', $attributes);
        return "<i {$attributes}></i>";
    }
}
class C_Router_Wrapper extends Mixin
{
    protected static $instances = array();
    protected $context = false;
    public function __construct($context)
    {
        $this->context = $context;
    }
    public function __call($method, $args)
    {
        return \Imagely\NGG\Util\Router::get_instance($this->context)->{$method}(...$args);
    }
    static function get_instance($context = false)
    {
        if (!isset(self::$instances[$context])) {
            self::$instances[$context] = new C_Router_Wrapper($context);
        }
        return self::$instances[$context];
    }
}
class Mixin_Validation extends Mixin
{
    public $_default_msgs = array('validates_presence_of' => '%s should be present', 'validates_presence_with' => '%s should be present with %s', 'validates_uniqueness_of' => '%s should be unique', 'validates_confirmation_of' => '%s should match confirmation', 'validates_exclusion_of' => '%s is reserved', 'validates_format_of' => '%s is invalid', 'validates_inclusion_of' => '%s is not included in the list', 'validates_numericality_of' => '%s is not numeric', 'validates_less_than' => '%s is too small', 'validates_greater_than' => '%s is too large', 'validates_equals' => '%s is invalid');
    public $_default_patterns = array('email_address' => '//');
    /**
     * Clears all errors for the object
     */
    public function clear_errors()
    {
        $this->object->_errors = [];
    }
    /**
     * Returns the errors for a particular property
     *
     * @param string $property
     * @return array|null
     */
    public function errors_for($property)
    {
        $errors = $this->object->_errors;
        if (isset($errors[$property])) {
            return $errors[$property];
        } else {
            return null;
        }
    }
    /**
     * Adds an error for a particular property of the object
     *
     * @param string $msg
     * @param string $property
     */
    public function add_error($msg, $property = '*')
    {
        if (!isset($this->object->_errors)) {
            $this->object->_errors = [];
        }
        $errors =& $this->object->_errors;
        if (!isset($errors[$property])) {
            $errors[$property] = [];
        }
        $errors[$property][] = $msg;
    }
    /**
     * Returns the default error message for a particular validator.
     * A hook could override this, or this class could be subclassed
     *
     * @param string $validator
     * @return string
     */
    public function _get_default_error_message_for($validator)
    {
        $retval = false;
        // The $validator variable is often set to __METHOD__, and many
        // forget that __METHOD__ looks like this:
        // Mixin_Active_Record_Validation::validates_presence_of
        // So, we fix that.
        if (strpos($validator, '::') !== false) {
            $parts = explode('::', $validator);
            $validator = $parts[1];
        }
        // Ensure that the validator has a default error message.
        if (isset($this->_default_msgs[$validator])) {
            $retval = $this->_default_msgs[$validator];
        }
        return $retval;
    }
    /**
     * Returns the default pattern for a formatter, such as an "e-mail address".
     *
     * @param string $formatter
     * @return string
     */
    public function get_default_pattern_for($formatter)
    {
        $retval = false;
        if (isset($this->_default_patterns[$formatter])) {
            $retval = $this->_default_patterns[$formatter];
        }
        return $retval;
    }
    /**
     * Gets all of the errors for the object
     *
     * @return array
     */
    public function get_errors($property = false)
    {
        $retval = $property ? $this->object->errors_for($property) : $this->object->_errors;
        if (!$retval || !is_array($retval)) {
            $retval = [];
        }
        return $retval;
    }
    /**
     * Determines if an object, or a particular field for that object, has errors
     *
     * @param string $property
     * @return bool
     */
    public function is_valid($property = false)
    {
        $valid = true;
        $errors = $this->object->get_errors();
        if ($property) {
            if (isset($errors[$property]) && !empty($errors[$property])) {
                $valid = false;
            }
        } elseif (!empty($errors)) {
            $valid = false;
        }
        return $valid;
    }
    /**
     * Determines if the object, or a particular field on the object, has errors
     *
     * @param string $property
     * @return bool
     */
    public function is_invalid($property = false)
    {
        return !$this->object->is_valid($property);
    }
    /**
     * Calls the validation method for a record, clearing the previous errors
     */
    public function validate()
    {
        $this->clear_errors();
        if ($this->object->has_method('validation')) {
            $this->object->validation();
        }
        return $this->object->is_valid();
    }
    /**
     * Converts the name of a property to a human readable property name
     * E.g. how_did_you_hear_about_us to "How did you hear about us"
     *
     * @param string $str
     * @return string
     */
    public function humanize_string($str)
    {
        $retval = [];
        if (is_array($str)) {
            foreach ($str as $s) {
                $retval[] = $this->humanize_string($s);
            }
        } else {
            $retval = ucfirst(str_replace('_', ' ', $str));
        }
        return $retval;
    }
    /**
     * Validates the length of a property's value
     *
     * @param string      $property
     * @param int         $length
     * @param string      $comparison_operator ===, !=, <, >, <=, or >=
     * @param bool|string $msg
     */
    public function validates_length_of($property, $length, $comparison_operator = '=', $msg = false)
    {
        $valid = true;
        $value = $this->object->{$property};
        $default_msg = $this->_get_default_error_message_for(__METHOD__);
        if (!$this->is_empty($value)) {
            switch ($comparison_operator) {
                case '=':
                case '==':
                    $valid = strlen($value) == $length;
                    $default_msg = $this->_get_default_error_message_for('validates_equals');
                    break;
                case '!=':
                case '!':
                    $valid = strlen($value) != $length;
                    $default_msg = $this->_get_default_error_message_for('validates_equals');
                    break;
                case '<':
                    $valid = strlen($value) < $length;
                    $default_msg = $this->_get_default_error_message_for('validates_less_than');
                    break;
                case '>':
                    $valid = strlen($value) > $length;
                    $default_msg = $this->_get_default_error_message_for('validates_greater_than');
                    break;
                case '<=':
                    $valid = strlen($value) <= $length;
                    $default_msg = $this->_get_default_error_message_for('validates_less_than');
                    break;
                case '>=':
                    $valid = strlen($value) >= $length;
                    $default_msg = $this->_get_default_error_message_for('validates_greater_than');
                    break;
            }
        } else {
            $valid = false;
        }
        if (!$valid) {
            if (!$msg) {
                $error_msg = sprintf($default_msg, $this->humanize_string($property));
            } else {
                $error_msg = $msg;
            }
            $this->add_error($error_msg, $property);
        }
    }
    /**
     * Validates that a property contains a numeric value. May optionally be tested against
     * other numbers.
     *
     * @param string    $property
     * @param int|float $comparison
     * @param string    $comparison_operator
     * @param string    $msg
     */
    public function validates_numericality_of($property, $comparison = false, $comparison_operator = false, $int_only = false, $msg = false)
    {
        $properties = is_array($property) ? $property : [$property];
        foreach ($properties as $property) {
            $value = $this->object->{$property};
            $default_msg = $this->_get_default_error_message_for(__METHOD__);
            if (!$this->is_empty($value)) {
                $invalid = false;
                if (is_numeric($value)) {
                    $value = $value += 0;
                    if ($int_only) {
                        $invalid = !is_int($value);
                    }
                    if (!$invalid) {
                        switch ($comparison_operator) {
                            case '=':
                            case '==':
                                $invalid = $value == $comparison ? false : true;
                                $default_msg = $this->_get_default_error_message_for('validates_equals');
                                break;
                            case '!=':
                            case '!':
                                $invalid = $value != $comparison ? false : true;
                                $default_msg = $this->_get_default_error_message_for('validates_equals');
                                break;
                            case '<':
                                $invalid = $value < $comparison ? false : true;
                                $default_msg = $this->_get_default_error_message_for('validates_less_than');
                                break;
                            case '>':
                                $invalid = $value > $comparison ? false : true;
                                $default_msg = $this->_get_default_error_message_for('validates_greater_than');
                                break;
                            case '<=':
                                $invalid = $value <= $comparison ? false : true;
                                $default_msg = $this->_get_default_error_message_for('validates_less_than');
                                break;
                            case '>=':
                                $invalid = $value >= $comparison ? false : true;
                                $default_msg = $this->_get_default_error_message_for('validates_greater_than');
                                break;
                        }
                    }
                } else {
                    $invalid = true;
                }
                if ($invalid) {
                    if (!$msg) {
                        $error_msg = sprintf($default_msg, $this->humanize_string($property));
                    } else {
                        $error_msg = $msg;
                    }
                    $this->add_error($error_msg, $property);
                }
            }
        }
    }
    /**
     * Validates that a property includes a particular value
     *
     * @param string $property
     * @param array  $values
     * @param string $msg
     */
    public function validates_inclusion_of($property, $values = array(), $msg = false)
    {
        if (!is_array($values)) {
            $values = [$values];
        }
        if (!in_array($this->object->{$property}, $values)) {
            if (!$msg) {
                $msg = $this->_get_default_error_message_for(__METHOD__);
                $msg = sprintf($msg, $this->humanize_string($property));
            }
            $this->add_error($msg, $property);
        }
    }
    /**
     * Validates that a property's value matches a particular pattern
     *
     * @param string|array $property
     * @param string       $pattern
     * @param string       $msg
     */
    public function validates_format_of($property, $pattern, $msg = false)
    {
        if (!is_array($property)) {
            $property = [$property];
        }
        foreach ($property as $prop) {
            // We do not validate blank values - we rely on "validates_presense_of" for that.
            if (!$this->is_empty($this->object->{$prop})) {
                // If it doesn't match, then it's an error.
                if (!preg_match($pattern, $this->object->{$prop})) {
                    // Get default message.
                    if (!$msg) {
                        $msg = $this->_get_default_error_message_for(__METHOD__);
                        $msg = sprintf($msg, $this->humanize_string($property));
                    }
                    $this->add_error($msg, $prop);
                }
            }
        }
    }
    /**
     * Ensures that a property does NOT have a particular value
     *
     * @param string $property
     * @param array  $exclusions
     * @param string $msg
     */
    public function validates_exclusion_of($property, $exclusions = array(), $msg = false)
    {
        $invalid = false;
        if (!is_array($exclusions)) {
            $exclusions = [$exclusions];
        }
        foreach ($exclusions as $exclusion) {
            if ($exclusion == $this->object->{$property}) {
                $invalid = true;
                break;
            }
        }
        if ($invalid) {
            if (!$msg) {
                $msg = $this->_get_default_error_message_for(__METHOD__);
                $msg = sprintf($msg, $this->humanize_string($property));
            }
            $this->add_error($msg, $property);
        }
    }
    /**
     * Validates the confirmation of a property
     *
     * @param string $property
     * @param string $confirmation
     * @param string $msg
     */
    public function validates_confirmation_of($property, $confirmation, $msg = false)
    {
        if ($this->object->{$property} != $this->object->{$confirmation}) {
            if (!$msg) {
                $msg = $this->_get_default_error_message_for(__METHOD__);
                $msg = sprintf($msg, $this->humanize_string($property));
            }
            $this->add_error($msg, $property);
        }
    }
    /**
     * Validates the uniqueness of a property
     *
     * @param string $property
     * @param array  $scope
     * @param string $msg
     */
    public function validates_uniqueness_of($property, $scope = array(), $msg = false)
    {
        // Get any entities that have the same property.
        $mapper = $this->object->get_mapper();
        $key = $mapper->get_primary_key_column();
        $mapper->select($key);
        $mapper->limit(1);
        $mapper->where_and(["{$property} = %s", $this->object->{$property}]);
        if (!$this->object->is_new()) {
            $mapper->where_and(["{$key} != %s", $this->object->id()]);
        }
        foreach ($scope as $another_property) {
            $mapper->where_and(["{$another_property} = %s", $another_property]);
        }
        $result = $mapper->run_query();
        // If there's a result, it means that the entity is NOT unique.
        if ($result) {
            // Get default msg.
            if (!$msg) {
                $msg = $this->_get_default_error_message_for(__METHOD__);
                $msg = sprintf($msg, $this->humanize_string($property));
            }
            // Add error.
            $this->add_error($msg, $property);
        }
    }
    /**
     * Validates the presence of a value for a particular field
     *
     * @param string|array $properties
     * @param array        $with
     * @param string       $msg
     */
    public function validates_presence_of($properties, $with = array(), $msg = false)
    {
        $missing = [];
        if (!is_array($properties)) {
            $properties = [$properties];
        }
        // Iterate through each property that we're to check, and ensure
        // a value is present.
        foreach ($properties as $property) {
            $invalid = true;
            // Is a value present?
            if (!$this->is_empty($this->object->{$property})) {
                $invalid = false;
                // This property must be present with at least another property.
                if ($with) {
                    if (!is_array($with)) {
                        $with = [$with];
                    }
                    foreach ($with as $other) {
                        if ($this->is_empty($this->object->{$other})) {
                            $invalid = true;
                            $missing[] = $other;
                        }
                    }
                }
            }
            // Add error.
            if ($invalid) {
                if (!$msg) {
                    // If missing isn't empty, it means that we're to use the
                    // "with" error message.
                    if ($missing) {
                        $missing = implode(', ', $this->humanize_string($missing));
                        $msg = sprintf($this->_get_default_error_message_for('validates_presence_with'), $property, $missing);
                    } else {
                        $msg = sprintf($this->_get_default_error_message_for(__METHOD__), $property);
                    }
                }
                $this->add_error($msg, $property);
            }
        }
    }
}