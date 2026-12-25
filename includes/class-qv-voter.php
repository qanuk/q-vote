<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Identifiziert ein Gerät ohne Login: zufällige Kennung im Cookie, als Hash gespeichert.
 * Fällt das Cookie weg, zählt zusätzlich ein Hash aus IP und Browser.
 */
class QV_Voter {

	const COOKIE = 'qv_voter';

	/** Liefert die Gerätekennung, legt sie bei Bedarf an (Cookie 1 Jahr). */
	public static function id() {
		if ( ! empty( $_COOKIE[ self::COOKIE ] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
			if ( preg_match( '/^[a-f0-9]{32}$/', $raw ) ) {
				return $raw;
			}
		}
		$raw = bin2hex( random_bytes( 16 ) );
		if ( ! headers_sent() ) {
			setcookie( self::COOKIE, $raw, array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			) );
		}
		$_COOKIE[ self::COOKIE ] = $raw;
		return $raw;
	}

	public static function hash() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|' . self::id() );
	}

	public static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return hash( 'sha256', wp_salt( 'nonce' ) . '|' . $ip . '|' . $ua );
	}
}
