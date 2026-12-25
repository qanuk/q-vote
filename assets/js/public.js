/* Q Vote – Teilnehmer (/vote) und Beamer */
(function () {
	'use strict';

	var CFG = window.QV_CONFIG || {};

	function api(path, opts) {
		opts = opts || {};
		var o = { method: opts.method || 'GET', credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } };
		if (opts.body) {
			o.headers['Content-Type'] = 'application/json';
			o.body = JSON.stringify(opts.body);
		}
		var url = CFG.rest + path + (path.indexOf('?') === -1 ? '?' : '&') + '_=' + Date.now();
		return fetch(url, o).then(function (r) {
			return r.json().then(function (j) {
				if (!r.ok) { throw new Error((j && j.message) || 'Fehler'); }
				return j;
			});
		});
	}

	function weekday(dateStr) {
		var d = new Date(dateStr + 'T12:00:00');
		var days = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
		return days[d.getDay()] + ' ' + ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + '.' + d.getFullYear();
	}

	function shortDate(dateStr) {
		var d = new Date(dateStr + 'T12:00:00');
		var days = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
		return days[d.getDay()] + ' ' + ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + '.' + d.getFullYear();
	}

	window.qvVote = function () {
		return {
			title: CFG.title || '',
			homeUrl: (CFG.voteUrl || '/').replace(/\/[^\/]+\/?$/, '/'),
			view: 'events',
			loading: true,
			events: [],
			today: '',
			event: null,
			poll: null,
			picked: [],
			voted: false,
			sending: false,
			error: '',
			thanksText: '',
			upcoming: [],
			timer: null,
			interval: (CFG.interval || 3) * 1000,

			get todayLabel() { return this.today ? weekday(this.today) : ''; },
			get eventKicker() {
				if (!this.event) { return ''; }
				var parts = [shortDate(this.event.event_date)];
				if (this.event.location) { parts.push(this.event.location); }
				return parts.join(' · ');
			},
			get pickedLabels() {
				var self = this;
				if (!this.poll) { return ''; }
				return this.poll.options.filter(function (o) { return self.picked.indexOf(o.id) !== -1; }).map(function (o) { return o.label; }).join(', ');
			},
			get maxVotes() {
				if (!this.poll || !this.poll.results_visible) { return 0; }
				return Math.max.apply(null, this.poll.options.map(function (o) { return o.votes || 0; }).concat([0]));
			},
			barWidth: function (o) {
				return this.maxVotes ? Math.round((o.votes || 0) / this.maxVotes * 100) : 0;
			},
			dayNum: function (d) { return d ? String(parseInt(d.substr(8, 2), 10)) : ''; },
			monthShort: function (d) { return d ? ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'][parseInt(d.substr(5, 2), 10) - 1] : ''; },
			weekdayShort: function (d) { return d ? ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'][new Date(d + 'T12:00:00').getDay()] : ''; },
			relDay: function (d) {
				if (!d) { return ''; }
				var a = new Date(d + 'T12:00:00'), b = new Date(); b.setHours(12, 0, 0, 0);
				var diff = Math.round((a - b) / 86400000);
				if (diff <= 0) { return 'Heute'; }
				if (diff === 1) { return 'Morgen'; }
				if (diff < 7) { return 'in ' + diff + ' Tagen'; }
				if (diff < 14) { return 'in 1 Woche'; }
				return 'in ' + Math.round(diff / 7) + ' Wochen';
			},

			init: function () {
				var self = this;
				var saved = parseInt(sessionStorage.getItem('qv_event') || '0', 10);
				var first;
				if (CFG.today && CFG.today.events) {
					// Startdaten kommen mit der Seite, kein Warten auf die API.
					this.events = CFG.today.events; this.today = CFG.today.date; if (CFG.today.title) { this.title = CFG.today.title; }
					this.loading = false;
					first = Promise.resolve();
				} else {
					first = this.loadEvents();
				}
				first.then(function () {
					if (saved) {
						var ev = self.events.filter(function (e) { return e.id === saved; })[0];
						if (ev) { self.openEvent(ev); }
					}
				});
				document.addEventListener('visibilitychange', function () {
					if (!document.hidden && self.view === 'poll') { self.refresh(); }
				});
			},

			loadEvents: function () {
				var self = this;
				this.loading = true;
				return api('today').then(function (d) {
					self.events = d.events || [];
					self.today = d.date;
					if (d.title) { self.title = d.title; }
				}).catch(function () {}).then(function () { self.loading = false; });
			},

			openEvent: function (ev) {
				this.event = ev;
				this.view = 'poll';
				this.poll = null;
				this.picked = [];
				this.voted = false;
				this.error = '';
				sessionStorage.setItem('qv_event', String(ev.id));
				this.refresh();
				this.startTimer();
			},

			backToEvents: function () {
				this.stopTimer();
				sessionStorage.removeItem('qv_event');
				this.view = 'events';
				this.loadEvents();
			},

			startTimer: function () {
				var self = this;
				this.stopTimer();
				this.timer = setInterval(function () { self.refresh(); }, this.interval);
			},
			stopTimer: function () {
				if (this.timer) { clearInterval(this.timer); this.timer = null; }
			},

			refresh: function () {
				var self = this;
				if (!this.event) { return; }
				return api('event/' + this.event.id + '/state').then(function (d) {
					self.thanksText = d.thanks_text || '';
					self.upcoming = Array.isArray(d.upcoming) ? d.upcoming : [];
					if (d.event) { self.event = Object.assign({}, self.event, d.event); }
					var p = d.poll;
					var changed = !self.poll || !p || self.poll.id !== p.id;
					if (changed) {
						self.picked = (p && p.my_votes) ? p.my_votes.slice() : [];
						self.voted = !!(p && p.my_votes && p.my_votes.length);
						self.error = '';
					} else if (p && p.my_votes && p.my_votes.length && !self.voted && !self.picked.length) {
						self.picked = p.my_votes.slice();
						self.voted = true;
					}
					self.poll = p;
				}).catch(function () {});
			},

			pick: function (id) {
				if (!this.poll) { return; }
				if (this.poll.multiple) {
					var i = this.picked.indexOf(id);
					if (i === -1) { this.picked.push(id); } else { this.picked.splice(i, 1); }
				} else {
					this.picked = [id];
				}
			},

			send: function () {
				var self = this;
				if (!this.poll || !this.picked.length || this.sending) { return; }
				this.sending = true;
				this.error = '';
				api('poll/' + this.poll.id + '/vote', { method: 'POST', body: { option_ids: this.picked } }).then(function (d) {
					self.voted = true;
					if (self.poll) { self.poll.votes = d.votes; }
					self.refresh();
				}).catch(function (e) {
					self.error = e.message || 'Das hat nicht geklappt. Bitte noch einmal versuchen.';
					self.refresh();
				}).then(function () { self.sending = false; });
			}
		};
	};

	window.qvBeamer = function () {
		return {
			event: null,
			poll: null,
			voteUrl: CFG.voteUrl || '',
			interval: Math.max(2, CFG.interval || 3) * 1000,
			get maxVotes() {
				if (!this.poll || !this.poll.results_visible) { return 0; }
				return Math.max.apply(null, this.poll.options.map(function (o) { return o.votes || 0; }).concat([0]));
			},
			barWidth: function (o) {
				return this.maxVotes ? Math.round((o.votes || 0) / this.maxVotes * 100) : 0;
			},
			get host() {
				try { return this.voteUrl.replace(/^https?:\/\//, '').replace(/\/$/, ''); } catch (e) { return this.voteUrl; }
			},
			init: function () {
				var self = this;
				this.refresh();
				setInterval(function () { self.refresh(); }, this.interval);
			},
			refresh: function () {
				var self = this;
				api('event/' + CFG.event + '/state').then(function (d) {
					self.event = d.event;
					self.poll = d.poll;
				}).catch(function () {});
			}
		};
	};
})();
