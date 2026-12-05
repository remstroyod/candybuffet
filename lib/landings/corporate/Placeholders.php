<?php

namespace CandyBuffet\Landings\Corporate;

defined( 'ABSPATH' ) || exit;

final class Placeholders {

	private const OPTION = 'cbl_placeholder_ids';

	public static function image_id( string $key ): int {
		$map = get_option( self::OPTION, [] );
		if ( ! empty( $map[ $key ] ) && get_post( (int) $map[ $key ] ) ) {
			return (int) $map[ $key ];
		}
		$file = get_template_directory() . '/assets/landings/corporate/placeholders/' . sanitize_file_name( $key ) . '.webp';
		if ( ! file_exists( $file ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$up = wp_upload_bits( 'cbl-' . basename( $file ), null, (string) file_get_contents( $file ) );
		if ( ! empty( $up['error'] ) ) {
			return 0;
		}
		$id = wp_insert_attachment( [
			'post_mime_type' => 'image/webp',
			'post_title'     => 'Лендинг: ' . $key . ' (ПРИКЛАД)',
			'post_status'    => 'inherit',
		], $up['file'] );
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
		$map[ $key ] = $id;
		update_option( self::OPTION, $map, false );

		return (int) $id;
	}

	/** Placeholder images imported before the landing sizes existed get them now. */
	public static function regenerate(): void {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		foreach ( (array) get_option( self::OPTION, [] ) as $id ) {
			$meta = wp_get_attachment_metadata( (int) $id );
			$file = get_attached_file( (int) $id );
			if ( $file && file_exists( $file ) && empty( $meta['sizes']['cbl-m'] ) && ( $meta['width'] ?? 0 ) > 800 ) {
				wp_update_attachment_metadata( (int) $id, wp_generate_attachment_metadata( (int) $id, $file ) );
			}
		}
	}

	/** Resolves 'img:key' recursively. */
	private static function resolve( $value ) {
		if ( is_string( $value ) && strpos( $value, 'img:' ) === 0 ) {
			return self::image_id( substr( $value, 4 ) );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::resolve( $v );
			}
		}

		return $value;
	}

	public static function fill( int $page_id ): void {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}
		self::regenerate();
		update_field( Fields::key( 'menu' ), Defaults::menu(), $page_id );
		update_field( Fields::key( 'sections' ), self::resolve( Defaults::sections() ), $page_id );
	}
}
