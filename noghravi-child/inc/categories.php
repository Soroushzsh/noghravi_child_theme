<?php
defined( 'ABSPATH' ) || exit;

/**
 * Get the mega-menu data. Escape text, URLs and attributes when rendering it.
 *
 * @return array[]
 */
function ng_category_tree() {
	$locations = get_nav_menu_locations();
	$items     = empty( $locations['ng-categories'] ) ? false : wp_get_nav_menu_items(
		$locations['ng-categories'],
		array( 'update_menu_item_cache' => true )
	);
	$rows = array();

	if ( is_array( $items ) ) {
		foreach ( $items as $item ) {
			if ( ! empty( $item->_invalid ) || 'publish' !== $item->post_status ) {
				continue;
			}

			$term_id = 0;
			switch ( $item->type ) {
				case 'taxonomy':
					$taxonomy = get_taxonomy( $item->object );
					if ( ! $taxonomy || ! $taxonomy->public || ! is_taxonomy_viewable( $taxonomy ) ) {
						continue 2;
					}
					if ( 'product_cat' === $item->object ) {
						$term_id = (int) $item->object_id;
					}
					break;
				case 'post_type':
					$post = empty( $item->object_id ) ? null : get_post( (int) $item->object_id );
					if ( ! $post || 'publish' !== $post->post_status || ! is_post_publicly_viewable( $post ) ) {
						continue 2;
					}
					break;
				case 'post_type_archive':
					if ( ! is_post_type_viewable( $item->object ) || empty( $item->url ) ) {
						continue 2;
					}
					break;
				case 'custom':
					break;
				default:
					continue 2;
			}

			$rows[ $item->ID ] = array(
				'parent'  => (int) $item->menu_item_parent,
				'term_id' => $term_id,
				'label'   => $item->title,
				'url'     => $item->url,
				'target'  => $item->target,
				'rel'     => $item->xfn,
			);
		}
	} else {
		$taxonomy = get_taxonomy( 'product_cat' );
		if ( ! $taxonomy || ! $taxonomy->public || ! is_taxonomy_viewable( $taxonomy ) ) {
			return array();
		}

		// Keep ancestors of nonempty terms without relying on recursive term counts.
		$terms = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'name',
		) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$parents = wp_list_pluck( $terms, 'parent', 'term_id' );
		$keep    = array();
		foreach ( $terms as $term ) {
			if ( $term->count > 0 ) {
				$path = array();
				for ( $id = $term->term_id; isset( $parents[ $id ] ) && ! isset( $keep[ $id ] ) && ! isset( $path[ $id ] ); $id = (int) $parents[ $id ] ) {
					$path[ $id ] = true;
				}
				// Don't ask WordPress for a permalink through missing or cyclic ancestors.
				$valid = 0 === $id || ! empty( $keep[ $id ] );
				foreach ( array_keys( $path ) as $ancestor_id ) {
					$keep[ $ancestor_id ] = $valid;
				}
			}
		}
		foreach ( $terms as $term ) {
			if ( ! isset( $keep[ $term->term_id ] ) ) {
				continue;
			}
			$url = $keep[ $term->term_id ] ? get_term_link( $term ) : '';
			$rows[ $term->term_id ] = array(
				'parent'  => (int) $term->parent,
				'term_id' => $term->term_id,
				'label'   => $term->name,
				'url'     => is_wp_error( $url ) ? '' : $url,
				'target'  => '',
				'rel'     => '',
			);
		}
	}

	$term_ids = array_unique( array_filter( wp_list_pluck( $rows, 'term_id' ) ) );
	$thumbs   = array();
	$images   = array();
	if ( $term_ids ) {
		update_meta_cache( 'term', $term_ids );
		foreach ( $term_ids as $id ) {
			$thumbs[ $id ] = absint( get_term_meta( $id, 'thumbnail_id', true ) );
		}
		$attachment_ids = array_unique( array_filter( $thumbs ) );
		if ( $attachment_ids ) {
			$attachments = get_posts( array(
				'post_type'              => 'attachment',
				'post_status'            => array( 'inherit', 'publish' ),
				'post__in'               => $attachment_ids,
				'posts_per_page'         => -1,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => true,
			) );
			foreach ( $attachments as $attachment ) {
				if ( wp_attachment_is_image( $attachment ) ) {
					$images[ $attachment->ID ] = esc_url_raw( (string) wp_get_attachment_image_url( $attachment->ID, 'thumbnail' ) );
				}
			}
		}
	}

	$parents = array();
	foreach ( $rows as $id => $row ) {
		$parents[ $id ] = isset( $rows[ $row['parent'] ] ) ? $row['parent'] : 0;
	}

	// Break one parent edge per cycle, without detaching its other descendants.
	$seen = array();
	foreach ( array_keys( $parents ) as $id ) {
		for ( $node = $id; $node && ! isset( $seen[ $node ] ); $node = $parents[ $node ] ) {
			$seen[ $node ] = $id;
		}
		if ( ( $seen[ $node ] ?? 0 ) === $id ) {
			$parents[ $node ] = 0;
		}
	}

	$branches = array();
	foreach ( $parents as $id => $parent ) {
		$branches[ $parent ][] = $id;
	}

	$build = function ( $id ) use ( &$build, $rows, $branches, $thumbs, $images ) {
		$row = $rows[ $id ];
		$url = (string) $row['url'];
		$url = '#' === trim( $url ) ? '' : esc_url_raw( $url );

		return array(
			'label'       => html_entity_decode( wp_strip_all_tags( (string) $row['label'], true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url'         => $url,
			'image'       => $images[ $thumbs[ $row['term_id'] ] ?? 0 ] ?? '',
			'children'    => array_map( $build, $branches[ $id ] ?? array() ),
			'target'      => (string) $row['target'],
			'rel'         => (string) $row['rel'],
			'is_category' => $row['term_id'] > 0 && '' !== $url,
		);
	};

	return array_map( $build, $branches[0] ?? array() );
}
