// js/app.js - NutriTrack Pro Main App Logic

const API = {
  auth: 'php/auth.php',
  food: 'php/food.php',
  plans: 'php/plans.php'
};

let appState = {
  user: null,
  currentDate: new Date().toISOString().split('T')[0],
  summary: null,
  chart: null,
  weightChart: null
};

// ==================== INIT ====================
document.addEventListener('DOMContentLoaded', () => {
  checkAuth();
  initDateNav();
});

async function checkAuth() {
  try {
    const res = await fetch(`${API.auth}?action=get_profile`);
    const data = await res.json();
    if (data.id) {
      appState.user = data;
      showApp();
    } else {
      showAuth('login');
    }
  } catch (e) {
    showAuth('login');
  }
}

// ==================== AUTH ====================
function showAuth(mode = 'login') {
  document.getElementById('auth-section').style.display = 'flex';
  document.getElementById('app-section').style.display = 'none';
  switchAuthMode(mode);
}

function showApp() {
  document.getElementById('auth-section').style.display = 'none';
  document.getElementById('app-section').style.display = 'flex';
  navigateTo('dashboard');
  updateUserDisplay();
}

function switchAuthMode(mode) {
  document.getElementById('login-form').style.display = mode === 'login' ? 'block' : 'none';
  document.getElementById('register-form').style.display = mode === 'register' ? 'block' : 'none';
}

async function handleLogin(e) {
  e.preventDefault();
  const btn = e.target.querySelector('button[type=submit]');
  const email = document.getElementById('login-email').value;
  const password = document.getElementById('login-password').value;

  setLoading(btn, true);
  clearAlert('login-alert');

  try {
    const fd = new FormData();
    fd.append('action', 'login');
    fd.append('email', email);
    fd.append('password', password);
    const res = await fetch(API.auth, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
      appState.user = data.user;
      showApp();
    } else {
      showAlert('login-alert', data.error || 'Login failed', 'error');
    }
  } catch (err) {
    showAlert('login-alert', 'Connection error', 'error');
  }
  setLoading(btn, false);
}

async function handleRegister(e) {
  e.preventDefault();
  const btn = e.target.querySelector('button[type=submit]');
  setLoading(btn, true);
  clearAlert('reg-alert');

  const fd = new FormData(e.target);
  fd.append('action', 'register');

  try {
    const res = await fetch(API.auth, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
      appState.user = data.user;
      showApp();
    } else {
      showAlert('reg-alert', data.error || 'Registration failed', 'error');
    }
  } catch (err) {
    showAlert('reg-alert', 'Connection error', 'error');
  }
  setLoading(btn, false);
}

async function handleLogout() {
  await fetch(`${API.auth}?action=logout`);
  appState.user = null;
  showAuth('login');
}

// ==================== NAVIGATION ====================
function navigateTo(page) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));

  const target = document.getElementById(`page-${page}`);
  if (target) target.classList.add('active');

  const navItem = document.querySelector(`[data-page="${page}"]`);
  if (navItem) navItem.classList.add('active');

  closeSidebar();

  switch (page) {
    case 'dashboard': loadDashboard(); break;
    case 'tracker':   loadTracker(); break;
    case 'plans':     loadPlans(); break;
    case 'exercise':  loadExercise(); break;
    case 'reports':   loadReports(); break;
    case 'profile':   loadProfile(); break;
    case 'calculator': loadCalculator(); break;
    case 'ai-coach':  loadAICoach(); break;
  }
}

// ==================== DATE NAV ====================
function initDateNav() {
  updateDateDisplay();
}

function changeDate(delta) {
  const d = new Date(appState.currentDate);
  d.setDate(d.getDate() + delta);
  const today = new Date();
  today.setHours(0,0,0,0);
  if (d > today) return;
  appState.currentDate = d.toISOString().split('T')[0];
  updateDateDisplay();
  reloadCurrentPage();
}

function updateDateDisplay() {
  const d = new Date(appState.currentDate + 'T00:00:00');
  const today = new Date();
  today.setHours(0,0,0,0);
  const isToday = d.getTime() === today.getTime();
  const options = { weekday: 'short', month: 'short', day: 'numeric' };
  const label = isToday ? 'Today' : d.toLocaleDateString('en-US', options);
  document.querySelectorAll('.current-date-label').forEach(el => el.textContent = label);
}

function reloadCurrentPage() {
  const activePage = document.querySelector('.page.active');
  if (!activePage) return;
  const pageId = activePage.id.replace('page-', '');
  switch (pageId) {
    case 'dashboard': loadDashboard(); break;
    case 'tracker':   loadTracker(); break;
    case 'exercise':  loadExercise(); break;
  }
}

// ==================== DASHBOARD ====================
async function loadDashboard() {
  const summary = await fetchSummary();
  if (!summary) return;
  appState.summary = summary;

  // Ring
  const goal = summary.calorie_goal;
  const consumed = summary.calories_in;
  const pct = Math.min(consumed / goal, 1);
  const circumference = 2 * Math.PI * 54;
  const offset = circumference * (1 - pct);

  const ring = document.getElementById('cal-ring');
  if (ring) {
    ring.style.strokeDasharray = circumference;
    ring.style.strokeDashoffset = offset;
    ring.style.stroke = pct > 1 ? 'var(--danger)' : pct > 0.85 ? 'var(--warning)' : 'var(--accent)';
  }

  setEl('ring-cal-num', Math.round(consumed));
  setEl('ring-cal-goal', `/ ${goal} kcal`);
  setEl('dash-remaining', summary.remaining > 0 ? `${Math.round(summary.remaining)} kcal remaining` : `${Math.abs(Math.round(summary.remaining))} kcal over`);
  setEl('dash-burned', summary.calories_burned);
  setEl('dash-net', Math.round(summary.net_calories));
  setEl('dash-protein', `${summary.protein}g`);
  setEl('dash-carbs', `${summary.carbs}g`);
  setEl('dash-fat', `${summary.fat}g`);

  // Macro bars
  const proteinGoal = (goal * 0.30) / 4;
  const carbsGoal = (goal * 0.45) / 4;
  const fatGoal = (goal * 0.25) / 9;
  setBar('protein-bar', (summary.protein / proteinGoal) * 100);
  setBar('carbs-bar', (summary.carbs / carbsGoal) * 100);
  setBar('fat-bar', (summary.fat / fatGoal) * 100);
}

// ==================== FOOD TRACKER ====================
let currentMeal = 'lunch';
let selectedFood = null;

async function loadTracker() {
  const grouped = await fetchFoodLogs();
  renderFoodLogs(grouped);
  await loadDashboard();
}

async function fetchFoodLogs() {
  const res = await fetch(`${API.food}?action=get_logs&date=${appState.currentDate}`);
  return await res.json();
}

function renderFoodLogs(grouped) {
  const meals = {
    breakfast: { icon: '🌅', label: 'Breakfast' },
    lunch:     { icon: '☀️', label: 'Lunch' },
    dinner:    { icon: '🌙', label: 'Dinner' },
    snack:     { icon: '🍎', label: 'Snack' }
  };

  Object.entries(meals).forEach(([key, meta]) => {
    const items = grouped[key] || [];
    const totalCal = items.reduce((s, i) => s + parseFloat(i.calories), 0);
    const container = document.getElementById(`meal-${key}`);
    if (!container) return;

    container.innerHTML = `
      <div class="meal-header">
        <div class="meal-title">${meta.icon} ${meta.label}</div>
        <div style="display:flex;align-items:center;gap:8px">
          <span class="meal-cal">${Math.round(totalCal)} kcal</span>
          <button class="btn btn-secondary btn-sm" onclick="openFoodSearch('${key}')">+ Add</button>
        </div>
      </div>
      ${items.length === 0 ? '<div class="food-item text-muted" style="font-size:13px;color:var(--text-muted);padding:16px">Nothing logged yet</div>' : ''}
      ${items.map(item => `
        <div class="food-item">
          <div>
            <div class="food-name">${item.name_fr || item.name}</div>
            <div class="food-details">${item.quantity_g}g &bull; P:${item.protein}g C:${item.carbs}g F:${item.fat}g</div>
          </div>
          <div style="display:flex;align-items:center;gap:12px">
            <span class="food-cal">${Math.round(item.calories)}</span>
            <button class="btn btn-danger btn-icon" onclick="deleteLog(${item.id})">✕</button>
          </div>
        </div>
      `).join('')}
    `;
  });
}

function openFoodSearch(meal) {
  currentMeal = meal;
  selectedFood = null;
  document.getElementById('food-search-input').value = '';
  document.getElementById('food-results').innerHTML = '';
  document.getElementById('food-modal').classList.add('open');
  document.getElementById('add-food-form').style.display = 'none';
  document.getElementById('food-search-input').focus();
}

function closeFoodModal() {
  document.getElementById('food-modal').classList.remove('open');
}

let searchTimeout;
async function searchFoods(q) {
  clearTimeout(searchTimeout);
  if (!q || q.length < 2) { document.getElementById('food-results').innerHTML = ''; return; }
  searchTimeout = setTimeout(async () => {
    const res = await fetch(`${API.food}?action=search&q=${encodeURIComponent(q)}`);
    const foods = await res.json();
    renderFoodResults(foods);
  }, 300);
}

function renderFoodResults(foods) {
  const container = document.getElementById('food-results');
  if (!foods.length) {
    container.innerHTML = '<div class="text-muted" style="text-align:center;padding:24px;font-size:13px">No results found</div>';
    return;
  }
  container.innerHTML = foods.map(f => `
    <div class="food-result" onclick="selectFood(${JSON.stringify(f).replace(/"/g,'&quot;')})">
      <div>
        <div style="font-weight:600;font-size:14px">${f.name_fr || f.name}</div>
        <div style="font-size:11px;color:var(--text-muted)">${f.name} &bull; ${f.category}</div>
      </div>
      <div style="text-align:right">
        <div style="font-weight:700;color:var(--accent)">${f.calories_per_100g}</div>
        <div style="font-size:10px;color:var(--text-muted)">kcal/100g</div>
      </div>
    </div>
  `).join('');
}

function selectFood(food) {
  selectedFood = food;
  document.querySelectorAll('.food-result').forEach(el => el.classList.remove('selected'));

  document.getElementById('add-food-form').style.display = 'block';
  document.getElementById('selected-food-name').textContent = food.name_fr || food.name;
  document.getElementById('food-quantity').value = 100;
  updateCalcPreview();
}

function updateCalcPreview() {
  if (!selectedFood) return;
  const qty = parseFloat(document.getElementById('food-quantity').value) || 0;
  const factor = qty / 100;
  document.getElementById('preview-cal').textContent = Math.round(selectedFood.calories_per_100g * factor);
  document.getElementById('preview-protein').textContent = Math.round(selectedFood.protein_per_100g * factor * 10) / 10;
  document.getElementById('preview-carbs').textContent = Math.round(selectedFood.carbs_per_100g * factor * 10) / 10;
  document.getElementById('preview-fat').textContent = Math.round(selectedFood.fat_per_100g * factor * 10) / 10;
}

async function addFoodToLog() {
  if (!selectedFood) return;
  const qty = document.getElementById('food-quantity').value;
  const fd = new FormData();
  fd.append('action', 'log');
  fd.append('food_id', selectedFood.id);
  fd.append('quantity', qty);
  fd.append('meal_type', currentMeal);
  fd.append('log_date', appState.currentDate);
  const res = await fetch(API.food, { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    closeFoodModal();
    loadTracker();
  }
}

async function deleteLog(logId) {
  const fd = new FormData();
  fd.append('action', 'delete_log');
  fd.append('log_id', logId);
  await fetch(API.food, { method: 'POST', body: fd });
  loadTracker();
}

// ==================== MEAL PLANS ====================
let currentPlan = null;
let currentDay = 1;

async function loadPlans() {
  document.getElementById('plan-content').innerHTML = `
    <div class="empty-state">
      <div class="icon">🥗</div>
      <p>Generate a personalized 7-day meal plan based on your goals</p>
      <button class="btn btn-primary" style="width:auto;margin-top:16px" onclick="generatePlan()">
        Generate My Meal Plan
      </button>
    </div>
  `;
}

async function generatePlan() {
  const btn = document.getElementById('gen-plan-btn');
  if (btn) setLoading(btn, true);

  const res = await fetch(API.plans, {
    method: 'POST',
    body: new URLSearchParams({ action: 'generate' })
  });
  const data = await res.json();
  if (btn) setLoading(btn, false);

  if (data.success) {
    currentPlan = data;
    renderMealPlan(data);
  }
}

function renderMealPlan(plan) {
  const container = document.getElementById('plan-content');
  const goalLabels = { lose_weight: '🔥 Weight Loss', maintain: '⚖️ Maintenance', gain_weight: '💪 Muscle Gain' };

  container.innerHTML = `
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
      <div>
        <h3 style="font-family:var(--font-display);font-size:18px">${plan.plan_name}</h3>
        <p style="font-size:13px;color:var(--text-muted)">${goalLabels[plan.goal]} &bull; ${plan.calorie_goal} kcal/day</p>
      </div>
      <button class="btn btn-secondary btn-sm" onclick="generatePlan()">🔄 Regenerate</button>
    </div>
    <div class="day-tabs">
      ${Object.keys(plan.days).map(d => `
        <div class="day-tab ${d == 1 ? 'active' : ''}" onclick="switchDay(${d}, this)">Day ${d}</div>
      `).join('')}
    </div>
    <div id="day-content"></div>
  `;

  currentDay = 1;
  renderDayPlan(plan.days[1]);
}

function switchDay(day, el) {
  document.querySelectorAll('.day-tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  currentDay = day;
  renderDayPlan(currentPlan.days[day]);
}

function renderDayPlan(dayData) {
  const meals = { breakfast: '🌅', lunch: '☀️', dinner: '🌙', snack: '🍎' };
  const container = document.getElementById('day-content');
  let html = '';
  let dayTotal = 0;

  Object.entries(meals).forEach(([meal, icon]) => {
    const mealData = dayData[meal];
    if (!mealData) return;
    dayTotal += mealData.total_calories;
    html += `
      <div class="card" style="margin-bottom:12px">
        <div class="card-title">${icon} ${meal.charAt(0).toUpperCase() + meal.slice(1)} &nbsp;<span style="font-size:13px;color:var(--text-muted);font-weight:400">${Math.round(mealData.total_calories)} kcal</span></div>
        ${mealData.items.map(item => `
          <div class="meal-plan-item">
            <div>
              <div style="font-weight:600;font-size:14px">${item.food_fr || item.food_name}</div>
              <div style="font-size:12px;color:var(--text-muted)">${item.quantity_g}g</div>
            </div>
            <div style="text-align:right">
              <div style="color:var(--accent);font-weight:700">${item.calories} kcal</div>
              <div style="font-size:11px;color:var(--text-muted)">P:${item.protein}g C:${item.carbs}g F:${item.fat}g</div>
            </div>
          </div>
        `).join('')}
      </div>
    `;
  });

  html += `<div class="card" style="background:rgba(0,229,160,0.05);border-color:rgba(0,229,160,0.2)">
    <div style="display:flex;justify-content:space-between;font-size:14px">
      <span style="font-weight:600">📊 Day Total</span>
      <span style="color:var(--accent);font-weight:700">${Math.round(dayTotal)} kcal</span>
    </div>
  </div>`;

  container.innerHTML = html;
}

// ==================== EXERCISE ====================
async function loadExercise() {
  const res = await fetch(`${API.plans}?action=get_exercises&date=${appState.currentDate}`);
  const data = await res.json();
  renderExerciseLogs(data.logs || []);

  // Populate exercise select
  const sel = document.getElementById('exercise-select');
  if (sel && data.exercise_list) {
    sel.innerHTML = data.exercise_list.map(e => `<option value="${e}">${e}</option>`).join('');
  }
}

function renderExerciseLogs(logs) {
  const container = document.getElementById('exercise-list');
  if (!container) return;
  if (!logs.length) {
    container.innerHTML = '<div class="empty-state"><div class="icon">🏃</div><p>No exercise logged for this day</p></div>';
    return;
  }
  const totalBurned = logs.reduce((s, l) => s + parseFloat(l.calories_burned), 0);
  container.innerHTML = `
    <div style="text-align:center;margin-bottom:16px">
      <div style="font-family:var(--font-display);font-size:32px;font-weight:800;color:var(--accent2)">${Math.round(totalBurned)}</div>
      <div style="font-size:13px;color:var(--text-muted)">Total Calories Burned</div>
    </div>
    ${logs.map(log => `
      <div class="exercise-item">
        <div class="exercise-icon">🔥</div>
        <div style="flex:1">
          <div style="font-weight:600;font-size:14px">${log.exercise_name}</div>
          <div style="font-size:12px;color:var(--text-muted)">${log.duration_minutes} min &bull; ${log.exercise_type}</div>
        </div>
        <div style="display:flex;align-items:center;gap:12px">
          <div style="text-align:right">
            <div style="color:var(--accent2);font-weight:700">${Math.round(log.calories_burned)} kcal</div>
          </div>
          <button class="btn btn-danger btn-icon" onclick="deleteExercise(${log.id})">✕</button>
        </div>
      </div>
    `).join('')}
  `;
}

async function logExercise() {
  const name = document.getElementById('exercise-select').value;
  const duration = document.getElementById('exercise-duration').value;
  if (!name || !duration) return;

  const fd = new FormData();
  fd.append('action', 'log_exercise');
  fd.append('exercise_name', name);
  fd.append('duration', duration);
  fd.append('log_date', appState.currentDate);
  const res = await fetch(API.plans, { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    showToast(`Logged! ${data.calories_burned} kcal burned 🔥`);
    loadExercise();
  }
}

async function deleteExercise(id) {
  const fd = new FormData();
  fd.append('action', 'delete_exercise');
  fd.append('log_id', id);
  await fetch(API.plans, { method: 'POST', body: fd });
  loadExercise();
}

// ==================== REPORTS ====================
async function loadReports() {
  const res = await fetch(`${API.food}?action=get_weekly`);
  const data = await res.json();
  renderWeeklyChart(data.weekly || []);
  renderWeightChart(data.weight_history || []);
}

function renderWeeklyChart(weekly) {
  const canvas = document.getElementById('weekly-chart');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');

  const labels = weekly.map(w => {
    const d = new Date(w.log_date + 'T00:00:00');
    return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
  });
  const calories = weekly.map(w => Math.round(w.calories));
  const burned = weekly.map(w => Math.round(w.burned));
  const goal = appState.user?.calorie_goal || appState.user?.daily_calorie_goal || 2000;

  if (appState.chart) appState.chart.destroy();

  appState.chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        { label: 'Consumed', data: calories, backgroundColor: 'rgba(0,229,160,0.7)', borderRadius: 6 },
        { label: 'Burned', data: burned, backgroundColor: 'rgba(255,107,53,0.7)', borderRadius: 6 },
        { label: 'Goal', data: labels.map(() => goal), type: 'line', borderColor: 'rgba(74,158,255,0.8)', backgroundColor: 'transparent', borderDash: [5,5], pointRadius: 0, borderWidth: 2 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#6b7fa3' } } },
      scales: {
        x: { ticks: { color: '#6b7fa3' }, grid: { color: '#1e2d45' } },
        y: { ticks: { color: '#6b7fa3' }, grid: { color: '#1e2d45' } }
      }
    }
  });
}

function renderWeightChart(history) {
  const canvas = document.getElementById('weight-chart');
  if (!canvas || !history.length) return;
  const ctx = canvas.getContext('2d');

  const labels = history.map(h => h.log_date);
  const weights = history.map(h => h.weight_kg);

  if (appState.weightChart) appState.weightChart.destroy();

  appState.weightChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{ label: 'Weight (kg)', data: weights, borderColor: 'var(--accent3)', backgroundColor: 'rgba(74,158,255,0.1)', fill: true, tension: 0.4, pointBackgroundColor: 'var(--accent3)' }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#6b7fa3' } } },
      scales: {
        x: { ticks: { color: '#6b7fa3' }, grid: { color: '#1e2d45' } },
        y: { ticks: { color: '#6b7fa3' }, grid: { color: '#1e2d45' } }
      }
    }
  });
}

// ==================== PROFILE ====================
async function loadProfile() {
  const res = await fetch(`${API.auth}?action=get_profile`);
  const user = await res.json();
  appState.user = user;

  document.getElementById('prof-name').textContent = user.first_name || user.username;
  document.getElementById('prof-goal').textContent = { lose_weight: '🔥 Lose Weight', maintain: '⚖️ Maintain', gain_weight: '💪 Gain Muscle' }[user.goal] || user.goal;
  setInput('prof-age', user.age);
  setInput('prof-gender', user.gender);
  setInput('prof-height', user.height_cm);
  setInput('prof-weight', user.weight_kg);
  setInput('prof-activity', user.activity_level);
  setInput('prof-goal-select', user.goal);
  setEl('prof-bmr', `${user.bmr} kcal`);
  setEl('prof-tdee', `${user.tdee} kcal`);
  setEl('prof-calgoal', `${user.daily_calorie_goal} kcal`);

  const bmi = user.bmi;
  setEl('prof-bmi', bmi);
  const bmiPct = Math.min(Math.max((bmi - 15) / (40 - 15) * 100, 0), 100);
  const marker = document.getElementById('bmi-marker');
  if (marker) marker.style.left = bmiPct + '%';

  const bmiLabel = bmi < 18.5 ? 'Underweight' : bmi < 25 ? 'Normal' : bmi < 30 ? 'Overweight' : 'Obese';
  const bmiColor = bmi < 18.5 ? 'var(--accent3)' : bmi < 25 ? 'var(--accent)' : bmi < 30 ? 'var(--warning)' : 'var(--danger)';
  setEl('bmi-label', bmiLabel);
  const bmiEl = document.getElementById('prof-bmi');
  if (bmiEl) bmiEl.style.color = bmiColor;
}

async function saveProfile() {
  const fd = new FormData();
  fd.append('action', 'update_profile');
  fd.append('age', document.getElementById('prof-age').value);
  fd.append('gender', document.getElementById('prof-gender').value);
  fd.append('height', document.getElementById('prof-height').value);
  fd.append('weight', document.getElementById('prof-weight').value);
  fd.append('activity_level', document.getElementById('prof-activity').value);
  fd.append('goal', document.getElementById('prof-goal-select').value);
  const res = await fetch(API.auth, { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    appState.user = { ...appState.user, daily_calorie_goal: data.calorie_goal };
    showToast('Profile updated! New calorie goal: ' + data.calorie_goal + ' kcal ✅');
    loadProfile();
  }
}

// ==================== CALCULATOR ====================
function loadCalculator() {
  // Already rendered in HTML, just setup
}

function loadAICoach() {
  // Fetch latest summary for AI context
  fetchSummary().then(s => { if(s) appState.summary = s; });
}

function calculateBMR() {
  const weight = parseFloat(document.getElementById('calc-weight').value);
  const height = parseFloat(document.getElementById('calc-height').value);
  const age    = parseInt(document.getElementById('calc-age').value);
  const gender = document.getElementById('calc-gender').value;
  const activity = document.getElementById('calc-activity').value;
  const goal = document.getElementById('calc-goal').value;

  if (!weight || !height || !age) return;

  const actMult = { sedentary:1.2, light:1.375, moderate:1.55, active:1.725, very_active:1.9 };
  let bmr = gender === 'male'
    ? 88.362 + (13.397*weight) + (4.799*height) - (5.677*age)
    : 447.593 + (9.247*weight) + (3.098*height) - (4.330*age);

  const tdee = bmr * (actMult[activity] || 1.55);
  const goalAdj = goal === 'lose_weight' ? tdee - 500 : goal === 'gain_weight' ? tdee + 300 : tdee;
  const bmi = weight / ((height/100)**2);
  const bmiLabel = bmi < 18.5 ? 'Underweight' : bmi < 25 ? 'Normal' : bmi < 30 ? 'Overweight' : 'Obese';

  document.getElementById('calc-results').style.display = 'block';
  setEl('calc-bmr', Math.round(bmr) + ' kcal');
  setEl('calc-tdee', Math.round(tdee) + ' kcal');
  setEl('calc-goal-cal', Math.round(goalAdj) + ' kcal');
  setEl('calc-bmi', bmi.toFixed(1) + ' — ' + bmiLabel);
  setEl('calc-protein', Math.round(weight * 2) + 'g – ' + Math.round(weight * 2.5) + 'g');
  setEl('calc-ideal-weight', gender === 'male'
    ? Math.round(50 + 2.3 * ((height/2.54) - 60)) + ' kg'
    : Math.round(45.5 + 2.3 * ((height/2.54) - 60)) + ' kg');
}

// ==================== UTILITIES ====================
async function fetchSummary() {
  const res = await fetch(`${API.food}?action=get_summary&date=${appState.currentDate}`);
  return await res.json();
}

function updateUserDisplay() {
  const u = appState.user;
  if (!u) return;
  setEl('sidebar-username', u.first_name || u.username);
  setEl('sidebar-goal', { lose_weight: '🔥 Lose Weight', maintain: '⚖️ Maintain', gain_weight: '💪 Gain Muscle' }[u.goal] || '');
}

function setEl(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

function setInput(id, val) {
  const el = document.getElementById(id);
  if (el) el.value = val;
}

function setBar(id, pct) {
  const el = document.getElementById(id);
  if (el) el.style.width = Math.min(pct, 100) + '%';
}

function setLoading(btn, loading) {
  if (!btn) return;
  if (loading) {
    btn._text = btn.textContent;
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled = true;
  } else {
    btn.textContent = btn._text;
    btn.disabled = false;
  }
}

function showAlert(id, msg, type = 'error') {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = msg;
  el.className = `alert alert-${type} show`;
}

function clearAlert(id) {
  const el = document.getElementById(id);
  if (el) el.className = 'alert';
}

function showToast(msg) {
  const toast = document.createElement('div');
  toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:14px 20px;font-size:14px;font-weight:500;z-index:9999;animation:fadeIn 0.3s ease;box-shadow:0 8px 32px rgba(0,0,0,0.4)';
  toast.textContent = msg;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

function toggleSidebar() {
  document.querySelector('.sidebar').classList.toggle('open');
  document.getElementById('sidebar-overlay').classList.toggle('open');
}

function closeSidebar() {
  document.querySelector('.sidebar').classList.remove('open');
  document.getElementById('sidebar-overlay').classList.remove('open');
}

// ==================== CUSTOM FOOD ====================
async function addCustomFood() {
  const fd = new FormData();
  fd.append('action', 'add_custom');
  fd.append('name', document.getElementById('custom-name').value);
  fd.append('calories', document.getElementById('custom-cal').value);
  fd.append('protein', document.getElementById('custom-protein').value);
  fd.append('carbs', document.getElementById('custom-carbs').value);
  fd.append('fat', document.getElementById('custom-fat').value);
  const res = await fetch(API.food, { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    document.getElementById('custom-food-modal').classList.remove('open');
    showToast('Custom food added! ✅');
  }
}
