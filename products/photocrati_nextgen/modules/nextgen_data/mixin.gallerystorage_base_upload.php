<?php

/**
 * Provides upload-related methods used by C_Gallery_Storage
 * @property C_Gallery_Storage $object
 */
class Mixin_GalleryStorage_Base_Upload extends Mixin
{
    /**
     * @param string $abspath
     * @param int $gallery_id
     * @param bool $create_new_gallerypath
     * @param null|string $gallery_title
     * @param array[string] $filenames
     * @return array|bool FALSE on failure
     */
    function import_gallery_from_fs($abspath, $gallery_id = NULL, $create_new_gallerypath = TRUE, $gallery_title = NULL, $filenames = array())
    {
        if (@!file_exists($abspath))
            return FALSE;

        $fs = C_Fs::get_instance();

        $retval = array('image_ids' => array());

        // Ensure that this folder has images
        $files       = array();
        $directories = array();
        foreach (scandir($abspath) as $file) {
            if ($file == '.' || $file == '..' || strtoupper($file) == '__MACOSX')
                continue;

            $file_abspath = $fs->join_paths($abspath, $file);

            // Omit 'hidden' directories prefixed with a period
            if (is_dir($file_abspath) && strpos($file, '.') !== 0)
            {
                $directories[] = $file_abspath;
            }
            elseif ($this->is_image_file($file_abspath)) {
                if ($filenames && array_search($file_abspath, $filenames) !== FALSE)
                    $files[] = $file_abspath;
                else if (!$filenames)
                    $files[] = $file_abspath;
            }
        }

        if (empty($files) && empty($directories))
            return FALSE;

        // Get needed utilities
        $gallery_mapper = C_Gallery_Mapper::get_instance();

        // Recurse through the directory and pull in all of the valid images we find
        if (!empty($directories))
        {
            foreach ($directories as $dir) {
                $subImport = $this->object->import_gallery_from_fs($dir, $gallery_id, $create_new_gallerypath, $gallery_title, $filenames);
                if ($subImport)
                    $retval['image_ids'] = array_merge($retval['image_ids'], $subImport['image_ids']);
            }
        }

        // If no gallery has been specified, then use the directory name as the gallery name
        if (!$gallery_id)
        {
            // Create the gallery
            $gallery = $gallery_mapper->create(array(
                'title' => $gallery_title ? $gallery_title : M_I18n::mb_basename($abspath),
            ));

            if (!$create_new_gallerypath)
            {
                $gallery_root = $fs->get_document_root('gallery');
                $gallery->path = str_ireplace($gallery_root, '', $abspath);
            }

            // Save the gallery
            if ($gallery->save())
                $gallery_id = $gallery->id();
        }

        // Ensure that we have a gallery id
        if (!$gallery_id)
            return FALSE;
        else
            $retval['gallery_id'] = $gallery_id;


        // Remove full sized image if backup is included
        $files_to_import = [];
        foreach ($files as $file_abspath) {

            if (preg_match("#_backup$#", $file_abspath)) {
                $files_to_import[] = $file_abspath;
                continue;
            }
            elseif (in_array([$file_abspath . "_backup", 'thumbs_' . $file_abspath, 'thumbs-' . $file_abspath], $files)) {
                continue;
            }

            $files_to_import[] = $file_abspath;
        }


        foreach ($files_to_import as $file_abspath) {
            $basename = preg_replace('#_backup$#', '', pathinfo($file_abspath, PATHINFO_BASENAME));
            if ($this->is_image_file($file_abspath)) {
                if (($image_id = $this->import_image_file($gallery_id, $file_abspath, $basename, FALSE, FALSE, FALSE)))
                $retval['image_ids'][] = $image_id;
            }
        }

        // Add the gallery name to the result
        if (!isset($gallery))
            $gallery = $gallery_mapper->find($gallery_id);

        $retval['gallery_name'] = $gallery->title;
        return $retval;
    }
}