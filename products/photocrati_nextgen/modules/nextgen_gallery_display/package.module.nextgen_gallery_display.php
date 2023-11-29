<?php
/**
 * Class C_Displayed_Gallery_Mapper
 *
 * @mixin Mixin_Displayed_Gallery_Defaults
 */
class C_Displayed_Gallery_Mapper extends C_CustomPost_DataMapper_Driver
{
    static $_instances = array();
    public function define($context = false, $not_used = false)
    {
        parent::define('displayed_gallery', [$context, 'displayed_gallery', 'display_gallery']);
        $this->add_mixin('Mixin_Displayed_Gallery_Defaults');
        $this->implement('I_Displayed_Gallery_Mapper');
        $this->set_model_factory_method('displayed_gallery');
        // $this->add_post_hook(
        // 'save',
        // 'Propagate thumbnail dimensions',
        // 'Hook_Propagate_Thumbnail_Dimensions_To_Settings'
        // );
    }
    /**
     * Initializes the mapper
     */
    public function initialize()
    {
        parent::initialize();
    }
    /**
     * Gets a singleton of the mapper
     *
     * @param string|bool $context
     * @return C_Displayed_Gallery_Mapper
     */
    public static function get_instance($context = false)
    {
        if (!isset(self::$_instances[$context])) {
            self::$_instances[$context] = new C_Displayed_Gallery_Mapper($context);
        }
        return self::$_instances[$context];
    }
    /**
     * Gets a display type object for a particular entity
     *
     * @param stdClass|C_DataMapper_Model $entity
     * @return null|stdClass
     */
    public function get_display_type($entity)
    {
        $mapper = C_Display_Type_Mapper::get_instance();
        return $mapper->find_by_name($entity->display_type);
    }
}
/**
 * Adds default values for the displayed gallery
 */
class Mixin_Displayed_Gallery_Defaults extends Mixin
{
    /**
     * Sets defaults needed for the entity
     *
     * @param object $entity
     */
    public function set_defaults($entity)
    {
        // Ensure that we have a settings array.
        if (!isset($entity->display_settings)) {
            $entity->display_settings = [];
        }
        // If the display type is set, then get it's settings and apply them as
        // defaults to the "display_settings" of the displayed gallery.
        if (isset($entity->display_type)) {
            // Get display type mapper.
            if ($display_type = $this->object->get_display_type($entity)) {
                $entity->display_settings = $this->array_merge_assoc($display_type->settings, $entity->display_settings, true);
            }
        }
        // Default ordering.
        $settings = C_NextGen_Settings::get_instance();
        $this->object->_set_default_value($entity, 'order_by', $settings->galSort);
        $this->object->_set_default_value($entity, 'order_direction', $settings->galSortDir);
        // Ensure we have an exclusions array.
        $this->object->_set_default_value($entity, 'exclusions', []);
        // Ensure other properties exist.
        $this->object->_set_default_value($entity, 'container_ids', []);
        $this->object->_set_default_value($entity, 'excluded_container_ids', []);
        $this->object->_set_default_value($entity, 'sortorder', []);
        $this->object->_set_default_value($entity, 'entity_ids', []);
        $this->object->_set_default_value($entity, 'returns', 'included');
        // Set maximum_entity_count.
        $this->object->_set_default_value($entity, 'maximum_entity_count', $settings->maximum_entity_count);
    }
}