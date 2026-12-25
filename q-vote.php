<?php
/**
 * Plugin Name: Q Vote
 * Plugin URI:  https://qanuk.io
 * Description: Live-Abstimmungen für Veranstaltungen (Slido-Ersatz). Gäste stimmen unter /vote ab, Moderation im Backend, Ergebnis auf dem Beamer.
 * Version:     1.0.10
 * Author:      qanuk.io
 * Author URI:  https://qanuk.io
 * Text Domain: q-vote
 * Requires PHP: 8.0
 * Requires at least: 6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QV_VERSION', '1.0.10' );
define( 'QV_DB_VERSION', '1.0.0' );
define( 'QV_FILE', __FILE__ );
define( 'QV_DIR', plugin_dir_path( __FILE__ ) );
define( 'QV_URL', plugin_dir_url( __FILE__ ) );
define( 'QV_SLUG', 'q-vote' );
define( 'QV_CAP', 'manage_q_vote' );

require_once QV_DIR . 'includes/class-qv-db.php';
require_once QV_DIR . 'includes/class-qv-activator.php';
require_once QV_DIR . 'includes/class-qv-voter.php';
require_once QV_DIR . 'includes/class-qv-settings.php';
require_once QV_DIR . 'includes/class-qv-qevents.php';
require_once QV_DIR . 'includes/class-qv-rest.php';
require_once QV_DIR . 'includes/class-qv-frontend.php';
require_once QV_DIR . 'admin/class-qv-admin.php';

register_activation_hook( __FILE__, array( 'QV_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'QV_Activator', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
	QV_Activator::maybe_upgrade();
	QV_Frontend::init();
	QV_Rest::init();
	if ( is_admin() ) {
		QV_Admin::init();
	}
} );
