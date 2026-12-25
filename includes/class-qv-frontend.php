<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend: /vote (Teilnehmer) und /vote/beamer/{termin} (Präsentation).
 * Eigenständige Seiten ohne Theme, mobil zuerst.
 */
class QV_Frontend {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render' ) );
		add_shortcode( 'q_vote', array( __CLASS__, 'shortcode' ) );
	}

	/** Shortcode [q_vote]: Teilnehmer-Ansicht in einer beliebigen Seite. */
	public static function shortcode() {
		QV_Voter::id();
		$config = self::config();
		wp_enqueue_style( 'qv-public', QV_URL . 'assets/css/public.css', array(), QV_VERSION );
		wp_enqueue_script( 'qv-public', QV_URL . 'assets/js/public.js', array(), QV_VERSION, true );
		wp_add_inline_script( 'qv-public', 'window.QV_CONFIG = ' . wp_json_encode( $config ) . ';', 'before' );
		wp_enqueue_script( 'qv-alpine', QV_URL . 'assets/vendor/alpine.min.js', array( 'qv-public' ), QV_VERSION, true );
		wp_script_add_data( 'qv-alpine', 'defer', true );
		$embed_class = 'qv-embed';
		ob_start();
		include QV_DIR . 'public/partial-app.php';
		return ob_get_clean();
	}

	/** Seite, die den Shortcode enthält (für "Als Teilnehmer ansehen"). */
	public static function shortcode_page_url() {
		$cached = get_transient( 'qv_shortcode_page' );
		if ( false !== $cached ) {
			return $cached ? get_permalink( (int) $cached ) : '';
		}
		$pages = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'posts_per_page' => 50, 's' => '[q_vote', 'fields' => 'ids' ) );
		$found = 0;
		foreach ( $pages as $pid ) {
			if ( has_shortcode( (string) get_post_field( 'post_content', $pid ), 'q_vote' ) ) {
				$found = (int) $pid;
				break;
			}
		}
		set_transient( 'qv_shortcode_page', $found, 5 * MINUTE_IN_SECONDS );
		return $found ? get_permalink( $found ) : '';
	}

	public static function config() {
		return array(
			'rest'     => esc_url_raw( rest_url( QV_Rest::NS . '/' ) ),
			'event'    => (int) get_query_var( 'qv_event' ),
			'title'    => QV_Settings::get( 'frontend_title' ),
			'voteUrl'  => self::vote_url(),
			'interval' => (int) QV_Settings::get( 'poll_interval' ),
			'today'    => QV_Rest::today_payload(),
		);
	}

	public static function slug() {
		return QV_Settings::get( 'vote_slug' ) ?: 'vote';
	}

	public static function add_rewrite() {
		$slug = self::slug();
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?qv_page=vote', 'top' );
		add_rewrite_rule( '^' . $slug . '/beamer/([0-9]+)/?$', 'index.php?qv_page=beamer&qv_event=$matches[1]', 'top' );
	}

	public static function query_vars( $vars ) {
		$vars[] = 'qv_page';
		$vars[] = 'qv_event';
		return $vars;
	}

	/** Teilnehmer-Adresse: Seite mit Shortcode, sonst /vote. */
	public static function vote_url() {
		$page = self::shortcode_page_url();
		return $page ? $page : home_url( '/' . self::slug() . '/' );
	}

	public static function beamer_url( $event_id ) {
		return home_url( '/' . self::slug() . '/beamer/' . (int) $event_id . '/' );
	}

	public static function render() {
		$page = get_query_var( 'qv_page' );
		if ( ! $page ) {
			return;
		}
		nocache_headers();
		status_header( 200 );
		QV_Voter::id(); // Cookie früh setzen, bevor Ausgabe beginnt.
		$config = self::config();
		if ( 'beamer' === $page ) {
			include QV_DIR . 'public/beamer.php';
		} else {
			include QV_DIR . 'public/vote.php';
		}
		exit;
	}
}
