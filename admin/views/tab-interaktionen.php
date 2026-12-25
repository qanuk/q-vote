<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="qv-cols">

	<!-- Liste -->
	<aside class="qv-card qv-col-list">
		<div class="qv-card-head">
			<span class="qv-card-title">Umfragen</span>
			<button type="button" class="qv-btn qv-btn-primary qv-btn-sm" @click="newPoll()"><span class="dashicons dashicons-plus-alt2"></span>Neue Umfrage</button>
		</div>
		<input type="search" class="qv-input" placeholder="Umfrage suchen …" aria-label="Umfrage suchen" x-model="search">
		<div class="qv-row-between">
			<span class="qv-small" x-text="visiblePolls.length + ' von ' + polls.length + ' Umfragen, neueste oben'"></span>
			<label class="qv-toggle-label"><span>Beendete ausblenden</span>
				<button type="button" class="qv-toggle" :class="{ 'is-on': hideClosed }" role="switch" :aria-checked="hideClosed" @click="hideClosed = !hideClosed"><span></span></button>
			</label>
		</div>
		<div class="qv-poll-list">
			<template x-if="loading && !polls.length"><div class="qv-small">Lade …</div></template>
			<template x-if="!loading && !polls.length"><div class="qv-small">Noch keine Umfrage. Lege die erste an.</div></template>
			<template x-for="p in visiblePolls" :key="p.id">
				<button type="button" class="qv-poll-item" :class="{ 'is-active': current && current.id === p.id }" @click="selectPoll(p.id)">
					<span class="qv-poll-item-title" x-text="p.question"></span>
					<span class="qv-row-between">
						<span class="qv-small" :class="{ 'qv-blue': p.status === 'live' }" x-text="p.votes + ' Stimmen · ' + time(p.created_at)"></span>
						<span class="qv-badge" :class="badgeClass(p.status)" x-text="statusLabel(p.status)"></span>
					</span>
				</button>
			</template>
		</div>
	</aside>

	<!-- Detail -->
	<main class="qv-card qv-col-main">
		<template x-if="!current">
			<div class="qv-empty-inline">
				<span class="dashicons dashicons-chart-bar"></span>
				<p>Wähle links eine Umfrage oder lege eine neue an.</p>
			</div>
		</template>
		<template x-if="current">
			<div class="qv-detail">
				<div class="qv-detail-head">
					<div class="qv-detail-type">
						<span class="qv-type-icon"><span class="dashicons dashicons-editor-ul"></span></span>
						<span>
							<span class="qv-strong" x-text="current.multiple ? 'Mehrfachauswahl' : 'Einfachauswahl'"></span>
							<span class="qv-small qv-blue" x-text="current.votes + ' Stimmen'"></span>
						</span>
					</div>
					<div class="qv-detail-actions">
						<span class="qv-badge" :class="current.results_visible ? 'qv-badge-blue' : 'qv-badge-gray'" x-text="current.results_visible ? 'Ergebnisse sichtbar' : 'Ergebnisse verborgen'"></span>
						<button type="button" class="qv-btn qv-btn-ghost qv-btn-sm" @click="editPoll(current)"><span class="dashicons dashicons-admin-generic"></span>Einstellungen</button>
						<button type="button" class="qv-btn qv-btn-ghost qv-btn-icon" aria-label="Umfrage duplizieren" title="Duplizieren" @click="duplicatePoll(current)"><span class="dashicons dashicons-admin-page"></span></button>
						<button type="button" class="qv-btn qv-btn-danger qv-btn-icon" aria-label="Umfrage löschen" @click="askDeletePoll(current)"><span class="dashicons dashicons-trash"></span></button>
					</div>
				</div>

				<h2 class="qv-question" x-text="current.question"></h2>

				<div class="qv-bars">
					<template x-for="o in current.options" :key="o.id">
						<div class="qv-bar-row">
							<div class="qv-row-between"><span class="qv-strong" x-text="o.label"></span><span class="qv-small qv-strong" x-text="o.votes + ' Stimmen · ' + o.percent + ' %'"></span></div>
							<div class="qv-bar" :class="{ 'is-top': o.votes === maxVotes(current) && o.votes > 0 }"><span :style="'width:' + barWidth(current, o) + '%'"></span></div>
						</div>
					</template>
				</div>

				<div class="qv-controls">
					<div class="qv-controls-left">
						<template x-if="current.status !== 'live'">
							<button type="button" class="qv-btn qv-btn-primary" @click="action(current, 'start')"><span class="dashicons dashicons-controls-play"></span>Aktivieren</button>
						</template>
						<template x-if="current.status === 'live'">
							<button type="button" class="qv-btn qv-btn-danger" @click="action(current, 'stop')"><span class="dashicons dashicons-controls-pause"></span>Stopp</button>
						</template>
						<button type="button" class="qv-btn qv-btn-ghost qv-btn-icon" aria-label="Vorherige Umfrage" :disabled="!prevPoll" @click="selectPoll(prevPoll.id)"><span class="dashicons dashicons-arrow-left-alt2"></span></button>
						<button type="button" class="qv-btn qv-btn-ghost qv-btn-icon" :class="{ 'is-on': current.results_visible }" :aria-label="current.results_visible ? 'Ergebnisse verbergen' : 'Ergebnisse zeigen'" @click="action(current, current.results_visible ? 'hide' : 'show')"><span class="dashicons" :class="current.results_visible ? 'dashicons-visibility' : 'dashicons-hidden'"></span></button>
						<button type="button" class="qv-btn qv-btn-ghost qv-btn-icon" aria-label="Nächste Umfrage" :disabled="!nextPoll" @click="selectPoll(nextPoll.id)"><span class="dashicons dashicons-arrow-right-alt2"></span></button>
						<button type="button" class="qv-btn qv-btn-ghost qv-btn-sm" @click="askReset(current)"><span class="dashicons dashicons-image-rotate"></span>Stimmen zurücksetzen</button>
					</div>
					<a class="qv-btn qv-btn-ghost qv-btn-sm" :href="exportUrl + '&poll=' + current.id"><span class="dashicons dashicons-download"></span>CSV</a>
				</div>
			</div>
		</template>
	</main>

	<!-- Einstellungen / Neu -->
	<aside class="qv-card qv-col-side" x-show="editor.open" x-transition.opacity>
		<div class="qv-card-head">
			<span class="qv-card-title" x-text="editor.id ? 'Umfrage-Einstellungen' : 'Neue Umfrage'"></span>
			<button type="button" class="qv-modal-x" aria-label="Schließen" @click="editor.open = false"><span class="dashicons dashicons-no-alt"></span></button>
		</div>
		<div class="qv-field">
			<label for="qv-question">Frage</label>
			<input id="qv-question" type="text" class="qv-input" :class="{ 'is-error': editor.errors.question }" x-model="editor.question" placeholder="z. B. Wer soll das goldene Nudelholz gewinnen?">
			<span class="qv-error-text" x-show="editor.errors.question" x-text="editor.errors.question"></span>
		</div>
		<div class="qv-field">
			<label for="qv-options">Optionen (eine pro Zeile)</label>
			<textarea id="qv-options" class="qv-input" :class="{ 'is-error': editor.errors.options }" rows="6" x-model="editor.optionsText" placeholder="Artie Fröhlich&#10;Ulli Lissner"></textarea>
			<span class="qv-error-text" x-show="editor.errors.options" x-text="editor.errors.options"></span>
			<span class="qv-small">Künstler oder Witze, je einer pro Zeile. Reihenfolge wie hier.</span>
		</div>
		<div class="qv-toggle-row">
			<span><span class="qv-strong">Mehrfachauswahl</span><span class="qv-small">Teilnehmer dürfen mehrere Optionen wählen</span></span>
			<button type="button" class="qv-toggle" :class="{ 'is-on': editor.multiple }" role="switch" :aria-checked="editor.multiple" @click="editor.multiple = !editor.multiple"><span></span></button>
		</div>
		<div class="qv-toggle-row">
			<span><span class="qv-strong">Eine Stimme pro Gerät</span><span class="qv-small">Jede Person hat genau eine Stimme, endgültig</span></span>
			<button type="button" class="qv-toggle" :class="{ 'is-on': editor.one_per_device }" role="switch" :aria-checked="editor.one_per_device" @click="editor.one_per_device = !editor.one_per_device"><span></span></button>
		</div>
		<div class="qv-field">
			<span class="qv-strong">Ergebnisse für Teilnehmer</span>
			<div class="qv-segment">
				<button type="button" :class="{ 'is-on': editor.results_visible }" @click="editor.results_visible = true">Sichtbar</button>
				<button type="button" :class="{ 'is-on': !editor.results_visible }" @click="editor.results_visible = false">Verborgen</button>
			</div>
			<span class="qv-small">Verborgen: Teilnehmer und Beamer sehen keine Balken, bis du sie freigibst.</span>
		</div>
		<div class="qv-foot-row">
			<button type="button" class="qv-btn qv-btn-ghost" @click="editor.open = false">Abbrechen</button>
			<button type="button" class="qv-btn qv-btn-primary" :disabled="editor.saving" @click="savePoll()" x-text="editor.saving ? 'Speichert …' : 'Speichern'"></button>
		</div>
	</aside>
</div>
