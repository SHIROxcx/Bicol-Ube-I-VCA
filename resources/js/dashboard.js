// Ported from the prototype. The data comes from the database. Constraint scores and costing scenarios
// are saved on the server; every other change made on screen lasts only until the page is reloaded,
// because the rest of the data belongs to the Google Sheet.
const data = JSON.parse(document.getElementById('vca-data').dataset.json);

// Rejects with the server's message so the caller can show it.
async function post(url, body) {
  const response = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
    body: JSON.stringify(body)
  });
  if (!response.ok) {
    const error = await response.json().catch(() => ({}));
    throw new Error(error.message || `Not saved (error ${response.status}).`);
  }
  return response.json();
}
const currentOffice = data.office;
let activeCategoryFilter = 'ALL';

// Every ${value} inside html`...` is escaped; nested html`...` and arrays of them pass through.
class Html {
  constructor(text) { this.text = text; }
  toString() { return this.text; }
}
const ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
const escape = (value) => Array.isArray(value) ? value.map(escape).join('')
  : value instanceof Html ? value.text
  : String(value ?? '').replace(/[&<>"']/g, (c) => ESCAPES[c]);
const html = (strings, ...values) => new Html(strings.reduce((out, s, i) => out + s + (i < values.length ? escape(values[i]) : ''), ''));
const safeUrl = (url) => (/^https?:\/\//i.test(url || '') ? url : '#');

// ---------- 2. CURRENT DATA ----------
const { vcaSections, productFormNodes, constraintsList, strategicGoals, masterRecords, referenceLibrary,
  twgCalendarEvents, cropCalendarEvents, activityLog, priorityIds } = data;
let visionStatement = data.visionStatement;
let selectedProductNodeId = productFormNodes[0]?.id;

// ---------- 3. SESSION & POP-UP WINDOWS ----------
function logout() { document.getElementById('logout-form').submit(); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
function openQuickAddModal() { document.getElementById('quick-add-modal').classList.remove('hidden'); }
function openRefModal() { document.getElementById('ref-modal').classList.remove('hidden'); }

// ---------- 4. NAVIGATION & RESPONSIVE SIDEBAR ----------
const TAB_META = {
  overview: { crumb: 'Overview', title: 'Executive Overview & TWG Command Center' },
  sections: { crumb: 'I-VCA Sections', title: 'PRDP Scale-Up I-VCA Chapter Progress (1–11)' },
  'product-forms': { crumb: 'Product Forms & Maps', title: 'Ube Product Forms Mind Map & Spatial Map Plug-Ins' },
  costing: { crumb: 'Costing & RFP', title: 'Cost & Return and Relative Financial Position (RFP)' },
  masterlist: { crumb: 'Masterlist', title: 'Reconciled Buyers, Producers & Leads Directory' },
  profiles: { crumb: 'Player Profiles', title: 'Priority Value Chain Actor Profiles' },
  constraints: { crumb: 'Constraints & Ranking', title: 'Constraints & Opportunities Linking & Ranking Matrix' },
  vision: { crumb: 'Vision & Goals', title: `Competitiveness Vision & ${data.targetYear} Strategic Goals Generator` },
  references: { crumb: 'References', title: 'Evidence Register & Policy Reference Library' },
  calendar: { crumb: 'Calendar', title: 'TWG Workplan & Bicol Ube Planting/Harvest Calendar' }
};

function switchTab(tabKey) {
  document.querySelectorAll('.tab-panel').forEach(el => el.classList.add('hidden'));
  const target = document.getElementById(`tab-${tabKey}`);
  if (target) target.classList.remove('hidden');

  document.querySelectorAll('.nav-btn').forEach(btn => {
    const isActive = btn.dataset.tab === tabKey;
    btn.className = `nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition ${
      isActive
        ? 'bg-ube-700 text-white shadow-sm'
        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
    }`;
  });

  document.getElementById('current-tab-crumb').textContent = TAB_META[tabKey].crumb;
  document.getElementById('page-title').textContent = TAB_META[tabKey].title;
  closeMobileMenu();
}

document.querySelectorAll('.nav-btn').forEach(btn => {
  btn.addEventListener('click', () => switchTab(btn.dataset.tab));
});

const sidebar = document.getElementById('sidebar');
const backdrop = document.getElementById('sidebar-backdrop');
document.getElementById('mobile-menu-btn').addEventListener('click', () => {
  sidebar.classList.toggle('-translate-x-full');
  backdrop.classList.toggle('hidden');
});
backdrop.addEventListener('click', closeMobileMenu);
function closeMobileMenu() {
  sidebar.classList.add('-translate-x-full');
  backdrop.classList.add('hidden');
}

// ---------- 5. RENDER FUNCTIONS ----------
function renderAll() {
  renderOverviewKPIs();
  renderSections();
  renderProductFormsMindMap();
  calculateCosting();
  renderMasterlist();
  renderProfiles();
  renderConstraints();
  renderVisionAndGoals();
  renderReferences();
  renderCalendar();
  renderActivityLog();
}

function renderOverviewKPIs() {
  const avgPct = vcaSections.length ? Math.round(vcaSections.reduce((sum, s) => sum + s.pct, 0) / vcaSections.length) : 0;
  const count = (type) => masterRecords.filter(r => r.type === type).length;
  document.getElementById('kpi-vca-pct').textContent = `${avgPct}%`;
  document.getElementById('kpi-total-entries').textContent = masterRecords.length;
  document.getElementById('kpi-entry-types').textContent = `${count('Buyer')} Buyers • ${count('Producer')} Nov Profiles • ${count('Earlier Lead')} Earlier Leads`;
  document.getElementById('nav-masterlist-count').textContent = masterRecords.length;
}

function renderActivityLog() {
  const ul = document.getElementById('activity-log-list');
  ul.innerHTML = activityLog.map(item => html`
    <li class="flex items-start gap-2.5 pb-2 border-b border-slate-100 last:border-0">
      <span class="px-1.5 py-0.5 rounded bg-ube-100 text-ube-800 font-bold text-[10px] shrink-0 mt-0.5">${item.office}</span>
      <div>
        <p class="text-slate-700 leading-snug">${item.msg}</p>
        <p class="text-[10px] text-slate-400 mt-0.5">${item.time}</p>
      </div>
    </li>
  `).join('');
}

function renderSections() {
  const grid = document.getElementById('sections-grid');
  const badgeClass = (status) => {
    if (status === 'Validated') return 'bg-emerald-600 text-white';
    if (status === 'Draft Ready') return 'bg-emerald-100 text-emerald-800';
    if (status === 'In Progress') return 'bg-blue-100 text-blue-800';
    return 'bg-slate-100 text-slate-700';
  };

  grid.innerHTML = vcaSections.map(s => html`
    <div class="rounded-2xl border border-slate-200 p-4 bg-slate-50/50 hover:bg-white hover:border-ube-300 transition flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between gap-2">
          <span class="text-[11px] font-bold uppercase tracking-wider text-ube-700">${s.num}</span>
          <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ${badgeClass(s.status)}">${s.status}</span>
        </div>
        <h4 class="text-sm font-bold text-slate-900 mt-1">${s.title}</h4>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">${s.note}</p>
      </div>
      <div class="mt-4 pt-3 border-t border-slate-200/70">
        <div class="flex items-center justify-between text-[11px] mb-1.5">
          <span class="text-slate-500">Lead: <strong class="text-slate-700">${s.lead}</strong></span>
          <span class="font-bold text-ube-700">${s.pct}%</span>
        </div>
        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden mb-3">
          <div class="h-full bg-ube-600 rounded-full transition-all" style="width:${s.pct}%"></div>
        </div>
        <div class="flex gap-2">
          <a href="${safeUrl(s.docUrl || 'https://docs.google.com/document/u/0/')}" target="_blank" rel="noopener noreferrer" class="flex-1 py-1.5 px-2.5 rounded-xl bg-blue-50 border border-blue-200 hover:bg-blue-100 text-xs font-semibold text-blue-700 text-center transition">
            📄 Google Doc ↗
          </a>
          <button data-click="openSectionModal" data-arg="${s.id}" class="flex-1 py-1.5 px-2.5 rounded-xl bg-white border border-slate-300 hover:border-ube-500 hover:text-ube-700 text-xs font-semibold text-slate-700 transition">
            Update / Link
          </button>
        </div>
      </div>
    </div>
  `).join('');
}

// ---------- 5B. PRODUCT FORMS MIND MAP & MAP PLUG-IN ----------
function renderProductFormsMindMap() {
  const tiers = {
    fresh: document.getElementById('mindmap-tier-fresh'),
    semi: document.getElementById('mindmap-tier-semi'),
    processed: document.getElementById('mindmap-tier-processed')
  };
  Object.values(tiers).forEach(el => { if (el) el.innerHTML = ''; });

  productFormNodes.forEach(node => {
    const isSelected = node.id === selectedProductNodeId;
    const card = document.createElement('button');
    card.type = 'button';
    card.onclick = () => selectProductNode(node.id);
    card.className = `w-full text-left p-3 rounded-2xl border transition shadow-sm ${
      isSelected
        ? 'bg-ube-700 text-white border-ube-800 ring-2 ring-ube-300'
        : 'bg-white hover:bg-ube-50/70 border-slate-200 hover:border-ube-300 text-slate-800'
    }`;
    card.innerHTML = html`
      <div class="flex items-center justify-between gap-2 mb-1">
        <span class="text-xl leading-none">${node.icon}</span>
        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded ${isSelected ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'}">${node.id}</span>
      </div>
      <p class="text-xs font-bold leading-snug">${node.title}</p>
      <p class="text-[10px] mt-1 ${isSelected ? 'text-ube-100' : 'text-ube-700'} font-semibold">↳ ${node.connector}</p>
      <p class="text-[10px] mt-0.5 ${isSelected ? 'text-white/80' : 'text-slate-500'} line-clamp-2">${node.desc}</p>
    `;
    if (tiers[node.tier]) tiers[node.tier].appendChild(card);
  });

  populateNodeEditor();
}

function selectProductNode(id) {
  selectedProductNodeId = id;
  renderProductFormsMindMap();
}

function populateNodeEditor() {
  const node = productFormNodes.find(n => n.id === selectedProductNodeId) || productFormNodes[0];
  if (!node) return;
  selectedProductNodeId = node.id;
  document.getElementById('ne-id').value = node.id;
  document.getElementById('ne-id-badge').textContent = node.id;
  document.getElementById('ne-icon').value = node.icon;
  document.getElementById('ne-tier').value = node.tier;
  document.getElementById('ne-title').value = node.title;
  document.getElementById('ne-connector').value = node.connector;
  document.getElementById('ne-parent').value = node.parent;
  document.getElementById('ne-desc').value = node.desc;
}

document.getElementById('node-editor-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const id = document.getElementById('ne-id').value;
  const node = productFormNodes.find(n => n.id === id);
  if (node) {
    node.icon = document.getElementById('ne-icon').value;
    node.tier = document.getElementById('ne-tier').value;
    node.title = document.getElementById('ne-title').value.trim();
    node.connector = document.getElementById('ne-connector').value.trim();
    node.parent = document.getElementById('ne-parent').value.trim();
    node.desc = document.getElementById('ne-desc').value.trim();
    addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Updated product form node ${node.id} (${node.title}).`);
    renderProductFormsMindMap();
    showToast(`Saved ${node.title} in Mind Map.`, 'success');
  }
});

function addNewProductNode() {
  const newId = `PF-${String(productFormNodes.length + 1).padStart(2, '0')}`;
  productFormNodes.push({
    id: newId,
    tier: 'processed',
    icon: '📦',
    title: 'New Ube Product Form',
    parent: 'Fresh Whole Ube',
    connector: 'Processing step',
    desc: 'Describe buyer specifications, conversion rate, and market channel.'
  });
  selectedProductNodeId = newId;
  renderProductFormsMindMap();
  showToast(`Added ${newId}. Edit details in the right panel.`, 'info');
}

function deleteSelectedProductNode() {
  if (productFormNodes.length <= 1) {
    showToast('At least one product form node must remain.', 'error');
    return;
  }
  const idx = productFormNodes.findIndex(n => n.id === selectedProductNodeId);
  if (idx > -1) {
    const removed = productFormNodes.splice(idx, 1)[0];
    selectedProductNodeId = productFormNodes[0].id;
    addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Removed product form node ${removed.id}.`);
    renderProductFormsMindMap();
    showToast(`Removed ${removed.title}.`, 'info');
  }
}

function saveMapPluginUrls() {
  const cUrl = document.getElementById('map-url-commodity').value.trim() || 'https://gemini.google.com/';
  const crvaUrl = document.getElementById('map-url-crva').value.trim() || 'https://gemini.google.com/';
  document.getElementById('open-map-commodity-link').href = cUrl;
  document.getElementById('launch-commodity-map-btn').href = cUrl;
  document.getElementById('open-map-crva-link').href = crvaUrl;
  addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', 'Updated Gemini Map Generator Canvas plug-in URLs.');
  showToast('Map Generator Canvas URLs saved and linked.', 'success');
}

// ---------- 5C. CONSTRAINTS & OPPORTUNITIES RANKING ----------
function renderConstraints() {
  const tbody = document.getElementById('constraints-tbody');
  const tierBadge = (t) => {
    if (t === 'Immediate') return 'bg-rose-100 text-rose-800';
    if (t === 'Enabling') return 'bg-blue-100 text-blue-800';
    return 'bg-amber-100 text-amber-800';
  };

  // Compute ranks based on total score
  const scored = constraintsList.map(c => ({ ...c, total: c.market + c.income + c.resilience + c.feasibility }));
  const sortedTotals = [...scored].sort((a, b) => b.total - a.total);

  tbody.innerHTML = scored.map(c => {
    const rank = sortedTotals.findIndex(x => x.total === c.total) + 1;
    return html`
      <tr class="hover:bg-slate-50/80 transition">
        <td class="py-3 px-2 text-center">
          <span class="inline-flex items-center justify-center w-7 h-7 rounded-full font-extrabold text-xs ${rank <= 3 ? 'bg-ube-700 text-white' : 'bg-slate-100 text-slate-700'}">#${rank}</span>
        </td>
        <td class="py-3 px-2">
          <span class="font-mono font-bold text-ube-700">${c.id}</span>
          <p class="text-[10px] text-slate-500 mt-0.5">${c.segment}</p>
        </td>
        <td class="py-3 px-2 max-w-xs">
          <p class="font-bold text-slate-900 leading-snug">${c.constraint}</p>
          <p class="text-[11px] text-emerald-700 mt-0.5">→ ${c.opportunity}</p>
        </td>
        ${['market', 'income', 'resilience', 'feasibility'].map(field => html`
          <td class="py-3 px-1 text-center">
            <input type="number" min="1" max="5" value="${c[field]}" ${data.can.score ? '' : 'disabled'} aria-label="${c.id} ${field}" data-change="updateConstraintScore" data-id="${c.id}" data-field="${field}" class="w-12 text-center rounded-lg border border-slate-300 py-1 font-mono font-bold text-slate-800 focus:border-ube-600 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500" />
          </td>
        `)}
        <td class="py-3 px-2 text-center font-mono font-extrabold text-sm text-ube-800">${c.total}</td>
        <td class="py-3 px-2">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${tierBadge(c.tier)}">${c.tier}</span>
          <p class="text-[10px] text-slate-500 mt-1">${c.lead}</p>
        </td>
      </tr>
    `;
  }).join('');
}

function updateConstraintScore(id, field, val) {
  const item = constraintsList.find(c => c.id === id);
  if (!item) return;
  const before = item[field];
  item[field] = Math.min(5, Math.max(1, Number(val) || 1));
  renderConstraints();
  if (item.local) return; // a row added on screen is not in the sheet, so there is nothing to save it against
  post(data.urls.score, { constraint: id, criterion: field, score: item[field] }).catch((error) => {
    item[field] = before;
    renderConstraints();
    showToast(error.message, 'error');
  });
}

function sortConstraintsByScore() {
  constraintsList.sort((a, b) => (b.market + b.income + b.resilience + b.feasibility) - (a.market + a.income + a.resilience + a.feasibility));
  renderConstraints();
  showToast('Constraints ranked from highest to lowest composite score.', 'info');
}

function openConstraintModal() { document.getElementById('constraint-modal').classList.remove('hidden'); }
document.getElementById('constraint-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const newId = `C${constraintsList.length + 1}`;
  constraintsList.push({
    id: newId,
    segment: document.getElementById('co-segment').value,
    constraint: document.getElementById('co-constraint').value.trim(),
    opportunity: document.getElementById('co-opportunity').value.trim(),
    market: 4, income: 4, resilience: 4, feasibility: 4, local: true,
    tier: document.getElementById('co-tier').value,
    lead: document.getElementById('co-lead').value.trim()
  });
  addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Added ${newId} to Constraints & Opportunities Matrix.`);
  e.target.reset();
  closeModal('constraint-modal');
  renderConstraints();
  showToast(`Added ${newId} to C&O Matrix.`, 'success');
});

// ---------- 5D. COMPETITIVENESS VISION & STRATEGIC GOALS ----------
function renderVisionAndGoals() {
  document.getElementById('vision-preview-text').textContent = `“${visionStatement}”`;
  document.getElementById('vision-editor').value = visionStatement;

  document.getElementById('goals-tbody').innerHTML = strategicGoals.map(g => html`
    <tr class="hover:bg-slate-50/80 transition">
      <td class="py-3 px-3"><span class="px-2 py-0.5 rounded-lg bg-ube-100 text-ube-800 font-semibold text-[11px]">${g.pillar}</span></td>
      <td class="py-3 px-3 font-bold text-slate-900">${g.indicator}</td>
      <td class="py-3 px-3 text-right font-mono text-slate-600">${g.base}</td>
      <td class="py-3 px-3 text-right font-mono font-extrabold text-emerald-700">${g.target}</td>
      <td class="py-3 px-3 text-slate-600">${g.unit}</td>
      <td class="py-3 px-3 text-slate-700 font-medium">${g.lead}</td>
      <td class="py-3 px-3 text-center">
        <button data-click="deleteGoal" data-arg="${g.id}" class="text-rose-600 hover:text-rose-800 font-semibold text-[11px]">Remove</button>
      </td>
    </tr>
  `).join('');
}

function saveVisionText() {
  const txt = document.getElementById('vision-editor').value.trim();
  if (!txt) return;
  visionStatement = txt;
  addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Updated ${data.targetYear} Competitiveness Vision statement.`);
  renderVisionAndGoals();
  showToast('Competitiveness Vision updated.', 'success');
}

function openGoalModal() { document.getElementById('goal-modal').classList.remove('hidden'); }
document.getElementById('goal-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const newId = `G${strategicGoals.length + 1}`;
  strategicGoals.push({
    id: newId,
    pillar: document.getElementById('gl-pillar').value,
    indicator: document.getElementById('gl-indicator').value.trim(),
    base: document.getElementById('gl-base').value.trim(),
    target: document.getElementById('gl-target').value.trim(),
    unit: document.getElementById('gl-unit').value.trim(),
    lead: document.getElementById('gl-lead').value.trim()
  });
  addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Added Strategic Goal Indicator (${newId}).`);
  e.target.reset();
  closeModal('goal-modal');
  renderVisionAndGoals();
  showToast('Strategic Goal Indicator added.', 'success');
});

function deleteGoal(id) {
  const idx = strategicGoals.findIndex(g => g.id === id);
  if (idx > -1) {
    strategicGoals.splice(idx, 1);
    renderVisionAndGoals();
    showToast('Indicator removed.', 'info');
  }
}

function copyVisionAndGoals() {
  const lines = [
    `BICOL UBE INDUSTRY COMPETITIVENESS VISION (${data.targetYear})`,
    visionStatement,
    '',
    `STRATEGIC GOALS & INDICATORS (${data.baselineYear} BASELINE -> ${data.targetYear} TARGET):`,
    ...strategicGoals.map(g => `- [${g.pillar}] ${g.indicator}: ${g.base} -> ${g.target} (${g.unit}) | Lead: ${g.lead}`)
  ].join('\n');

  const ta = document.createElement('textarea');
  ta.value = lines;
  document.body.appendChild(ta);
  ta.select();
  document.execCommand('copy');
  document.body.removeChild(ta);
  showToast('Vision & Strategic Goals copied to clipboard.', 'success');
}

// ---------- 6. COSTING & RFP ENGINE ----------
function calculateCosting() {
  const setts = Number(document.getElementById('cost-setts').value) || 0;
  const stakes = Number(document.getElementById('cost-stakes').value) || 0;
  const inputs = Number(document.getElementById('cost-inputs').value) || 0;
  const labor = Number(document.getElementById('cost-labor').value) || 0;
  const postharvest = Number(document.getElementById('cost-postharvest').value) || 0;
  let grossYield = Number(document.getElementById('cost-yield').value) || 1;
  const lossPct = Number(document.getElementById('cost-loss-pct').value) || 0;
  let farmPrice = Number(document.getElementById('cost-price').value) || 0;

  const stress = document.getElementById('stress-test-toggle').checked;
  if (stress) {
    grossYield = grossYield * 0.8;
    farmPrice = farmPrice * 0.8;
  }

  const totalFarmCost = setts + stakes + inputs + labor + postharvest;
  const saleableKg = Math.max(1, Math.round(grossYield * (1 - lossPct / 100)));
  const unitFarmCost = totalFarmCost / saleableKg;
  const grossRev = saleableKg * farmPrice;
  const netIncome = grossRev - totalFarmCost;
  const rac = totalFarmCost > 0 ? (netIncome / totalFarmCost) * 100 : 0;

  document.getElementById('out-saleable').textContent = `${saleableKg.toLocaleString()} kg`;
  document.getElementById('out-breakeven').textContent = `₱${unitFarmCost.toFixed(2)}/kg`;
  const netEl = document.getElementById('out-net-income');
  netEl.textContent = `₱${Math.round(netIncome).toLocaleString()}`;
  netEl.className = `text-xl font-extrabold mt-1 ${netIncome >= 0 ? 'text-emerald-700' : 'text-rose-600'}`;
  const racEl = document.getElementById('out-rac');
  racEl.textContent = `${rac.toFixed(1)}%`;
  racEl.className = `text-xl font-extrabold mt-1 ${rac >= 0 ? 'text-emerald-700' : 'text-rose-600'}`;

  // RFP Calculation (Per kg Fresh-Tuber Equivalent)
  const consAdded = Number(document.getElementById('rfp-cons-cost').value) || 0;
  const consPrice = Number(document.getElementById('rfp-cons-price').value) || 0;
  const procAdded = Number(document.getElementById('rfp-proc-cost').value) || 0;
  const procPrice = Number(document.getElementById('rfp-proc-price').value) || 0;

  const farmProfit = farmPrice - unitFarmCost;
  const consProfit = consPrice - (farmPrice + consAdded);
  const procProfit = procPrice - (consPrice + procAdded);
  const totalProfit = farmProfit + consProfit + procProfit;

  const farmMargin = farmPrice;
  const consMargin = consPrice - farmPrice;
  const procMargin = procPrice - consPrice;
  const totalMargin = procPrice || 1;

  const pct = (val, tot) => tot > 0 ? ((val / tot) * 100).toFixed(1) : '0.0';

  const rows = [
    { name: 'Farmer (Grower)', added: unitFarmCost, sell: farmPrice, prof: farmProfit, pShare: pct(farmProfit, totalProfit), mShare: pct(farmMargin, totalMargin) },
    { name: 'Consolidator / FCA', added: consAdded, sell: consPrice, prof: consProfit, pShare: pct(consProfit, totalProfit), mShare: pct(consMargin, totalMargin) },
    { name: 'Processor (FTE)', added: procAdded, sell: procPrice, prof: procProfit, pShare: pct(procProfit, totalProfit), mShare: pct(procMargin, totalMargin) }
  ];

  document.getElementById('rfp-tbody').innerHTML = rows.map(r => html`
    <tr>
      <td class="py-2.5 pr-2 font-sans font-semibold text-slate-800">${r.name}</td>
      <td class="py-2.5 px-2 text-right">₱${r.added.toFixed(2)}</td>
      <td class="py-2.5 px-2 text-right">₱${r.sell.toFixed(2)}</td>
      <td class="py-2.5 px-2 text-right font-bold ${r.prof >= 0 ? 'text-emerald-700' : 'text-rose-600'}">₱${r.prof.toFixed(2)}</td>
      <td class="py-2.5 px-2 text-right font-bold text-ube-700">${r.pShare}%</td>
      <td class="py-2.5 pl-2 text-right">${r.mShare}%</td>
    </tr>
  `).join('') + `
    <tr class="bg-slate-50 font-bold text-slate-900">
      <td class="py-2.5 pr-2 font-sans">Chain Total (Reconciled)</td>
      <td class="py-2.5 px-2 text-right">₱${(unitFarmCost + consAdded + procAdded).toFixed(2)}</td>
      <td class="py-2.5 px-2 text-right">₱${procPrice.toFixed(2)}</td>
      <td class="py-2.5 px-2 text-right">₱${totalProfit.toFixed(2)}</td>
      <td class="py-2.5 px-2 text-right">100.0%</td>
      <td class="py-2.5 pl-2 text-right">100.0%</td>
    </tr>
  `;

  // Profit Distribution Bar
  const fW = Math.max(0, parseFloat(rows[0].pShare));
  const cW = Math.max(0, parseFloat(rows[1].pShare));
  const pW = Math.max(0, parseFloat(rows[2].pShare));
  document.getElementById('rfp-bar').innerHTML = `
    <div class="bg-emerald-600 flex items-center justify-center transition-all" style="width:${fW}%">${fW >= 12 ? fW + '%' : ''}</div>
    <div class="bg-blue-600 flex items-center justify-center transition-all" style="width:${cW}%">${cW >= 12 ? cW + '%' : ''}</div>
    <div class="bg-ube-600 flex items-center justify-center transition-all" style="width:${pW}%">${pW >= 12 ? pW + '%' : ''}</div>
  `;
}

document.querySelectorAll('.cost-input, #stress-test-toggle').forEach(el => {
  el.addEventListener('input', calculateCosting);
  el.addEventListener('change', calculateCosting);
});

function resetCostDefaults() {
  document.getElementById('cost-setts').value = 65000;
  document.getElementById('cost-stakes').value = 35000;
  document.getElementById('cost-inputs').value = 24000;
  document.getElementById('cost-labor').value = 78000;
  document.getElementById('cost-postharvest').value = 18000;
  document.getElementById('cost-yield').value = 10000;
  document.getElementById('cost-loss-pct').value = 20;
  document.getElementById('cost-price').value = 65;
  document.getElementById('rfp-cons-cost').value = 12;
  document.getElementById('rfp-cons-price').value = 95;
  document.getElementById('rfp-proc-cost').value = 48;
  document.getElementById('rfp-proc-price').value = 185;
  document.getElementById('stress-test-toggle').checked = false;
  calculateCosting();
  showToast('Costing parameters reset to baseline.', 'info');
}

const COST_FIELDS = { setts: 'cost-setts', stakes: 'cost-stakes', inputs: 'cost-inputs', labor: 'cost-labor', postharvest: 'cost-postharvest',
  gross_yield_kg: 'cost-yield', loss_pct: 'cost-loss-pct', farmgate_price: 'cost-price',
  cons_added: 'rfp-cons-cost', cons_price: 'rfp-cons-price', proc_added: 'rfp-proc-cost', proc_price: 'rfp-proc-price' };

function saveCostScenario() {
  const be = document.getElementById('out-breakeven').textContent;
  const ni = document.getElementById('out-net-income').textContent;
  // Blank stays blank, so the server rejects it instead of saving a zero nobody typed.
  const inputs = Object.fromEntries(Object.entries(COST_FIELDS).map(([key, id]) => [key, document.getElementById(id).value]));
  post(data.urls.scenario, { inputs, stress: document.getElementById('stress-test-toggle').checked })
    .then(() => {
      addLog(currentOffice.id.toUpperCase(), `Saved costing scenario (Break-even: ${be}, Farm Net Income: ${ni}).`);
      showToast('Cost & Return scenario saved to the TWG workspace.', 'success');
    })
    .catch((error) => showToast(error.message, 'error'));
}

// ---------- 7. MASTERLIST FILTERING & RENDERING ----------
function renderMasterlist() {
  const prov = document.getElementById('province-filter').value;
  const q = document.getElementById('master-search').value.toLowerCase().trim();

  const filtered = masterRecords.filter(r => {
    const matchCat = activeCategoryFilter === 'ALL' || r.type === activeCategoryFilter;
    const matchProv = prov === 'ALL' || r.province === prov;
    const matchQ = !q || [r.id, r.org, r.contact, r.location, r.variety, r.note].some(f => f.toLowerCase().includes(q));
    return matchCat && matchProv && matchQ;
  });

  const stageBadge = (st) => {
    if (st === 'Sample Tested' || st === 'Field Verified') return 'bg-emerald-100 text-emerald-800';
    if (st === 'Discussion Held') return 'bg-ube-100 text-ube-800';
    if (st.includes('Projected')) return 'bg-blue-100 text-blue-800';
    return 'bg-amber-100 text-amber-800';
  };

  document.getElementById('masterlist-tbody').innerHTML = filtered.length ? filtered.map(r => html`
    <tr class="hover:bg-slate-50/80 transition">
      <td class="py-3 px-3 font-mono font-bold text-ube-700">${r.id}</td>
      <td class="py-3 px-3"><span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">${r.type}</span></td>
      <td class="py-3 px-3">
        <p class="font-bold text-slate-900">${r.org}</p>
        <p class="text-slate-500">${r.contact}</p>
      </td>
      <td class="py-3 px-3">
        <p class="font-semibold text-slate-800">${r.province}</p>
        <p class="text-slate-500">${r.location}</p>
      </td>
      <td class="py-3 px-3 text-slate-700">${r.variety}</td>
      <td class="py-3 px-3 font-mono text-slate-800">${r.vol}</td>
      <td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ${stageBadge(r.stage)}">${r.stage}</span></td>
      <td class="py-3 px-3 text-slate-500 max-w-xs">${r.note}</td>
    </tr>
  `).join('') : `<tr><td colspan="8" class="py-8 text-center text-slate-400">No matching records found.</td></tr>`;

  document.getElementById('masterlist-count').textContent = `Showing ${filtered.length} representative records from the 78-entry reconciled master directory.`;
}

document.querySelectorAll('.cat-filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    activeCategoryFilter = btn.dataset.cat;
    document.querySelectorAll('.cat-filter-btn').forEach(b => {
      b.className = b === btn
        ? 'cat-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-ube-700 text-white transition'
        : 'cat-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition';
    });
    renderMasterlist();
  });
});
document.getElementById('province-filter').addEventListener('change', renderMasterlist);
document.getElementById('master-search').addEventListener('input', renderMasterlist);

// ---------- 8. PLAYER PROFILES ----------
function renderProfiles() {
  const players = masterRecords.filter(r => priorityIds.includes(r.id) || r.stage === 'Field Verified' || r.stage === 'Sample Tested');

  document.getElementById('profiles-grid').innerHTML = players.map(p => html`
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between hover:border-ube-300 transition">
      <div>
        <div class="flex items-center justify-between gap-2 mb-2">
          <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-lg bg-ube-100 text-ube-800">${p.id} • ${p.type}</span>
          <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">${p.stage}</span>
        </div>
        <h4 class="text-sm font-bold text-slate-900">${p.org}</h4>
        <p class="text-xs text-slate-500 mt-0.5">${p.contact} • ${p.location}</p>
        <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
          <div class="flex justify-between"><span class="text-slate-500">Variety/Spec:</span><span class="font-semibold text-slate-800 text-right">${p.variety}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Scale/Volume:</span><span class="font-mono font-semibold text-ube-700 text-right">${p.vol}</span></div>
        </div>
        <p class="mt-3 text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100">${p.note}</p>
      </div>
      <div class="mt-4 pt-2 flex justify-end items-center gap-4">
        <a href="${data.urls.actor.replace('RECORD', encodeURIComponent(p.id))}" class="text-xs font-semibold text-slate-600 hover:text-ube-900">Open record →</a>
        <button data-click="markVerified" data-arg="${p.id}" class="text-xs font-semibold text-ube-700 hover:text-ube-900">✓ Mark KII Verified</button>
      </div>
    </div>
  `).join('');
}

function markVerified(id) {
  const rec = masterRecords.find(r => r.id === id);
  if (rec) {
    rec.stage = 'Field Verified';
    addLog(currentOffice.id.toUpperCase(), `Marked ${rec.id} (${rec.org}) as Field Verified.`);
    renderAll();
    showToast(`${rec.id} updated to Field Verified.`, 'success');
  }
}

// ---------- 9. REFERENCES & CALENDAR ----------
function renderReferences() {
  document.getElementById('references-list').innerHTML = referenceLibrary.map(r => html`
    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 hover:bg-white hover:border-ube-300 transition flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between gap-2 mb-1.5">
          <span class="font-mono text-[11px] font-bold text-ube-700">${r.id}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-ube-100 text-ube-800">${r.cat}</span>
        </div>
        <a href="${safeUrl(r.url)}" target="_blank" rel="noopener noreferrer" class="text-sm font-bold text-slate-900 hover:text-ube-700 hover:underline inline-flex items-center gap-1">
          ${r.title} <span class="text-xs text-ube-600">↗</span>
        </a>
        <p class="text-xs text-slate-600 mt-1 leading-relaxed">${r.desc}</p>
      </div>
      <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between">
        <span class="text-[10px] font-mono text-slate-400 truncate max-w-[70%]">${r.url || 'Internal file'}</span>
        <a href="${safeUrl(r.url)}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-ube-700 hover:underline shrink-0">Open Source ↗</a>
      </div>
    </div>
  `).join('');
}

function buildGCalLink(title, details, isoDate, isoEnd) {
  const start = isoDate || '20261126';
  const params = new URLSearchParams({
    action: 'TEMPLATE',
    text: `[Bicol Ube VCA] ${title}`,
    details: details,
    dates: `${start}/${isoEnd || start}`
  });
  return `https://calendar.google.com/calendar/render?${params.toString()}`;
}

function renderCalendar() {
  document.getElementById('twg-calendar-list').innerHTML = twgCalendarEvents.map(ev => html`
    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-white transition flex flex-col gap-1.5">
      <div class="flex items-center justify-between gap-2">
        <span class="font-mono text-[11px] font-extrabold text-ube-800 bg-ube-50 border border-ube-200 px-2 py-0.5 rounded-md">${ev.date}</span>
        <a href="${buildGCalLink(ev.title, ev.lead, ev.iso, ev.isoEnd)}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-blue-600 hover:underline">+ Google Cal ↗</a>
      </div>
      <h4 class="text-xs font-bold text-slate-900">${ev.title}</h4>
      <p class="text-[11px] text-slate-600">${ev.lead}</p>
    </div>
  `).join('');

  document.getElementById('crop-calendar-list').innerHTML = cropCalendarEvents.map(c => html`
    <div class="p-3.5 rounded-xl border border-emerald-200/70 bg-emerald-50/30 hover:bg-white transition flex flex-col gap-1.5">
      <div class="flex items-center justify-between gap-2">
        <span class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-md">Harvest: ${c.harvest}</span>
        <a href="${buildGCalLink('Ube Harvest: ' + c.cluster, 'Variety: ' + c.variety + ' | Vol: ' + c.vol, c.iso || '20270215', c.isoEnd)}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-blue-600 hover:underline">+ Google Cal ↗</a>
      </div>
      <h4 class="text-xs font-bold text-slate-900">${c.cluster}</h4>
      <div class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-slate-600">
        <span>Variety: <strong>${c.variety}</strong></span>
        <span>Planting: <strong>${c.planting}</strong></span>
        <span>Est: <strong class="text-ube-700">${c.vol}</strong></span>
      </div>
    </div>
  `).join('');
}

document.getElementById('gcal-workspace-url').addEventListener('input', (e) => {
  document.getElementById('gcal-open-btn').href = e.target.value.trim() || 'https://calendar.google.com/';
});

document.getElementById('twg-activity-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const title = document.getElementById('twg-ev-title').value.trim();
  twgCalendarEvents.push({
    date: document.getElementById('twg-ev-date').value.trim(),
    iso: '20270115',
    title,
    lead: document.getElementById('twg-ev-lead').value.trim(),
    status: 'Scheduled'
  });
  addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Added TWG activity: ${title}`);
  e.target.reset();
  renderCalendar();
  showToast('TWG activity added to calendar.', 'success');
});

document.getElementById('crop-calendar-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const cluster = document.getElementById('crop-cluster').value.trim();
  cropCalendarEvents.push({
    cluster,
    variety: document.getElementById('crop-variety').value.trim() || 'Kinampay',
    planting: document.getElementById('crop-plant').value.trim(),
    harvest: document.getElementById('crop-harvest').value.trim(),
    vol: document.getElementById('crop-vol').value.trim(),
    status: 'Logged'
  });
  addLog(currentOffice ? currentOffice.id.toUpperCase() : 'TWG', `Added crop window: ${cluster}`);
  e.target.reset();
  renderCalendar();
  showToast('Planting & harvest window added.', 'success');
});

function openSectionModal(id) {
  const sec = vcaSections.find(s => s.id === id);
  if (!sec) return;
  document.getElementById('sm-id').value = sec.id;
  document.getElementById('sm-title').textContent = `Update ${sec.num}`;
  document.getElementById('sm-status').value = sec.status;
  document.getElementById('sm-pct').value = sec.pct;
  document.getElementById('sm-pct-label').textContent = `${sec.pct}%`;
  document.getElementById('sm-doc-url').value = sec.docUrl || 'https://docs.google.com/document/u/0/';
  document.getElementById('sm-note').value = sec.note;
  document.getElementById('section-modal').classList.remove('hidden');
}
document.getElementById('sm-pct').addEventListener('input', (e) => {
  document.getElementById('sm-pct-label').textContent = `${e.target.value}%`;
});
document.getElementById('section-update-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const sec = vcaSections.find(s => s.id === document.getElementById('sm-id').value);
  if (sec) {
    sec.status = document.getElementById('sm-status').value;
    sec.pct = Number(document.getElementById('sm-pct').value);
    sec.docUrl = document.getElementById('sm-doc-url').value.trim() || 'https://docs.google.com/document/u/0/';
    sec.note = document.getElementById('sm-note').value.trim();
    addLog(currentOffice.id.toUpperCase(), `Updated ${sec.num} to ${sec.status} (${sec.pct}%).`);
    renderAll();
    closeModal('section-modal');
    showToast(`${sec.num} updated.`, 'success');
  }
});

document.getElementById('quick-add-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const type = document.getElementById('qa-type').value;
  const prefix = type === 'Buyer' ? 'B' : type === 'Producer' ? 'P' : 'E';
  const next = Math.max(0, ...masterRecords.filter(r => r.id.startsWith(prefix)).map(r => Number(r.id.slice(1)) || 0)) + 1;
  const newId = `${prefix}${String(next).padStart(3, '0')}`;
  const org = document.getElementById('qa-org').value.trim();

  masterRecords.unshift({
    id: newId,
    type,
    org,
    contact: document.getElementById('qa-contact').value.trim(),
    province: document.getElementById('qa-province').value,
    location: document.getElementById('qa-province').value,
    variety: document.getElementById('qa-variety').value.trim() || 'Kinampay',
    vol: document.getElementById('qa-vol').value.trim() || 'To verify',
    stage: document.getElementById('qa-stage').value,
    note: document.getElementById('qa-note').value.trim() || `Logged by ${currentOffice.name}.`
  });

  addLog(currentOffice.id.toUpperCase(), `Added ${newId} (${org}) to Masterlist.`);
  e.target.reset();
  closeModal('quick-add-modal');
  renderAll();
  showToast(`Added ${newId} (${org}) to database.`, 'success');
});

document.getElementById('ref-form').addEventListener('submit', (e) => {
  e.preventDefault();
  const title = document.getElementById('ref-title').value.trim();
  referenceLibrary.unshift({
    id: `REF-${referenceLibrary.length + 1}`,
    cat: document.getElementById('ref-cat').value,
    title,
    url: document.getElementById('ref-url').value.trim(),
    desc: document.getElementById('ref-desc').value.trim()
  });
  addLog(currentOffice.id.toUpperCase(), `Added reference: ${title}`);
  e.target.reset();
  closeModal('ref-modal');
  renderReferences();
  showToast('Reference added to Evidence Register.', 'success');
});

// ---------- 11. UTILITIES (AUDIT LOG, TOAST, JSON EXPORT) ----------
function addLog(officeCode, msg) {
  const now = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  activityLog.unshift({ time: `Today, ${now}`, office: officeCode, msg });
  renderActivityLog();
}

function showToast(message, type = 'info') {
  const container = document.getElementById('toast-container');
  const colors = {
    success: 'bg-emerald-700 text-white',
    info: 'bg-slate-800 text-white',
    error: 'bg-rose-700 text-white'
  };
  const el = document.createElement('div');
  el.className = `pointer-events-auto px-4 py-3 rounded-xl shadow-lg text-xs font-semibold flex items-center justify-between gap-3 ${colors[type] || colors.info}`;
  el.appendChild(document.createElement('span')).textContent = message;
  container.appendChild(el);
  setTimeout(() => el.remove(), 3200);
}

// ---------- BOOT ----------
// Buttons name their action in data attributes: the security policy forbids inline handlers.
const actions = { logout, closeModal, openQuickAddModal, openRefModal, openSectionModal, openConstraintModal, openGoalModal,
  addNewProductNode, deleteSelectedProductNode, saveMapPluginUrls, resetCostDefaults, saveCostScenario,
  sortConstraintsByScore, saveVisionText, copyVisionAndGoals, deleteGoal, markVerified };
document.addEventListener('click', (e) => {
  const el = e.target.closest('[data-click]');
  if (el) actions[el.dataset.click](el.dataset.arg);
});
document.addEventListener('change', (e) => {
  const el = e.target.closest('[data-change="updateConstraintScore"]');
  if (el) updateConstraintScore(el.dataset.id, el.dataset.field, el.value);
});

document.getElementById('sidebar-office-name').textContent = currentOffice.name;
document.getElementById('sidebar-office-lead').textContent = currentOffice.lead;
document.getElementById('sidebar-role-badge').textContent = currentOffice.role;
document.getElementById('mobile-office-label').textContent = `${currentOffice.name} (${currentOffice.role})`;
switchTab('overview');
if (data.justSignedIn) {
  addLog(currentOffice.id.toUpperCase(), `Signed in to TWG Internal Database (${currentOffice.user}).`);
  showToast(`Signed in as ${currentOffice.name}`, 'success');
}
renderAll();
