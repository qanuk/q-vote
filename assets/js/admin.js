/* Q Vote – Backend */
(function () {
	'use strict';

	var A = window.QV_ADMIN || {};

	function api(path, opts) {
		opts = opts || {};
		var o = { method: opts.method || 'GET', credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-WP-Nonce': A.nonce } };
		if (opts.body) {
			o.headers['Content-Type'] = 'application/json';
			o.body = JSON.stringify(opts.body);
		}
		var url = A.rest + path + (path.indexOf('?') === -1 ? '?' : '&') + '_=' + Date.now();
		return fetch(url, o).then(function (r) {
			return r.json().then(function (j) {
				if (!r.ok) { throw new Error((j && j.message) || 'Fehler ' + r.status); }
				return j;
			});
		});
	}

	function pad(n) { return ('0' + n).slice(-2); }

	window.qvAdmin = function () {
		return {
			tab: A.tab,
			eventId: A.event || 0,
			eventWarning: A.eventWarning || '',
			eventLabel: A.eventLabel || '',
			voteUrl: A.voteUrl,
			beamerUrl: A.beamerUrl,
			exportUrl: A.exportUrl,
			homeUrl: (A.voteUrl || '/').replace(/[^\/]+\/?$/, ''),
			loading: true,
			polls: [],
			events: [],
			current: null,
			search: '',
			hideClosed: false,
			sort: { key: 'created_at', dir: 'desc' },
			timer: null,
			editor: { open: false, id: 0, question: '', optionsText: '', multiple: false, one_per_device: true, results_visible: false, saving: false, errors: {} },
			eventEditor: { open: false, id: 0, title: '', event_date: '', start_time: '', location: '', active: true, saving: false, errors: {} },
			settings: { frontend_title: '', vote_slug: 'vote', results_default: 0, one_per_device: 1, poll_interval: 3, thanks_text: '' },
			settingsSaving: false,
			confirm: { open: false, title: '', text: '', ok: 'OK', danger: false, onOk: function () {} },
			toast: { on: false, text: '', error: false, t: null },

			/* ---------- Start ---------- */
			init: function () {
				var self = this;
				if (A.settings) { this.settings = A.settings; }
				if (this.tab === 'termine') {
					this.sort = { key: 'event_date', dir: 'desc' };
					if (Array.isArray(A.events)) { this.events = A.events; this.loading = false; } else { this.loadEvents(); }
				} else if (this.tab === 'einstellungen') {
					this.loading = false;
				} else if (this.eventId) {
					if (Array.isArray(A.polls)) {
						this.polls = A.polls; this.loading = false;
						var live = A.polls.filter(function (p) { return p.status === 'live'; })[0] || A.polls[0];
						if (live) { this.selectPoll(live.id); }
					} else {
						this.loadPolls(true);
					}
					this.timer = setInterval(function () { self.loadPolls(false); }, Math.max(2, 3) * 1000);
					document.addEventListener('visibilitychange', function () { if (!document.hidden) { self.loadPolls(false); } });
				}
			},

			// Termin wählen führt immer zu den Interaktionen; nur Auswertung bleibt Auswertung.
			eventUrl: function (id) {
				var tab = this.tab === 'auswertung' ? 'auswertung' : 'interaktionen';
				return A.pageUrl.replace(/([?&])tab=[^&]*/, '$1tab=' + tab) + '&event=' + id;
			},

			/* ---------- Umfragen ---------- */
			loadPolls: function (first) {
				var self = this;
				return api('admin/events/' + this.eventId + '/polls').then(function (list) {
					self.polls = list;
					if (first) {
						var live = list.filter(function (p) { return p.status === 'live'; })[0];
						var pick = live || list[0];
						if (pick) { self.selectPoll(pick.id); }
					} else if (self.current) {
						var cur = list.filter(function (p) { return p.id === self.current.id; })[0];
						if (cur) {
							// Zähler und Balken live nachziehen, Detail (Timeline) bei Bedarf neu laden.
							self.current.votes = cur.votes;
							self.current.status = cur.status;
							self.current.results_visible = cur.results_visible;
							self.current.options = cur.options;
							self.current.voters = cur.voters;
							if (self.tab === 'auswertung') { self.loadDetail(cur.id, true); }
						}
					}
					self.loading = false;
				}).catch(function (e) { self.loading = false; self.notify(e.message, true); });
			},

			loadDetail: function (id, silent) {
				var self = this;
				return api('admin/polls/' + id).then(function (p) {
					if (!self.current || self.current.id === p.id) { self.current = p; }
				}).catch(function (e) { if (!silent) { self.notify(e.message, true); } });
			},

			selectPoll: function (id) {
				var p = this.polls.filter(function (x) { return x.id === id; })[0];
				if (p) { this.current = Object.assign({ timeline: [] }, p); }
				this.loadDetail(id, true);
			},

			get visiblePolls() {
				var q = this.search.toLowerCase();
				var hide = this.hideClosed;
				return this.polls.filter(function (p) {
					if (hide && p.status === 'closed') { return false; }
					return !q || p.question.toLowerCase().indexOf(q) !== -1;
				});
			},
			get prevPoll() {
				if (!this.current) { return null; }
				var i = this.visiblePolls.map(function (p) { return p.id; }).indexOf(this.current.id);
				return i > 0 ? this.visiblePolls[i - 1] : null;
			},
			get nextPoll() {
				if (!this.current) { return null; }
				var list = this.visiblePolls;
				var i = list.map(function (p) { return p.id; }).indexOf(this.current.id);
				return i !== -1 && i < list.length - 1 ? list[i + 1] : null;
			},

			action: function (p, act) {
				var self = this;
				if (act === 'start' && A.eventWarning) {
					this.ask('Termin für Gäste nicht sichtbar', A.eventWarning + ' Die Umfrage wird aktiviert, aber niemand kann abstimmen, bis der Termin aktiv ist und heute stattfindet. Trotzdem aktivieren?', 'Trotzdem aktivieren', false, function () { self.doAction(p, act); });
					return;
				}
				this.doAction(p, act);
			},
			doAction: function (p, act) {
				var self = this;
				api('admin/polls/' + p.id + '/' + act, { method: 'POST' }).then(function (np) {
					self.current = np;
					self.loadPolls(false);
					var msg = { start: 'Abstimmung aktiviert.', stop: 'Abstimmung beendet.', show: 'Ergebnisse sichtbar.', hide: 'Ergebnisse verborgen.', reset: 'Stimmen zurückgesetzt.' };
					self.notify(msg[act] || 'Gespeichert.');
				}).catch(function (e) { self.notify(e.message, true); });
			},

			askReset: function (p) {
				var self = this;
				this.ask('Stimmen zurücksetzen?', 'Alle ' + p.votes + ' Stimmen dieser Umfrage werden gelöscht. Das lässt sich nicht rückgängig machen.', 'Zurücksetzen', true, function () { self.action(p, 'reset'); });
			},
			duplicatePoll: function (p) {
				var self = this;
				api('admin/polls/' + p.id + '/duplicate', { method: 'POST' }).then(function (np) {
					self.loadPolls(false).then(function () { self.selectPoll(np.id); self.editPoll(np); });
					self.notify('Umfrage dupliziert. Entwurf ohne Stimmen.');
				}).catch(function (e) { self.notify(e.message, true); });
			},
			askDeletePoll: function (p) {
				var self = this;
				this.ask('Umfrage löschen?', '„' + p.question + '“ wird mit allen Stimmen gelöscht.', 'Löschen', true, function () {
					api('admin/polls/' + p.id, { method: 'DELETE' }).then(function () {
						self.current = null;
						self.editor.open = false;
						self.loadPolls(true);
						self.notify('Umfrage gelöscht.');
					}).catch(function (e) { self.notify(e.message, true); });
				});
			},

			newPoll: function () {
				this.editor = { open: true, id: 0, question: '', optionsText: '', multiple: false, one_per_device: !!this.settings.one_per_device, results_visible: !!this.settings.results_default, saving: false, errors: {}, existing: [] };
			},
			editPoll: function (p) {
				this.editor = {
					open: true, id: p.id, question: p.question,
					optionsText: p.options.map(function (o) { return o.label; }).join('\n'),
					multiple: !!p.multiple, one_per_device: !!p.one_per_device, results_visible: !!p.results_visible,
					saving: false, errors: {}, existing: p.options.map(function (o) { return o.id; })
				};
			},
			savePoll: function () {
				var self = this, e = this.editor;
				e.errors = {};
				var lines = e.optionsText.split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
				if (!e.question.trim()) { e.errors.question = 'Bitte eine Frage eingeben.'; }
				if (lines.length < 2) { e.errors.options = 'Bitte mindestens zwei Optionen eingeben.'; }
				if (Object.keys(e.errors).length) { return; }
				// Bestehende Optionen nach Reihenfolge wiederverwenden, damit Stimmen erhalten bleiben.
				var options = lines.map(function (label, i) { return { id: (e.existing && e.existing[i]) || 0, label: label }; });
				var body = { question: e.question, options: options, multiple: e.multiple, one_per_device: e.one_per_device, results_visible: e.results_visible };
				e.saving = true;
				var req = e.id ? api('admin/polls/' + e.id, { method: 'POST', body: body }) : api('admin/events/' + this.eventId + '/polls', { method: 'POST', body: body });
				req.then(function (p) {
					self.editor.open = false;
					self.loadPolls(false).then(function () { self.selectPoll(p.id); });
					self.notify('Umfrage gespeichert.');
				}).catch(function (err) { self.notify(err.message, true); }).then(function () { e.saving = false; });
			},

			/* ---------- Auswertung ---------- */
			get kpi() {
				var votes = 0, voters = 0, withVotes = 0;
				this.polls.forEach(function (p) { votes += p.votes || 0; voters += p.voters || 0; if (p.votes > 0) { withVotes++; } });
				return { votes: votes, voters: voters, withVotes: withVotes, avg: withVotes ? Math.round(votes / withVotes) : 0 };
			},
			get sortedPolls() {
				var self = this, q = this.search.toLowerCase();
				var list = this.polls.filter(function (p) { return !q || p.question.toLowerCase().indexOf(q) !== -1; })
					.map(function (p) { return Object.assign({ optionCount: p.options.length }, p); });
				return this.sortList(list);
			},
			ranked: function (p) {
				return p.options.slice().sort(function (a, b) { return b.votes - a.votes; });
			},
			timelineHeight: function (p, t) {
				var max = Math.max.apply(null, p.timeline.map(function (x) { return parseInt(x.cnt, 10); }).concat([1]));
				return Math.max(4, Math.round(parseInt(t.cnt, 10) / max * 100));
			},

			/* ---------- Termine ---------- */
			loadEvents: function () {
				var self = this;
				return api('admin/events').then(function (list) { self.events = list; self.loading = false; }).catch(function (e) { self.notify(e.message, true); });
			},
			get sortedEvents() {
				var q = this.search.toLowerCase();
				return this.sortList(this.events.filter(function (e) { return !q || (e.title + ' ' + e.location).toLowerCase().indexOf(q) !== -1; }));
			},
			newEvent: function () {
				var d = new Date();
				this.eventEditor = { open: true, id: 0, title: '', event_date: d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()), start_time: '20:00', location: '', active: true, saving: false, errors: {} };
			},
			editEvent: function (e) {
				this.eventEditor = { open: true, id: e.id, title: e.title, event_date: e.event_date, start_time: e.start_time, location: e.location, active: !!e.active, saving: false, errors: {} };
			},
			saveEvent: function () {
				var self = this, e = this.eventEditor;
				e.errors = {};
				if (!e.title.trim()) { e.errors.title = 'Bitte einen Namen eingeben.'; }
				if (!/^\d{4}-\d{2}-\d{2}$/.test(e.event_date)) { e.errors.event_date = 'Bitte ein Datum wählen.'; }
				if (Object.keys(e.errors).length) { return; }
				e.saving = true;
				var body = { title: e.title, event_date: e.event_date, start_time: e.start_time, location: e.location, active: e.active };
				api('admin/events' + (e.id ? '/' + e.id : ''), { method: 'POST', body: body }).then(function () {
					self.eventEditor.open = false;
					self.loadEvents();
					self.notify('Termin gespeichert.');
				}).catch(function (err) { self.notify(err.message, true); }).then(function () { e.saving = false; });
			},
			toggleEventActive: function (e) {
				var self = this;
				var body = { title: e.title, event_date: e.event_date, start_time: e.start_time, location: e.location, active: !e.active };
				e.active = !e.active;
				api('admin/events/' + e.id, { method: 'POST', body: body }).then(function () { self.notify(e.active ? 'Termin aktiv.' : 'Termin inaktiv.'); }).catch(function (err) { e.active = !e.active; self.notify(err.message, true); });
			},
			duplicateEvent: function (e) {
				var self = this;
				api('admin/events/' + e.id + '/duplicate', { method: 'POST' }).then(function (ne) {
					self.loadEvents().then(function () {
						var row = self.events.filter(function (x) { return x.id === parseInt(ne.id, 10); })[0];
						if (row) { self.editEvent(row); }
					});
					self.notify('Termin dupliziert. Bitte Datum prüfen und aktivieren.');
				}).catch(function (err) { self.notify(err.message, true); });
			},
			askDeleteEvent: function (e) {
				var self = this;
				this.ask('Termin löschen?', '„' + e.title + '“ wird mit allen Umfragen und Stimmen gelöscht.', 'Löschen', true, function () {
					api('admin/events/' + e.id, { method: 'DELETE' }).then(function () { self.loadEvents(); self.notify('Termin gelöscht.'); }).catch(function (err) { self.notify(err.message, true); });
				});
			},

			/* ---------- Einstellungen ---------- */
			saveSettings: function () {
				var self = this;
				this.settingsSaving = true;
				api('admin/settings', { method: 'POST', body: this.settings }).then(function (s) {
					self.settings = s;
					self.notify('Einstellungen gespeichert.');
				}).catch(function (e) { self.notify(e.message, true); }).then(function () { self.settingsSaving = false; });
			},

			copyShortcode: function () {
				var self = this, txt = '[q_vote]';
				var done = function () { self.notify('Shortcode kopiert.'); };
				if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(txt).then(done, function () { self.notify('Bitte von Hand kopieren: ' + txt, true); }); }
				else { var r = document.createRange(); r.selectNode(document.getElementById('qv-shortcode')); window.getSelection().removeAllRanges(); window.getSelection().addRange(r); try { document.execCommand('copy'); done(); } catch (e) { self.notify('Bitte von Hand kopieren: ' + txt, true); } }
			},

			/* ---------- Hilfen ---------- */
			sortBy: function (key) {
				if (this.sort.key === key) { this.sort.dir = this.sort.dir === 'asc' ? 'desc' : 'asc'; } else { this.sort = { key: key, dir: 'asc' }; }
			},
			sortClass: function (key) {
				return this.sort.key === key ? 'is-sorted is-' + this.sort.dir : '';
			},
			sortList: function (list) {
				var k = this.sort.key, dir = this.sort.dir === 'asc' ? 1 : -1;
				return list.slice().sort(function (a, b) {
					var x = a[k], y = b[k];
					if (typeof x === 'boolean') { x = x ? 1 : 0; y = y ? 1 : 0; }
					if (typeof x === 'number' || typeof y === 'number') { return ((x || 0) - (y || 0)) * dir; }
					return String(x || '').localeCompare(String(y || ''), 'de') * dir;
				});
			},
			maxVotes: function (p) { return Math.max.apply(null, p.options.map(function (o) { return o.votes || 0; }).concat([0])); },
			barWidth: function (p, o) { var m = this.maxVotes(p); return m ? Math.round((o.votes || 0) / m * 100) : 0; },
			statusLabel: function (s) { return { draft: 'Entwurf', live: 'Live', closed: 'Beendet' }[s] || s; },
			badgeClass: function (s) { return { draft: 'qv-badge-gray', live: 'qv-badge-live', closed: 'qv-badge-blue' }[s] || 'qv-badge-gray'; },
			fmt: function (n) { return new Intl.NumberFormat('de-DE').format(n || 0); },
			time: function (dt) { return dt ? dt.substr(11, 5) : ''; },
			dateDE: function (d) { if (!d) { return ''; } var p = d.split('-'); return p[2] + '.' + p[1] + '.' + p[0]; },
			dateTime: function (dt) { return dt ? this.dateDE(dt.substr(0, 10)) + ' ' + dt.substr(11, 5) : ''; },
			ask: function (title, text, ok, danger, fn) { this.confirm = { open: true, title: title, text: text, ok: ok, danger: danger, onOk: fn }; },
			notify: function (text, error) {
				var self = this;
				this.toast.text = text; this.toast.error = !!error; this.toast.on = true;
				clearTimeout(this.toast.t);
				this.toast.t = setTimeout(function () { self.toast.on = false; }, 2600);
			}
		};
	};
})();
