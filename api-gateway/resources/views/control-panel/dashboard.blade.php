<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Service Switchboard</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        :root {
            --bg: #0b0f17;
            --surface: #111827;
            --surface-2: #0f172a;
            --border: #1f2937;
            --border-strong: #334155;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --dim: #64748b;
            --on: #10b981;
            --on-bg: rgba(16, 185, 129, 0.14);
            --partial: #f59e0b;
            --partial-bg: rgba(245, 158, 11, 0.14);
            --off: #ef4444;
            --off-bg: rgba(239, 68, 68, 0.14);
            --accent: #38bdf8;
        }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            font-size: 14px;
            line-height: 1.45;
        }
        .wrap {
            max-width: 1180px;
            margin: 0 auto;
            padding: 20px 20px 64px;
        }
        .topbar {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            justify-content: space-between;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px 20px;
            margin-bottom: 16px;
        }
        .topbar-left h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #f8fafc;
        }
        .topbar-left p {
            margin: 3px 0 0;
            font-size: 12px;
            color: var(--dim);
        }
        .topbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        .master-box {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 14px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--surface-2);
        }
        .master-label {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .master-status {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            letter-spacing: 0.04em;
        }
        .master-status.on { background: var(--on-bg); color: #6ee7b7; }
        .master-status.off { background: var(--off-bg); color: #fca5a5; }
        .kpis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .kpi {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
        }
        .kpi .label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--dim);
            margin-bottom: 4px;
        }
        .kpi .val {
            font-size: 22px;
            font-weight: 700;
            color: #f8fafc;
        }
        .kpi .val.green { color: #6ee7b7; }
        .kpi .val.red { color: #fca5a5; }
        .kpi .val.small { font-size: 13px; font-weight: 500; color: var(--muted); }
        .btn {
            background: #1e293b;
            color: var(--text);
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .btn:hover { background: #263449; border-color: #475569; }
        .btn.danger { background: rgba(239, 68, 68, 0.12); border-color: rgba(239, 68, 68, 0.35); color: #fca5a5; }
        .btn.danger:hover { background: rgba(239, 68, 68, 0.22); }
        .btn.success { background: rgba(16, 185, 129, 0.12); border-color: rgba(16, 185, 129, 0.35); color: #6ee7b7; }
        .btn.success:hover { background: rgba(16, 185, 129, 0.22); }
        select.control {
            background: #0f172a;
            color: var(--text);
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            padding: 7px 10px;
            font-size: 12px;
            outline: none;
        }
        .banner-silenced {
            display: none;
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: 10px;
            background: var(--off-bg);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fecaca;
            font-weight: 600;
            font-size: 13px;
        }
        .banner-silenced.show { display: block; }
        .filterbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .search-wrap {
            flex: 1;
            min-width: 240px;
            max-width: 440px;
        }
        .search-wrap input {
            width: 100%;
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 13px;
            outline: none;
        }
        .search-wrap input:focus { border-color: var(--accent); }
        .tabs {
            display: flex;
            gap: 6px;
        }
        .tab {
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .tab.active {
            background: #1e293b;
            border-color: var(--accent);
            color: #e0f2fe;
        }
        .group-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .group-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }
        .group-header {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            padding: 14px 16px;
            cursor: pointer;
            user-select: none;
            background: var(--surface);
        }
        .group-header:hover { background: #141d2e; }
        .group-info { flex: 1; min-width: 220px; }
        .group-title-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .group-title {
            font-weight: 600;
            font-size: 15px;
            color: #f8fafc;
        }
        .service-badge {
            font-size: 10px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 6px;
            background: #1e293b;
            color: #93c5fd;
            border: 1px solid #334155;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .ratio-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
        }
        .ratio-pill.on { background: var(--on-bg); color: #6ee7b7; }
        .ratio-pill.partial { background: var(--partial-bg); color: #fcd34d; }
        .ratio-pill.off { background: var(--off-bg); color: #fca5a5; }
        .group-desc {
            font-size: 12px;
            color: var(--dim);
            margin-top: 3px;
        }
        .group-controls {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .chevron {
            color: var(--dim);
            font-size: 12px;
            transition: transform 0.15s ease;
            display: inline-block;
            width: 18px;
            text-align: center;
        }
        .group-card.expanded .chevron { transform: rotate(90deg); }
        .group-body {
            display: none;
            border-top: 1px solid var(--border);
            background: var(--surface-2);
        }
        .group-card.expanded .group-body { display: block; }
        .ep-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 16px 11px 24px;
            border-bottom: 1px solid rgba(31, 41, 55, 0.7);
        }
        .ep-row:last-child { border-bottom: none; }
        .ep-meta { flex: 1; min-width: 240px; }
        .ep-label { font-size: 13px; font-weight: 500; color: #f1f5f9; }
        .ep-route-line {
            margin-top: 3px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .method-badge {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 5px;
            background: #1e293b;
            color: #cbd5e1;
            border: 1px solid #334155;
        }
        .method-POST { color: #93c5fd; border-color: rgba(59, 130, 246, 0.35); background: rgba(59, 130, 246, 0.12); }
        .method-GET { color: #6ee7b7; border-color: rgba(16, 185, 129, 0.35); background: rgba(16, 185, 129, 0.12); }
        .method-PUT, .method-PATCH { color: #fcd34d; border-color: rgba(245, 158, 11, 0.35); background: rgba(245, 158, 11, 0.12); }
        .method-DELETE { color: #fca5a5; border-color: rgba(239, 68, 68, 0.35); background: rgba(239, 68, 68, 0.12); }
        code.route {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            color: var(--muted);
        }
        /* Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
            flex-shrink: 0;
        }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background: #374151;
            border-radius: 999px;
            transition: background 0.18s ease;
        }
        .slider::before {
            content: "";
            position: absolute;
            height: 18px;
            width: 18px;
            left: 3px;
            top: 3px;
            background: #f8fafc;
            border-radius: 50%;
            transition: transform 0.18s ease;
        }
        .switch input:checked + .slider { background: var(--on); }
        .switch input:checked + .slider::before { transform: translateX(20px); }
        .switch input:disabled + .slider { opacity: 0.45; cursor: wait; }
        .history-card {
            margin-top: 20px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }
        .history-header {
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 600;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .history-list {
            max-height: 260px;
            overflow-y: auto;
            padding: 8px 16px;
        }
        .history-item {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            padding: 7px 0;
            border-bottom: 1px solid rgba(31, 41, 55, 0.6);
            font-size: 12px;
            color: var(--muted);
        }
        .history-item:last-child { border-bottom: none; }
        .history-empty { padding: 12px 0; color: var(--dim); font-size: 12px; }
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 50;
        }
        .toast.show { opacity: 1; transform: translateY(0); }
        .toast.error { border-color: rgba(239, 68, 68, 0.6); background: #2b1316; color: #fecaca; }
        .empty-state {
            text-align: center;
            padding: 36px 16px;
            background: var(--surface);
            border: 1px dashed var(--border-strong);
            border-radius: 12px;
            color: var(--dim);
        }
    </style>
</head>
<body>
    <div class="wrap">
        <header class="topbar">
            <div class="topbar-left">
                <h1>Gateway Switchboard</h1>
                <p>Disabled routes immediately return an empty HTTP response (0 bytes) before auth or downstream proxying.</p>
            </div>
            <div class="topbar-actions">
                <div class="master-box">
                    <span class="master-label">Master</span>
                    <span class="master-status on" id="masterBadge">ACTIVE</span>
                    <label class="switch" title="Master traffic switch">
                        <input type="checkbox" id="masterToggle">
                        <span class="slider"></span>
                    </label>
                </div>

                <select class="control" id="statusSelect" title="HTTP status code returned with empty body when disabled">
                    <option value="503">503 Empty</option>
                    <option value="404">404 Empty</option>
                    <option value="204">204 Empty</option>
                    <option value="410">410 Empty</option>
                </select>

                <button type="button" class="btn success" id="btnAllOn">All ON</button>
                <button type="button" class="btn danger" id="btnAllOff">All OFF</button>

                <form method="POST" action="{{ $baseUrl }}/logout" style="margin:0;">
                    <input type="hidden" name="_token" value="{{ $csrfToken }}">
                    <button type="submit" class="btn">Lock</button>
                </form>
            </div>
        </header>

        <div class="banner-silenced" id="silencedBanner">
            Master switch is OFF — all matched gateway API requests are currently returning an empty response.
        </div>

        <section class="kpis">
            <div class="kpi">
                <div class="label">Active Endpoints</div>
                <div class="val green" id="kpiActive">0</div>
            </div>
            <div class="kpi">
                <div class="label">Disabled Endpoints</div>
                <div class="val red" id="kpiDisabled">0</div>
            </div>
            <div class="kpi">
                <div class="label">Total Managed</div>
                <div class="val" id="kpiTotal">0</div>
            </div>
            <div class="kpi">
                <div class="label">Last Updated (UTC)</div>
                <div class="val small" id="kpiUpdated">Never (Default: All ON)</div>
            </div>
        </section>

        <section class="filterbar">
            <div class="search-wrap">
                <input type="search" id="searchInput" placeholder="Search group, endpoint label, or route path...">
            </div>
            <div class="tabs" role="tablist">
                <button type="button" class="tab active" data-filter="all">All</button>
                <button type="button" class="tab" data-filter="active">Active</button>
                <button type="button" class="tab" data-filter="disabled">Disabled</button>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="btn" id="btnExpandAll">Expand All</button>
                <button type="button" class="btn" id="btnCollapseAll">Collapse All</button>
            </div>
        </section>

        <section class="group-list" id="groupList"></section>

        <section class="history-card">
            <div class="history-header">
                <span>Recent Changes</span>
                <span style="color:var(--dim); font-size:11px;">Latest 20 events</span>
            </div>
            <div class="history-list" id="historyList"></div>
        </section>
    </div>

    <div class="toast" id="toast"></div>

    <script>
        (function () {
            var BASE_URL = @json($baseUrl);
            var CSRF_TOKEN = @json($csrfToken);
            var state = @json($initialState);
            var expandedGroups = {};
            var activeFilter = 'all';
            var searchTerm = '';
            var toastTimer = null;

            function showToast(msg, isError) {
                var el = document.getElementById('toast');
                el.textContent = msg;
                el.className = 'toast show' + (isError ? ' error' : '');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(function () {
                    el.className = 'toast';
                }, 2600);
            }

            function methodClass(method) {
                var m = String(method || '').toUpperCase().split('/')[0];
                if (m === 'POST' || m === 'GET' || m === 'PUT' || m === 'PATCH' || m === 'DELETE') {
                    return 'method-' + m;
                }
                return '';
            }

            function apiPost(endpoint, payload) {
                return fetch(BASE_URL + endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': CSRF_TOKEN
                    },
                    body: JSON.stringify(payload)
                }).then(function (res) {
                    if (res.status === 404) {
                        window.location.reload();
                        throw new Error('Session expired');
                    }
                    return res.json().then(function (data) {
                        if (!res.ok || !data.status) {
                            throw new Error(data.message || 'Request failed');
                        }
                        return data.data;
                    });
                });
            }

            function esc(str) {
                return String(str == null ? '' : str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function render() {
                // Header / KPIs
                var masterToggle = document.getElementById('masterToggle');
                var masterBadge = document.getElementById('masterBadge');
                var silencedBanner = document.getElementById('silencedBanner');
                masterToggle.checked = !!state.master_enabled;
                masterBadge.textContent = state.master_enabled ? 'ACTIVE' : 'SILENCED';
                masterBadge.className = 'master-status ' + (state.master_enabled ? 'on' : 'off');
                silencedBanner.className = 'banner-silenced' + (state.master_enabled ? '' : ' show');

                document.getElementById('statusSelect').value = String(state.disabled_status_code || 503);
                document.getElementById('kpiActive').textContent = state.summary.active_endpoints;
                document.getElementById('kpiDisabled').textContent = state.summary.disabled_endpoints;
                document.getElementById('kpiTotal').textContent = state.summary.total_endpoints;
                document.getElementById('kpiUpdated').textContent = state.updated_at || 'Never (Default: All ON)';

                // Groups
                var listEl = document.getElementById('groupList');
                var q = searchTerm.trim().toLowerCase();
                var html = '';
                var visibleGroups = 0;

                (state.groups || []).forEach(function (group) {
                    var groupTextMatch = !q ||
                        group.label.toLowerCase().indexOf(q) !== -1 ||
                        group.service.toLowerCase().indexOf(q) !== -1 ||
                        group.description.toLowerCase().indexOf(q) !== -1;

                    var endpoints = (group.endpoints || []).filter(function (ep) {
                        var statusOk = activeFilter === 'all' ||
                            (activeFilter === 'active' && ep.enabled) ||
                            (activeFilter === 'disabled' && !ep.enabled);
                        if (!statusOk) return false;

                        if (!q || groupTextMatch) return true;
                        return ep.label.toLowerCase().indexOf(q) !== -1 ||
                            ep.route.toLowerCase().indexOf(q) !== -1 ||
                            ep.key.toLowerCase().indexOf(q) !== -1;
                    });

                    if (endpoints.length === 0) return;
                    visibleGroups++;

                    var isExpanded = !!expandedGroups[group.key] || (q.length > 0);
                    var ratioClass = group.status === 'on' ? 'on' : (group.status === 'off' ? 'off' : 'partial');
                    var groupChecked = group.active_count > 0;

                    html += '<div class="group-card' + (isExpanded ? ' expanded' : '') + '" data-group="' + esc(group.key) + '">';
                    html += '<div class="group-header" data-toggle-expand="' + esc(group.key) + '">';
                    html += '<div class="group-info">';
                    html += '<div class="group-title-row">';
                    html += '<span class="chevron">&#9654;</span>';
                    html += '<span class="group-title">' + esc(group.label) + '</span>';
                    html += '<span class="service-badge">' + esc(group.service) + '</span>';
                    html += '<span class="ratio-pill ' + ratioClass + '">' + group.active_count + ' / ' + group.total_count + ' ON</span>';
                    html += '</div>';
                    html += '<div class="group-desc">' + esc(group.description) + '</div>';
                    html += '</div>';
                    html += '<div class="group-controls" onclick="event.stopPropagation();">';
                    html += '<label class="switch" title="Toggle all endpoints in this group">';
                    html += '<input type="checkbox" data-group-toggle="' + esc(group.key) + '"' + (groupChecked ? ' checked' : '') + '>';
                    html += '<span class="slider"></span>';
                    html += '</label>';
                    html += '</div>';
                    html += '</div>';
                    html += '<div class="group-body">';

                    endpoints.forEach(function (ep) {
                        html += '<div class="ep-row">';
                        html += '<div class="ep-meta">';
                        html += '<div class="ep-label">' + esc(ep.label) + '</div>';
                        html += '<div class="ep-route-line">';
                        html += '<span class="method-badge ' + methodClass(ep.method) + '">' + esc(ep.method) + '</span>';
                        html += '<code class="route">' + esc(ep.route) + '</code>';
                        html += '</div>';
                        html += '</div>';
                        html += '<label class="switch" title="Toggle endpoint">';
                        html += '<input type="checkbox" data-ep-toggle="' + esc(ep.key) + '"' + (ep.enabled ? ' checked' : '') + '>';
                        html += '<span class="slider"></span>';
                        html += '</label>';
                        html += '</div>';
                    });

                    html += '</div></div>';
                });

                if (visibleGroups === 0) {
                    html = '<div class="empty-state">No endpoints match the current filter.</div>';
                }

                listEl.innerHTML = html;

                // History
                var histEl = document.getElementById('historyList');
                var history = state.history || [];
                if (history.length === 0) {
                    histEl.innerHTML = '<div class="history-empty">No toggle changes recorded yet.</div>';
                } else {
                    histEl.innerHTML = history.map(function (h) {
                        var badge = '';
                        if (h.enabled === true) badge = '<span style="color:#6ee7b7;font-weight:700;">ON</span>';
                        else if (h.enabled === false) badge = '<span style="color:#fca5a5;font-weight:700;">OFF</span>';
                        else badge = '<span style="color:#93c5fd;font-weight:700;">UPDATE</span>';

                        return '<div class="history-item">' +
                            '<span>' + badge + ' &mdash; <strong style="color:#e2e8f0;">' + esc(h.target) + '</strong> <span style="color:#64748b;">(' + esc(h.action) + ')</span></span>' +
                            '<span style="color:#64748b;font-family:monospace;">' + esc(h.timestamp) + '</span>' +
                            '</div>';
                    }).join('');
                }
            }

            // Delegated events for group expand, group toggle, endpoint toggle
            document.getElementById('groupList').addEventListener('click', function (e) {
                var header = e.target.closest('[data-toggle-expand]');
                if (!header || e.target.closest('.group-controls')) return;
                var key = header.getAttribute('data-toggle-expand');
                expandedGroups[key] = !expandedGroups[key];
                var card = header.closest('.group-card');
                if (card) card.classList.toggle('expanded', !!expandedGroups[key]);
            });

            document.getElementById('groupList').addEventListener('change', function (e) {
                var input = e.target;
                var epKey = input.getAttribute('data-ep-toggle');
                var grpKey = input.getAttribute('data-group-toggle');

                if (epKey) {
                    input.disabled = true;
                    apiPost('/toggle-endpoint', { endpoint: epKey, enabled: input.checked })
                        .then(function (newState) {
                            state = newState;
                            render();
                            showToast(epKey + ' turned ' + (input.checked ? 'ON' : 'OFF'));
                        })
                        .catch(function (err) {
                            input.checked = !input.checked;
                            input.disabled = false;
                            showToast(err.message, true);
                        });
                } else if (grpKey) {
                    input.disabled = true;
                    apiPost('/toggle-group', { group: grpKey, enabled: input.checked })
                        .then(function (newState) {
                            state = newState;
                            render();
                            showToast('Group turned ' + (input.checked ? 'ON' : 'OFF'));
                        })
                        .catch(function (err) {
                            input.checked = !input.checked;
                            input.disabled = false;
                            showToast(err.message, true);
                        });
                }
            });

            // Master toggle
            document.getElementById('masterToggle').addEventListener('change', function (e) {
                var input = e.target;
                input.disabled = true;
                apiPost('/toggle-master', { enabled: input.checked })
                    .then(function (newState) {
                        state = newState;
                        input.disabled = false;
                        render();
                        showToast('Master switch turned ' + (input.checked ? 'ON' : 'OFF'));
                    })
                    .catch(function (err) {
                        input.checked = !input.checked;
                        input.disabled = false;
                        showToast(err.message, true);
                    });
            });

            // Disabled status code selector
            document.getElementById('statusSelect').addEventListener('change', function (e) {
                var code = parseInt(e.target.value, 10);
                apiPost('/settings', { disabled_status_code: code })
                    .then(function (newState) {
                        state = newState;
                        render();
                        showToast('Disabled response status set to ' + code + ' (empty body)');
                    })
                    .catch(function (err) {
                        render();
                        showToast(err.message, true);
                    });
            });

            // Bulk actions
            document.getElementById('btnAllOn').addEventListener('click', function () {
                apiPost('/toggle-all', { enabled: true })
                    .then(function (newState) {
                        state = newState;
                        render();
                        showToast('All endpoints turned ON');
                    })
                    .catch(function (err) { showToast(err.message, true); });
            });

            document.getElementById('btnAllOff').addEventListener('click', function () {
                apiPost('/toggle-all', { enabled: false })
                    .then(function (newState) {
                        state = newState;
                        render();
                        showToast('All endpoints turned OFF');
                    })
                    .catch(function (err) { showToast(err.message, true); });
            });

            // Search & tabs
            document.getElementById('searchInput').addEventListener('input', function (e) {
                searchTerm = e.target.value;
                render();
            });

            document.querySelectorAll('.tab').forEach(function (tab) {
                tab.addEventListener('click', function () {
                    document.querySelectorAll('.tab').forEach(function (t) { t.classList.remove('active'); });
                    tab.classList.add('active');
                    activeFilter = tab.getAttribute('data-filter');
                    render();
                });
            });

            document.getElementById('btnExpandAll').addEventListener('click', function () {
                (state.groups || []).forEach(function (g) { expandedGroups[g.key] = true; });
                render();
            });

            document.getElementById('btnCollapseAll').addEventListener('click', function () {
                expandedGroups = {};
                render();
            });

            render();
        })();
    </script>
</body>
</html>
