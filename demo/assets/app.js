(() => {
  const CATEGORY_BADGES = {
    audit_trail: { label: 'Audit Trail', cls: 'badge-indigo' },
    activity_log: { label: 'Activity Logging', cls: 'badge-emerald' },
    transaction_history: { label: 'Transaction History', cls: 'badge-amber' },
    error_log: { label: 'Error Logging', cls: 'badge-rose' },
  };

  const FEATURES = [
    {
      id: 'auto-audit',
      num: 1,
      name: 'Auto Audit',
      bm: 'Rekod Insert, Update, Delete secara automatik',
      en: 'Automatically captures Eloquent model lifecycle events (created, updated, deleted, restored) without manual boilerplate.',
      code: `use AuditTrail\\Laravel\\Traits\\Auditable;\n\nclass Employee extends Model\n{\n    use Auditable;\n\n    protected string $auditModule = 'StaffProfile';\n    protected array $auditTags = ['hr', 'auto-audit'];\n    protected array $auditMaskedFields = ['ic_number', 'bank_account'];\n}`,
      simType: 'auto-audit',
    },
    {
      id: 'manual-audit',
      num: 2,
      name: 'Manual Audit',
      bm: 'Rekod aktiviti melalui service',
      en: 'Allows developers to log custom business events (e.g., exports, approvals, downloads, security actions) via AuditTrail service.',
      code: `use AuditTrail\\Laravel\\Facades\\AuditTrail;\n\nAuditTrail::logActivity(\n    module: 'AccessControl',\n    event: 'role_permission_exported',\n    details: ['scope' => 'All Modules', 'count' => 148],\n    tags: ['security', 'manual-audit']\n);`,
      simType: 'manual-audit',
    },
    {
      id: 'user-tracking',
      num: 3,
      name: 'User Tracking',
      bm: 'Kenal pasti pengguna yang melakukan tindakan',
      en: 'Resolves authenticated User ID, Full Name, and Role automatically—or falls back to SYSTEM/Scheduler for background jobs.',
      code: `// Resolved automatically in AuditTrailServiceProvider:\nnew UserContext(\n    userId: (string) auth()->id(),\n    userName: auth()->user()->name,\n    userRole: auth()->user()->role ?? 'user'\n);`,
      simType: 'user-tracking',
    },
    {
      id: 'change-tracking',
      num: 4,
      name: 'Change Tracking',
      bm: 'Simpan old value dan new value',
      en: 'Computes exact field-level diffs (old_values vs new_values + changed_fields) so auditors see precisely what changed.',
      code: `$diff = $changeTracker->computeDiff(\n    event: 'updated',\n    oldAttributes: ['grade' => 'N41', 'dept' => 'Ops'],\n    newAttributes: ['grade' => 'N44', 'dept' => 'Digital']\n);\n// changed_fields: ['grade', 'dept']`,
      simType: 'change-tracking',
    },
    {
      id: 'request-tracking',
      num: 5,
      name: 'Request Tracking',
      bm: 'Rekod IP, URL, browser dan request ID',
      en: 'Attaches HTTP context (IP Address, Full URL, HTTP Method, Browser parsed from User-Agent, and X-Request-ID correlation ID).',
      code: `// Register middleware in app/Http/Kernel.php or bootstrap/app.php\n$middleware->append(AuditRequestContextMiddleware::class);\n\n// Automatically captures:\n// ip_address, url, http_method, user_agent, browser, request_id`,
      simType: 'request-tracking',
    },
    {
      id: 'transaction-tracking',
      num: 6,
      name: 'Transaction Tracking',
      bm: 'Rekod perubahan status transaksi',
      en: 'Tracks end-to-end workflow & financial status transitions (e.g., PENDING -> VERIFIED -> APPROVED) linked by transaction_ref.',
      code: `AuditTrail::logTransaction(\n    module: 'PaymentGateway',\n    transactionRef: 'INV-2026-00481',\n    previousStatus: 'PENDING_VERIFICATION',\n    newStatus: 'APPROVED',\n    payload: ['amount_myr' => '14500.00', 'gateway' => 'FPX'],\n    tags: ['payment', 'settlement']\n);`,
      simType: 'transaction',
    },
    {
      id: 'exception-tracking',
      num: 7,
      name: 'Exception Tracking',
      bm: 'Rekod exception dan error',
      en: 'Captures Throwable class, message, file/line, and stack trace together with user & request context into Centralized Error Logging.',
      code: `// In Laravel Exception Handler:\napp(ExceptionAuditListener::class)->report(\n    exception: $e,\n    module: 'TenderSubmission',\n    tags: ['error', 'gateway-timeout']\n);`,
      simType: 'exception',
    },
    {
      id: 'data-masking',
      num: 8,
      name: 'Data Masking',
      bm: 'Lindungi maklumat sensitif',
      en: 'Automatically masks sensitive keys (password, token, api_key -> ********; ic_number, bank_account, card_number -> ******5678) before storage.',
      code: `// config/audit-trail.php\n'masking' => [\n    'enabled' => true,\n    'full_mask_keys' => ['password', 'token', 'api_key', 'cvv'],\n    'partial_mask_keys' => ['ic_number', 'card_number', 'bank_account'],\n    'keep_visible_end' => 4,\n];`,
      simType: 'masking',
    },
    {
      id: 'audit-viewer',
      num: 9,
      name: 'Audit Viewer',
      bm: 'Paparan sejarah perubahan',
      en: 'Provides an interactive dashboard & detail modal displaying Old vs New diffs, transaction status flow, exception trace, and request metadata.',
      code: `// Built-in API & Viewer Endpoint:\nGET /api/audit-trail/logs\nGET /api/audit-trail/logs/{idOrUuid}\nGET /api/audit-trail/stats`,
      simType: 'jump-viewer',
    },
    {
      id: 'search-filter',
      num: 10,
      name: 'Search & Filter',
      bm: 'Carian berdasarkan pengguna, modul dan tarikh',
      en: 'Queries centralized audit_logs across all connected systems by system_code, category, module, user, tag, date range, and free-text keyword.',
      code: `$results = AuditTrail::search([\n    'system_code' => 'BILLING_PORTAL',\n    'category'    => 'transaction_history',\n    'user'        => 'Faizal',\n    'date_from'   => '2026-01-01',\n], limit: 50);`,
      simType: 'jump-filter',
    },
    {
      id: 'export',
      num: 11,
      name: 'Export',
      bm: 'Eksport laporan audit',
      en: 'Generates compliance-ready CSV (UTF-8 BOM for Excel) or structured JSON audit reports respecting active search filters.',
      code: `// Controller or Service:\n$csv = app(AuditExporter::class)->toCsv($records);\n$json = app(AuditExporter::class)->toJson($records, $filters);\n\n// HTTP Download:\nGET /api/audit-trail/export?format=csv&system_code=HRMS`,
      simType: 'export',
    },
  ];

  let activeFeatureId = 'auto-audit';
  let currentLogs = [];

  const esc = (v) => {
    if (v === null || v === undefined) return '';
    return String(v)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  };

  const toast = (msg) => {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.classList.remove('hidden');
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => el.classList.add('hidden'), 3200);
  };

  const switchTab = (tabName) => {
    document.querySelectorAll('.nav-tab').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.tab-panel').forEach((panel) => {
      panel.classList.toggle('active', panel.id === `tab-${tabName}`);
    });
    if (tabName === 'viewer') loadLogs();
    if (tabName === 'architecture') loadStats();
  };

  async function api(url, options = {}) {
    const res = await fetch(url, {
      headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
      ...options,
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || data.message || 'Request failed');
    return data;
  }

  async function loadStats() {
    try {
      const stats = await api('/api/stats');
      const total = stats.total_logs || 0;
      const byCat = stats.by_category || {};

      document.getElementById('stat-total').textContent = total;
      document.getElementById('stat-audit').textContent = byCat.audit_trail || 0;
      document.getElementById('stat-activity').textContent = byCat.activity_log || 0;
      document.getElementById('stat-transaction').textContent = byCat.transaction_history || 0;
      document.getElementById('stat-error').textContent = byCat.error_log || 0;

      renderBreakdown('system-breakdown', stats.by_system || {}, total);
      renderBreakdown('transport-breakdown', stats.by_transport || {}, total);
    } catch (err) {
      toast('Error loading stats: ' + err.message);
    }
  }

  function renderBreakdown(containerId, map, total) {
    const el = document.getElementById(containerId);
    const entries = Object.entries(map);
    if (!entries.length) {
      el.innerHTML = '<div class="muted">No data recorded yet.</div>';
      return;
    }
    el.innerHTML = entries
      .map(([k, count]) => {
        const pct = total > 0 ? Math.round((count / total) * 100) : 0;
        return `
          <div class="breakdown-row">
            <div class="breakdown-top">
              <span>${esc(k)}</span>
              <span>${count} (${pct}%)</span>
            </div>
            <div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div>
          </div>
        `;
      })
      .join('');
  }

  function getFilterParams() {
    const params = new URLSearchParams();
    const map = {
      search: 'f-search',
      system_code: 'f-system',
      category: 'f-category',
      user: 'f-user',
      tag: 'f-tag',
      date_from: 'f-date-from',
      date_to: 'f-date-to',
    };
    Object.entries(map).forEach(([key, id]) => {
      const val = (document.getElementById(id)?.value || '').trim();
      if (val) params.set(key, val);
    });
    return params;
  }

  async function loadLogs() {
    try {
      const params = getFilterParams();
      const res = await api('/api/logs?' + params.toString());
      currentLogs = res.data || [];
      document.getElementById('viewer-count').textContent = `Showing ${currentLogs.length} of ${res.total} centralized records`;
      renderLogsTable(currentLogs);
    } catch (err) {
      toast('Error loading logs: ' + err.message);
    }
  }

  function formatSummary(row) {
    if (row.category === 'transaction_history') {
      return `<strong>${esc(row.transaction_ref)}</strong><br><span class="badge badge-slate">${esc(row.previous_status)}</span> &rarr; <span class="badge badge-amber">${esc(row.new_status)}</span>`;
    }
    if (row.category === 'error_log') {
      return `<strong style="color:#be123c">${esc(row.exception_class)}</strong><br><span class="muted">${esc((row.exception_message || '').slice(0, 90))}</span>`;
    }
    if (row.changed_fields && row.changed_fields.length) {
      return `<strong>${esc(row.auditable_type || row.module)} #${esc(row.auditable_id || '-')}</strong><br><span class="muted">Changed: ${esc(row.changed_fields.join(', '))}</span>`;
    }
    if (row.new_values) {
      return `<span class="muted">${esc(JSON.stringify(row.new_values).slice(0, 95))}</span>`;
    }
    return '<span class="muted">-</span>';
  }

  function renderLogsTable(rows) {
    const tbody = document.getElementById('audit-table-body');
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:28px;" class="muted">No matching audit logs found.</td></tr>';
      return;
    }

    tbody.innerHTML = rows
      .map((row) => {
        const cat = CATEGORY_BADGES[row.category] || { label: row.category, cls: 'badge-slate' };
        const tags = (row.tags || []).map((t) => `<span class="tag-pill">#${esc(t)}</span>`).join('');
        return `
          <tr>
            <td>
              <div>${esc(row.created_at)}</div>
              <div class="muted" style="font-size:0.72rem">${esc((row.audit_uuid || '').slice(0, 8))}...</div>
            </td>
            <td>
              <strong>${esc(row.system_code)}</strong>
              <div class="muted">${esc(row.module)}</div>
            </td>
            <td>
              <span class="badge ${cat.cls}">${esc(cat.label)}</span>
              <div style="margin-top:4px;font-weight:600">${esc(row.event)}</div>
              <div>${tags}</div>
            </td>
            <td>
              <strong>${esc(row.user_name || 'SYSTEM')}</strong>
              <div class="muted">${esc(row.user_id || '')} ${row.user_role ? '• ' + esc(row.user_role) : ''}</div>
            </td>
            <td>${formatSummary(row)}</td>
            <td>
              <div><code>${esc(row.ip_address || '-')}</code></div>
              <div class="muted" style="font-size:0.74rem">${esc(row.browser || '')}</div>
              <div class="muted" style="font-size:0.72rem">${esc(row.request_id || '')} • <b>${esc(row.transport_mode)}</b></div>
            </td>
            <td>
              <button class="btn btn-sm btn-outline btn-inspect" data-id="${row.id}">Inspect</button>
            </td>
          </tr>
        `;
      })
      .join('');

    tbody.querySelectorAll('.btn-inspect').forEach((btn) => {
      btn.addEventListener('click', () => openDetailModal(btn.dataset.id));
    });
  }

  function renderValueWithMaskBadge(val) {
    if (val === null || val === undefined) return '<span class="muted">null</span>';
    const str = typeof val === 'object' ? JSON.stringify(val) : String(val);
    if (str.includes('****')) {
      return `<span class="mask-pill">MASKED: ${esc(str)}</span>`;
    }
    return `<code>${esc(str)}</code>`;
  }

  async function openDetailModal(id) {
    try {
      const row = await api(`/api/logs/${encodeURIComponent(id)}`);
      const cat = CATEGORY_BADGES[row.category] || { label: row.category, cls: 'badge-slate' };
      document.getElementById('modal-title').textContent = `${row.system_code} • ${row.module} (${row.event})`;
      document.getElementById('modal-subtitle').textContent = `UUID: ${row.audit_uuid} | Recorded: ${row.created_at} UTC | Transport: ${row.transport_mode}`;

      const oldVals = row.old_values || {};
      const newVals = row.new_values || {};
      const keys = Array.from(new Set([...Object.keys(oldVals), ...Object.keys(newVals)]));

      let diffHtml = '';
      if (keys.length) {
        diffHtml = `
          <div>
            <h4>Change Tracking &amp; Data Masking (Old vs New)</h4>
            <table class="diff-table">
              <thead><tr><th>Field</th><th>Old Value</th><th>New Value</th></tr></thead>
              <tbody>
                ${keys
                  .map(
                    (k) => `
                  <tr>
                    <td><strong>${esc(k)}</strong></td>
                    <td class="diff-old">${renderValueWithMaskBadge(oldVals[k])}</td>
                    <td class="diff-new">${renderValueWithMaskBadge(newVals[k])}</td>
                  </tr>`
                  )
                  .join('')}
              </tbody>
            </table>
          </div>
        `;
      }

      let txHtml = '';
      if (row.transaction_ref) {
        txHtml = `
          <div class="panel-box">
            <h4>Transaction Tracking</h4>
            <div><strong>Ref:</strong> <code>${esc(row.transaction_ref)}</code> &nbsp;|&nbsp;
            <strong>Transition:</strong> <span class="badge badge-slate">${esc(row.previous_status)}</span> &rarr; <span class="badge badge-amber">${esc(row.new_status)}</span></div>
          </div>
        `;
      }

      let errHtml = '';
      if (row.exception_class) {
        errHtml = `
          <div class="panel-box" style="background:#fff1f2;border-color:#fecdd3;">
            <h4>Exception Tracking</h4>
            <div><strong>${esc(row.exception_class)}:</strong> ${esc(row.exception_message)}</div>
            <pre class="code-block" style="margin-top:8px;">${esc(row.stack_trace || '')}</pre>
          </div>
        `;
      }

      const body = document.getElementById('modal-body');
      body.innerHTML = `
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <span class="badge ${cat.cls}">${esc(cat.label)}</span>
          ${(row.tags || []).map((t) => `<span class="tag-pill">#${esc(t)}</span>`).join('')}
        </div>
        <div class="two-col-grid">
          <div class="panel-box">
            <h4>User Tracking</h4>
            <div><strong>User ID:</strong> ${esc(row.user_id || '-')}</div>
            <div><strong>Name:</strong> ${esc(row.user_name || '-')}</div>
            <div><strong>Role:</strong> ${esc(row.user_role || '-')}</div>
          </div>
          <div class="panel-box">
            <h4>Request Tracking</h4>
            <div><strong>IP Address:</strong> <code>${esc(row.ip_address || '-')}</code></div>
            <div><strong>Method &amp; URL:</strong> <code>${esc(row.http_method || '-')} ${esc(row.url || '-')}</code></div>
            <div><strong>Browser:</strong> ${esc(row.browser || '-')}</div>
            <div><strong>Request ID:</strong> <code>${esc(row.request_id || '-')}</code></div>
          </div>
        </div>
        ${txHtml}
        ${diffHtml}
        ${errHtml}
      `;

      document.getElementById('detail-modal').classList.remove('hidden');
    } catch (err) {
      toast('Failed to inspect record: ' + err.message);
    }
  }

  function renderFeatureNav() {
    const list = document.getElementById('feature-nav-list');
    list.innerHTML = FEATURES.map(
      (f) => `
      <button class="feature-nav-item ${f.id === activeFeatureId ? 'active' : ''}" data-fid="${f.id}">
        <span class="f-num">${f.num}</span>
        <div>
          <div class="f-name">${esc(f.name)}</div>
          <div class="f-sub">${esc(f.bm)}</div>
        </div>
      </button>
    `
    ).join('');

    list.querySelectorAll('.feature-nav-item').forEach((btn) => {
      btn.addEventListener('click', () => {
        activeFeatureId = btn.dataset.fid;
        renderFeatureNav();
        renderFeatureDetail();
      });
    });
  }

  function buildSimulatorHtml(f) {
    switch (f.simType) {
      case 'auto-audit':
      case 'change-tracking':
        return `
          <form id="sim-auto-form" class="sim-form">
            <div class="form-row">
              <label>Event
                <select name="event">
                  <option value="updated">updated (Update &amp; Diff)</option>
                  <option value="created">created (Insert)</option>
                  <option value="deleted">deleted (Delete)</option>
                </select>
              </label>
              <label>Module
                <input type="text" name="module" value="StaffProfile" />
              </label>
            </div>
            <div class="form-row">
              <label>Old Department <input type="text" name="old_dept" value="Operations" /></label>
              <label>New Department <input type="text" name="new_dept" value="Digital Engineering" /></label>
            </div>
            <div class="form-row">
              <label>Old Salary Grade <input type="text" name="old_grade" value="N41" /></label>
              <label>New Salary Grade <input type="text" name="new_grade" value="N44" /></label>
            </div>
            <label>Sensitive IC Number (auto-masked by DataMasker!)
              <input type="text" name="ic_number" value="940512-10-8834" />
            </label>
            <button type="submit" class="btn btn-primary">Run Live Auto Audit &amp; Save to DB</button>
          </form>
        `;
      case 'manual-audit':
        return `
          <form id="sim-manual-form" class="sim-form">
            <div class="form-row">
              <label>Module <input type="text" name="module" value="DocumentCompliance" /></label>
              <label>Event <input type="text" name="event" value="audit_certificate_downloaded" /></label>
            </div>
            <label>Note / Details <input type="text" name="note" value="Downloaded ISO-27001 evidence package" /></label>
            <label>Tags (comma separated) <input type="text" name="tags" value="compliance,manual-audit,iso27001" /></label>
            <button type="submit" class="btn btn-primary">Trigger Manual Audit Service</button>
          </form>
        `;
      case 'transaction':
        return `
          <form id="sim-tx-form" class="sim-form">
            <div class="form-row">
              <label>Transaction Ref <input type="text" name="ref" value="INV-2026-00912" /></label>
              <label>Amount (MYR) <input type="text" name="amount" value="4850.00" /></label>
            </div>
            <div class="form-row">
              <label>Previous Status
                <select name="prev">
                  <option value="PENDING">PENDING</option>
                  <option value="VERIFIED">VERIFIED</option>
                </select>
              </label>
              <label>New Status
                <select name="next">
                  <option value="APPROVED">APPROVED</option>
                  <option value="REJECTED">REJECTED</option>
                  <option value="SETTLED">SETTLED</option>
                </select>
              </label>
            </div>
            <button type="submit" class="btn btn-primary">Record Transaction Status Change</button>
          </form>
        `;
      case 'exception':
        return `
          <form id="sim-err-form" class="sim-form">
            <div class="form-row">
              <label>Module <input type="text" name="module" value="PaymentCallback" /></label>
              <label>Exception Class
                <select name="exception_type">
                  <option value="RuntimeException">RuntimeException</option>
                  <option value="InvalidArgumentException">InvalidArgumentException</option>
                  <option value="LogicException">LogicException</option>
                </select>
              </label>
            </div>
            <label>Error Message <input type="text" name="message" value="Bank settlement webhook signature mismatch for INV-2026-00912" /></label>
            <button type="submit" class="btn btn-primary" style="background:#e11d48;">Simulate &amp; Log Exception</button>
          </form>
        `;
      case 'masking':
        return `
          <form id="sim-mask-form" class="sim-form">
            <div class="form-row">
              <label>password (Full Mask) <input type="text" name="password" value="Rahsia2026!" /></label>
              <label>api_key (Full Mask) <input type="text" name="api_key" value="sk_live_99887766" /></label>
            </div>
            <div class="form-row">
              <label>ic_number (Partial Mask) <input type="text" name="ic_number" value="930115-14-5678" /></label>
              <label>card_number (Partial Mask) <input type="text" name="card_number" value="4532891022338844" /></label>
            </div>
            <label>normal_field (Unmasked) <input type="text" name="department" value="IT Architecture" /></label>
            <button type="submit" class="btn btn-primary">Preview DataMasker Output</button>
          </form>
        `;
      case 'user-tracking':
      case 'request-tracking':
        return `
          <div class="sim-form">
            <p class="muted">Every audit record automatically binds User Context (ID, Name, Role) and Request Context (IP, URL, Method, Browser, Request ID). Trigger any action to inspect live metadata:</p>
            <button type="button" id="btn-sim-context" class="btn btn-primary">Capture Live User &amp; Request Context Now</button>
          </div>
        `;
      case 'jump-viewer':
        return `<div class="sim-form"><p class="muted">Open the full Audit Viewer &amp; click <b>Inspect</b> on any row to present side-by-side Old vs New diffs.</p><button type="button" class="btn btn-primary" id="btn-go-viewer">Open Audit Viewer &rarr;</button></div>`;
      case 'jump-filter':
        return `<div class="sim-form"><p class="muted">Filter centralized logs across all systems by user, module, tag, category, and date range.</p><button type="button" class="btn btn-primary" id="btn-go-viewer">Open Search &amp; Filter &rarr;</button></div>`;
      case 'export':
        return `
          <div class="sim-form">
            <p class="muted">Download real compliance reports directly from the centralized SQLite store via <code>AuditExporter</code>:</p>
            <div style="display:flex;gap:10px;">
              <a class="btn btn-outline" href="/api/export?format=csv">Download CSV Report</a>
              <a class="btn btn-primary" href="/api/export?format=json">Download JSON Report</a>
            </div>
          </div>
        `;
      default:
        return '';
    }
  }

  function renderFeatureDetail() {
    const f = FEATURES.find((x) => x.id === activeFeatureId) || FEATURES[0];
    const panel = document.getElementById('feature-detail-panel');

    panel.innerHTML = `
      <div class="card-header">
        <div>
          <span class="badge badge-indigo">Feature ${f.num} of 11</span>
          <h2 style="margin-top:6px;">${esc(f.name)} — ${esc(f.bm)}</h2>
          <p class="muted">${esc(f.en)}</p>
        </div>
      </div>

      <div class="feature-section-grid">
        <div class="panel-box">
          <h4>Interactive Live Demo (Simulasi Langsung)</h4>
          ${buildSimulatorHtml(f)}
          <div id="sim-output" class="result-box hidden"></div>
        </div>

        <div class="panel-box">
          <h4>Laravel Package Usage Code</h4>
          <pre class="code-block"><code>${esc(f.code)}</code></pre>
        </div>
      </div>
    `;

    bindSimulatorHandlers();
  }

  function showSimOutput(title, payload) {
    const out = document.getElementById('sim-output');
    if (!out) return;
    out.classList.remove('hidden');
    out.innerHTML = `<strong>${esc(title)}</strong><pre>${esc(JSON.stringify(payload, null, 2))}</pre>`;
    loadStats();
  }

  function bindSimulatorHandlers() {
    const autoForm = document.getElementById('sim-auto-form');
    if (autoForm) {
      autoForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(autoForm);
        const res = await api('/api/simulate/auto-audit', {
          method: 'POST',
          body: JSON.stringify({
            system_code: 'HRMS',
            module: fd.get('module'),
            event: fd.get('event'),
            old_values: {
              department: fd.get('old_dept'),
              salary_grade: fd.get('old_grade'),
              ic_number: fd.get('ic_number'),
            },
            new_values: {
              department: fd.get('new_dept'),
              salary_grade: fd.get('new_grade'),
              ic_number: fd.get('ic_number'),
            },
            tags: ['auto-audit', 'hr', 'demo'],
          }),
        });
        toast('Auto Audit recorded to Centralized DB!');
        showSimOutput('Saved AuditRecord (with Change Tracking + Data Masking):', res.record);
      });
    }

    const manualForm = document.getElementById('sim-manual-form');
    if (manualForm) {
      manualForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(manualForm);
        const tags = String(fd.get('tags') || '').split(',').map((s) => s.trim()).filter(Boolean);
        const res = await api('/api/simulate/manual-audit', {
          method: 'POST',
          body: JSON.stringify({
            module: fd.get('module'),
            event: fd.get('event'),
            details: { note: fd.get('note') },
            tags,
          }),
        });
        toast('Manual Activity Log recorded!');
        showSimOutput('Saved Activity Log:', res.record);
      });
    }

    const txForm = document.getElementById('sim-tx-form');
    if (txForm) {
      txForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(txForm);
        const res = await api('/api/simulate/transaction', {
          method: 'POST',
          body: JSON.stringify({
            transaction_ref: fd.get('ref'),
            previous_status: fd.get('prev'),
            new_status: fd.get('next'),
            payload: { amount_myr: fd.get('amount'), channel: 'FPX' },
          }),
        });
        toast('Transaction status transition recorded!');
        showSimOutput('Saved Transaction History:', res.record);
      });
    }

    const errForm = document.getElementById('sim-err-form');
    if (errForm) {
      errForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(errForm);
        const res = await api('/api/simulate/exception', {
          method: 'POST',
          body: JSON.stringify({
            module: fd.get('module'),
            exception_type: fd.get('exception_type'),
            message: fd.get('message'),
          }),
        });
        toast('Exception logged to Error Logging!');
        showSimOutput('Saved Exception AuditRecord:', res.record);
      });
    }

    const maskForm = document.getElementById('sim-mask-form');
    if (maskForm) {
      maskForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(maskForm);
        const payload = Object.fromEntries(fd.entries());
        const res = await api('/api/mask-preview', {
          method: 'POST',
          body: JSON.stringify(payload),
        });
        toast('DataMasker preview generated!');
        showSimOutput('Raw vs Masked Output (DataMasker):', res);
      });
    }

    const ctxBtn = document.getElementById('btn-sim-context');
    if (ctxBtn) {
      ctxBtn.addEventListener('click', async () => {
        const res = await api('/api/simulate/manual-audit', {
          method: 'POST',
          body: JSON.stringify({
            module: 'ContextInspector',
            event: 'context_verified',
            details: { check: 'Live User & Request Tracking' },
            tags: ['user-tracking', 'request-tracking'],
          }),
        });
        toast('Captured User & Request context!');
        showSimOutput('Captured User & Request Metadata:', {
          user_id: res.record.user_id,
          user_name: res.record.user_name,
          user_role: res.record.user_role,
          ip_address: res.record.ip_address,
          url: res.record.url,
          http_method: res.record.http_method,
          browser: res.record.browser,
          request_id: res.record.request_id,
        });
      });
    }

    const goViewer = document.getElementById('btn-go-viewer');
    if (goViewer) {
      goViewer.addEventListener('click', () => switchTab('viewer'));
    }
  }

  // Global event listeners
  document.querySelectorAll('.nav-tab').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  });

  document.querySelectorAll('[data-jump]').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.jump));
  });

  document.querySelectorAll('.clickable-pillar').forEach((el) => {
    el.addEventListener('click', () => {
      activeFeatureId = el.dataset.feature;
      renderFeatureNav();
      renderFeatureDetail();
      switchTab('features');
    });
  });

  document.getElementById('btn-presentation-mode').addEventListener('click', () => {
    document.getElementById('presenter-banner').classList.toggle('hidden');
  });

  document.getElementById('btn-close-presenter').addEventListener('click', () => {
    document.getElementById('presenter-banner').classList.add('hidden');
  });

  document.querySelectorAll('.step-link').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.nav));
  });

  document.getElementById('btn-reset-demo').addEventListener('click', async () => {
    await api('/api/reset', { method: 'POST' });
    toast('Demo database reset with sample multi-system logs.');
    loadStats();
    loadLogs();
  });

  document.getElementById('filter-form').addEventListener('submit', (e) => {
    e.preventDefault();
    loadLogs();
  });

  document.getElementById('btn-clear-filters').addEventListener('click', () => {
    ['f-search', 'f-system', 'f-category', 'f-user', 'f-tag', 'f-date-from', 'f-date-to'].forEach((id) => {
      document.getElementById(id).value = '';
    });
    loadLogs();
  });

  document.getElementById('btn-export-csv').addEventListener('click', () => {
    const params = getFilterParams();
    params.set('format', 'csv');
    window.location.href = '/api/export?' + params.toString();
  });

  document.getElementById('btn-export-json').addEventListener('click', () => {
    const params = getFilterParams();
    params.set('format', 'json');
    window.location.href = '/api/export?' + params.toString();
  });

  document.getElementById('ingest-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    let payloadObj = {};
    try {
      payloadObj = JSON.parse(document.getElementById('ing-payload').value);
    } catch {
      toast('Invalid JSON payload!');
      return;
    }

    const res = await api('/api/ingest', {
      method: 'POST',
      body: JSON.stringify({
        system_code: document.getElementById('ing-system').value,
        category: document.getElementById('ing-category').value,
        module: document.getElementById('ing-module').value,
        event: document.getElementById('ing-event').value,
        user_id: 'EXT-API',
        user_name: document.getElementById('ing-user').value,
        user_role: 'External Service',
        transport_mode: document.getElementById('ing-transport').value,
        tags: ['multi-system', 'hybrid-ingest'],
        new_values: payloadObj,
      }),
    });

    const box = document.getElementById('ingest-result');
    box.classList.remove('hidden');
    box.innerHTML = `<strong>Ingested to Centralized DB (DataMasker applied):</strong><pre>${esc(JSON.stringify(res.record, null, 2))}</pre>`;
    toast('Multi-system payload ingested & masked!');
    loadStats();
  });

  document.getElementById('btn-close-modal').addEventListener('click', () => {
    document.getElementById('detail-modal').classList.add('hidden');
  });
  document.getElementById('modal-backdrop').addEventListener('click', () => {
    document.getElementById('detail-modal').classList.add('hidden');
  });

  // Initial boot
  renderFeatureNav();
  renderFeatureDetail();
  loadStats();
  loadLogs();
})();
