<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="qv-stack">
	<div class="qv-kpis">
		<div class="qv-kpi qv-kpi-blue"><span>Stimmen gesamt</span><b x-text="fmt(kpi.votes)"></b></div>
		<div class="qv-kpi qv-kpi-violet"><span>Teilnehmer (Geräte)</span><b x-text="fmt(kpi.voters)"></b></div>
		<div class="qv-kpi qv-kpi-pink"><span>Umfragen mit Stimmen</span><b x-text="fmt(kpi.withVotes)"></b></div>
		<div class="qv-kpi qv-kpi-amber"><span>Ø Stimmen je Umfrage</span><b x-text="fmt(kpi.avg)"></b></div>
	</div>

	<div class="qv-toolbar">
		<input type="search" class="qv-input qv-input-w" placeholder="Umfrage suchen …" aria-label="Umfrage suchen" x-model="search">
		<span class="qv-spacer"></span>
		<a class="qv-btn qv-btn-ghost qv-btn-sm" :href="exportUrl + '&event=' + eventId"><span class="dashicons dashicons-download"></span>CSV-Export (alle)</a>
	</div>

	<div class="qv-table-wrap">
		<table class="qv-table">
			<thead>
				<tr>
					<th @click="sortBy('question')" :class="sortClass('question')">Umfrage</th>
					<th @click="sortBy('created_at')" :class="sortClass('created_at')">Erstellt</th>
					<th @click="sortBy('multiple')" :class="sortClass('multiple')">Typ</th>
					<th class="qv-num" @click="sortBy('optionCount')" :class="sortClass('optionCount')">Optionen</th>
					<th class="qv-num" @click="sortBy('votes')" :class="sortClass('votes')">Stimmen</th>
					<th class="qv-num" @click="sortBy('status')" :class="sortClass('status')">Status</th>
				</tr>
			</thead>
			<tbody>
				<template x-if="!sortedPolls.length"><tr><td colspan="6" class="qv-small">Keine Umfragen.</td></tr></template>
				<template x-for="p in sortedPolls" :key="p.id">
					<tr :class="{ 'is-active': current && current.id === p.id }" @click="selectPoll(p.id)">
						<td><a href="#" @click.prevent="selectPoll(p.id)" class="qv-strong" x-text="p.question"></a></td>
						<td x-text="dateTime(p.created_at)"></td>
						<td x-text="p.multiple ? 'Mehrfachauswahl' : 'Einfachauswahl'"></td>
						<td class="qv-num" x-text="p.options.length"></td>
						<td class="qv-num" x-text="fmt(p.votes)"></td>
						<td class="qv-num"><span class="qv-badge" :class="badgeClass(p.status)" x-text="statusLabel(p.status)"></span></td>
					</tr>
				</template>
			</tbody>
		</table>
	</div>

	<section class="qv-card" x-show="current" x-transition.opacity>
		<template x-if="current">
			<div class="qv-detail">
				<div class="qv-detail-head">
					<div>
						<span class="qv-small qv-blue qv-strong" x-text="'Aufgeklappt · ' + (current.multiple ? 'Mehrfachauswahl' : 'Einfachauswahl') + ' · ' + current.votes + ' Stimmen · ' + current.voters + ' Teilnehmer'"></span>
						<h2 class="qv-question" x-text="current.question"></h2>
					</div>
					<div class="qv-detail-actions">
						<a class="qv-btn qv-btn-ghost qv-btn-sm" :href="beamerUrl + eventId + '/'" target="_blank" rel="noopener"><span class="dashicons dashicons-welcome-view-site"></span>Auf Beamer zeigen</a>
						<a class="qv-btn qv-btn-ghost qv-btn-sm" :href="exportUrl + '&poll=' + current.id"><span class="dashicons dashicons-download"></span>CSV</a>
					</div>
				</div>
				<div class="qv-ranking">
					<template x-for="(o, i) in ranked(current)" :key="o.id">
						<div class="qv-rank-row">
							<span class="qv-rank" :class="{ 'qv-blue': i === 0 && o.votes > 0 }" x-text="i + 1"></span>
							<span class="qv-strong qv-ellipsis" x-text="o.label"></span>
							<div class="qv-bar" :class="{ 'is-top': i === 0 && o.votes > 0 }"><span :style="'width:' + barWidth(current, o) + '%'"></span></div>
							<span class="qv-small qv-num" x-text="fmt(o.votes) + ' Stimmen'"></span>
							<span class="qv-strong qv-num" x-text="o.percent + ' %'"></span>
						</div>
					</template>
				</div>
				<div class="qv-timeline" x-show="current.timeline && current.timeline.length">
					<span class="qv-strong qv-small">Stimmen im Zeitverlauf</span>
					<div class="qv-timeline-bars">
						<template x-for="t in current.timeline" :key="t.minute">
							<div class="qv-timeline-bar" :style="'height:' + timelineHeight(current, t) + '%'" :title="t.minute + ' Uhr: ' + t.cnt + ' Stimmen'"></div>
						</template>
					</div>
					<div class="qv-row-between qv-small">
						<span x-text="current.timeline.length ? current.timeline[0].minute : ''"></span>
						<span x-text="current.timeline.length ? current.timeline[current.timeline.length - 1].minute : ''"></span>
					</div>
				</div>
			</div>
		</template>
	</section>
</div>
