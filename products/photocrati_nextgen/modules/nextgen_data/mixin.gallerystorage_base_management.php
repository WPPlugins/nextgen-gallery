<?php

/**
 * Provides the basic methods of gallery management to C_Gallery_Storage
 * @property C_Gallery_Storage $object
 */
class Mixin_GalleryStorage_Base_Management extends Mixin
{
    /**
     * Backs up an image file
     *
     * @param int|object $image
     * @param bool $save
     * @return bool
     */
    function backup_image($image, $save=TRUE)
    {
        $retval = FALSE;
        $image_path = $this->object->get_image_abspath($image);

        if ($image_path && @file_exists($image_path))
        {
            $retval = copy($image_path, $this->object->get_backup_abspath($image));

            // Store the dimensions of the image
            if (function_exists('getimagesize'))
            {
                $mapper = C_Image_Mapper::get_instance();
                if (!is_object($image))
                    $image = $mapper->find($image);
                if ($image)
                {
                    if (empty($image->meta_data) || !is_array($image->meta_data))
                        $image->meta_data = array();
                    $dimensions = getimagesize($image_path);
                    $image->meta_data['backup'] = array(
                        'filename'  => basename($image_path),
                        'width'     => $dimensions[0],
                        'height'    => $dimensions[1],
                        'generated' => microtime()
                    );
                    if ($save) $mapper->save($image);
                }
            }
        }

        return $retval;
    }
}