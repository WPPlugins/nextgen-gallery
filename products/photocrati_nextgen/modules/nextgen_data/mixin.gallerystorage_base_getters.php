<?php

/**
 * Provides getter methods to C_Gallery_Storage for determining absolute paths, URL, etc
 * @property C_Gallery_Storage $object
 */
class Mixin_GalleryStorage_Base_Getters extends Mixin
{
    static $image_abspath_cache     = array();
    static $image_url_cache         = array();

    /**
     * Gets the absolute path of the backup of an original image
     * @param string $image
     * @return null|string
     */
    function get_backup_abspath($image) {
        $retval = null;

        if ( ( $image_path = $this->object->get_image_abspath( $image ) ) ) {
            $retval = $image_path . '_backup';
        }

        return $retval;
    }

    function get_backup_dimensions($image)
    {
        return $this->object->get_image_dimensions($image, 'backup');
    }

    function get_backup_url($image)
    {
        return $this->object->get_image_url($image, 'backup');
    }

    /**
     * Gets the absolute path where the image is stored. Can optionally return the path for a particular sized image.
     * @param int|object $image
     * @param string $size (optional) Default = full
     * @param bool $check_existance (optional) Default = false
     * @return string
     */
    function get_image_abspath($image, $size='full', $check_existance=FALSE)
    {
        $image_id       = is_numeric($image) ? $image : $image->pid;
        $size           = $this->object->normalize_image_size_name($size);
        $key            = strval($image_id).$size;
        
        if ($check_existance || !isset(self::$image_abspath_cache[$key])) {
            $retval         = $this->object->_get_computed_image_abspath($image, $size, $check_existance);
            self::$image_abspath_cache[$key]    = $retval;
        }
        $retval         = self::$image_abspath_cache[$key];

        return $retval;
    }

    /**
     * Gets the url of a particular-sized image
     * @param int|object $image
     * @param string $size
     * @return string
     */
    function get_image_url($image, $size='full')
    {
        $retval         = NULL;
        $image_id       = is_numeric($image) ? $image : $image->pid;
        $key            = strval($image_id).$size;
        $success        = TRUE;

        if (!isset(self::$image_url_cache[$key])) {
            $url = $this->object->_get_computed_image_url($image, $size);
            if ($url) {
                self::$image_url_cache[$key] = $url;
                $success = TRUE;
            }
            else $success = FALSE;
        }
        if ($success)
            $retval = self::$image_url_cache[$key];
        else {
            $dynthumbs = C_Dynamic_Thumbnails_Manager::get_instance();
            if ($dynthumbs->is_size_dynamic($size)) {
                $params = $dynthumbs->get_params_from_name($size);
                $retval = $dynthumbs->get_image_url($image, $params);
            }
        }
        
        return apply_filters('ngg_get_image_url', $retval, $image, $size);
    }

    /**
     * An alias for get_full_abspath()
     * @param int|object $image
     * @param bool $check_existance
     * @return null|string
     */
    function get_original_abspath($image, $check_existance=FALSE)
    {
        return $this->object->get_image_abspath($image, 'full', $check_existance);
    }

    /**
     * Flushes the cache we use for path/url calculation for images
     */
    function flush_image_path_cache($image, $size)
    {
        $image      = is_numeric($image) ? $image : $image->pid;
        $key        = strval($image).$size;

        unset(self::$image_abspath_cache[$key]);
        unset(self::$image_url_cache[$key]);
    }
}