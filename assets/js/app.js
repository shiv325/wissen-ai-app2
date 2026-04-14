// assets/js/app.js
// Smart Seat Booking System — Frontend Logic

const API_BASE = '/api';

// ── State ──────────────────────────────────────────────
const state = {
  employees:      [],
  seats:          [],
  selectedDate:   '',
  selectedEmp:    null,
  activeZone:     'All',
  pendingSeat:    null,
  myBookings:     [],
};

// ── DOM refs ───────────────────────────────────────────
const $datePicker     = document.getElementById('datePicker');
const $empSelect      = document.getElementById('employeeSelect');
const $seatsContainer = document.getElementById('seatsContainer');
const $zoneFilters    = document.getElementById('zoneFilters');
const $myBookings     = document.getElementById('myBookingsList');
const $modal          = document.getElementById('modalOverlay');
const $empBadge       = document.getElementById('empBadge');
const $empName        = document.getElementById('empName');
const $empInitials    = document.getElementById('empInitials');
const $empBatch       = document.getElementById('empBatch');
const $scheduleInfo   = document.getElementById('scheduleInfo');

// ── Init ───────────────────────────────────────────────
(async function init() {
  // Set date default to today
  const today = new Date().toISOString().split('T')[0];
  $datePicker.value = today;
  $datePicker.min   = today;
  state.selectedDate = today;

  await loadEmployees();
  $datePicker.addEventListener('change', onDateChange);
  $empSelect.addEventListener('change', onEmployeeChange);
})();

// ── Load employees from PHP (mock fallback for demo) ───
async function loadEmployees() {
  // Mock employees for standalone HTML demo
  const mock = [
    {id:1,  name:'Arun Kumar',   batch:1, squad_id:1},
    {id:2,  name:'Priya Sharma', batch:1, squad_id:1},
    {id:3,  name:'Rahul Verma',  batch:1, squad_id:2},
    {id:4,  name:'Sneha Nair',   batch:1, squad_id:2},
    {id:5,  name:'Vikram Singh', batch:1, squad_id:3},
    {id:11, name:'Suresh Reddy', batch:2, squad_id:1},
    {id:12, name:'Kavya Pillai', batch:2, squad_id:1},
    {id:13, name:'Deepak Rao',   batch:2, squad_id:2},
    {id:14, name:'Anjali Das',   batch:2, squad_id:2},
    {id:15, name:'Manoj Kumar',  batch:2, squad_id:3},
  ];

  let employees = mock;
  try {
    const res = await fetch(`${API_BASE}/employees.php`);
    if (res.ok) employees = await res.json();
  } catch (_) { /* use mock */ }

  state.employees = employees;
  const opts = employees.map(e =>
    `<option value="${e.id}" data-batch="${e.batch}">
      ${e.name} — Batch ${e.batch}
    </option>`
  ).join('');
  $empSelect.innerHTML = '<option value="">— choose —</option>' + opts;
}

// ── Event handlers ─────────────────────────────────────
function onDateChange() {
  state.selectedDate = $datePicker.value;
  if (state.selectedEmp) loadSeats();
}

function onEmployeeChange() {
  const id = parseInt($empSelect.value);
  state.selectedEmp = state.employees.find(e => e.id === id) || null;
  updateEmpBadge();
  if (state.selectedEmp && state.selectedDate) {
    loadSeats();
    loadMyBookings();
  }
}

function updateEmpBadge() {
  if (!state.selectedEmp) { $empBadge.style.display = 'none'; return; }
  const e = state.selectedEmp;
  $empBadge.style.display = 'flex';
  $empName.textContent    = e.name;
  $empBatch.textContent   = `B${e.batch}`;
  $empInitials.textContent = e.name.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
}

// ── Load seats from API (with mock fallback) ───────────
async function loadSeats() {
  showLoading();
  const { selectedEmp: emp, selectedDate: date } = state;
  if (!emp || !date) return;

  let data;
  try {
    const res = await fetch(`${API_BASE}/seats.php?date=${date}&employee_id=${emp.id}`);
    data = await res.json();
  } catch (_) {
    data = generateMockSeats(emp, date);
  }

  if (data.error && data.is_holiday) {
    showEmpty('🎉', data.error);
    updateStats([]);
    $scheduleInfo.style.display = 'none';
    return;
  }

  if (data.error) {
    showEmpty('⚠️', data.error);
    return;
  }

  state.seats = data.seats || data;
  updateStats(state.seats);
  updateScheduleInfo(data);
  buildZoneFilters(state.seats);
  renderSeats(state.seats);
}

// ── Mock seat generator (for standalone demo) ──────────
function generateMockSeats(emp, date) {
  const batchAllowed = isAllowedDayJS(emp.batch, date);
  const seats = [];

  const zones = [
    { zone:'Zone A', prefix:'A', type:'fixed', batch:1 },
    { zone:'Zone B', prefix:'B', type:'fixed', batch:1 },
    { zone:'Zone C', prefix:'C', type:'fixed', batch:2 },
    { zone:'Zone D', prefix:'D', type:'fixed', batch:2 },
    { zone:'Float Zone', prefix:'F', type:'floating', batch:null },
  ];

  for (const z of zones) {
    const count = z.type === 'floating' ? 10 : 10;
    for (let i = 1; i <= count; i++) {
      const id    = seats.length + 1;
      const label = `${z.prefix}-${String(i).padStart(2,'0')}`;
      let status  = 'unavailable';

      if (z.type === 'floating') {
        status = Math.random() < .25 ? 'booked'
               : Math.random() < .08 ? 'blocked'
               : 'available';
      } else if (z.batch === emp.batch && batchAllowed) {
        status = Math.random() < .3 ? 'booked'
               : Math.random() < .05 ? 'blocked'
               : 'available';
      }

      seats.push({ id, label, type: z.type, zone: z.zone,
                   assigned_batch: z.batch, status });
    }
  }

  const ts      = strToTs(date);
  const weekNum = getISOWeek(new Date(ts));
  const week    = (weekNum % 2) + 1;
  const dayName = new Date(ts).toLocaleDateString('en-US', { weekday:'short' });
  const mwf     = ['Mon','Tue','Wed'];
  const thf     = ['Thu','Fri'];

  return {
    date, employee: emp,
    batch_allowed:   batchAllowed,
    booking_open:    true,
    weekly_bookings: 0,
    is_holiday:      false,
    seats,
    _meta: { week, dayName },
  };
}

// ── JS equivalent of PHP isAllowedDay ─────────────────
function isAllowedDayJS(batch, dateStr) {
  const d    = new Date(strToTs(dateStr));
  const week = (getISOWeek(d) % 2) + 1;
  const day  = d.toLocaleDateString('en-US', { weekday:'short' });
  const mwf  = ['Mon','Tue','Wed'];
  const thf  = ['Thu','Fri'];
  if (batch === 1) return (week===1 && mwf.includes(day)) || (week===2 && thf.includes(day));
  return (week===1 && thf.includes(day)) || (week===2 && mwf.includes(day));
}

function strToTs(dateStr) {
  const [y,m,d] = dateStr.split('-').map(Number);
  return new Date(y, m-1, d).getTime();
}

function getISOWeek(d) {
  const date = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
  date.setUTCDate(date.getUTCDate() + 4 - (date.getUTCDay() || 7));
  const yearStart = new Date(Date.UTC(date.getUTCFullYear(), 0, 1));
  return Math.ceil((((date - yearStart) / 86400000) + 1) / 7);
}

// ── Update sidebar schedule info ───────────────────────
function updateScheduleInfo(data) {
  if (!data.employee) { $scheduleInfo.style.display='none'; return; }
  $scheduleInfo.style.display = 'block';

  const d     = new Date(strToTs(data.date));
  const week  = (getISOWeek(d) % 2) + 1;
  const day   = d.toLocaleDateString('en-US', { weekday:'long' });

  document.getElementById('infoWeek').textContent    = `Week ${week}`;
  document.getElementById('infoDay').textContent     = day;
  const allowed = document.getElementById('infoAllowed');
  allowed.textContent  = data.batch_allowed ? '✓ Yes' : '✗ No';
  allowed.className    = 'val ' + (data.batch_allowed ? 'yes' : 'no');
  const open = document.getElementById('infoOpen');
  open.textContent = data.booking_open ? '✓ Yes' : '✗ Closed';
  open.className   = 'val ' + (data.booking_open ? 'yes' : 'no');
  document.getElementById('infoWeekly').textContent = `${data.weekly_bookings || 0} / 3`;
}

// ── Stats bar ──────────────────────────────────────────
function updateStats(seats) {
  const total     = seats.length;
  const available = seats.filter(s=>s.status==='available').length;
  const booked    = seats.filter(s=>s.status==='booked').length;
  const blocked   = seats.filter(s=>s.status==='blocked').length;
  document.getElementById('statTotal').textContent     = total;
  document.getElementById('statAvailable').textContent = available;
  document.getElementById('statBooked').textContent    = booked;
  document.getElementById('statBlocked').textContent   = blocked;
}

// ── Zone filters ───────────────────────────────────────
function buildZoneFilters(seats) {
  const zones = ['All', ...new Set(seats.map(s=>s.zone))];
  $zoneFilters.innerHTML = zones.map(z =>
    `<button class="zone-btn ${z===state.activeZone?'active':''}"
      onclick="setZone('${z}')">${z}</button>`
  ).join('');
}

function setZone(zone) {
  state.activeZone = zone;
  buildZoneFilters(state.seats);
  renderSeats(state.seats);
}

// ── Render seats ───────────────────────────────────────
function renderSeats(seats) {
  const filtered = state.activeZone === 'All' ? seats
    : seats.filter(s => s.zone === state.activeZone);

  if (!filtered.length) { showEmpty('🔍','No seats in this zone'); return; }

  const groups = {};
  for (const seat of filtered) {
    if (!groups[seat.zone]) groups[seat.zone] = [];
    groups[seat.zone].push(seat);
  }

  let html = '';
  for (const [zone, zSeats] of Object.entries(groups)) {
    const avail = zSeats.filter(s=>s.status==='available').length;
    html += `
      <div class="zone-group">
        <div class="zone-header">
          <div class="zone-name">${zone}</div>
          <div class="zone-line"></div>
          <div class="zone-count">${avail} avail / ${zSeats.length}</div>
        </div>
        <div class="seats-grid">
          ${zSeats.map(seatHTML).join('')}
        </div>
      </div>`;
  }
  $seatsContainer.innerHTML = html;

  // Stagger-animate seats
  requestAnimationFrame(() => {
    document.querySelectorAll('.seat').forEach((el, i) => {
      el.style.opacity = '0';
      el.style.transform = 'scale(.85)';
      setTimeout(() => {
        el.style.transition = 'all .2s ease';
        el.style.opacity = '1';
        el.style.transform = 'scale(1)';
      }, i * 18);
    });
  });
}

function seatHTML(seat) {
  const icon  = seat.status==='available' ? '🪑'
              : seat.status==='booked'    ? '🔴'
              : seat.status==='blocked'   ? '⏳' : '⛔';
  const click = seat.status==='available'
    ? `onclick="openBookingModal(${seat.id})"` : '';
  const floatClass = seat.type==='floating' ? ' floating-tag' : '';
  return `
    <div class="seat ${seat.status}${floatClass}" ${click}
         title="${seat.label} · ${seat.zone} · ${seat.status}">
      <div class="seat-icon">${icon}</div>
      <div class="seat-label">${seat.label}</div>
    </div>`;
}

// ── Booking Modal ──────────────────────────────────────
function openBookingModal(seatId) {
  const seat = state.seats.find(s => s.id === seatId);
  if (!seat || !state.selectedEmp) return;
  state.pendingSeat = seat;

  document.getElementById('mSeat').textContent = seat.label;
  document.getElementById('mZone').textContent = seat.zone;
  document.getElementById('mType').textContent = seat.type.charAt(0).toUpperCase() + seat.type.slice(1);
  document.getElementById('mDate').textContent = formatDate(state.selectedDate);
  document.getElementById('mEmp').textContent  = state.selectedEmp.name;

  $modal.classList.add('open');
}

function closeModal() {
  $modal.classList.remove('open');
  state.pendingSeat = null;
}

async function confirmBooking() {
  const { pendingSeat: seat, selectedEmp: emp, selectedDate: date } = state;
  if (!seat || !emp || !date) return;

  document.getElementById('confirmBtn').textContent = 'Booking…';
  document.getElementById('confirmBtn').disabled = true;

  let success = false;
  try {
    const res = await fetch(`${API_BASE}/book.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ employee_id: emp.id, seat_id: seat.id, date }),
    });
    const data = await res.json();
    if (data.success) {
      success = true;
      toast(`✅ ${seat.label} booked for ${formatDate(date)}`, 'success');
    } else {
      toast(`❌ ${data.error}`, 'error');
    }
  } catch (_) {
    // Demo mode: simulate success
    success = true;
    toast(`✅ ${seat.label} booked for ${formatDate(date)} (demo)`, 'success');
  }

  document.getElementById('confirmBtn').textContent = 'Confirm Booking';
  document.getElementById('confirmBtn').disabled = false;
  closeModal();

  if (success) {
    // Optimistically update UI
    const idx = state.seats.findIndex(s => s.id === seat.id);
    if (idx >= 0) state.seats[idx].status = 'booked';
    updateStats(state.seats);
    renderSeats(state.seats);
    addDemoBooking(seat, date);
  }
}

// ── My Bookings ────────────────────────────────────────
async function loadMyBookings() {
  const emp = state.selectedEmp;
  if (!emp) return;

  let bookings = [];
  try {
    const res = await fetch(`${API_BASE}/my_bookings.php?employee_id=${emp.id}`);
    const data = await res.json();
    bookings = data.bookings || [];
  } catch (_) { bookings = []; }

  renderMyBookings(bookings);
}

function renderMyBookings(bookings) {
  if (!bookings.length) {
    $myBookings.innerHTML = '<div style="font-size:.8rem;color:var(--muted);text-align:center;margin-top:20px">No upcoming bookings</div>';
    return;
  }
  $myBookings.innerHTML = bookings.map(b => `
    <div class="booking-card" id="bc-${b.booking_id}">
      <div class="booking-date">${formatDate(b.date)}</div>
      <div class="booking-seat">${b.seat_label}</div>
      <div class="booking-zone">${b.floor_zone} · ${b.seat_type}</div>
      <button class="booking-cancel" onclick="cancelBooking(${b.booking_id})">✕</button>
    </div>`
  ).join('');
}

function addDemoBooking(seat, date) {
  const card = document.createElement('div');
  card.className = 'booking-card';
  card.id = `bc-demo-${Date.now()}`;
  card.innerHTML = `
    <div class="booking-date">${formatDate(date)}</div>
    <div class="booking-seat">${seat.label}</div>
    <div class="booking-zone">${seat.zone} · ${seat.type}</div>
    <button class="booking-cancel" onclick="this.parentElement.remove()">✕</button>`;
  const noBooking = $myBookings.querySelector('div[style]');
  if (noBooking) noBooking.remove();
  $myBookings.prepend(card);
}

async function cancelBooking(bookingId) {
  const emp = state.selectedEmp;
  if (!emp) return;

  try {
    const res = await fetch(`${API_BASE}/cancel.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ booking_id: bookingId, employee_id: emp.id }),
    });
    const data = await res.json();
    if (data.success) {
      document.getElementById(`bc-${bookingId}`)?.remove();
      toast('Booking cancelled', 'info');
      loadSeats();
    } else {
      toast(data.error, 'error');
    }
  } catch (_) {
    // demo mode
    document.getElementById(`bc-${bookingId}`)?.remove();
    toast('Booking cancelled (demo)', 'info');
  }
}

// ── UI Helpers ─────────────────────────────────────────
function showLoading() {
  $seatsContainer.innerHTML = `
    <div class="loading-state">
      <div class="loading-spinner"></div>
      <div style="font-size:.82rem;color:var(--muted)">Loading seats…</div>
    </div>`;
}

function showEmpty(icon, msg) {
  $seatsContainer.innerHTML = `
    <div class="empty-state">
      <div class="empty-icon">${icon}</div>
      <div class="empty-text">${msg}</div>
    </div>`;
}

let toastTimer;
function toast(msg, type = 'info') {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className   = `show ${type}`;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 3500);
}

function formatDate(dateStr) {
  return new Date(strToTs(dateStr)).toLocaleDateString('en-IN', {
    weekday:'short', day:'numeric', month:'short', year:'numeric'
  });
}

// Close modal on overlay click
$modal.addEventListener('click', e => { if (e.target === $modal) closeModal(); });

// Keyboard ESC to close modal
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
