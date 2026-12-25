<?php
/**
 * Beamer-Ansicht /vote/beamer/{termin}: Frage, Balken, Stimmenzähler.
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
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $config['title'] ); ?> – Beamer</title>
<link rel="stylesheet" href="<?php echo esc_url( QV_URL . 'assets/css/public.css?ver=' . QV_VERSION ); ?>">
<script>window.QV_CONFIG = <?php echo wp_json_encode( $config ); ?>;</script>
<script src="<?php echo esc_url( QV_URL . 'assets/js/public.js?ver=' . QV_VERSION ); ?>"></script>
<script defer src="<?php echo esc_url( QV_URL . 'assets/vendor/alpine.min.js?ver=' . QV_VERSION ); ?>"></script>
</head>
<body>
<div class="qv-beamer" x-data="qvBeamer()" x-init="init()">
	<div class="qv-beamer-head">
		<div style="min-width:0">
			<span class="qv-beamer-kicker" x-text="(event ? event.title : '') + (poll ? (poll.status === 'live' ? ' · Abstimmung läuft' : ' · Abstimmung beendet') : '')"></span>
			<h1 class="qv-beamer-q" x-text="poll ? poll.question : 'Gleich geht es los'"></h1>
		</div>
	</div>

	<template x-if="poll && poll.results_visible">
		<div class="qv-beamer-grid" :class="{ 'is-few': poll.options.length <= 4 }">
			<template x-for="o in poll.options" :key="o.id">
				<div class="qv-beamer-row" :class="{ 'is-top': o.votes === maxVotes && o.votes > 0 }">
					<div class="qv-beamer-row-top"><span x-text="o.label"></span><b x-text="o.percent + ' %'"></b></div>
					<div class="qv-beamer-bar"><span :style="'width:' + barWidth(o) + '%'"></span></div>
				</div>
			</template>
		</div>
	</template>

	<template x-if="poll && !poll.results_visible">
		<div class="qv-beamer-wait">
			<span class="qv-beamer-count" x-text="poll.votes"></span>
			<span x-text="poll.status === 'live' ? 'Stimmen bisher. Jetzt abstimmen!' : 'Stimmen. Das Ergebnis kommt gleich.'"></span>
		</div>
	</template>

	<template x-if="!poll">
		<div class="qv-beamer-wait"><span>Die nächste Abstimmung startet in Kürze.</span></div>
	</template>

	<div class="qv-beamer-foot">
		<span>Abstimmen auf <b x-text="host"></b></span>
		<span class="qv-beamer-votes" x-show="poll && poll.results_visible"><span x-text="poll ? poll.votes : 0"></span> <small>Stimmen</small></span>
	</div>
</div>
</body>
</html>
