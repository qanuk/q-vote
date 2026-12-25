<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="qv-cols">
	<section class="qv-card qv-col-main">
		<div class="qv-card-head"><span class="qv-card-title">Shortcode für die Teilnehmer-Seite</span></div>
		<p class="qv-small" style="line-height:1.5;margin:0">Füge diesen Shortcode auf einer beliebigen Seite deiner Website ein. Dort sehen Gäste die aktiven Termine von heute und stimmen ab. Alles Weitere wird über Termine und Umfragen gesteuert.</p>
		<div class="qv-shortcode">
			<code id="qv-shortcode">[q_vote]</code>
			<button type="button" class="qv-btn qv-btn-primary qv-btn-sm" @click="copyShortcode()"><span class="dashicons dashicons-clipboard"></span>Kopieren</button>
		</div>
		<p class="qv-small" style="line-height:1.5;margin:0">Aktuelle Teilnehmer-Adresse: <a :href="voteUrl" target="_blank" rel="noopener" x-text="voteUrl"></a><br>Ohne Seite mit Shortcode läuft die Abstimmung unter <code x-text="homeUrl + 'vote/'"></code>. Der Beamer ist immer über „Präsentieren“ erreichbar.</p>
	</section>
</div>
