// ============================================================
// app.js — IPL Management System — Frontend Logic
// All API calls, CRUD operations, and UI interactions
// ============================================================

// Base URL for PHP backend — change this to your server path
const API_BASE = 'php/';

// Current navigation state for each section
const navState = {
  teams: null, players: null, matches: null, sponsors: null,
  stadiums: null, umpires: null
};

// ============================================================
// UTILITY FUNCTIONS
// ============================================================

// Show toast notification
function toast(message, type = 'success') {
  const container = document.getElementById('toastContainer');
  const el = document.createElement('div');
  const icons = { success: '✅', error: '❌', info: 'ℹ️' };
  el.className = `toast ${type}`;
  el.innerHTML = `<span>${icons[type]}</span> <span>${message}</span>`;
  container.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

// Fetch wrapper with JSON parsing
async function apiFetch(endpoint, options = {}) {
  try {
    const res = await fetch(API_BASE + endpoint, options);
    const data = await res.json();
    return data;
  } catch (err) {
    console.error('API Error:', err);
    toast('Server error. Is PHP backend running?', 'error');
    return null;
  }
}

// Format currency (Crores)
function fmtCrore(val) {
  if (!val) return '₹0 Cr';
  return '₹' + parseFloat(val).toFixed(2) + ' Cr';
}

// Open / close modal
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

// Navigate to section
function showSection(name) {
  document.querySelectorAll('.page-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-links a').forEach(a => a.classList.remove('active'));
  document.getElementById('section-' + name).classList.add('active');
  document.querySelector(`[data-nav="${name}"]`)?.classList.add('active');
  // Load data for section
  const loaders = { dashboard: loadDashboard, teams: loadTeams, players: loadPlayers,
                    matches: loadMatches, sponsors: loadSponsors, stadiums: loadStadiums };
  loaders[name]?.();
}

// ============================================================
// DASHBOARD
// ============================================================
async function loadDashboard() {
  const res = await apiFetch('helpers.php?type=dashboard');
  if (!res?.success) return;
  const d = res.data;
  document.getElementById('stat-teams').textContent   = d.teams;
  document.getElementById('stat-players').textContent = d.players;
  document.getElementById('stat-matches').textContent = d.matches;
  document.getElementById('stat-sponsors').textContent= d.sponsors;
  document.getElementById('stat-stadiums').textContent= d.stadiums;
  document.getElementById('stat-prize').textContent   = fmtCrore(d.total_prize);
  loadPointsTable();
}

// APPLICATION LOGIC: Points / Standings Table
async function loadPointsTable() {
  const res = await apiFetch('matches.php?action=performance');
  if (!res?.success) return;
  const tbody = document.getElementById('pointsTableBody');
  if (!res.data.length) { tbody.innerHTML = '<tr><td colspan="7" class="text-center">No data</td></tr>'; return; }

  tbody.innerHTML = res.data.map((t, i) => {
    const rankClass = i === 0 ? 'gold' : i === 1 ? 'silver' : i === 2 ? 'bronze' : '';
    const rowClass  = i < 4 ? 'playoff-zone' : '';
    const nrr = t.Matches_Played > 0 ? (((t.Total_Runs / t.Matches_Played) - 150) / 10).toFixed(3) : '0.000';
    return `<tr class="${rowClass}">
      <td data-label="Rank"><span class="standings-rank ${rankClass}">#${i + 1}</span></td>
      <td data-label="Team"><strong>${t.Team_Name}</strong></td>
      <td data-label="M">${t.Matches_Played}</td>
      <td data-label="W"><span style="color:var(--green);font-weight:700">${t.Wins}</span></td>
      <td data-label="L"><span style="color:var(--red)">${t.Losses}</span></td>
      <td data-label="Pts"><strong style="color:var(--gold)">${t.Points}</strong></td>
      <td data-label="NRR">${nrr}</td>
    </tr>`;
  }).join('');
}

// ============================================================
// TEAMS
// ============================================================
async function loadTeams() {
  const tbody = document.getElementById('teamsTableBody');
  tbody.innerHTML = '<tr><td colspan="5"><div class="spinner"></div></td></tr>';
  const res = await apiFetch('teams.php?action=all');
  if (!res?.success) return;
  renderTeams(res.data);
}

function renderTeams(data) {
  const tbody = document.getElementById('teamsTableBody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><div class="icon">🏏</div><p>No teams found</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(t => `
    <tr>
      <td data-label="ID">${t.Team_ID}</td>
      <td data-label="Team"><strong>🏏 ${t.Team_Name}</strong></td>
      <td data-label="Players">${t.Player_Count ?? 0}</td>
      <td data-label="Sponsorship">${fmtCrore(t.Total_Sponsorship)}</td>
      <td data-label="Actions">
        <div class="action-cell">
          <button class="btn btn-secondary btn-sm" onclick="editTeam(${t.Team_ID},'${escHtml(t.Team_Name)}')">✏️ Edit</button>
          <button class="btn btn-danger btn-sm" onclick="deleteTeam(${t.Team_ID})">🗑️</button>
        </div>
      </td>
    </tr>`).join('');
}

async function searchTeams(q) {
  if (!q.trim()) { loadTeams(); return; }
  const res = await apiFetch(`teams.php?action=search&search=${encodeURIComponent(q)}`);
  if (res?.success) renderTeams(res.data);
}

async function navTeams(dir) {
  const id = navState.teams;
  const res = await apiFetch(`teams.php?nav=${dir}&id=${id || ''}`);
  if (res?.success && res.data) {
    navState.teams = res.data.Team_ID;
    renderTeams([res.data]);
    toast(`Viewing Team ID: ${res.data.Team_ID}`, 'info');
  }
}

function openAddTeam() {
  document.getElementById('teamModalTitle').textContent = 'Add New Team';
  document.getElementById('teamForm').reset();
  document.getElementById('teamIdField').value = '';
  openModal('teamModal');
}

function editTeam(id, name) {
  document.getElementById('teamModalTitle').textContent = 'Edit Team';
  document.getElementById('teamIdField').value = id;
  document.getElementById('teamNameField').value = name;
  navState.teams = id;
  openModal('teamModal');
}

async function saveTeam() {
  const id   = document.getElementById('teamIdField').value;
  const name = document.getElementById('teamNameField').value.trim();
  if (!name) { toast('Team name is required', 'error'); return; }

  const payload = id
    ? { Team_ID: id, Team_Name: name }
    : { Team_Name: name };
  const method = id ? 'PUT' : 'POST';

  const res = await apiFetch('teams.php', {
    method,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (res?.success) {
    toast(res.message);
    closeModal('teamModal');
    loadTeams();
  } else {
    toast(res?.error || 'Failed', 'error');
  }
}

async function deleteTeam(id) {
  if (!confirm('Delete this team? This will also remove associated records.')) return;
  const res = await apiFetch(`teams.php?id=${id}`, { method: 'DELETE' });
  if (res?.success) { toast(res.message); loadTeams(); }
  else toast(res?.error || 'Failed', 'error');
}

// ============================================================
// PLAYERS
// ============================================================
async function loadPlayers() {
  const tbody = document.getElementById('playersTableBody');
  tbody.innerHTML = '<tr><td colspan="8"><div class="spinner"></div></td></tr>';
  const res = await apiFetch('players.php?action=all');
  if (!res?.success) return;
  // Load teams for dropdown
  const teamsRes = await apiFetch('helpers.php?type=teams');
  if (teamsRes?.success) populateSelect('playerTeamField', teamsRes.data, 'Team_ID', 'Team_Name', 'Select Team');
  renderPlayers(res.data);
}

function renderPlayers(data) {
  const tbody = document.getElementById('playersTableBody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><div class="icon">👨‍🏫</div><p>No players found</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(p => `
    <tr>
      <td data-label="ID">${p.Player_ID}</td>
      <td data-label="Name"><strong>${p.Name}</strong></td>
      <td data-label="Team">${p.Team_Name ? `<span class="badge badge-nat">${p.Team_Name}</span>` : '-'}</td>
      <td data-label="Role"><span class="badge badge-role">${p.Role}</span></td>
      <td data-label="Nationality">${p.Nationality}</td>
      <td data-label="Batting">${p.Batting_Style}</td>
      <td data-label="Price">${p.Price ? fmtCrore(p.Price) : '-'}</td>
      <td data-label="Actions">
        <div class="action-cell">
          <button class="btn btn-secondary btn-sm" onclick="editPlayer(${JSON.stringify(p).replace(/"/g, '&quot;')})">✏️</button>
          <button class="btn btn-danger btn-sm" onclick="deletePlayer(${p.Player_ID})">🗑️</button>
        </div>
      </td>
    </tr>`).join('');
}

async function searchPlayers(q) {
  if (!q.trim()) { loadPlayers(); return; }
  const res = await apiFetch(`players.php?action=search&search=${encodeURIComponent(q)}`);
  if (res?.success) renderPlayers(res.data);
}

async function navPlayers(dir) {
  const id = navState.players;
  const res = await apiFetch(`players.php?nav=${dir}&id=${id || ''}`);
  if (res?.success && res.data) {
    navState.players = res.data.Player_ID;
    renderPlayers([res.data]);
  }
}

function openAddPlayer() {
  document.getElementById('playerModalTitle').textContent = 'Add New Player';
  document.getElementById('playerForm').reset();
  document.getElementById('playerIdField').value = '';
  openModal('playerModal');
}

function editPlayer(p) {
  document.getElementById('playerModalTitle').textContent = 'Edit Player';
  document.getElementById('playerIdField').value  = p.Player_ID;
  document.getElementById('playerNameField').value = p.Name;
  document.getElementById('playerNatField').value  = p.Nationality;
  document.getElementById('playerRoleField').value = p.Role;
  document.getElementById('playerBatField').value  = p.Batting_Style;
  document.getElementById('playerBowlField').value = p.Bowling_Style || 'N/A';
  navState.players = p.Player_ID;
  openModal('playerModal');
}

async function savePlayer() {
  const id = document.getElementById('playerIdField').value;
  const payload = {
    Player_ID:     id || undefined,
    Name:          document.getElementById('playerNameField').value.trim(),
    Nationality:   document.getElementById('playerNatField').value.trim(),
    Role:          document.getElementById('playerRoleField').value,
    Batting_Style: document.getElementById('playerBatField').value,
    Bowling_Style: document.getElementById('playerBowlField').value,
    Team_ID:       document.getElementById('playerTeamField').value || undefined
  };
  if (!payload.Name || !payload.Nationality) { toast('Name and Nationality required', 'error'); return; }
  const res = await apiFetch('players.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (res?.success) { toast(res.message); closeModal('playerModal'); loadPlayers(); }
  else toast(res?.error || 'Failed', 'error');
}

async function deletePlayer(id) {
  if (!confirm('Delete this player?')) return;
  const res = await apiFetch(`players.php?id=${id}`, { method: 'DELETE' });
  if (res?.success) { toast(res.message); loadPlayers(); }
  else toast(res?.error || 'Failed', 'error');
}

// ============================================================
// MATCHES
// ============================================================
async function loadMatches() {
  const tbody = document.getElementById('matchesTableBody');
  tbody.innerHTML = '<tr><td colspan="7"><div class="spinner"></div></td></tr>';
  const [matchRes, stadRes, umpRes, teamRes] = await Promise.all([
    apiFetch('matches.php?action=all'),
    apiFetch('helpers.php?type=stadiums'),
    apiFetch('helpers.php?type=umpires'),
    apiFetch('helpers.php?type=teams')
  ]);
  if (stadRes?.success) populateSelect('matchStadiumField', stadRes.data, 'Stadium_ID', d => `${d.Stadium_Name}, ${d.City}`, 'Select Stadium');
  if (umpRes?.success)  populateSelect('matchUmpireField',  umpRes.data,  'Umpire_ID',  d => `${d.Name} (${d.Country})`, 'Select Umpire');
  if (teamRes?.success) {
    populateSelect('matchTeam1Field', teamRes.data, 'Team_ID', 'Team_Name', 'Team 1');
    populateSelect('matchTeam2Field', teamRes.data, 'Team_ID', 'Team_Name', 'Team 2');
  }
  if (matchRes?.success) renderMatches(matchRes.data);
}

function renderMatches(data) {
  const tbody = document.getElementById('matchesTableBody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><div class="icon">🏟️</div><p>No matches found</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(m => {
    const winnerBadge = m.Winner
      ? `<span class="badge badge-win">🏆 ${m.Winner}</span>`
      : `<span class="badge badge-tie">Pending</span>`;
    return `<tr>
      <td data-label="ID">${m.Match_ID}</td>
      <td data-label="Date">${formatDate(m.Match_Date)}</td>
      <td data-label="Type"><span class="badge badge-role">${m.Match_Type}</span></td>
      <td data-label="Venue">${m.Stadium_Name || '-'}, ${m.City || ''}</td>
      <td data-label="Teams">${m.Teams || '-'}</td>
      <td data-label="Result">${winnerBadge}</td>
      <td data-label="Actions">
        <div class="action-cell">
          <button class="btn btn-danger btn-sm" onclick="deleteMatch(${m.Match_ID})">🗑️</button>
        </div>
      </td>
    </tr>`;
  }).join('');
}

function openAddMatch() {
  document.getElementById('matchModalTitle').textContent = 'Add New Match';
  document.getElementById('matchForm').reset();
  document.getElementById('matchIdField').value = '';
  openModal('matchModal');
}

async function saveMatch() {
  // APPLICATION LOGIC: Auto-calculate winner based on runs
  const payload = {
    Match_ID:   document.getElementById('matchIdField').value || undefined,
    Match_Date: document.getElementById('matchDateField').value,
    Match_Type: document.getElementById('matchTypeField').value,
    Stadium_ID: document.getElementById('matchStadiumField').value || null,
    Umpire_ID:  document.getElementById('matchUmpireField').value  || null,
    Team1_ID:   document.getElementById('matchTeam1Field').value || null,
    Team2_ID:   document.getElementById('matchTeam2Field').value || null,
    Team1_Runs: document.getElementById('matchTeam1Runs').value || 0,
    Team2_Runs: document.getElementById('matchTeam2Runs').value || 0,
    Team1_Wickets: document.getElementById('matchTeam1Wickets').value || 0,
    Team2_Wickets: document.getElementById('matchTeam2Wickets').value || 0,
  };
  if (!payload.Match_Date || !payload.Match_Type) { toast('Date and Type required', 'error'); return; }

  const res = await apiFetch('matches.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (res?.success) { toast(res.message); closeModal('matchModal'); loadMatches(); loadPointsTable(); }
  else toast(res?.error || 'Failed', 'error');
}

async function deleteMatch(id) {
  if (!confirm('Delete this match?')) return;
  const res = await apiFetch(`matches.php?id=${id}`, { method: 'DELETE' });
  if (res?.success) { toast(res.message); loadMatches(); }
}

// ============================================================
// SPONSORS
// ============================================================
async function loadSponsors() {
  const tbody = document.getElementById('sponsorsTableBody');
  tbody.innerHTML = '<tr><td colspan="6"><div class="spinner"></div></td></tr>';
  const res = await apiFetch('sponsors.php?action=all');
  if (!res?.success) return;
  renderSponsors(res.data);
  loadSponsorAmounts();
}

function renderSponsors(data) {
  const tbody = document.getElementById('sponsorsTableBody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><div class="icon">💰</div><p>No sponsors found</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(s => `
    <tr>
      <td data-label="ID">${s.Sponsor_ID}</td>
      <td data-label="Company"><strong>${s.Company_Name}</strong>
        ${s.Is_Title_Sponsor == 1 ? '<span class="badge badge-title" style="margin-left:6px">TITLE</span>' : ''}
      </td>
      <td data-label="Country">${s.Country}</td>
      <td data-label="Teams">${s.Teams_Sponsored}</td>
      <td data-label="Total">${fmtCrore(s.Total_Amount)}</td>
      <td data-label="Actions">
        <div class="action-cell">
          <button class="btn btn-secondary btn-sm" onclick="editSponsor(${JSON.stringify(s).replace(/"/g, '&quot;')})">✏️</button>
          <button class="btn btn-danger btn-sm" onclick="deleteSponsor(${s.Sponsor_ID})">🗑️</button>
        </div>
      </td>
    </tr>`).join('');
}

async function loadSponsorAmounts() {
  const res = await apiFetch('sponsors.php?action=amount_summary');
  if (!res?.success) return;
  const tbody = document.getElementById('sponsorAmountBody');
  tbody.innerHTML = res.data.map((t, i) => `
    <tr>
      <td data-label="#">${i + 1}</td>
      <td data-label="Team"><strong>${t.Team_Name}</strong></td>
      <td data-label="Sponsors">${t.Sponsors || '—'}</td>
      <td data-label="Count">${t.Num_Sponsors || 0}</td>
      <td data-label="Total"><strong style="color:var(--gold)">${fmtCrore(t.Total_Sponsorship)}</strong></td>
    </tr>`).join('');
}

async function searchSponsors(q) {
  if (!q.trim()) { loadSponsors(); return; }
  const res = await apiFetch(`sponsors.php?action=search&search=${encodeURIComponent(q)}`);
  if (res?.success) renderSponsors(res.data);
}

function openAddSponsor() {
  document.getElementById('sponsorModalTitle').textContent = 'Add New Sponsor';
  document.getElementById('sponsorForm').reset();
  document.getElementById('sponsorIdField').value = '';
  openModal('sponsorModal');
}

function editSponsor(s) {
  document.getElementById('sponsorModalTitle').textContent = 'Edit Sponsor';
  document.getElementById('sponsorIdField').value       = s.Sponsor_ID;
  document.getElementById('sponsorNameField').value     = s.Company_Name;
  document.getElementById('sponsorCountryField').value  = s.Country;
  document.getElementById('sponsorTitleField').checked  = s.Is_Title_Sponsor == 1;
  document.getElementById('sponsorDomainField').value   = s.Business_Domain || '';
  openModal('sponsorModal');
}

async function saveSponsor() {
  const id = document.getElementById('sponsorIdField').value;
  const payload = {
    Sponsor_ID:      id || undefined,
    Company_Name:    document.getElementById('sponsorNameField').value.trim(),
    Country:         document.getElementById('sponsorCountryField').value.trim(),
    Is_Title_Sponsor:document.getElementById('sponsorTitleField').checked ? 1 : 0,
    Business_Domain: document.getElementById('sponsorDomainField').value.trim() || null,
  };
  if (!payload.Company_Name || !payload.Country) { toast('Company and Country required', 'error'); return; }
  const res = await apiFetch('sponsors.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (res?.success) { toast(res.message); closeModal('sponsorModal'); loadSponsors(); }
  else toast(res?.error || 'Failed', 'error');
}

async function deleteSponsor(id) {
  if (!confirm('Delete this sponsor?')) return;
  const res = await apiFetch(`sponsors.php?id=${id}`, { method: 'DELETE' });
  if (res?.success) { toast(res.message); loadSponsors(); }
}

// ============================================================
// STADIUMS
// ============================================================
async function loadStadiums() {
  const tbody = document.getElementById('stadiumsTableBody');
  tbody.innerHTML = '<tr><td colspan="5"><div class="spinner"></div></td></tr>';
  const [stadRes, umpRes] = await Promise.all([
    apiFetch('stadiums.php'),
    apiFetch('helpers.php?type=umpires_all')
  ]);
  if (stadRes?.success) renderStadiums(Array.isArray(stadRes.data) ? stadRes.data : [stadRes.data]);
  if (umpRes?.success) renderUmpires(umpRes.data);
}

function renderStadiums(data) {
  const tbody = document.getElementById('stadiumsTableBody');
  if (!data || !data.length) return;
  tbody.innerHTML = data.map(s => `
    <tr>
      <td data-label="ID">${s.Stadium_ID}</td>
      <td data-label="Stadium"><strong>🏟️ ${s.Stadium_Name}</strong></td>
      <td data-label="City">${s.City}</td>
      <td data-label="Capacity">${Number(s.Capacity).toLocaleString()}</td>
      <td data-label="Actions">
        <div class="action-cell">
          <button class="btn btn-secondary btn-sm" onclick="editStadium(${JSON.stringify(s).replace(/"/g, '&quot;')})">✏️</button>
          <button class="btn btn-danger btn-sm" onclick="deleteStadium(${s.Stadium_ID})">🗑️</button>
        </div>
      </td>
    </tr>`).join('');
}

function editStadium(s) {
  document.getElementById('stadiumIdField').value   = s.Stadium_ID;
  document.getElementById('stadiumNameField').value = s.Stadium_Name;
  document.getElementById('stadiumCityField').value = s.City;
  document.getElementById('stadiumCapField').value  = s.Capacity;
  openModal('stadiumModal');
}

function openAddStadium() {
  document.getElementById('stadiumForm').reset();
  document.getElementById('stadiumIdField').value = '';
  openModal('stadiumModal');
}

async function saveStadium() {
  const id = document.getElementById('stadiumIdField').value;
  const payload = {
    Stadium_ID:   id || undefined,
    Stadium_Name: document.getElementById('stadiumNameField').value.trim(),
    City:         document.getElementById('stadiumCityField').value.trim(),
    Capacity:     document.getElementById('stadiumCapField').value
  };
  const res = await apiFetch('stadiums.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (res?.success) { toast(res.message); closeModal('stadiumModal'); loadStadiums(); }
  else toast(res?.error || 'Failed', 'error');
}

async function deleteStadium(id) {
  if (!confirm('Delete this stadium?')) return;
  const res = await apiFetch(`stadiums.php?id=${id}`, { method: 'DELETE' });
  if (res?.success) { toast(res.message); loadStadiums(); }
}

function renderUmpires(data) {
  const tbody = document.getElementById('umpiresTableBody');
  if (!data?.length) return;
  tbody.innerHTML = data.map(u => `
    <tr>
      <td data-label="ID">${u.Umpire_ID}</td>
      <td data-label="Name"><strong>${u.Name}</strong></td>
      <td data-label="Country">${u.Country}</td>
      <td data-label="Experience">${u.Experience} yrs</td>
    </tr>`).join('');
}

// ============================================================
// CONTRACTS (shown in Players section)
// ============================================================
async function loadContracts() {
  const res = await apiFetch('helpers.php?type=contracts');
  if (!res?.success) return;
  const tbody = document.getElementById('contractsTableBody');
  tbody.innerHTML = res.data.map(c => `
    <tr>
      <td data-label="Player"><strong>${c.Player_Name}</strong></td>
      <td data-label="Team">${c.Team_Name}</td>
      <td data-label="Year">${c.Year}</td>
      <td data-label="Price"><strong style="color:var(--gold)">${fmtCrore(c.Price)}</strong></td>
      <td data-label="Role">${c.Role_In_Team}</td>
      <td data-label="Retained">
        <span class="badge ${c.Retained == 1 ? 'badge-win' : 'badge-loss'}">
          ${c.Retained == 1 ? '✅ Retained' : '❌ Not Retained'}
        </span>
      </td>
    </tr>`).join('');
}

// ============================================================
// HELPER UTILITIES
// ============================================================

// Populate a <select> with data
function populateSelect(selectId, data, valueKey, labelKeyOrFn, placeholder) {
  const sel = document.getElementById(selectId);
  if (!sel) return;
  const labelFn = typeof labelKeyOrFn === 'function' ? labelKeyOrFn : d => d[labelKeyOrFn];
  sel.innerHTML = `<option value="">${placeholder}</option>` +
    data.map(d => `<option value="${d[valueKey]}">${escHtml(labelFn(d))}</option>`).join('');
}

function escHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function formatDate(dateStr) {
  if (!dateStr) return '-';
  return new Date(dateStr).toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  // Close modals on overlay click
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) overlay.classList.remove('open');
    });
  });
  // Load dashboard by default
  showSection('dashboard');
});
