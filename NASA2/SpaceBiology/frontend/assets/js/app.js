// app.js — Frontend logic for dashboard: search, results, details, bookmarks, charts

const API = '../api';

const state = {
  page: 1,
  per_page: 10,
  lastQuery: {},
  currentPublication: null,
  charts: { year: null, keyword: null },
  osdr: { page: 1, per_page: 10, q: '' },
  prefs: { lang: 'en', level: 'general' }
};

function qs(sel) { return document.querySelector(sel); }
function qsa(sel) { return Array.from(document.querySelectorAll(sel)); }
function escapeHtml(s) { const d = document.createElement('div'); d.innerText = s; return d.innerHTML; }

async function fetchJSON(url, options = {}) {
  const res = await fetch(url, { credentials: 'include', ...options });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || 'Request failed');
  return data;
}

// Make authentication optional: allow dashboard access without forcing login
async function ensureAuth() {
  try {
    const me = await fetchJSON(API + '/auth.php?action=me');
    // If not logged in, proceed anonymously (no redirect)
    if (!me.user) return;
  } catch (e) {
    // If auth check fails, continue as guest
    return;
  }
}

function bindThemeToggle() {
  const btn = qs('#toggleTheme');
  const cur = localStorage.getItem('theme') || 'light';
  // Force light mode on first visit (no saved preference)
  if (cur === 'dark') document.body.classList.add('dark');
  btn.addEventListener('click', () => {
    document.body.classList.toggle('dark');
    localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
  });
}

function bindLangAndLevel() {
  const langSel = qs('#langSelect');
  const lvlSel = qs('#levelSelect');
  // Load from localStorage fallback
  const savedLang = localStorage.getItem('lang');
  const savedLevel = localStorage.getItem('level');
  if (savedLang) langSel.value = savedLang;
  if (savedLevel) lvlSel.value = savedLevel;
  state.prefs.lang = langSel.value;
  state.prefs.level = lvlSel.value;

  langSel.addEventListener('change', async () => {
    state.prefs.lang = langSel.value;
    localStorage.setItem('lang', state.prefs.lang);
    await loadI18n(state.prefs.lang);
    try { await savePreferences(); } catch(e) { /* ignore if guest */ }
  });
  lvlSel.addEventListener('change', async () => {
    state.prefs.level = lvlSel.value;
    localStorage.setItem('level', state.prefs.level);
    applyLevelUX();
    try { await savePreferences(); } catch(e) { /* ignore if guest */ }
  });
}

function applyLevelUX(){
  // Simple UX tweaks based on level (can be expanded)
  const isStudent = state.prefs.level === 'student';
  // Example: show fewer inputs for Student
  qsa('#searchForm input[name="author"], #searchForm input[name="keyword"]').forEach(el=>{
    el.parentElement.style.display = isStudent ? '' : '';
  });
}

async function savePreferences(){
  // Persist if authenticated
  try {
    await fetchJSON(API + '/preferences.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ lang: state.prefs.lang, theme: document.body.classList.contains('dark') ? 'dark' : 'light' })
    });
  } catch(e) { /* ignore for guests */ }
}

async function logout() {
  try { await fetchJSON(API + '/auth.php?action=logout'); } catch (e) {}
  window.location.href = './index.html';
}

function buildQuery() {
  const form = qs('#searchForm');
  const fd = new FormData(form);
  const q = Object.fromEntries(fd.entries());
  q.page = state.page;
  q.per_page = q.per_page || state.per_page;
  state.lastQuery = q;
  return q;
}

function toQS(obj) {
  const p = new URLSearchParams();
  Object.keys(obj).forEach(k => { if (obj[k] !== '' && obj[k] != null) p.set(k, obj[k]); });
  return p.toString();
}

async function search() {
  const q = buildQuery();
  const url = API + '/search.php?' + toQS(q);
  const data = await fetchJSON(url);
  renderResults(data);
  updateExportLink();
  updateCharts(data.results);
}

function renderResults(data) {
  qs('#totalCount').textContent = data.total;
  qs('#pageNum').textContent = data.page;
  const container = qs('#results');
  container.innerHTML = '';
  data.results.forEach(r => {
    const item = document.createElement('div');
    item.className = 'list-group-item';
    item.innerHTML = `
      <div class="d-flex w-100 justify-content-between">
        <h6 class="mb-1 list-group-item-title">${escapeHtml(r.title)}</h6>
        <small>${r.year}</small>
      </div>
      <div class="mb-1 abstract-snippet">${escapeHtml(r.abstract_snippet || '')}</div>
      <small class="text-muted">${escapeHtml(r.authors || '')}</small>
      <div class="mt-2 d-flex gap-2">
        <button class="btn btn-sm btn-outline-primary" data-action="view" data-id="${r.id}">View</button>
        <button class="btn btn-sm btn-outline-success" data-action="bookmark" data-id="${r.id}">Bookmark</button>
      </div>
    `;
    container.appendChild(item);
  });
}

function updateExportLink() {
  const link = qs('#exportLink');
  link.href = API + '/export.php?' + toQS(state.lastQuery);
}

async function openDetails(id) {
  const data = await fetchJSON(API + '/get_publication.php?id=' + encodeURIComponent(id));
  state.currentPublication = data.publication;
  qs('#detailTitle').textContent = data.publication.title;
  qs('#detailMeta').textContent = `${data.publication.authors} • ${data.publication.year}`;
  qs('#detailAbstract').innerHTML = escapeHtml(data.publication.abstract || '');
  qs('#detailResults').innerHTML = escapeHtml(data.publication.section_results || '');
  qs('#detailConclusion').innerHTML = escapeHtml(data.publication.section_conclusion || '');
  const rel = qs('#relatedList');
  rel.innerHTML = '';
  data.related.forEach(x => {
    const li = document.createElement('li');
    li.innerHTML = `<a href="#" data-related-id="${x.id}">${escapeHtml(x.title)} (${x.year})</a>`;
    rel.appendChild(li);
  });
  // build graph from related
  buildRelatedGraph([data.publication, ...data.related]);
  const modal = new bootstrap.Modal(qs('#detailsModal'));
  modal.show();
}

async function summarize(mode) {
  if (!state.currentPublication) return;
  const id = state.currentPublication.id;
  const url = API + '/summary.php?mode=' + encodeURIComponent(mode) + '&id=' + encodeURIComponent(id);
  const data = await fetchJSON(url);
  qs('#summaryOutput').textContent = data.summary;
}

async function addBookmark(pubId) {
  const payload = { publication_id: pubId };
  const res = await fetch(API + '/bookmark.php', {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Failed to bookmark');
  await loadBookmarks();
}

async function removeBookmark(pubId) {
  const url = API + '/bookmark.php?publication_id=' + encodeURIComponent(pubId);
  const res = await fetch(url, { method: 'DELETE', credentials: 'include' });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Failed to remove');
  await loadBookmarks();
}

async function loadBookmarks() {
  try {
    const data = await fetchJSON(API + '/bookmark.php');
    const box = qs('#bookmarkList');
    box.innerHTML = '';
    if (!data.bookmarks.length) {
      box.innerHTML = '<div class="text-muted">No bookmarks yet.</div>';
      return;
    }
    data.bookmarks.forEach(b => {
      const row = document.createElement('div');
      row.className = 'd-flex justify-content-between align-items-center border-bottom py-2';
      row.innerHTML = `
        <div>
          <div class="fw-semibold">${escapeHtml(b.title)}</div>
          <div class="small text-muted">${escapeHtml(b.authors)} • ${b.year}</div>
        </div>
        <div>
          <button class="btn btn-sm btn-outline-primary me-2" data-action="view" data-id="${b.publication_id}">View</button>
          <button class="btn btn-sm btn-outline-danger" data-action="unbookmark" data-id="${b.publication_id}">Remove</button>
        </div>
      `;
      box.appendChild(row);
    });
  } catch (e) {
    // ignore silently for now
  }
}

function updateCharts(results) {
  // Publications per year
  const perYear = {};
  const keywordFreq = {};
  results.forEach(r => {
    perYear[r.year] = (perYear[r.year] || 0) + 1;
    (r.keywords || '').split(/[,;|]/).map(x => x.trim().toLowerCase()).filter(Boolean).forEach(k => {
      keywordFreq[k] = (keywordFreq[k] || 0) + 1;
    });
  });
  const yearCtx = qs('#yearChart');
  const kwCtx = qs('#keywordChart');
  const yLabels = Object.keys(perYear).sort();
  const yData = yLabels.map(k => perYear[k]);
  const topKw = Object.entries(keywordFreq).sort((a,b)=>b[1]-a[1]).slice(0,10);
  const kLabels = topKw.map(x=>x[0]);
  const kData = topKw.map(x=>x[1]);

  if (state.charts.year) state.charts.year.destroy();
  state.charts.year = new Chart(yearCtx, {
    type: 'bar',
    data: { labels: yLabels, datasets: [{ label: 'Publications', data: yData, backgroundColor: '#0d6efd' }] },
    options: { scales: { y: { beginAtZero: true } } }
  });

  if (state.charts.keyword) state.charts.keyword.destroy();
  state.charts.keyword = new Chart(kwCtx, {
    type: 'bar',
    data: { labels: kLabels, datasets: [{ label: 'Keywords', data: kData, backgroundColor: '#6c757d' }] },
    options: { indexAxis: 'y', scales: { x: { beginAtZero: true } } }
  });
}

function initEvents() {
  qs('#logoutBtn').addEventListener('click', logout);
  qs('#searchForm').addEventListener('submit', (e) => {
    e.preventDefault();
    state.page = 1;
    search().catch(err => alert(err.message));
  });
  qs('#prevPage').addEventListener('click', () => {
    if (state.page > 1) { state.page--; search().catch(console.error); }
  });
  qs('#nextPage').addEventListener('click', () => {
    state.page++; search().catch(console.error);
  });

  qs('#results').addEventListener('click', (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;
    const action = btn.dataset.action;
    const id = btn.dataset.id;
    if (action === 'view') openDetails(id).catch(err => alert(err.message));
    if (action === 'bookmark') addBookmark(id).catch(err => alert(err.message));
  });

  qs('#bookmarkList').addEventListener('click', (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;
    const action = btn.dataset.action;
    const id = btn.dataset.id;
    if (action === 'view') openDetails(id).catch(err => alert(err.message));
    if (action === 'unbookmark') removeBookmark(id).catch(err => alert(err.message));
  });

  qs('#relatedList').addEventListener('click', (e) => {
    const a = e.target.closest('a[data-related-id]');
    if (!a) return;
    e.preventDefault();
    openDetails(a.dataset.relatedId).catch(console.error);
  });

  qs('#summaryShort').addEventListener('click', () => summarize('short').catch(err => alert(err.message)));
  qs('#summaryDetailed').addEventListener('click', () => summarize('detailed').catch(err => alert(err.message)));
}

window.addEventListener('DOMContentLoaded', async () => {
  // Enforce light mode on first load
  try { document.body.classList.remove('dark'); localStorage.setItem('theme','light'); } catch(e) {}
  await ensureAuth();
  bindThemeToggle();
  bindLangAndLevel();
  initEvents();
  await loadBookmarks();
  await search();
  bindOsdr();
  await applyPreferences();
});

// Preferences and i18n
async function applyPreferences(){
  try{
    const pref = await fetchJSON(API + '/preferences.php');
    // Only apply dark mode if explicitly set in preferences, otherwise default to light
    if(pref.theme==='dark'){ document.body.classList.add('dark'); localStorage.setItem('theme','dark'); }
    const lang = pref.lang || localStorage.getItem('lang') || 'en';
    qs('#langSelect').value = lang;
    state.prefs.lang = lang;
    await loadI18n(lang);
  }catch(e){ /* ignore - defaults to light mode */ }
}

async function loadI18n(lang){
  try{
    const res = await fetch(`./assets/i18n/${lang}.json`);
    const dict = await res.json();
    document.title = dict['app.title'] || document.title;
  }catch(e){ /* ignore */ }
}

// OSDR integration
function bindOsdr(){
  const qInput = document.getElementById('osdrQuery');
  const btn = document.getElementById('osdrSearchBtn');
  const prev = document.getElementById('osdrPrev');
  const next = document.getElementById('osdrNext');
  btn?.addEventListener('click', ()=>{ state.osdr.page = 1; state.osdr.q = qInput.value.trim(); loadOsdr(); });
  qInput?.addEventListener('keydown', (e)=>{ if(e.key==='Enter'){ btn.click(); }});
  prev?.addEventListener('click', ()=>{ if(state.osdr.page>1){ state.osdr.page--; loadOsdr(); }});
  next?.addEventListener('click', ()=>{ state.osdr.page++; loadOsdr(); });
}

async function loadOsdr(){
  const list = document.getElementById('osdrResults');
  const pageEl = document.getElementById('osdrPageNum');
  list.innerHTML = '<div class="list-group-item">Loading…</div>';
  try{
    const qs = new URLSearchParams({ type:'search', q: state.osdr.q || '', page: String(state.osdr.page), per_page: String(state.osdr.per_page) });
    const data = await fetchJSON(API + '/osdr_proxy.php?' + qs.toString());
    renderOsdrList(data);
    pageEl.textContent = state.osdr.page;
  }catch(e){
    list.innerHTML = '<div class="list-group-item text-danger">NASA API not available</div>';
  }
}

function renderOsdrList(data){
  const list = document.getElementById('osdrResults');
  list.innerHTML = '';
  const items = Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []);
  if(!items.length){ list.innerHTML = '<div class="list-group-item">No results</div>'; return; }
  items.forEach(it=>{
    const title = escapeHtml(it.title || it.name || 'Dataset');
    const type = escapeHtml(it.type || it.category || 'N/A');
    const link = it.url || it.link || (it.id ? ('https://visualization.osdr.nasa.gov/biodata/dataset/' + it.id) : '#');
    const row = document.createElement('a');
    row.className = 'list-group-item list-group-item-action nasa-card';
    row.href = link; row.target = '_blank';
    row.innerHTML = `
      <div class="d-flex justify-content-between align-items-center">
        <div class="nasa-title">${title}</div>
        <span class="badge text-bg-info">${type}</span>
      </div>
      <div class="mt-2 d-flex gap-2">
        <a href="${link}" target="_blank" class="btn btn-sm btn-outline-primary">Open</a>
        <button class="btn btn-sm btn-outline-secondary" disabled title="Future AI explanation">Explain</button>
      </div>
    `;
    list.appendChild(row);
  });
}


