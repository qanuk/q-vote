<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QV_Activator {

	public static function activate() {
		self::create_tables();
		self::add_role();
		update_option( 'qv_db_version', QV_DB_VERSION );
		QV_Frontend::add_rewrite();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public static function maybe_upgrade() {
		if ( get_option( 'qv_db_version' ) !== QV_DB_VERSION ) {
			self::create_tables();
			self::add_role();
			update_option( 'qv_db_version', QV_DB_VERSION );
		}
	}

	/** Tabellen und Indizes. Indizes stehen nur hier (Plugin-Standard). */
	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$events  = QV_DB::events();
		$polls   = QV_DB::polls();
		$options = QV_DB::options();
		$votes   = QV_DB::votes();

		dbDelta( "CREATE TABLE $events (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(190) NOT NULL DEFAULT '',
			event_date date NOT NULL,
			start_time varchar(5) NOT NULL DEFAULT '',
			location varchar(190) NOT NULL DEFAULT '',
			active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY event_date_active (event_date, active)
		) $charset;" );

		dbDelta( "CREATE TABLE $polls (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			question text NOT NULL,
			multiple tinyint(1) NOT NULL DEFAULT 0,
			one_per_device tinyint(1) NOT NULL DEFAULT 1,
			results_visible tinyint(1) NOT NULL DEFAULT 0,
			status varchar(10) NOT NULL DEFAULT 'draft',
			created_at datetime NOT NULL,
			started_at datetime DEFAULT NULL,
			closed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY event_status (event_id, status)
		) $charset;" );

		dbDelta( "CREATE TABLE $options (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			poll_id bigint(20) unsigned NOT NULL,
			label varchar(190) NOT NULL DEFAULT '',
			sort int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY poll_sort (poll_id, sort)
		) $charset;" );

		dbDelta( "CREATE TABLE $votes (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			poll_id bigint(20) unsigned NOT NULL,
			option_id bigint(20) unsigned NOT NULL,
			voter_hash char(64) NOT NULL,
			ip_hash char(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY poll_voter (poll_id, voter_hash),
			KEY poll_option (poll_id, option_id)
		) $charset;" );
	}

	/** Rolle "Q Vote Moderator": darf nur Q Vote bedienen. Administratoren erhalten die Fähigkeit ebenfalls. */
	private static function add_role() {
		add_role( 'q_vote_moderator', 'Q Vote Moderator', array( 'read' => true, QV_CAP => true ) );
		$role = get_role( 'q_vote_moderator' );
		if ( $role && ! $role->has_cap( QV_CAP ) ) {
			$role->add_cap( QV_CAP );
		}
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( QV_CAP ) ) {
			$admin->add_cap( QV_CAP );
		}
	}
}
