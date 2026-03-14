@php
  $moneyUsd = static function ($n) {
    if (!is_numeric($n)) {
      $n = 0;
    }

    return '$' . number_format((float) $n, 2);
  };
@endphp

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Cashflow Calendar</title>
  <style>
    :root{
      --bg:#0b1220;
      --text:#eaf0ff;
      --muted:#a9b7d6;
      --line:rgba(255,255,255,.10);
      --pill:rgba(255,255,255,.08);
    }
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
      color:var(--text);
      background:
        radial-gradient(1000px 600px at 10% -10%, rgba(102,163,255,.35), transparent 60%),
        radial-gradient(900px 600px at 90% -20%, rgba(251,113,133,.25), transparent 55%),
        radial-gradient(800px 500px at 50% 110%, rgba(52,211,153,.22), transparent 55%),
        var(--bg);
    }
    a{color:inherit}
    .wrap{max-width:1180px;margin:0 auto;padding:18px}
    .top{
      display:flex;align-items:center;justify-content:space-between;gap:12px;
      padding:14px 14px;
      background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
      border:1px solid var(--line);
      border-radius:18px;
      backdrop-filter: blur(10px);
      flex-wrap:wrap;
    }
    .title{display:flex;flex-direction:column;gap:4px;min-width:220px}
    .title h1{margin:0;font-size:18px;letter-spacing:.2px}
    .title .sub{font-size:12px;color:var(--muted)}
    .controls{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    .select{
      appearance:none;
      padding:10px 12px;
      border-radius:999px;
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--text);
      font-size:13px;
      outline:none;
    }
    .btn{
      text-decoration:none;
      padding:10px 12px;
      border-radius:999px;
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--text);
      font-size:13px;
      white-space:nowrap;
    }
    .btn:hover{border-color:rgba(102,163,255,.45)}
    .grid{
      margin-top:14px;
      display:grid;
      grid-template-columns: repeat(3, 1fr);
      gap:12px;
    }
    .card{
      background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
      border:1px solid var(--line);
      border-radius:18px;
      padding:16px;
      position:relative;
      overflow:hidden;
      min-height:96px;
    }
    .kpi-label{font-size:12px;color:var(--muted);margin-bottom:8px}
    .kpi-value{font-size:28px;font-weight:800;letter-spacing:.3px}
    .kpi-hint{font-size:12px;color:var(--muted);margin-top:6px}
    .section{
      margin-top:14px;
      background:linear-gradient(180deg, rgba(255,255,255,.05), rgba(255,255,255,.02));
      border:1px solid var(--line);
      border-radius:18px;
      padding:14px;
    }
    .section h2{
      margin:0 0 12px;
      font-size:14px;
      letter-spacing:.2px;
      display:flex;align-items:center;justify-content:space-between;gap:12px;
      flex-wrap:wrap;
    }
    .pill{
      display:inline-flex;align-items:center;gap:8px;
      padding:6px 10px;
      border-radius:999px;
      background:var(--pill);
      border:1px solid var(--line);
      color:var(--muted);
      font-size:12px;
      white-space:nowrap;
    }
    table{
      width:100%;
      border-collapse:separate;
      border-spacing:0;
      overflow:hidden;
      border-radius:14px;
      border:1px solid var(--line);
      background:rgba(0,0,0,.18);
    }
    th,td{padding:12px 12px;font-size:13px;border-bottom:1px solid var(--line);vertical-align:top}
    th{
      color:var(--muted);
      font-weight:700;
      text-align:left;
      background:rgba(255,255,255,.03);
      user-select:none;
      cursor:pointer;
      position:relative;
    }
    th.sortable:after{
      content:"⇅";
      position:absolute;right:10px;top:50%;
      transform:translateY(-50%);
      opacity:.55;
      font-size:12px;
    }
    th.sorted-asc:after{content:"↑"; opacity:.9;}
    th.sorted-desc:after{content:"↓"; opacity:.9;}
    tr:last-child td{border-bottom:none}
    .money{font-variant-numeric: tabular-nums}
    .badge{
      display:inline-block;
      padding:4px 10px;
      border-radius:999px;
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--muted);
      font-size:12px;
      white-space:nowrap;
    }

    tr.expandable { cursor: pointer; }
    tr.expandable:hover { background: rgba(255,255,255,.05); }

    .cell-flex{ display:flex;align-items:center;gap:10px; }
    .arrow{
      width:18px;height:18px;border-radius:999px;
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      display:inline-flex;align-items:center;justify-content:center;
      flex:0 0 auto;
      transition: transform .18s ease;
    }
    .arrow svg{width:12px;height:12px;opacity:.85}
    tr.expanded .arrow{ transform: rotate(90deg); }

    tr.details-row td{
      padding:0;
      background: rgba(0,0,0,.25);
    }
    .details-wrap{
      max-height:0;
      overflow:hidden;
      transition:max-height .28s ease;
      padding:0 12px;
    }
    tr.expanded + tr.details-row .details-wrap{ padding:12px; }

    .detail-grid{ display:grid; gap:8px; }
    .detail-scroll{
      max-height: 340px;
      overflow-y: auto;
      padding-right: 6px;
    }
    .detail-scroll::-webkit-scrollbar{ width: 10px; }
    .detail-scroll::-webkit-scrollbar-thumb{
      background: rgba(255,255,255,.12);
      border-radius: 999px;
      border: 2px solid rgba(0,0,0,.15);
    }

    .detail-item{
      display:flex;
      justify-content:space-between;
      gap:12px;
      padding:10px 12px;
      background: rgba(255,255,255,.05);
      border:1px solid var(--line);
      border-radius: 12px;
      font-size: 13px;
      align-items:flex-start;
    }

    .detail-left{ display:flex; flex-direction:column; gap:8px; min-width:0; }
    .detail-line{ display:flex; align-items:flex-start; gap:10px; flex-wrap:wrap; }
    .detail-label{
      display:inline-flex;
      padding:3px 8px;
      border-radius:999px;
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--muted);
      font-size:12px;
      line-height:1.2;
      white-space:nowrap;
    }
    .detail-value{ font-weight:700; letter-spacing:.2px; word-break:break-word; font-size: 10px; }

    .detail-meta{
      font-size:12px;
      color: var(--muted);
      display:flex;
      gap:10px;
      flex-wrap:wrap;
    }

    .detail-right{
      display:flex;
      flex-direction:column;
      align-items:flex-end;
      gap:8px;
      flex:0 0 auto;
    }

    .mini-btn{
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--text);
      padding:7px 10px;
      border-radius:999px;
      font-size:12px;
      cursor:pointer;
      white-space:nowrap;
    }
    .mini-btn:hover{border-color:rgba(102,163,255,.45)}
    .mini-btn:disabled{opacity:.55; cursor:not-allowed}

    .muted{color:var(--muted)}
    .error{
      margin-top:12px;
      padding:12px;
      border-radius:14px;
      border:1px solid rgba(251,113,133,.35);
      background: rgba(251,113,133,.10);
      color: #ffd0d8;
      font-size: 13px;
    }

    .table-scroll{
      width:100%;
      overflow:auto;
      -webkit-overflow-scrolling: touch;
      border-radius:14px;
    }
    .table-scroll table{min-width:720px}

    @media (max-width: 980px){
      .grid{grid-template-columns:1fr}
      .wrap{padding:14px}
      .table-scroll table{min-width:760px}
    }

    /* Modal */
    .modal-backdrop{
      position:fixed; inset:0;
      background: rgba(0,0,0,.55);
      display:none;
      align-items:center;
      justify-content:center;
      padding:18px;
      z-index:9999;
    }
    .modal{
      width:min(860px, 100%);
      max-height: min(80vh, 760px);
      overflow:auto;
      border-radius:18px;
      border:1px solid var(--line);
      background: linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
      backdrop-filter: blur(10px);
      padding:14px;
    }
    .modal-head{
      display:flex; align-items:flex-start; justify-content:space-between; gap:12px;
      margin-bottom:10px;
    }
    .modal-title{display:flex; flex-direction:column; gap:4px}
    .modal-title h3{margin:0; font-size:15px}
    .modal-title .sub{font-size:12px; color:var(--muted)}
    .modal-close{
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--text);
      padding:8px 10px;
      border-radius:999px;
      font-size:12px;
      cursor:pointer;
      white-space:nowrap;
    }
    .modal-close:hover{border-color:rgba(251,113,133,.45)}
    .inv-item{
      display:flex; justify-content:space-between; gap:12px;
      padding:10px 12px;
      border:1px solid var(--line);
      background: rgba(0,0,0,.18);
      border-radius: 12px;
      margin-top:8px;
    }
    .inv-left{display:flex; flex-direction:column; gap:6px}
    .inv-name{
        
        font-weight:800;
        font-size: 10px;
        
    }
    .inv-meta{font-size:12px; color:var(--muted); display:flex; gap:10px; flex-wrap:wrap}
    .inv-chip{
      display:inline-flex;
      padding:3px 8px;
      border-radius:999px;
      border:1px solid var(--line);
      background:rgba(255,255,255,.04);
      color:var(--muted);
      font-size:10px;
      white-space:nowrap;
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="top">
      <div class="title">
        <h1>Cashflow Calendar</h1>
        <div class="sub">
          Location: {{ $location->location_id }}
          • Currency: USD
          • Updated: {{ $updatedAt }}
        </div>
      </div>

      <div class="controls">
        <form method="get" style="margin:0;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
          <select class="select" name="year" onchange="this.form.submit()">
            @foreach ($years as $y)
              <option value="{{ (int)$y }}" @selected((int)$y === (int)$year)>{{ (int)$y }}</option>
            @endforeach
          </select>
        </form>

        <a class="btn" href="{{ $exportUrl }}">Download CSV</a>
      </div>
    </div>

    <div class="grid">
      <div class="card">
        <div class="kpi-label">Next 30 Days (Projected) — {{ (int)$year }}</div>
        <div class="kpi-value money">{{ $moneyUsd($sum30) }}</div>
        <div class="kpi-hint">Active projected payments due within 30 days</div>
      </div>
      <div class="card">
        <div class="kpi-label">Next 60 Days (Projected) — {{ (int)$year }}</div>
        <div class="kpi-value money">{{ $moneyUsd($sum60) }}</div>
        <div class="kpi-hint">Active projected payments due within 60 days</div>
      </div>
      <div class="card">
        <div class="kpi-label">Next 90 Days (Projected) — {{ (int)$year }}</div>
        <div class="kpi-value money">{{ $moneyUsd($sum90) }}</div>
        <div class="kpi-hint">Active projected payments due within 90 days</div>
      </div>
    </div>

    <div class="section">
      <h2>
        Projection ({{ (int)$year }})
        <span class="pill"></span>
      </h2>

      <div class="table-scroll">
        <table id="forecastTable" data-sort-default="0">
          <thead>
            <tr>
              <th class="sortable">Month</th>
              <th class="sortable">Total</th>
              <th class="sortable">Recurring</th>
              <th class="sortable">Project</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($monthsWindow as $index => $m)
              @php
                $monthKey = $m['key'];
                $monthProjected = $projectedByMonth[$monthKey] ?? [];
                $scrollClass = (count($monthProjected) > 5) ? 'detail-scroll' : '';
              @endphp

              <tr class="expandable" data-target="details-{{ $index }}">
                <td>
                  <div class="cell-flex">
                    <span class="arrow" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span class="badge">{{ $m['label'] }}</span>
                  </div>
                </td>
                <td class="money">{{ $moneyUsd($m['total']) }}</td>
                <td class="money">{{ $moneyUsd($m['recurring']) }}</td>
                <td class="money">{{ $moneyUsd($m['project']) }}</td>
              </tr>

              <tr id="details-{{ $index }}" class="details-row">
                <td colspan="4">
                  <div class="details-wrap">
                    <div class="detail-grid {{ $scrollClass }}">
                      @if (count($monthProjected) === 0)
                        <div class="muted">No active projected payment records for this month.</div>
                      @else
                        @foreach ($monthProjected as $rec)
                          @php
                            $p = $rec['properties'] ?? [];
                            $oppId = (string)($p['opportunity_id'] ?? '');
                            $oppInfo = $oppId ? ($oppCache[$oppId] ?? null) : null;

                            $contactName = trim((string)($oppInfo['contact_name'] ?? ''));
                            $contactId   = trim((string)($oppInfo['contact_id'] ?? ''));
                            $oppName     = trim((string)($oppInfo['opportunity_name'] ?? ''));

                            $revType = strtolower(trim((string)($p['revenue_type'] ?? '')));
                            $amtVal  = is_numeric($p['amount'] ?? null) ? (float)$p['amount'] : 0.0;

                            $displayContact = $contactName ?: 'Unknown Contact';
                            $displayOpp = $oppName ?: ($oppId ?: 'Unknown Opportunity');
                            $displayType = $revType ?: 'unknown';
                          @endphp

                          <div class="detail-item">
                            <div class="detail-left">
                              <div class="detail-line">
                                <span class="detail-label">Contact Name</span>
                                <span class="detail-value">{{ $displayContact }}</span>
                              </div>

                              <div class="detail-line">
                                <span class="detail-label">Opportunity Name</span>
                                <span class="detail-value">{{ $displayOpp }}</span>
                              </div>

                              <div class="detail-line">
                                <span class="detail-label">Type</span>
                                <span class="detail-value">{{ $displayType }}</span>
                              </div>

                              <div class="detail-line">
                                <span class="detail-label">Opportunity ID</span>
                                <span class="detail-value">{{ $oppId ?: '—' }}</span>
                              </div>
                            </div>

                            <div class="detail-right">
                              <div class="money">{{ $moneyUsd($amtVal) }}</div>

                              <button
                                type="button"
                                class="mini-btn"
                                onclick="openInvoicesModal(event, {
                                  contactId: @js($contactId),
                                  contactName: @js($displayContact),
                                  opportunityId: @js($oppId),
                                  opportunityName: @js($displayOpp)
                                })"
                                {{ $contactId ? '' : 'disabled' }}
                                title="{{ $contactId ? 'Show invoices for this contact' : 'No contactId available for this opportunity' }}"
                              >
                                Invoices
                              </button>
                            </div>
                          </div>
                        @endforeach
                      @endif
                    </div>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Invoices Modal -->
  <div id="modalBackdrop" class="modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
      <div class="modal-head">
        <div class="modal-title">
          <h3 id="modalTitle">Invoices</h3>
          <div class="sub" id="modalSub">—</div>
        </div>
        <button class="modal-close" type="button" onclick="closeModal()">Close</button>
      </div>
      <div id="modalBody" class="muted">Loading…</div>
    </div>
  </div>

  <script>
    // --- same JS from V1, but AJAX URL changed ---
    const AJAX_URL = @js($ajaxUrl);

    function setDetailsHeight(detailsRow, open) {
      const wrap = detailsRow.querySelector(".details-wrap");
      if (!wrap) return;
      wrap.style.maxHeight = open ? wrap.scrollHeight + "px" : "0px";
    }
    function collapseAllInTable(tableEl) {
      tableEl.querySelectorAll("tr.expandable").forEach(tr => {
        tr.classList.remove("expanded");
        const targetId = tr.dataset.target;
        const details = document.getElementById(targetId);
        if (details) setDetailsHeight(details, false);
      });
    }

    document.querySelectorAll("tr.expandable").forEach(row => {
      row.addEventListener("click", function() {
        const target = document.getElementById(this.dataset.target);
        if (!target) return;

        const isOpen = this.classList.contains("expanded");
        const table = this.closest("table");

        if (table) {
          table.querySelectorAll("tr.expandable.expanded").forEach(other => {
            if (other === this) return;
            other.classList.remove("expanded");
            const tid = other.dataset.target;
            const det = document.getElementById(tid);
            if (det) setDetailsHeight(det, false);
          });
        }

        this.classList.toggle("expanded", !isOpen);
        setDetailsHeight(target, !isOpen);
      });
    });

    function getCellValue(tr, idx) {
      const td = tr.children[idx];
      if (!td) return "";
      return td.innerText.trim();
    }
    function parseSortable(val) {
      const money = val.replace(/[^0-9.\-]/g, "");
      if (money !== "" && !isNaN(money)) return parseFloat(money);
      return val.toLowerCase();
    }
    function sortTable(table, colIndex, direction) {
      const tbody = table.tBodies[0];
      const rows = Array.from(tbody.querySelectorAll("tr"));

      const pairs = [];
      for (let i=0; i<rows.length; i++) {
        const r = rows[i];
        if (r.classList.contains("details-row")) continue;
        const next = rows[i+1];
        const details = next && next.classList.contains("details-row") ? next : null;
        pairs.push([r, details]);
      }

      pairs.sort((a,b) => {
        const av = parseSortable(getCellValue(a[0], colIndex));
        const bv = parseSortable(getCellValue(b[0], colIndex));
        if (typeof av === "number" && typeof bv === "number") return av - bv;
        if (av < bv) return -1;
        if (av > bv) return 1;
        return 0;
      });

      if (direction === "desc") pairs.reverse();

      collapseAllInTable(table);
      tbody.innerHTML = "";
      pairs.forEach(([main, details]) => {
        tbody.appendChild(main);
        if (details) tbody.appendChild(details);
      });
    }
    function initSortableTables() {
      document.querySelectorAll("table").forEach(table => {
        const ths = table.querySelectorAll("thead th.sortable");
        if (!ths.length) return;

        ths.forEach((th, idx) => {
          th.addEventListener("click", () => {
            ths.forEach(x => { x.classList.remove("sorted-asc","sorted-desc"); });

            const current = th.dataset.sortDir || "";
            const nextDir = current === "asc" ? "desc" : "asc";
            th.dataset.sortDir = nextDir;

            th.classList.add(nextDir === "asc" ? "sorted-asc" : "sorted-desc");
            sortTable(table, idx, nextDir);
          });
        });
      });
    }
    initSortableTables();

    const modalBackdrop = document.getElementById("modalBackdrop");
    const modalTitle = document.getElementById("modalTitle");
    const modalSub = document.getElementById("modalSub");
    const modalBody = document.getElementById("modalBody");

    function closeModal() {
      modalBackdrop.style.display = "none";
      modalBackdrop.setAttribute("aria-hidden", "true");
      modalBody.innerHTML = "";
    }
    modalBackdrop.addEventListener("click", (e) => {
      if (e.target === modalBackdrop) closeModal();
    });

    async function openInvoicesModal(evt, ctx) {
      evt.stopPropagation();
      modalBackdrop.style.display = "flex";
      modalBackdrop.setAttribute("aria-hidden", "false");
      modalTitle.textContent = "Invoices";
      modalBody.innerHTML = `<div class="muted">Loading…</div>`;

      try {
        const url = new URL(AJAX_URL, window.location.origin);

// Add extra params WITHOUT breaking the existing signature param
url.searchParams.set("contactId", ctx.contactId || "");
url.searchParams.set("opportunityId", ctx.opportunityId || "");
url.searchParams.set("opportunityName", ctx.opportunityName || "");
url.searchParams.set("contactName", ctx.contactName || "");

const res = await fetch(url.toString(), {
  headers: { "Accept": "application/json" }
});
        const data = await res.json();

        if (!data.ok) {
          const attempts = Array.isArray(data.attempts) ? data.attempts.slice(-8) : [];
          modalBody.innerHTML = `
            <div class="error">
              <div><strong>Invoice fetch failed</strong></div>
              <div style="margin-top:6px;">${escapeHtml(data.error || "Unknown error")}</div>
              <div class="muted" style="margin-top:8px;">Source base: ${escapeHtml(data.source_url || "n/a")}</div>
              ${attempts.length ? `
                <div class="muted" style="margin-top:10px;"><strong>Recent Attempts</strong></div>
                <div class="muted" style="margin-top:6px;">
                  ${attempts.map(a => `
                    <div style="margin-top:6px;">
                      <div>Mode: ${escapeHtml(a.mode)} • Query: ${escapeHtml(a.query)} • HTTP: ${escapeHtml(a.http)}</div>
                      <div>URL: ${escapeHtml(a.url)}</div>
                      <div>Snippet: ${escapeHtml(a.snippet || "")}</div>
                    </div>
                  `).join("")}
                </div>
              ` : ""}
            </div>
          `;
          return;
        }

        const invoices = Array.isArray(data.invoices) ? data.invoices : [];
        if (!invoices.length) {
          modalBody.innerHTML = `<div class="muted">No invoices found.</div>`;
          return;
        }

        modalBody.innerHTML = `<div id="invList"></div>`;
        const list = document.getElementById("invList");

        invoices.slice(0, 200).forEach(inv => {
          const invId = String(inv.invoiceId || inv._id || inv.id || inv.altId || "").trim();
          const title = invId ? `Invoice ID: ${invId}` : "Invoice ID: (missing)";

          const amtRaw = (inv.total ?? inv.amountDue ?? inv.amountPaid ?? 0);
          const amtNum = Number(amtRaw);

          const status = String(inv.status || "unknown").trim();

          const el = document.createElement("div");
          el.className = "inv-item";
          el.innerHTML = `
            <div class="inv-left">
              <div class="inv-name">${escapeHtml(title)}</div>
              <div class="inv-meta">
                <span class="inv-chip">Amount: ${escapeHtml(formatMoney(isFinite(amtNum) ? amtNum : 0))}</span>
                <span class="inv-chip">Status: ${escapeHtml(status)}</span>
              </div>
            </div>
          `;
          list.appendChild(el);
        });

        if (invoices.length > 200) {
          const note = document.createElement("div");
          note.className = "muted";
          note.style.marginTop = "10px";
          note.textContent = "Showing first 200 invoices to keep the UI fast.";
          list.appendChild(note);
        }

      } catch (err) {
        modalBody.innerHTML = `
          <div class="error">
            <div><strong>Invoice fetch failed</strong></div>
            <div style="margin-top:6px;">${escapeHtml(String(err))}</div>
          </div>
        `;
      }
    }

    function escapeHtml(str) {
      return String(str).replace(/[&<>"']/g, s => ({
        "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"
      }[s]));
    }

    function formatMoney(val) {
      const n = Number(val);
      if (!isFinite(n)) return "$0.00";
      return "$" + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }
  </script>
</body>
</html>
