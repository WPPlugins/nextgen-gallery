<?php

namespace Imagely\NGG\Util;

use Imagely\NGG\Settings\Settings;

/**
 * A gallery's own image sort order (#922).
 *
 * A gallery stores `order_by` / `order_direction`. Empty means "use the site setting"
 * (galSort / galSortDir), which is what every existing gallery gets after upgrade.
 * Resolution order on the front end: shortcode attribute, then the gallery's own value,
 * then the site setting. Only a display of one gallery reads the gallery's value.
 */
class GallerySort {

	/**
	 * Values a gallery may sort its images by: the same choices as the site-wide
	 * "Sort galleries by" setting.
	 */
	const ORDER_BY = [
		'sortorder',
		'pid',
		'filename',
		'filename_natural',
		'alttext',
		'alttext_natural',
		'imagedate',
	];

	const DIRECTIONS = [ 'ASC', 'DESC' ];

	/**
	 * Normalises a requested order_by. Unknown values become '' (use the site setting).
	 *
	 * @param mixed $value Requested value.
	 * @return string
	 */
	public static function sanitize_order_by( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $value, self::ORDER_BY, true ) ? $value : '';
	}

	/**
	 * Normalises a requested direction. Unknown values become '' (use the site setting).
	 *
	 * @param mixed $value Requested value.
	 * @return string
	 */
	public static function sanitize_direction( $value ) {
		$value = is_string( $value ) ? strtoupper( trim( $value ) ) : '';
		return in_array( $value, self::DIRECTIONS, true ) ? $value : '';
	}

	/**
	 * REST validate_callback: accepts '' (use the site setting) or a known value.
	 *
	 * @param mixed $value Requested value.
	 * @return bool
	 */
	public static function validate_order_by( $value ) {
		return '' === $value || '' !== self::sanitize_order_by( $value );
	}

	/**
	 * REST validate_callback: accepts '' (use the site setting), ASC or DESC.
	 *
	 * @param mixed $value Requested value.
	 * @return bool
	 */
	public static function validate_direction( $value ) {
		return '' === $value || '' !== self::sanitize_direction( $value );
	}

	/**
	 * The gallery's own sort, as [ order_by, order_direction ]. Both are '' when the gallery
	 * uses the site setting; a direction without its own order_by is ignored.
	 *
	 * @param object|null $gallery Gallery entity.
	 * @return string[]
	 */
	public static function for_gallery( $gallery ) {
		$order_by = is_object( $gallery ) ? self::sanitize_order_by( $gallery->order_by ?? '' ) : '';
		if ( '' === $order_by ) {
			return [ '', '' ];
		}

		return [ $order_by, self::sanitize_direction( $gallery->order_direction ?? '' ) ];
	}
	/**
	 * The order a gallery's editor lists its images in, as [ order_by, order_direction ].
	 *
	 * The gallery's own sort when it has one (a missing direction falls back to the site's, as
	 * on the front end); otherwise its custom order, which is what the editor has always shown.
	 *
	 * @param object|null $gallery Gallery entity.
	 * @return string[]
	 */
	public static function editor_order( $gallery ) {
		list( $order_by, $direction ) = self::for_gallery( $gallery );
		if ( '' === $order_by ) {
			return [ 'sortorder', 'ASC' ];
		}

		if ( '' === $direction ) {
			$direction = self::sanitize_direction( Settings::get_instance()->get( 'galSortDir' ) );
		}

		return [ $order_by, '' === $direction ? 'ASC' : $direction ];
	}

	/**
	 * Image ids of one gallery in its editor order (see editor_order()).
	 *
	 * Reads only pid and the sort column, without the extras join, so it stays light on large
	 * galleries. Natural orders are resolved in PHP like on the front end, and past that sort's
	 * row ceiling they degrade to the plain column the same way.
	 *
	 * @param int    $gallery_id Gallery id.
	 * @param string $order_by   A value from ORDER_BY.
	 * @param string $direction  ASC or DESC.
	 * @return int[]
	 */
	public static function ordered_image_ids( $gallery_id, $order_by, $direction ) {
		global $wpdb;

		$order_by  = self::sanitize_order_by( $order_by );
		$direction = 'DESC' === self::sanitize_direction( $direction ) ? 'DESC' : 'ASC';
		$natural   = NaturalSort::column( $order_by );
		// Every value is one of our own column names, never request text.
		$column = $natural ? $natural : ( '' === $order_by ? 'sortorder' : $order_by );
		$table  = $wpdb->nggpictures;

		/** This filter is documented in src/Util/NaturalSort.php */
		$max = max( 1, (int) apply_filters( 'ngg_natural_sort_max_images', 5000 ) );

		if ( $natural ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- whitelisted column; per-request read of the plugin's own table.
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT `pid`, `{$column}` FROM `{$table}` WHERE `galleryid` = %d LIMIT %d",
					$gallery_id,
					$max + 1
				)
			);
			// phpcs:enable
			if ( count( $rows ) <= $max ) {
				return array_map( 'intval', wp_list_pluck( NaturalSort::sort( $rows, $column, $direction, 'pid' ), 'pid' ) );
			}
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- whitelisted column and direction; per-request read of the plugin's own table.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT `pid` FROM `{$table}` WHERE `galleryid` = %d ORDER BY `{$column}` {$direction}, `pid` ASC",
				$gallery_id
			)
		);
		// phpcs:enable

		return array_map( 'intval', (array) $ids );
	}
}
