<?php
/**
 * Teilnehmer-App (Markup), genutzt von der Seite /vote und vom Shortcode [q_vote].
 *
 * @var string $embed_class
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="qv-app <?php echo esc_attr( $embed_class ); ?>" :class="{ 'qv-gray': view !== 'events' }" x-data="qvVote()" x-init="init()">

	<!-- Termin wählen -->
	<template x-if="view === 'events'">
		<div style="display:flex;flex-direction:column;min-height:100dvh">
			<div class="qv-head">
				<div class="qv-brand">
					<span class="qv-brand-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg></span>
					<span x-text="title"></span>
				</div>
			</div>
			<div class="qv-main">
				<div style="display:flex;flex-direction:column;gap:10px">
					<h1 class="qv-h1">Wo bist du heute?</h1>
					<p class="qv-lead">Bei welcher Veranstaltung bist du gerade? Du kommst direkt in die laufende Abstimmung.</p>
				</div>
				<div class="qv-list">
					<span class="qv-label" x-text="'Heute, ' + todayLabel"></span>
					<template x-if="loading && !events.length"><div class="qv-empty">Lade Termine …</div></template>
					<template x-if="!loading && !events.length"><div class="qv-empty">Heute gibt es keine Abstimmung.<br>Schau beim nächsten Termin wieder vorbei.</div></template>
					<template x-for="ev in events" :key="ev.id">
						<button type="button" class="qv-event" :class="{ 'is-live': ev.live }" @click="openEvent(ev)">
							<span class="qv-event-time"><b x-text="ev.start_time || '–'"></b><span>Uhr</span></span>
							<span class="qv-event-body">
								<span class="qv-event-title" x-text="ev.title"></span>
								<span class="qv-event-sub" x-text="ev.location"></span>
							</span>
							<span class="qv-badge" :class="ev.live ? 'qv-badge-live' : 'qv-badge-gray'" x-text="ev.live ? 'Live' : 'Noch nicht offen'"></span>
						</button>
					</template>
				</div>
			</div>
			<div class="qv-foot">
				<a :href="homeUrl">Impressum</a><a :href="homeUrl">Datenschutz</a>
			</div>
		</div>
	</template>

	<!-- Abstimmung -->
	<template x-if="view === 'poll'">
		<div style="display:flex;flex-direction:column;min-height:100dvh">
			<div class="qv-topbar">
				<div style="display:flex;flex-direction:column;gap:2px;min-width:0">
					<span class="qv-label" x-text="eventKicker"></span>
					<span class="qv-topbar-title" x-text="event.title"></span>
				</div>
				<button type="button" class="qv-back" @click="backToEvents()">Termin wechseln</button>
			</div>

			<div class="qv-scroll">
				<!-- Keine Umfrage aktiv -->
				<template x-if="!poll">
					<div class="qv-card qv-thanks">
						<div class="qv-thanks-icon"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></div>
						<h2>Gleich geht's los</h2>
						<p>Sobald der Moderator eine Abstimmung aktiviert, erscheint sie hier automatisch.</p>
					</div>
				</template>

				<!-- Abstimmen -->
				<template x-if="poll && poll.status === 'live' && !voted">
					<div class="qv-card">
						<span class="qv-live">Abstimmung läuft</span>
						<h2 class="qv-question" x-text="poll.question"></h2>
						<span class="qv-hint" x-text="poll.multiple ? 'Mehrere Antworten möglich' : 'Eine Stimme pro Person'"></span>
						<div class="qv-options">
							<template x-for="o in poll.options" :key="o.id">
								<button type="button" class="qv-option" :class="{ 'is-on': picked.includes(o.id), 'is-multi': poll.multiple }" :aria-pressed="picked.includes(o.id)" @click="pick(o.id)">
									<span class="qv-radio"></span>
									<span style="flex:1" x-text="o.label"></span>
								</button>
							</template>
						</div>
						<template x-if="error"><div class="qv-error" x-text="error"></div></template>
					</div>
				</template>

				<!-- Danke / Ergebnis -->
				<template x-if="poll && (voted || poll.status !== 'live')">
					<div style="display:flex;flex-direction:column;gap:12px">
						<template x-if="voted">
							<div class="qv-card qv-thanks">
								<div class="qv-thanks-icon"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg></div>
								<h2>Danke für deine Stimme!</h2>
								<p>Du hast für <strong style="color:#111827" x-text="pickedLabels"></strong> gestimmt. Deine Stimme ist endgültig. <span x-text="thanksText"></span></p>
							</div>
						</template>
						<template x-if="upcoming.length">
							<div class="qv-card qv-upcoming">
								<div class="qv-upcoming-head">
									<span class="qv-upcoming-title">Nächste Termine</span>
									<span class="qv-chip">Bis bald!</span>
								</div>
								<div class="qv-upcoming-list">
									<template x-for="(u, i) in upcoming" :key="u.date + u.title">
										<a class="qv-upcoming-item" :href="u.url || '#'" :target="u.url ? '_blank' : null" rel="noopener" :class="{ 'is-next': i === 0, 'is-static': !u.url }">
											<span class="qv-upcoming-date">
												<b x-text="dayNum(u.date)"></b>
												<span x-text="monthShort(u.date)"></span>
											</span>
											<span class="qv-upcoming-body">
												<span class="qv-upcoming-name" x-text="u.title"></span>
												<span class="qv-upcoming-meta" x-text="[weekdayShort(u.date) + (u.time ? ' ' + u.time + ' Uhr' : ''), u.location].filter(Boolean).join(' · ')"></span>
											</span>
											<span class="qv-upcoming-when" x-text="relDay(u.date)"></span>
										</a>
									</template>
								</div>
							</div>
						</template>
						<div class="qv-card">
							<div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
								<span style="font-size:13px;font-weight:600;color:#374151" x-text="poll.status === 'live' ? 'Zwischenstand' : 'Ergebnis'"></span>
								<span class="qv-chip" x-text="poll.results_visible ? (poll.votes + ' Stimmen') : 'verborgen'"></span>
							</div>
							<template x-if="!poll.results_visible"><p class="qv-hint" style="margin:0;line-height:1.5">Sobald der Moderator das Ergebnis freigibt, siehst du hier die Balken live.</p></template>
							<template x-if="poll.results_visible">
								<div style="display:flex;flex-direction:column;gap:12px">
									<template x-for="o in poll.options" :key="o.id">
										<div class="qv-result-row">
											<div class="qv-result-top"><span x-text="o.label"></span><small x-text="o.percent + ' %'"></small></div>
											<div class="qv-bar" :class="{ 'is-top': o.votes === maxVotes && o.votes > 0 }"><span :style="'width:' + barWidth(o) + '%'"></span></div>
										</div>
									</template>
								</div>
							</template>
						</div>
					</div>
				</template>
			</div>

			<template x-if="poll && poll.status === 'live' && !voted">
				<div class="qv-sticky">
					<button type="button" class="qv-btn" :disabled="!picked.length || sending" @click="send()" x-text="sending ? 'Wird gesendet …' : 'Abstimmen'"></button>
					<span class="qv-center" x-text="poll.votes + ' Personen haben schon abgestimmt'"></span>
				</div>
			</template>
		</div>
	</template>
</div>
