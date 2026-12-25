<?php
/**
 * Teilnehmer-Seite /vote: Termin wählen, abstimmen, Ergebnis.
 *
 * @var array $config
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $config['title'] ); ?> – Abstimmung</title>
<link rel="stylesheet" href="<?php echo esc_url( QV_URL . 'assets/css/public.css?ver=' . QV_VERSION ); ?>">
<script>window.QV_CONFIG = <?php echo wp_json_encode( $config ); ?>;</script>
<script src="<?php echo esc_url( QV_URL . 'assets/js/public.js?ver=' . QV_VERSION ); ?>"></script>
<script defer src="<?php echo esc_url( QV_URL . 'assets/vendor/alpine.min.js?ver=' . QV_VERSION ); ?>"></script>
</head>
<body>
<?php $embed_class = ''; include QV_DIR . 'public/partial-app.php'; ?>
</body>
</html>
