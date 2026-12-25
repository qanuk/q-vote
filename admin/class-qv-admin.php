<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QV_Admin {

	const PAGE = 'q-vote';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_qv_export', array( __CLASS__, 'export_csv' ) );
	}

	public static function menu() {
		add_menu_page( 'Q Vote', 'Q Vote', QV_CAP, self::PAGE, array( __CLASS__, 'page' ), 'dashicons-chart-bar', 58 );
	}

	public static function tabs() {
		return array(
			'termine'       => 'Termine',
			'interaktionen' => 'Interaktionen',
			'auswertung'    => 'Auswertung',
			'einstellungen' => 'Einstellungen',
		);
	}

	public static function url( $tab = 'termine', $event = 0 ) {
		$args = array( 'page' => self::PAGE, 'tab' => $tab );
		if ( $event ) {
			$args['event'] = (int) $event;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'qv-admin', QV_URL . 'assets/css/admin.css', array( 'dashicons' ), QV_VERSION );
		wp_enqueue_script( 'qv-admin', QV_URL . 'assets/js/admin.js', array(), QV_VERSION, true );
		wp_enqueue_script( 'qv-alpine', QV_URL . 'assets/vendor/alpine.min.js', array( 'qv-admin' ), QV_VERSION, true );
		wp_script_add_data( 'qv-alpine', 'defer', true );
		$tab   = self::current_tab();
		$event = self::current_event(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_localize_script( 'qv-admin', 'QV_ADMIN', array(
			'rest'      => esc_url_raw( rest_url( QV_Rest::NS . '/' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'tab'       => $tab,
			'event'     => $event,
			'pageUrl'   => self::url( 'interaktionen' ),
			'termineUrl' => self::url( 'termine' ),
			'voteUrl'   => QV_Frontend::vote_url(),
			'beamerUrl' => home_url( '/' . QV_Frontend::slug() . '/beamer/' ),
			'exportUrl' => wp_nonce_url( admin_url( 'admin-post.php?action=qv_export' ), 'qv_export' ),
			'version'   => QV_VERSION,
			'settings'  => QV_Settings::get(),
			'eventWarning' => $event ? QV_Rest::guest_visibility( (array) QV_DB::get_event( $event ) ) : '',
			'eventLabel'   => $event ? (string) ( QV_DB::get_event( $event )['title'] ?? '' ) : '',
			'events'    => 'termine' === $tab ? QV_Rest::events_payload() : null,
			'polls'     => ( in_array( $tab, array( 'interaktionen', 'auswertung' ), true ) && $event ) ? QV_Rest::polls_payload( $event ) : null,
		) );
	}

	public static function current_tab() {
		$tab = sanitize_key( $_GET['tab'] ?? 'termine' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'termine';
	}

	/** Script-Tag für Alpine mit defer (wp_script_add_data reicht nicht in allen WP-Versionen). */
	public static function page() {
		if ( ! current_user_can( QV_CAP ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		$tab    = self::current_tab();
		$events = QV_DB::get_events();
		$event  = self::current_event();
		include QV_DIR . 'admin/views/page.php';
	}

	/** Gewählter Termin, sonst heutiger aktiver, sonst neuester. */
	public static function current_event() {
		static $event = null;
		if ( null !== $event ) {
			return $event;
		}
		$event  = (int) ( $_GET['event'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$events = QV_DB::get_events();
		if ( ! $event && $events ) {
			$today = current_time( 'Y-m-d' );
			foreach ( $events as $e ) {
				if ( $e['active'] && $e['event_date'] === $today ) {
					$event = (int) $e['id'];
					break;
				}
			}
			if ( ! $event ) {
				$event = (int) $events[0]['id'];
			}
		}
		return $event;
	}

	/** CSV-Export einer Umfrage oder aller Umfragen eines Termins. */
	public static function export_csv() {
		if ( ! current_user_can( QV_CAP ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'qv_export' );
		$poll_id  = (int) ( $_GET['poll'] ?? 0 );
		$event_id = (int) ( $_GET['event'] ?? 0 );
		$polls    = array();
		if ( $poll_id ) {
			$p = QV_DB::get_poll( $poll_id );
			if ( $p ) {
				$polls[] = $p;
			}
		} elseif ( $event_id ) {
			$polls = QV_DB::get_polls( $event_id );
		}
		$event = $event_id ? QV_DB::get_event( $event_id ) : ( $polls ? QV_DB::get_event( $polls[0]['event_id'] ) : null );
		$name  = 'q-vote-' . ( $event ? sanitize_title( $event['title'] ) . '-' . $event['event_date'] : 'export' ) . '.csv';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM für Excel
		fputcsv( $out, array( 'Termin', 'Datum', 'Umfrage', 'Status', 'Option', 'Stimmen', 'Prozent' ), ';' );
		foreach ( $polls as $p ) {
			$pl = QV_DB::poll_payload( $p, true );
			foreach ( $pl['options'] as $o ) {
				fputcsv( $out, array(
					$event ? $event['title'] : '',
					$event ? $event['event_date'] : '',
					$pl['question'],
					self::status_label( $pl['status'] ),
					$o['label'],
					$o['votes'],
					str_replace( '.', ',', (string) $o['percent'] ),
				), ';' );
			}
		}
		fclose( $out );
		exit;
	}

	public static function status_label( $s ) {
		$map = array( 'draft' => 'Entwurf', 'live' => 'Live', 'closed' => 'Beendet' );
		return $map[ $s ] ?? $s;
	}
}
