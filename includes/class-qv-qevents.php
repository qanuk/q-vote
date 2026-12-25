<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Anbindung an Q Events Pro: die nächsten Termine für die Danke-Ansicht.
 *
 * Reihenfolge:
 * 1. Filter `qv_upcoming_events` (Q Events Pro oder ein anderes Plugin liefert die Liste selbst).
 * 2. Lesender Zugriff auf die Q-Events-Tabelle mit Spaltenerkennung, nur wenn Q Events Pro aktiv ist.
 *
 * Jeder Eintrag: title, date (Y-m-d), time (H:i), location, url, image.
 */
class QV_QEvents {

	public static function is_active() {
		return defined( 'QEPR_VERSION' ) || class_exists( 'QEPR' ) || class_exists( 'Q_Events_Pro' ) || self::table();
	}

	/** Q-Events-Termintabelle finden (he_q_events bzw. Varianten), null wenn keine da. */
	public static function table() {
		static $table = false;
		if ( false !== $table ) {
			return $table;
		}
		global $wpdb;
		$table = null;
		foreach ( array( 'he_q_events_events', 'he_q_events', 'qepr_events', 'q_events' ) as $name ) {
			$full = $wpdb->prefix . $name;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $full ) ) === $full ) {
				$table = $full;
				break;
			}
		}
		return $table;
	}

	/**
	 * Nächste Termine ab heute.
	 *
	 * @param int $limit
	 * @return array[]
	 */
	public static function upcoming( $limit = 3 ) {
		$cached = get_transient( 'qv_upcoming_' . (int) $limit );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$list = apply_filters( 'qv_upcoming_events', null, $limit );
		if ( ! is_array( $list ) ) {
			$list = self::read_table( $limit );
		}
		$out = array();
		foreach ( (array) $list as $e ) {
			if ( empty( $e['title'] ) || empty( $e['date'] ) ) {
				continue;
			}
			$out[] = array(
				'title'    => sanitize_text_field( $e['title'] ),
				'date'     => sanitize_text_field( $e['date'] ),
				'time'     => sanitize_text_field( $e['time'] ?? '' ),
				'location' => sanitize_text_field( $e['location'] ?? '' ),
				'url'      => ! empty( $e['url'] ) ? esc_url_raw( $e['url'] ) : '',
				'image'    => ! empty( $e['image'] ) ? esc_url_raw( $e['image'] ) : '',
			);
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		set_transient( 'qv_upcoming_' . (int) $limit, $out, 5 * MINUTE_IN_SECONDS );
		return $out;
	}

	/** Tabelle lesen; Spaltennamen werden erkannt, fehlt eine Pflichtspalte, gibt es keine Termine. */
	private static function read_table( $limit ) {
		global $wpdb;
		$table = self::table();
		if ( ! $table ) {
			return array();
		}
		$cols = $wpdb->get_col( "SHOW COLUMNS FROM `$table`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $cols ) {
			return array();
		}
		$pick = function ( $candidates ) use ( $cols ) {
			foreach ( $candidates as $c ) {
				if ( in_array( $c, $cols, true ) ) {
					return $c;
				}
			}
			return null;
		};
		$c_title = $pick( array( 'title', 'name', 'titel', 'event_title', 'event_name' ) );
		$c_date  = $pick( array( 'event_date', 'date', 'datum', 'start_date', 'start' ) );
		if ( ! $c_title || ! $c_date ) {
			return array();
		}
		$c_time   = $pick( array( 'start_time', 'time', 'uhrzeit', 'beginn', 'event_time' ) );
		$c_loc    = $pick( array( 'location', 'location_name', 'ort', 'venue', 'city', 'stadt' ) );
		$c_url    = $pick( array( 'url', 'link', 'ticket_url', 'tickets', 'permalink' ) );
		$c_img    = $pick( array( 'image', 'image_url', 'bild', 'thumbnail', 'poster' ) );
		$c_status = $pick( array( 'status', 'event_status' ) );
		$c_slug   = $pick( array( 'slug' ) );

		$select = "`$c_title` AS title, `$c_date` AS d"
			. ( $c_time ? ", `$c_time` AS t" : ", '' AS t" )
			. ( $c_loc ? ", `$c_loc` AS location" : ", '' AS location" )
			. ( $c_url ? ", `$c_url` AS url" : ", '' AS url" )
			. ( $c_img ? ", `$c_img` AS image" : ", '' AS image" )
			. ( $c_slug ? ", `$c_slug` AS slug" : ", '' AS slug" )
			. ( $c_status ? ", `$c_status` AS status" : ", '' AS status" );
		$where = "`$c_date` >= %s";
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT $select FROM `$table` WHERE $where ORDER BY `$c_date` ASC" . ( $c_time ? ", `$c_time` ASC" : '' ) . ' LIMIT %d', current_time( 'Y-m-d' ), (int) $limit * 3 ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$status = strtolower( (string) $r['status'] );
			if ( $status && in_array( $status, array( 'cancelled', 'abgesagt', 'draft', 'entwurf', 'trash', 'inactive' ), true ) ) {
				continue;
			}
			$ts = strtotime( $r['d'] );
			if ( ! $ts ) {
				continue;
			}
			$time = $r['t'] ? substr( (string) $r['t'], 0, 5 ) : ( preg_match( '/\d{2}:\d{2}/', $r['d'], $m ) ? $m[0] : '' );
			$url  = $r['url'];
			if ( ! $url && $r['slug'] ) {
				$url = home_url( '/events/' . $r['slug'] . '/' );
			}
			$out[] = array(
				'title'    => $r['title'],
				'date'     => gmdate( 'Y-m-d', $ts ),
				'time'     => $time,
				'location' => $r['location'],
				'url'      => $url,
				'image'    => $r['image'],
			);
		}
		return $out;
	}
}
