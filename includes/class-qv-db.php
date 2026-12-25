<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabellennamen und Datenzugriff für Q Vote (Präfix qv_).
 */
class QV_DB {

	public static function events() {
		global $wpdb;
		return $wpdb->prefix . 'qv_events';
	}

	public static function polls() {
		global $wpdb;
		return $wpdb->prefix . 'qv_polls';
	}

	public static function options() {
		global $wpdb;
		return $wpdb->prefix . 'qv_options';
	}

	public static function votes() {
		global $wpdb;
		return $wpdb->prefix . 'qv_votes';
	}

	/* ---------- Termine ---------- */

	public static function get_events( $only_active = false ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::events();
		if ( $only_active ) {
			$sql .= ' WHERE active = 1';
		}
		$sql .= ' ORDER BY event_date DESC, start_time DESC, id DESC';
		return $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_event( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::events() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/** Aktive Termine am heutigen Tag (Zeitzone der WordPress-Installation). */
	public static function get_today_events() {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::events() . ' WHERE active = 1 AND event_date = %s ORDER BY start_time ASC, id ASC', $today ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function save_event( $data, $id = 0 ) {
		global $wpdb;
		$row = array(
			'title'      => sanitize_text_field( $data['title'] ?? '' ),
			'event_date' => sanitize_text_field( $data['event_date'] ?? current_time( 'Y-m-d' ) ),
			'start_time' => sanitize_text_field( $data['start_time'] ?? '' ),
			'location'   => sanitize_text_field( $data['location'] ?? '' ),
			'active'     => ! empty( $data['active'] ) ? 1 : 0,
		);
		$fmt = array( '%s', '%s', '%s', '%s', '%d' );
		if ( $id ) {
			$wpdb->update( self::events(), $row, array( 'id' => (int) $id ), $fmt, array( '%d' ) );
			return (int) $id;
		}
		$row['created_at'] = current_time( 'mysql' );
		$fmt[]             = '%s';
		$wpdb->insert( self::events(), $row, $fmt );
		return (int) $wpdb->insert_id;
	}

	public static function delete_event( $id ) {
		global $wpdb;
		$polls = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::polls() . ' WHERE event_id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		foreach ( $polls as $pid ) {
			self::delete_poll( $pid );
		}
		$wpdb->delete( self::events(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/* ---------- Umfragen ---------- */

	public static function get_polls( $event_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT p.*, (SELECT COUNT(*) FROM ' . self::votes() . ' v WHERE v.poll_id = p.id) AS votes
			 FROM ' . self::polls() . ' p WHERE p.event_id = %d ORDER BY p.created_at DESC, p.id DESC',
			$event_id
		), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $rows ? $rows : array();
	}

	public static function get_poll( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::polls() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_live_poll( $event_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::polls() . " WHERE event_id = %d AND status = 'live' ORDER BY started_at DESC LIMIT 1", $event_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function save_poll( $data, $id = 0 ) {
		global $wpdb;
		$row = array(
			'event_id'        => (int) ( $data['event_id'] ?? 0 ),
			'question'        => sanitize_text_field( $data['question'] ?? '' ),
			'multiple'        => ! empty( $data['multiple'] ) ? 1 : 0,
			'one_per_device'  => isset( $data['one_per_device'] ) ? ( ! empty( $data['one_per_device'] ) ? 1 : 0 ) : 1,
			'results_visible' => ! empty( $data['results_visible'] ) ? 1 : 0,
		);
		$fmt = array( '%d', '%s', '%d', '%d', '%d' );
		if ( $id ) {
			$wpdb->update( self::polls(), $row, array( 'id' => (int) $id ), $fmt, array( '%d' ) );
		} else {
			$row['status']     = 'draft';
			$row['created_at'] = current_time( 'mysql' );
			$fmt[]             = '%s';
			$fmt[]             = '%s';
			$wpdb->insert( self::polls(), $row, $fmt );
			$id = (int) $wpdb->insert_id;
		}
		if ( isset( $data['options'] ) && is_array( $data['options'] ) ) {
			self::replace_options( $id, $data['options'] );
		}
		return (int) $id;
	}

	/** Optionen ersetzen; vorhandene Optionen mit gleicher ID behalten (Stimmen bleiben erhalten). */
	public static function replace_options( $poll_id, $options ) {
		global $wpdb;
		$keep = array();
		$sort = 0;
		foreach ( $options as $opt ) {
			$label = sanitize_text_field( is_array( $opt ) ? ( $opt['label'] ?? '' ) : $opt );
			$oid   = is_array( $opt ) ? (int) ( $opt['id'] ?? 0 ) : 0;
			if ( '' === $label ) {
				continue;
			}
			$sort++;
			if ( $oid ) {
				$wpdb->update( self::options(), array( 'label' => $label, 'sort' => $sort ), array( 'id' => $oid, 'poll_id' => (int) $poll_id ), array( '%s', '%d' ), array( '%d', '%d' ) );
				$keep[] = $oid;
			} else {
				$wpdb->insert( self::options(), array( 'poll_id' => (int) $poll_id, 'label' => $label, 'sort' => $sort ), array( '%d', '%s', '%d' ) );
				$keep[] = (int) $wpdb->insert_id;
			}
		}
		if ( $keep ) {
			$ids = implode( ',', array_map( 'intval', $keep ) );
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::options() . " WHERE poll_id = %d AND id NOT IN ($ids)", $poll_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::votes() . " WHERE poll_id = %d AND option_id NOT IN ($ids)", $poll_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		} else {
			$wpdb->delete( self::options(), array( 'poll_id' => (int) $poll_id ), array( '%d' ) );
			$wpdb->delete( self::votes(), array( 'poll_id' => (int) $poll_id ), array( '%d' ) );
		}
	}

	public static function get_options( $poll_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT o.id, o.label, o.sort, (SELECT COUNT(*) FROM ' . self::votes() . ' v WHERE v.option_id = o.id) AS votes
			 FROM ' . self::options() . ' o WHERE o.poll_id = %d ORDER BY o.sort ASC, o.id ASC',
			$poll_id
		), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $rows ? $rows : array();
	}

	public static function set_poll_status( $poll_id, $status ) {
		global $wpdb;
		$poll = self::get_poll( $poll_id );
		if ( ! $poll ) {
			return false;
		}
		$row = array( 'status' => $status );
		$fmt = array( '%s' );
		if ( 'live' === $status ) {
			// Nur eine Umfrage je Termin live.
			$wpdb->update( self::polls(), array( 'status' => 'closed', 'closed_at' => current_time( 'mysql' ) ), array( 'event_id' => (int) $poll['event_id'], 'status' => 'live' ), array( '%s', '%s' ), array( '%d', '%s' ) );
			$row['started_at'] = current_time( 'mysql' );
			$fmt[]             = '%s';
		} elseif ( 'closed' === $status ) {
			$row['closed_at'] = current_time( 'mysql' );
			$fmt[]            = '%s';
		}
		return false !== $wpdb->update( self::polls(), $row, array( 'id' => (int) $poll_id ), $fmt, array( '%d' ) );
	}

	public static function set_results_visible( $poll_id, $visible ) {
		global $wpdb;
		return false !== $wpdb->update( self::polls(), array( 'results_visible' => $visible ? 1 : 0 ), array( 'id' => (int) $poll_id ), array( '%d' ), array( '%d' ) );
	}

	public static function reset_votes( $poll_id ) {
		global $wpdb;
		$wpdb->delete( self::votes(), array( 'poll_id' => (int) $poll_id ), array( '%d' ) );
	}

	public static function delete_poll( $poll_id ) {
		global $wpdb;
		$wpdb->delete( self::votes(), array( 'poll_id' => (int) $poll_id ), array( '%d' ) );
		$wpdb->delete( self::options(), array( 'poll_id' => (int) $poll_id ), array( '%d' ) );
		$wpdb->delete( self::polls(), array( 'id' => (int) $poll_id ), array( '%d' ) );
	}

	/** Umfrage duplizieren (als Entwurf, ohne Stimmen). Optional in einen anderen Termin. */
	public static function duplicate_poll( $poll_id, $target_event_id = 0, $suffix = ' (Kopie)' ) {
		global $wpdb;
		$poll = self::get_poll( $poll_id );
		if ( ! $poll ) {
			return 0;
		}
		$wpdb->insert( self::polls(), array(
			'event_id'        => $target_event_id ? (int) $target_event_id : (int) $poll['event_id'],
			'question'        => $poll['question'] . $suffix,
			'multiple'        => (int) $poll['multiple'],
			'one_per_device'  => (int) $poll['one_per_device'],
			'results_visible' => (int) $poll['results_visible'],
			'status'          => 'draft',
			'created_at'      => current_time( 'mysql' ),
		), array( '%d', '%s', '%d', '%d', '%d', '%s', '%s' ) );
		$new_id = (int) $wpdb->insert_id;
		foreach ( self::get_options( $poll_id ) as $o ) {
			$wpdb->insert( self::options(), array( 'poll_id' => $new_id, 'label' => $o['label'], 'sort' => (int) $o['sort'] ), array( '%d', '%s', '%d' ) );
		}
		return $new_id;
	}

	/** Termin duplizieren: Kopie ist inaktiv, alle Umfragen kommen als Entwürfe ohne Stimmen mit. */
	public static function duplicate_event( $event_id ) {
		global $wpdb;
		$event = self::get_event( $event_id );
		if ( ! $event ) {
			return 0;
		}
		$wpdb->insert( self::events(), array(
			'title'      => $event['title'] . ' (Kopie)',
			'event_date' => $event['event_date'],
			'start_time' => $event['start_time'],
			'location'   => $event['location'],
			'active'     => 0,
			'created_at' => current_time( 'mysql' ),
		), array( '%s', '%s', '%s', '%s', '%d', '%s' ) );
		$new_id = (int) $wpdb->insert_id;
		$polls  = array_reverse( self::get_polls( $event_id ) ); // älteste zuerst, damit die Reihenfolge erhalten bleibt
		foreach ( $polls as $p ) {
			self::duplicate_poll( $p['id'], $new_id, '' );
		}
		return $new_id;
	}

	/* ---------- Stimmen ---------- */

	public static function count_votes( $poll_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::votes() . ' WHERE poll_id = %d', $poll_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function count_voters( $poll_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT voter_hash) FROM ' . self::votes() . ' WHERE poll_id = %d', $poll_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_my_votes( $poll_id, $voter_hash ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT option_id FROM ' . self::votes() . ' WHERE poll_id = %d AND voter_hash = %s', $poll_id, $voter_hash ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( 'intval', $ids ? $ids : array() );
	}

	/**
	 * Stimme speichern. Bei "eine Stimme pro Gerät" prüft die REST-Schicht vorher, ob schon abgestimmt wurde.
	 *
	 * @param int   $poll_id
	 * @param int[] $option_ids
	 * @param string $voter_hash
	 * @param string $ip_hash
	 */
	public static function cast_vote( $poll_id, $option_ids, $voter_hash, $ip_hash ) {
		global $wpdb;
		$wpdb->delete( self::votes(), array( 'poll_id' => (int) $poll_id, 'voter_hash' => $voter_hash ), array( '%d', '%s' ) );
		$now = current_time( 'mysql' );
		foreach ( $option_ids as $oid ) {
			$wpdb->insert( self::votes(), array(
				'poll_id'    => (int) $poll_id,
				'option_id'  => (int) $oid,
				'voter_hash' => $voter_hash,
				'ip_hash'    => $ip_hash,
				'created_at' => $now,
			), array( '%d', '%d', '%s', '%s', '%s' ) );
		}
		return true;
	}

	/** Stimmen je Minute (für die Auswertung). */
	public static function votes_timeline( $poll_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT DATE_FORMAT(created_at, '%%H:%%i') AS minute, COUNT(*) AS cnt FROM " . self::votes() . ' WHERE poll_id = %d GROUP BY minute ORDER BY minute ASC',
			$poll_id
		), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $rows ? $rows : array();
	}

	/** Ergebnis-Struktur für Frontend und Backend. */
	public static function poll_payload( $poll, $with_results = true ) {
		$options = self::get_options( $poll['id'] );
		$total   = 0;
		foreach ( $options as $o ) {
			$total += (int) $o['votes'];
		}
		$out = array();
		foreach ( $options as $o ) {
			$row = array( 'id' => (int) $o['id'], 'label' => $o['label'] );
			if ( $with_results ) {
				$row['votes']   = (int) $o['votes'];
				$row['percent'] = $total ? round( $o['votes'] / $total * 100 ) : 0;
			}
			$out[] = $row;
		}
		return array(
			'id'              => (int) $poll['id'],
			'event_id'        => (int) $poll['event_id'],
			'question'        => $poll['question'],
			'multiple'        => (bool) $poll['multiple'],
			'one_per_device'  => (bool) $poll['one_per_device'],
			'results_visible' => (bool) $poll['results_visible'],
			'status'          => $poll['status'],
			'created_at'      => $poll['created_at'],
			'started_at'      => $poll['started_at'],
			'closed_at'       => $poll['closed_at'],
			'votes'           => $with_results ? $total : null,
			'voters'          => $with_results ? self::count_voters( $poll['id'] ) : null,
			'options'         => $out,
		);
	}
}
