<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QV_Rest {

	const NS = 'q-vote/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		// Öffentlich (Teilnehmer, Beamer).
		register_rest_route( self::NS, '/today', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'today' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/event/(?P<id>\d+)/state', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'event_state' ),
			'permission_callback' => '__return_true',
			'args'                => array( 'id' => array( 'sanitize_callback' => 'absint' ) ),
		) );
		register_rest_route( self::NS, '/poll/(?P<id>\d+)/vote', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'vote' ),
			'permission_callback' => '__return_true',
			'args'                => array( 'id' => array( 'sanitize_callback' => 'absint' ) ),
		) );

		// Backend (Moderator).
		$admin = array( 'permission_callback' => array( __CLASS__, 'can_manage' ) );
		register_rest_route( self::NS, '/admin/events', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'admin_events' ) ) + $admin,
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_save_event' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/events/(?P<id>\d+)', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_save_event' ) ) + $admin,
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'admin_delete_event' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/events/(?P<id>\d+)/duplicate', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_duplicate_event' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/polls/(?P<id>\d+)/duplicate', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_duplicate_poll' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/events/(?P<id>\d+)/polls', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'admin_polls' ) ) + $admin,
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_save_poll' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/polls/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'admin_poll' ) ) + $admin,
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_save_poll' ) ) + $admin,
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'admin_delete_poll' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/polls/(?P<id>\d+)/(?P<action>start|stop|show|hide|reset)', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_poll_action' ) ) + $admin,
		) );
		register_rest_route( self::NS, '/admin/settings', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'admin_get_settings' ) ) + $admin,
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_save_settings' ) ) + $admin,
		) );
	}

	public static function can_manage() {
		return current_user_can( QV_CAP );
	}

	/* ---------- Öffentlich ---------- */

	/** Öffentliche Antworten dürfen nie aus einem Cache kommen (Hosting, Browser, Proxy). */
	private static function no_cache( $response ) {
		$response = rest_ensure_response( $response );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );
		return $response;
	}

	public static function today() {
		return self::no_cache( self::today_payload() );
	}

	public static function today_payload() {
		$events = QV_DB::get_today_events();
		$out    = array();
		foreach ( $events as $e ) {
			$live  = QV_DB::get_live_poll( $e['id'] );
			$out[] = array(
				'id'         => (int) $e['id'],
				'title'      => $e['title'],
				'event_date' => $e['event_date'],
				'start_time' => $e['start_time'],
				'location'   => $e['location'],
				'live'       => (bool) $live,
			);
		}
		return array(
			'date'   => current_time( 'Y-m-d' ),
			'title'  => QV_Settings::get( 'frontend_title' ),
			'events' => $out,
		);
	}

	public static function event_state( WP_REST_Request $req ) {
		$event = QV_DB::get_event( $req['id'] );
		if ( ! $event || ! $event['active'] ) {
			return new WP_Error( 'qv_not_found', 'Termin nicht gefunden.', array( 'status' => 404 ) );
		}
		$poll = QV_DB::get_live_poll( $event['id'] );
		if ( ! $poll ) {
			// Zuletzt beendete Umfrage mit freigegebenem Ergebnis zeigen.
			global $wpdb;
			$poll = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . QV_DB::polls() . " WHERE event_id = %d AND status = 'closed' AND results_visible = 1 ORDER BY closed_at DESC LIMIT 1", $event['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$payload = null;
		if ( $poll ) {
			$payload             = QV_DB::poll_payload( $poll, (bool) $poll['results_visible'] );
			$payload['votes']    = QV_DB::count_votes( $poll['id'] );
			$payload['my_votes'] = QV_DB::get_my_votes( $poll['id'], QV_Voter::hash() );
		}
		return self::no_cache( array(
			'event'       => array(
				'id'         => (int) $event['id'],
				'title'      => $event['title'],
				'event_date' => $event['event_date'],
				'start_time' => $event['start_time'],
				'location'   => $event['location'],
			),
			'poll'        => $payload,
			'thanks_text' => QV_Settings::get( 'thanks_text' ),
			'interval'    => (int) QV_Settings::get( 'poll_interval' ),
			'upcoming'    => QV_QEvents::is_active() ? QV_QEvents::upcoming( 3 ) : array(),
		) );
	}

	public static function vote( WP_REST_Request $req ) {
		$poll = QV_DB::get_poll( $req['id'] );
		if ( ! $poll || 'live' !== $poll['status'] ) {
			return new WP_Error( 'qv_closed', 'Diese Abstimmung ist nicht geöffnet.', array( 'status' => 409 ) );
		}
		$ids = $req->get_param( 'option_ids' );
		$ids = is_array( $ids ) ? array_unique( array_map( 'absint', $ids ) ) : array();
		$ids = array_values( array_filter( $ids ) );
		if ( empty( $ids ) ) {
			return new WP_Error( 'qv_empty', 'Bitte eine Option wählen.', array( 'status' => 400 ) );
		}
		if ( ! $poll['multiple'] && count( $ids ) > 1 ) {
			return new WP_Error( 'qv_single', 'Nur eine Stimme möglich.', array( 'status' => 400 ) );
		}
		$valid = array_map( 'intval', wp_list_pluck( QV_DB::get_options( $poll['id'] ), 'id' ) );
		foreach ( $ids as $oid ) {
			if ( ! in_array( $oid, $valid, true ) ) {
				return new WP_Error( 'qv_option', 'Ungültige Option.', array( 'status' => 400 ) );
			}
		}
		$hash = QV_Voter::hash();
		if ( $poll['one_per_device'] && QV_DB::get_my_votes( $poll['id'], $hash ) ) {
			return new WP_Error( 'qv_voted', 'Du hast bei dieser Abstimmung schon abgestimmt.', array( 'status' => 409 ) );
		}
		if ( ! $poll['one_per_device'] ) {
			// Mehrfachstimmen erlaubt: jede Abgabe zählt neu.
			$hash = hash( 'sha256', $hash . '|' . microtime( true ) . '|' . wp_rand() );
		}
		QV_DB::cast_vote( $poll['id'], $ids, $hash, QV_Voter::ip_hash() );
		return self::no_cache( array( 'ok' => true, 'my_votes' => $ids, 'votes' => QV_DB::count_votes( $poll['id'] ) ) );
	}

	/* ---------- Backend ---------- */

	public static function admin_events() {
		return rest_ensure_response( self::events_payload() );
	}

	public static function events_payload() {
		$events = QV_DB::get_events();
		foreach ( $events as &$e ) {
			$e['id']     = (int) $e['id'];
			$e['active'] = (bool) $e['active'];
			$e['polls']  = count( QV_DB::get_polls( $e['id'] ) );
			$live        = QV_DB::get_live_poll( $e['id'] );
			$e['live']   = (bool) $live;
			$e['guest_visible'] = self::guest_visibility( $e );
		}
		return $events;
	}

	/** Warum (nicht) sichtbar: '' = sichtbar, sonst Grund in Worten. */
	public static function guest_visibility( $event ) {
		if ( empty( $event['active'] ) ) {
			return 'Termin ist inaktiv.';
		}
		$today = current_time( 'Y-m-d' );
		if ( $event['event_date'] !== $today ) {
			return 'Termin ist nicht heute (' . gmdate( 'd.m.Y', strtotime( $event['event_date'] ) ) . '), Gäste sehen heute nur Termine vom ' . gmdate( 'd.m.Y', strtotime( $today ) ) . '.';
		}
		return '';
	}

	public static function admin_save_event( WP_REST_Request $req ) {
		$id    = (int) ( $req['id'] ?? 0 );
		$title = sanitize_text_field( $req->get_param( 'title' ) );
		if ( '' === $title ) {
			return new WP_Error( 'qv_title', 'Bitte einen Namen eingeben.', array( 'status' => 400 ) );
		}
		$date = sanitize_text_field( $req->get_param( 'event_date' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return new WP_Error( 'qv_date', 'Bitte ein gültiges Datum eingeben.', array( 'status' => 400 ) );
		}
		$id = QV_DB::save_event( array(
			'title'      => $title,
			'event_date' => $date,
			'start_time' => $req->get_param( 'start_time' ),
			'location'   => $req->get_param( 'location' ),
			'active'     => $req->get_param( 'active' ),
		), $id );
		return rest_ensure_response( QV_DB::get_event( $id ) );
	}

	public static function admin_duplicate_event( WP_REST_Request $req ) {
		$new_id = QV_DB::duplicate_event( (int) $req['id'] );
		if ( ! $new_id ) {
			return new WP_Error( 'qv_not_found', 'Termin nicht gefunden.', array( 'status' => 404 ) );
		}
		return rest_ensure_response( QV_DB::get_event( $new_id ) );
	}

	public static function admin_duplicate_poll( WP_REST_Request $req ) {
		$new_id = QV_DB::duplicate_poll( (int) $req['id'] );
		if ( ! $new_id ) {
			return new WP_Error( 'qv_not_found', 'Umfrage nicht gefunden.', array( 'status' => 404 ) );
		}
		$r = new WP_REST_Request( 'GET' );
		$r->set_param( 'id', $new_id );
		return self::admin_poll( $r );
	}

	public static function admin_delete_event( WP_REST_Request $req ) {
		QV_DB::delete_event( (int) $req['id'] );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function admin_polls( WP_REST_Request $req ) {
		return rest_ensure_response( self::polls_payload( (int) $req['id'] ) );
	}

	public static function polls_payload( $event_id ) {
		$polls = QV_DB::get_polls( $event_id );
		$out   = array();
		foreach ( $polls as $p ) {
			$pl          = QV_DB::poll_payload( $p, true );
			$pl['votes'] = (int) $p['votes'];
			$out[]       = $pl;
		}
		return $out;
	}

	public static function admin_poll( WP_REST_Request $req ) {
		$poll = QV_DB::get_poll( (int) $req['id'] );
		if ( ! $poll ) {
			return new WP_Error( 'qv_not_found', 'Umfrage nicht gefunden.', array( 'status' => 404 ) );
		}
		$pl             = QV_DB::poll_payload( $poll, true );
		$pl['timeline'] = QV_DB::votes_timeline( $poll['id'] );
		return rest_ensure_response( $pl );
	}

	public static function admin_save_poll( WP_REST_Request $req ) {
		$route   = $req->get_route();
		$is_new  = (bool) preg_match( '#/admin/events/\d+/polls$#', $route );
		$poll_id = $is_new ? 0 : (int) $req['id'];
		$data    = array(
			'question'        => $req->get_param( 'question' ),
			'multiple'        => $req->get_param( 'multiple' ),
			'one_per_device'  => $req->get_param( 'one_per_device' ),
			'results_visible' => $req->get_param( 'results_visible' ),
			'options'         => $req->get_param( 'options' ),
		);
		if ( '' === trim( (string) $data['question'] ) ) {
			return new WP_Error( 'qv_question', 'Bitte eine Frage eingeben.', array( 'status' => 400 ) );
		}
		if ( $is_new ) {
			$event = QV_DB::get_event( (int) $req['id'] );
			if ( ! $event ) {
				return new WP_Error( 'qv_not_found', 'Termin nicht gefunden.', array( 'status' => 404 ) );
			}
			$data['event_id'] = (int) $event['id'];
			if ( null === $data['results_visible'] ) {
				$data['results_visible'] = QV_Settings::get( 'results_default' );
			}
			if ( null === $data['one_per_device'] ) {
				$data['one_per_device'] = QV_Settings::get( 'one_per_device' );
			}
		} else {
			$existing = QV_DB::get_poll( $poll_id );
			if ( ! $existing ) {
				return new WP_Error( 'qv_not_found', 'Umfrage nicht gefunden.', array( 'status' => 404 ) );
			}
			$data['event_id'] = (int) $existing['event_id'];
			if ( null === $data['one_per_device'] ) {
				$data['one_per_device'] = $existing['one_per_device'];
			}
			if ( null === $data['results_visible'] ) {
				$data['results_visible'] = $existing['results_visible'];
			}
		}
		$opts = is_array( $data['options'] ) ? $data['options'] : array();
		$cnt  = 0;
		foreach ( $opts as $o ) {
			if ( '' !== trim( (string) ( is_array( $o ) ? ( $o['label'] ?? '' ) : $o ) ) ) {
				$cnt++;
			}
		}
		if ( $cnt < 2 ) {
			return new WP_Error( 'qv_options', 'Bitte mindestens zwei Optionen eingeben.', array( 'status' => 400 ) );
		}
		$id = QV_DB::save_poll( $data, $poll_id );
		$r  = new WP_REST_Request( 'GET' );
		$r->set_param( 'id', $id );
		return self::admin_poll( $r );
	}

	public static function admin_delete_poll( WP_REST_Request $req ) {
		QV_DB::delete_poll( (int) $req['id'] );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function admin_poll_action( WP_REST_Request $req ) {
		$id   = (int) $req['id'];
		$poll = QV_DB::get_poll( $id );
		if ( ! $poll ) {
			return new WP_Error( 'qv_not_found', 'Umfrage nicht gefunden.', array( 'status' => 404 ) );
		}
		switch ( $req['action'] ) {
			case 'start':
				QV_DB::set_poll_status( $id, 'live' );
				break;
			case 'stop':
				QV_DB::set_poll_status( $id, 'closed' );
				break;
			case 'show':
				QV_DB::set_results_visible( $id, true );
				break;
			case 'hide':
				QV_DB::set_results_visible( $id, false );
				break;
			case 'reset':
				QV_DB::reset_votes( $id );
				break;
		}
		$r = new WP_REST_Request( 'GET' );
		$r->set_param( 'id', $id );
		return self::admin_poll( $r );
	}

	public static function admin_get_settings() {
		return rest_ensure_response( QV_Settings::get() );
	}

	public static function admin_save_settings( WP_REST_Request $req ) {
		return rest_ensure_response( QV_Settings::save( $req->get_json_params() ?: $req->get_params() ) );
	}
}
