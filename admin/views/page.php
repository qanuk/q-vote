<?php
/**
 * Q Vote Backend-Seite.
 *
 * @var string $tab
 * @var int    $event
 * @var array  $events
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$tabs = QV_Admin::tabs();
?>
<div class="wrap qv-wrap" x-data="qvAdmin()" x-init="init()" x-cloak>

	<header class="qv-header">
		<div class="qv-header-row">
			<div class="qv-header-left">
				<h1 class="qv-title">Q Vote</h1>
				<span class="qv-version"><?php echo esc_html( QV_VERSION ); ?></span>
				<?php if ( $events ) : ?>
					<label class="screen-reader-text" for="qv-event-select">Termin</label>
					<select id="qv-event-select" class="qv-select" @change="window.location = eventUrl($event.target.value)">
						<?php foreach ( $events as $e ) : ?>
							<option value="<?php echo (int) $e['id']; ?>" <?php selected( (int) $e['id'], $event ); ?>><?php echo esc_html( $e['title'] . ' · ' . date_i18n( 'D d.m.Y', strtotime( $e['event_date'] ) ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			</div>
			<div class="qv-header-right">
				<a class="qv-btn qv-btn-ghost" :href="voteUrl" target="_blank" rel="noopener"><span class="dashicons dashicons-smartphone"></span>Als Teilnehmer ansehen</a>
				<?php if ( $event ) : ?>
					<a class="qv-btn qv-btn-primary" :href="beamerUrl + eventId + '/'" target="_blank" rel="noopener"><span class="dashicons dashicons-welcome-view-site"></span>Präsentieren</a>
				<?php endif; ?>
			</div>
		</div>
		<div class="qv-notice" x-show="eventWarning && (tab === 'interaktionen' || tab === 'auswertung')" x-cloak>
			<span class="dashicons dashicons-warning"></span>
			<span><strong>Gäste sehen diesen Termin gerade nicht.</strong> <span x-text="eventWarning"></span> Aktivieren oder Datum anpassen unter <a href="<?php echo esc_url( QV_Admin::url( 'termine' ) ); ?>">Termine</a>.</span>
		</div>
		<nav class="qv-tabs" aria-label="Bereiche">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a href="<?php echo esc_url( QV_Admin::url( $key, $event ) ); ?>" class="qv-tab <?php echo $key === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
	</header>

	<?php if ( ! $events && 'termine' !== $tab ) : ?>
		<div class="qv-empty-state">
			<span class="dashicons dashicons-calendar-alt"></span>
			<h2>Noch kein Termin angelegt</h2>
			<p>Lege zuerst einen Termin an. Darunter hängen dann die Abstimmungen.</p>
			<a class="qv-btn qv-btn-primary" href="<?php echo esc_url( QV_Admin::url( 'termine' ) ); ?>"><span class="dashicons dashicons-plus-alt2"></span>Zu den Terminen</a>
		</div>
	<?php elseif ( 'interaktionen' === $tab ) : ?>
		<?php include QV_DIR . 'admin/views/tab-interaktionen.php'; ?>
	<?php elseif ( 'auswertung' === $tab ) : ?>
		<?php include QV_DIR . 'admin/views/tab-auswertung.php'; ?>
	<?php elseif ( 'termine' === $tab ) : ?>
		<?php include QV_DIR . 'admin/views/tab-termine.php'; ?>
	<?php else : ?>
		<?php include QV_DIR . 'admin/views/tab-einstellungen.php'; ?>
	<?php endif; ?>

	<!-- Bestätigung (Popup-Standard: X rund schwarz, Abbrechen links, Aktion rechts) -->
	<div class="qv-modal-bg" x-show="confirm.open" x-transition.opacity @click.self="confirm.open = false">
		<div class="qv-modal" role="dialog" aria-modal="true">
			<button type="button" class="qv-modal-x" aria-label="Schließen" @click="confirm.open = false"><span class="dashicons dashicons-no-alt"></span></button>
			<h2 class="qv-modal-title" x-text="confirm.title"></h2>
			<p class="qv-modal-text" x-text="confirm.text"></p>
			<div class="qv-modal-foot">
				<button type="button" class="qv-btn qv-btn-ghost" @click="confirm.open = false">Abbrechen</button>
				<button type="button" class="qv-btn" :class="confirm.danger ? 'qv-btn-danger' : 'qv-btn-primary'" @click="confirm.onOk(); confirm.open = false" x-text="confirm.ok"></button>
			</div>
		</div>
	</div>

	<!-- Toast -->
	<div class="qv-toast" :class="{ 'is-on': toast.on, 'is-error': toast.error }" x-text="toast.text"></div>
</div>
