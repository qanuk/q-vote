<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="qv-stack">
	<div class="qv-toolbar">
		<input type="search" class="qv-input qv-input-w" placeholder="Termin suchen …" aria-label="Termin suchen" x-model="search">
		<span class="qv-spacer"></span>
		<button type="button" class="qv-btn qv-btn-primary" @click="newEvent()"><span class="dashicons dashicons-plus-alt2"></span>Neuer Termin</button>
	</div>

	<div class="qv-table-wrap">
		<table class="qv-table">
			<thead>
				<tr>
					<th @click="sortBy('title')" :class="sortClass('title')">Name</th>
					<th @click="sortBy('event_date')" :class="sortClass('event_date')">Datum</th>
					<th @click="sortBy('start_time')" :class="sortClass('start_time')">Uhrzeit</th>
					<th @click="sortBy('location')" :class="sortClass('location')">Ort</th>
					<th class="qv-num" @click="sortBy('polls')" :class="sortClass('polls')">Umfragen</th>
					<th @click="sortBy('live')" :class="sortClass('live')">Status</th>
					<th></th>
					<th class="qv-num" @click="sortBy('active')" :class="sortClass('active')">Aktiv</th>
				</tr>
			</thead>
			<tbody>
				<template x-if="!sortedEvents.length"><tr><td colspan="8" class="qv-small">Noch kein Termin. Lege den ersten an.</td></tr></template>
				<template x-for="e in sortedEvents" :key="e.id">
					<tr>
						<td><a :href="eventUrl(e.id)" class="qv-strong" x-text="e.title"></a></td>
						<td x-text="dateDE(e.event_date)"></td>
						<td x-text="e.start_time || '–'"></td>
						<td x-text="e.location"></td>
						<td class="qv-num" x-text="e.polls"></td>
						<td><span class="qv-badge" :class="e.live ? 'qv-badge-live' : (e.guest_visible ? 'qv-badge-gray' : 'qv-badge-blue')" :title="e.guest_visible || ''" x-text="e.live ? 'Abstimmung läuft' : (e.guest_visible ? 'Für Gäste unsichtbar' : 'Für Gäste sichtbar')"></span></td>
						<td class="qv-num qv-actions">
							<a class="qv-btn qv-btn-ghost qv-btn-icon qv-btn-sm" :href="eventUrl(e.id)" aria-label="Umfragen öffnen"><span class="dashicons dashicons-chart-bar"></span></a>
							<button type="button" class="qv-btn qv-btn-ghost qv-btn-icon qv-btn-sm" aria-label="Bearbeiten" title="Bearbeiten" @click="editEvent(e)"><span class="dashicons dashicons-edit"></span></button>
							<button type="button" class="qv-btn qv-btn-ghost qv-btn-icon qv-btn-sm" aria-label="Duplizieren" title="Duplizieren (mit allen Umfragen, ohne Stimmen)" @click="duplicateEvent(e)"><span class="dashicons dashicons-admin-page"></span></button>
							<button type="button" class="qv-btn qv-btn-danger qv-btn-icon qv-btn-sm" aria-label="Löschen" @click="askDeleteEvent(e)"><span class="dashicons dashicons-trash"></span></button>
						</td>
						<td class="qv-num">
							<button type="button" class="qv-toggle" :class="{ 'is-on': e.active }" role="switch" :aria-checked="e.active" :aria-label="'Aktiv: ' + e.title" @click="toggleEventActive(e)"><span></span></button>
						</td>
					</tr>
				</template>
			</tbody>
		</table>
	</div>
	<p class="qv-small">Nur aktive Termine mit heutigem Datum erscheinen den Gästen unter <a :href="voteUrl" target="_blank" rel="noopener" x-text="voteUrl"></a>.</p>

	<!-- Termin anlegen/bearbeiten -->
	<div class="qv-modal-bg" x-show="eventEditor.open" x-transition.opacity @click.self="eventEditor.open = false">
		<div class="qv-modal" role="dialog" aria-modal="true">
			<button type="button" class="qv-modal-x" aria-label="Schließen" @click="eventEditor.open = false"><span class="dashicons dashicons-no-alt"></span></button>
			<h2 class="qv-modal-title" x-text="eventEditor.id ? 'Termin bearbeiten' : 'Neuer Termin'"></h2>
			<div class="qv-field">
				<label for="qv-ev-title">Name</label>
				<input id="qv-ev-title" type="text" class="qv-input" :class="{ 'is-error': eventEditor.errors.title }" x-model="eventEditor.title" placeholder="z. B. kleiner Comedy Slam">
				<span class="qv-error-text" x-show="eventEditor.errors.title" x-text="eventEditor.errors.title"></span>
			</div>
			<div class="qv-grid-2">
				<div class="qv-field">
					<label for="qv-ev-date">Datum</label>
					<input id="qv-ev-date" type="date" class="qv-input" :class="{ 'is-error': eventEditor.errors.event_date }" x-model="eventEditor.event_date">
					<span class="qv-error-text" x-show="eventEditor.errors.event_date" x-text="eventEditor.errors.event_date"></span>
				</div>
				<div class="qv-field">
					<label for="qv-ev-time">Uhrzeit</label>
					<input id="qv-ev-time" type="time" class="qv-input" x-model="eventEditor.start_time">
				</div>
			</div>
			<div class="qv-field">
				<label for="qv-ev-loc">Ort</label>
				<input id="qv-ev-loc" type="text" class="qv-input" x-model="eventEditor.location" placeholder="z. B. Büdchen am Westerberg, Osnabrück">
			</div>
			<div class="qv-toggle-row">
				<span><span class="qv-strong">Aktiv</span><span class="qv-small">Nur aktive Termine sind für Gäste sichtbar</span></span>
				<button type="button" class="qv-toggle" :class="{ 'is-on': eventEditor.active }" role="switch" :aria-checked="eventEditor.active" @click="eventEditor.active = !eventEditor.active"><span></span></button>
			</div>
			<div class="qv-modal-foot">
				<button type="button" class="qv-btn qv-btn-ghost" @click="eventEditor.open = false">Abbrechen</button>
				<button type="button" class="qv-btn qv-btn-primary" :disabled="eventEditor.saving" @click="saveEvent()" x-text="eventEditor.saving ? 'Speichert …' : 'Speichern'"></button>
			</div>
		</div>
	</div>
</div>
