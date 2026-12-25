<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QV_Settings {

	const OPTION = 'qv_settings';

	public static function defaults() {
		return array(
			'frontend_title'   => get_bloginfo( 'name' ),
			'vote_slug'        => 'vote',
			'results_default'  => 0,  // Ergebnisse für Teilnehmer standardmäßig verborgen
			'one_per_device'   => 1,
			'poll_interval'    => 3,  // Sekunden
			'thanks_text'      => 'Das Ergebnis zeigt der Moderator gleich auf der Bühne.',
		);
	}

	public static function get( $key = null ) {
		$s = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
		if ( null === $key ) {
			return $s;
		}
		return $s[ $key ] ?? null;
	}

	public static function save( $data ) {
		$cur = self::get();
		$new = array(
			'frontend_title'  => sanitize_text_field( $data['frontend_title'] ?? $cur['frontend_title'] ),
			'vote_slug'       => sanitize_title( $data['vote_slug'] ?? $cur['vote_slug'] ) ?: 'vote',
			'results_default' => array_key_exists( 'results_default', $data ) ? ( ! empty( $data['results_default'] ) ? 1 : 0 ) : (int) $cur['results_default'],
			'one_per_device'  => array_key_exists( 'one_per_device', $data ) ? ( ! empty( $data['one_per_device'] ) ? 1 : 0 ) : (int) $cur['one_per_device'],
			'poll_interval'   => max( 2, min( 30, (int) ( $data['poll_interval'] ?? $cur['poll_interval'] ) ) ),
			'thanks_text'     => sanitize_textarea_field( $data['thanks_text'] ?? $cur['thanks_text'] ),
		);
		$slug_changed = $new['vote_slug'] !== $cur['vote_slug'];
		update_option( self::OPTION, $new );
		if ( $slug_changed ) {
			QV_Frontend::add_rewrite();
			flush_rewrite_rules();
		}
		return $new;
	}
}
