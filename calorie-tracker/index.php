<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NutriTrack Pro — Calorie Tracker</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<!-- ===== AUTH SECTION ===== -->
<div id="auth-section" class="auth-page">
  <div id="login-form" class="auth-card">
    <div class="auth-logo">🥗 NutriTrack</div>
    <p class="auth-subtitle">Track your nutrition. Reach your goals.</p>
    <div id="login-alert" class="alert"></div>
    <form onsubmit="handleLogin(event)">
      <div class="form-group">
        <label class="form-label">Email</label>
        <input id="login-email" type="email" class="form-input" placeholder="your@email.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input id="login-password" type="password" class="form-input" placeholder="••••••••" required>
      </div>
      <br>
      <button type="submit" class="btn btn-primary">Sign In</button>
    </form>
    <p style="text-align:center;margin-top:20px;font-size:14px;color:var(--text-muted)">
      No account? <a href="#" onclick="switchAuthMode('register')" style="color:var(--accent)">Create one</a>
    </p>
  </div>

  <div id="register-form" class="auth-card" style="display:none;max-width:560px">
    <div class="auth-logo">🥗 NutriTrack</div>
    <p class="auth-subtitle">Set up your personalized nutrition profile</p>
    <div id="reg-alert" class="alert"></div>
    <form onsubmit="handleRegister(event)">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">First Name</label>
          <input name="first_name" type="text" class="form-input" placeholder="Ahmed" required>
        </div>
        <div class="form-group">
          <label class="form-label">Username</label>
          <input name="username" type="text" class="form-input" placeholder="ahmed99" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input name="email" type="email" class="form-input" placeholder="your@email.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input name="password" type="password" class="form-input" placeholder="Min 6 characters" minlength="6" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Age</label>
          <input name="age" type="number" class="form-input" value="25" min="10" max="100" required>
        </div>
        <div class="form-group">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-input">
            <option value="male">Male</option>
            <option value="female">Female</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Height (cm)</label>
          <input name="height" type="number" class="form-input" value="175" min="100" max="250" required>
        </div>
        <div class="form-group">
          <label class="form-label">Weight (kg)</label>
          <input name="weight" type="number" class="form-input" value="70" min="30" max="300" step="0.1" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Activity Level</label>
        <select name="activity_level" class="form-input">
          <option value="sedentary">Sedentary (office job, no exercise)</option>
          <option value="light">Light (exercise 1-3x/week)</option>
          <option value="moderate" selected>Moderate (exercise 3-5x/week)</option>
          <option value="active">Active (exercise 6-7x/week)</option>
          <option value="very_active">Very Active (athlete/physical job)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">My Goal</label>
        <select name="goal" class="form-input">
          <option value="lose_weight">🔥 Lose Weight (-500 kcal/day)</option>
          <option value="maintain" selected>⚖️ Maintain Weight</option>
          <option value="gain_weight">💪 Gain Muscle (+300 kcal/day)</option>
        </select>
      </div>
      <br>
      <button type="submit" class="btn btn-primary">Create My Account & Calculate Goals</button>
    </form>
    <p style="text-align:center;margin-top:20px;font-size:14px;color:var(--text-muted)">
      Have an account? <a href="#" onclick="switchAuthMode('login')" style="color:var(--accent)">Sign in</a>
    </p>
  </div>
</div>

<!-- ===== APP SECTION ===== -->
<div id="app-section" class="app-layout" style="display:none">
  
  <!-- Sidebar -->
  <nav class="sidebar">
    <div class="sidebar-logo">🥗 NutriTrack</div>
    
    <button class="nav-item active" data-page="dashboard" onclick="navigateTo('dashboard')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Dashboard
    </button>
    <button class="nav-item" data-page="tracker" onclick="navigateTo('tracker')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
      Food Tracker
    </button>
    <button class="nav-item" data-page="exercise" onclick="navigateTo('exercise')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 12h8M12 8v8"/></svg>
      Exercise
    </button>
    <button class="nav-item" data-page="plans" onclick="navigateTo('plans')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      Meal Plans
    </button>
    <button class="nav-item" data-page="reports" onclick="navigateTo('reports')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      Reports
    </button>
    <button class="nav-item" data-page="calculator" onclick="navigateTo('calculator')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="19" rx="2"/><line x1="8" y1="10" x2="8" y2="10"/><line x1="12" y1="10" x2="12" y2="10"/><line x1="16" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="8" y2="14"/><line x1="12" y1="14" x2="12" y2="14"/><line x1="16" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/></svg>
      Calculator
    </button>
    <button class="nav-item" data-page="ai-coach" onclick="navigateTo('ai-coach')" style="border:1px solid rgba(0,229,160,0.2);margin:4px 12px;border-radius:10px;background:rgba(0,229,160,0.05)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a10 10 0 1 0 10 10"/><path d="M12 6v6l4 2"/><circle cx="19" cy="5" r="3" fill="var(--accent)" stroke="none"/></svg>
      <span style="color:var(--accent);font-weight:700">AI Coach ✨</span>
    </button>
    <button class="nav-item" data-page="profile" onclick="navigateTo('profile')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Profile
    </button>

    <div class="sidebar-bottom">
      <div style="padding:0 16px 12px;font-size:13px">
        <div id="sidebar-username" style="font-weight:600"></div>
        <div id="sidebar-goal" style="color:var(--text-muted);font-size:12px"></div>
      </div>
      <button class="nav-item" onclick="handleLogout()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Sign Out
      </button>
    </div>
  </nav>

  <!-- Mobile toggle -->
  <button class="mobile-menu-btn" onclick="toggleSidebar()">☰</button>
  <div class="overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

  <!-- Main Content -->
  <main class="main-content">

    <!-- ===== DASHBOARD ===== -->
    <div id="page-dashboard" class="page active">
      <div class="page-header">
        <div>
          <div class="page-title">Dashboard</div>
          <div class="page-subtitle">Track your daily nutrition</div>
        </div>
        <div class="date-nav">
          <button class="btn btn-secondary btn-icon" onclick="changeDate(-1)">‹</button>
          <span class="current-date-label">Today</span>
          <button class="btn btn-secondary btn-icon" onclick="changeDate(1)">›</button>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start">
        <!-- Calorie Ring -->
        <div class="card" style="text-align:center">
          <div class="card-title" style="justify-content:center">🎯 Daily Calories</div>
          <div class="calorie-ring-container">
            <svg width="160" height="160" class="calorie-ring" viewBox="0 0 128 128">
              <circle cx="64" cy="64" r="54" class="ring-bg"/>
              <circle id="cal-ring" cx="64" cy="64" r="54" class="ring-progress"
                style="stroke-dasharray:339.29;stroke-dashoffset:339.29"/>
            </svg>
            <div class="ring-text">
              <span class="ring-calories text-accent" id="ring-cal-num">0</span>
              <span class="ring-label" id="ring-cal-goal">/ 2000 kcal</span>
            </div>
          </div>
          <div style="margin-top:12px;font-size:14px;color:var(--text-muted)" id="dash-remaining">Loading...</div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px">
            <div class="macro-item">
              <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px">🔥 Burned</div>
              <div class="macro-value text-accent2" id="dash-burned">0</div>
              <div style="font-size:10px;color:var(--text-muted)">kcal</div>
            </div>
            <div class="macro-item">
              <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px">⚡ Net</div>
              <div class="macro-value" id="dash-net">0</div>
              <div style="font-size:10px;color:var(--text-muted)">kcal</div>
            </div>
          </div>
        </div>

        <!-- Macros -->
        <div>
          <div class="card">
            <div class="card-title">🧬 Macronutrients</div>
            <div class="macro-grid">
              <div class="macro-item">
                <div class="macro-label">Protein</div>
                <div class="macro-value protein-color" id="dash-protein">0g</div>
                <div class="macro-bar"><div class="macro-bar-fill protein-color" id="protein-bar" style="width:0%"></div></div>
              </div>
              <div class="macro-item">
                <div class="macro-label">Carbs</div>
                <div class="macro-value carbs-color" id="dash-carbs">0g</div>
                <div class="macro-bar"><div class="macro-bar-fill carbs-color" id="carbs-bar" style="width:0%"></div></div>
              </div>
              <div class="macro-item">
                <div class="macro-label">Fat</div>
                <div class="macro-value fat-color" id="dash-fat">0g</div>
                <div class="macro-bar"><div class="macro-bar-fill fat-color" id="fat-bar" style="width:0%"></div></div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-title">⚡ Quick Actions</div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
              <button class="btn btn-secondary" onclick="navigateTo('tracker')">🍽️ Log Food</button>
              <button class="btn btn-secondary" onclick="navigateTo('exercise')">🏃 Log Exercise</button>
              <button class="btn btn-secondary" onclick="navigateTo('plans')">📋 View Meal Plan</button>
              <button class="btn btn-secondary" onclick="navigateTo('reports')">📊 Reports</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== FOOD TRACKER ===== -->
    <div id="page-tracker" class="page">
      <div class="page-header">
        <div>
          <div class="page-title">Food Tracker</div>
          <div class="page-subtitle">Log every meal, every day</div>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
          <div class="date-nav">
            <button class="btn btn-secondary btn-icon" onclick="changeDate(-1)">‹</button>
            <span class="current-date-label">Today</span>
            <button class="btn btn-secondary btn-icon" onclick="changeDate(1)">›</button>
          </div>
          <button class="btn btn-secondary" onclick="document.getElementById('custom-food-modal').classList.add('open')">+ Custom Food</button>
        </div>
      </div>

      <div id="meal-breakfast" class="meal-section"></div>
      <div id="meal-lunch" class="meal-section"></div>
      <div id="meal-dinner" class="meal-section"></div>
      <div id="meal-snack" class="meal-section"></div>
    </div>

    <!-- ===== EXERCISE ===== -->
    <div id="page-exercise" class="page">
      <div class="page-header">
        <div>
          <div class="page-title">Exercise Tracker</div>
          <div class="page-subtitle">Log your workouts and calories burned</div>
        </div>
        <div class="date-nav">
          <button class="btn btn-secondary btn-icon" onclick="changeDate(-1)">‹</button>
          <span class="current-date-label">Today</span>
          <button class="btn btn-secondary btn-icon" onclick="changeDate(1)">›</button>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start">
        <div class="card">
          <div class="card-title">🏋️ Log Exercise</div>
          <div class="form-group">
            <label class="form-label">Exercise</label>
            <select id="exercise-select" class="form-input">
              <option>Loading...</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Duration (minutes)</label>
            <input id="exercise-duration" type="number" class="form-input" value="30" min="5" max="300">
          </div>
          <br>
          <button class="btn btn-primary" onclick="logExercise()">🔥 Log Exercise</button>
        </div>
        <div>
          <div class="card">
            <div class="card-title">Today's Activity</div>
            <div id="exercise-list"><div class="empty-state"><div class="icon">🏃</div><p>No exercise logged yet</p></div></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== MEAL PLANS ===== -->
    <div id="page-plans" class="page">
      <div class="page-header">
        <div>
          <div class="page-title">Meal Plans</div>
          <div class="page-subtitle">AI-generated nutrition plans tailored for you</div>
        </div>
        <button id="gen-plan-btn" class="btn btn-primary" style="width:auto" onclick="generatePlan()">
          ✨ Generate New Plan
        </button>
      </div>
      <div class="card" id="plan-content">
        <div class="empty-state">
          <div class="icon">🥗</div>
          <p>Generate your personalized 7-day meal plan</p>
          <button class="btn btn-primary" style="width:auto;margin-top:16px" onclick="generatePlan()">Generate Meal Plan</button>
        </div>
      </div>
    </div>

    <!-- ===== REPORTS ===== -->
    <div id="page-reports" class="page">
      <div class="page-header">
        <div class="page-title">Reports & Analytics</div>
      </div>
      <div class="card">
        <div class="card-title">📊 Weekly Calories (Last 7 Days)</div>
        <div class="chart-container" style="height:280px">
          <canvas id="weekly-chart"></canvas>
        </div>
      </div>
      <div class="card">
        <div class="card-title">⚖️ Weight Progress (Last 30 Days)</div>
        <div class="chart-container" style="height:220px">
          <canvas id="weight-chart"></canvas>
        </div>
      </div>
    </div>

    <!-- ===== CALCULATOR ===== -->
    <div id="page-calculator" class="page">
      <div class="page-header">
        <div class="page-title">Nutrition Calculator</div>
        <div class="page-subtitle">BMR, TDEE, BMI and more</div>
      </div>
      <div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">
        <div class="card">
          <div class="card-title">📐 Your Stats</div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Weight (kg)</label>
              <input id="calc-weight" type="number" class="form-input" value="70" step="0.1">
            </div>
            <div class="form-group">
              <label class="form-label">Height (cm)</label>
              <input id="calc-height" type="number" class="form-input" value="175">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Age</label>
              <input id="calc-age" type="number" class="form-input" value="25">
            </div>
            <div class="form-group">
              <label class="form-label">Gender</label>
              <select id="calc-gender" class="form-input">
                <option value="male">Male</option>
                <option value="female">Female</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Activity Level</label>
            <select id="calc-activity" class="form-input">
              <option value="sedentary">Sedentary</option>
              <option value="light">Light Active</option>
              <option value="moderate" selected>Moderate</option>
              <option value="active">Very Active</option>
              <option value="very_active">Athlete</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Goal</label>
            <select id="calc-goal" class="form-input">
              <option value="lose_weight">Lose Weight</option>
              <option value="maintain" selected>Maintain</option>
              <option value="gain_weight">Gain Muscle</option>
            </select>
          </div>
          <br>
          <button class="btn btn-primary" onclick="calculateBMR()">Calculate</button>
        </div>

        <div id="calc-results" style="display:none">
          <div class="stats-grid" style="grid-template-columns:1fr 1fr">
            <div class="stat-card">
              <div class="stat-icon" style="background:rgba(0,229,160,0.12);font-size:24px">🔥</div>
              <div class="stat-content">
                <div class="value text-accent" id="calc-bmr">—</div>
                <div class="label">BMR (Basal Metabolic Rate)</div>
              </div>
            </div>
            <div class="stat-card">
              <div class="stat-icon" style="background:rgba(74,158,255,0.12);font-size:24px">⚡</div>
              <div class="stat-content">
                <div class="value text-accent3" id="calc-tdee">—</div>
                <div class="label">TDEE (Daily Energy)</div>
              </div>
            </div>
            <div class="stat-card">
              <div class="stat-icon" style="background:rgba(255,107,53,0.12);font-size:24px">🎯</div>
              <div class="stat-content">
                <div class="value text-accent2" id="calc-goal-cal">—</div>
                <div class="label">Recommended Goal</div>
              </div>
            </div>
            <div class="stat-card">
              <div class="stat-icon" style="background:rgba(255,210,42,0.12);font-size:24px">📏</div>
              <div class="stat-content">
                <div class="value text-warning" id="calc-bmi">—</div>
                <div class="label">BMI</div>
              </div>
            </div>
            <div class="stat-card">
              <div class="stat-icon" style="background:rgba(0,229,160,0.12);font-size:24px">💪</div>
              <div class="stat-content">
                <div class="value" id="calc-protein">—</div>
                <div class="label">Recommended Protein</div>
              </div>
            </div>
            <div class="stat-card">
              <div class="stat-icon" style="background:rgba(74,158,255,0.12);font-size:24px">⚖️</div>
              <div class="stat-content">
                <div class="value" id="calc-ideal-weight">—</div>
                <div class="label">Ideal Body Weight</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== PROFILE ===== -->
    <div id="page-profile" class="page">
      <div class="page-header">
        <div class="page-title">My Profile</div>
      </div>
      <div style="display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start">
        <div>
          <div class="card" style="text-align:center">
            <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent3));display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 16px">🙂</div>
            <div id="prof-name" style="font-family:var(--font-display);font-size:20px;font-weight:700"></div>
            <div id="prof-goal" style="color:var(--text-muted);font-size:13px;margin-top:4px"></div>
          </div>
          <div class="card">
            <div class="card-title">📊 My Stats</div>
            <div style="display:flex;flex-direction:column;gap:12px">
              <div style="display:flex;justify-content:space-between;font-size:14px">
                <span class="text-muted">BMR</span><span id="prof-bmr" style="font-weight:600">—</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:14px">
                <span class="text-muted">TDEE</span><span id="prof-tdee" style="font-weight:600">—</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:14px">
                <span class="text-muted">Daily Goal</span><span id="prof-calgoal" style="font-weight:600;color:var(--accent)">—</span>
              </div>
            </div>

            <div style="margin-top:20px">
              <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                <span class="text-muted" style="font-size:13px">BMI</span>
                <span id="prof-bmi" style="font-weight:700;font-size:18px">—</span>
              </div>
              <div id="bmi-label" style="font-size:12px;color:var(--text-muted);margin-bottom:6px"></div>
              <div class="bmi-scale"><div class="bmi-marker" id="bmi-marker"></div></div>
              <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--text-muted);margin-top:4px">
                <span>Thin</span><span>Normal</span><span>Over</span><span>Obese</span>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-title">✏️ Update Profile</div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Age</label>
              <input id="prof-age" type="number" class="form-input">
            </div>
            <div class="form-group">
              <label class="form-label">Gender</label>
              <select id="prof-gender" class="form-input">
                <option value="male">Male</option>
                <option value="female">Female</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Height (cm)</label>
              <input id="prof-height" type="number" class="form-input">
            </div>
            <div class="form-group">
              <label class="form-label">Weight (kg)</label>
              <input id="prof-weight" type="number" class="form-input" step="0.1">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Activity Level</label>
            <select id="prof-activity" class="form-input">
              <option value="sedentary">Sedentary</option>
              <option value="light">Light Active (1-3x/week)</option>
              <option value="moderate">Moderate (3-5x/week)</option>
              <option value="active">Very Active (6-7x/week)</option>
              <option value="very_active">Athlete</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">My Goal</label>
            <select id="prof-goal-select" class="form-input">
              <option value="lose_weight">🔥 Lose Weight</option>
              <option value="maintain">⚖️ Maintain Weight</option>
              <option value="gain_weight">💪 Gain Muscle</option>
            </select>
          </div>
          <br>
          <button class="btn btn-primary" style="width:auto;padding:12px 32px" onclick="saveProfile()">💾 Save Changes</button>
        </div>
      </div>
    </div>

    <!-- ===== AI COACH ===== -->
    <div id="page-ai-coach" class="page">
      <div class="page-header">
        <div>
          <div class="page-title">🤖 AI Nutrition Coach</div>
          <div class="page-subtitle">Powered by Claude AI — Programme makla &amp; entraînement personnalisé</div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px">
        <div onclick="askAI('meal_plan')" style="background:linear-gradient(135deg,rgba(0,229,160,0.12),rgba(0,229,160,0.04));border:1px solid rgba(0,229,160,0.25);border-radius:16px;padding:20px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
          <div style="font-size:32px;margin-bottom:12px">🍽️</div>
          <div style="font-family:var(--font-display);font-weight:700;font-size:15px;margin-bottom:6px">Programme Makla</div>
          <div style="font-size:12px;color:var(--text-muted)">Plan alimentaire 7 jours selon tes calories et objectif</div>
        </div>
        <div onclick="askAI('workout_plan')" style="background:linear-gradient(135deg,rgba(255,107,53,0.12),rgba(255,107,53,0.04));border:1px solid rgba(255,107,53,0.25);border-radius:16px;padding:20px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
          <div style="font-size:32px;margin-bottom:12px">🏋️</div>
          <div style="font-family:var(--font-display);font-weight:700;font-size:15px;margin-bottom:6px">Programme Entraînement</div>
          <div style="font-size:12px;color:var(--text-muted)">Programme sport hebdomadaire adapté à ton niveau</div>
        </div>
        <div onclick="askAI('analyze_day')" style="background:linear-gradient(135deg,rgba(74,158,255,0.12),rgba(74,158,255,0.04));border:1px solid rgba(74,158,255,0.25);border-radius:16px;padding:20px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
          <div style="font-size:32px;margin-bottom:12px">📊</div>
          <div style="font-family:var(--font-display);font-weight:700;font-size:15px;margin-bottom:6px">Analyse Journalière</div>
          <div style="font-size:12px;color:var(--text-muted)">Analyse tes repas et reçois des conseils personnalisés</div>
        </div>
        <div onclick="askAI('tips')" style="background:linear-gradient(135deg,rgba(255,210,42,0.12),rgba(255,210,42,0.04));border:1px solid rgba(255,210,42,0.25);border-radius:16px;padding:20px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
          <div style="font-size:32px;margin-bottom:12px">💡</div>
          <div style="font-family:var(--font-display);font-weight:700;font-size:15px;margin-bottom:6px">Conseils Nutrition</div>
          <div style="font-size:12px;color:var(--text-muted)">Astuces pour atteindre ton objectif plus vite</div>
        </div>
      </div>

      <div class="card" style="display:flex;flex-direction:column;height:520px;padding:0;overflow:hidden">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px">
          <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent3));display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">🤖</div>
          <div>
            <div style="font-weight:700;font-size:14px">NutriCoach AI</div>
            <div style="font-size:11px;color:var(--accent)">● Online — Powered by Claude</div>
          </div>
          <button onclick="clearAIChat()" style="margin-left:auto;background:none;border:1px solid var(--border);color:var(--text-muted);padding:6px 12px;border-radius:8px;font-size:12px;cursor:pointer">🗑️ Clear</button>
        </div>

        <div id="ai-messages" style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:16px">
          <div style="display:flex;align-items:flex-start;gap:10px">
            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent3));display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0">🤖</div>
            <div style="background:var(--surface2);border:1px solid var(--border);border-radius:0 14px 14px 14px;padding:12px 16px;max-width:80%;font-size:14px;line-height:1.6">
              Marhba! 👋 Ana NutriCoach AI, l'assistant nutrition personnalisé.<br><br>
              Je connais ton profil et tes objectifs. Clique sur une carte ou pose ta question directement! 💪
            </div>
          </div>
        </div>

        <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;gap:12px;align-items:flex-end">
          <textarea id="ai-input" placeholder="Pose ta question... (Ex: donne moi un programme makla pour perdre du poids)" style="flex:1;background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:12px 16px;color:var(--text);font-family:var(--font-body);font-size:14px;resize:none;max-height:120px;min-height:44px;outline:none" rows="1" onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendAIMessage()}"></textarea>
          <button id="ai-send-btn" onclick="sendAIMessage()" style="background:linear-gradient(135deg,var(--accent),#00b87a);color:#0b0f1a;border:none;width:44px;height:44px;border-radius:12px;font-size:20px;cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center">➤</button>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- ===== FOOD SEARCH MODAL ===== -->
<div id="food-modal" class="modal-overlay">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">🔍 Search Food</div>
      <button class="btn btn-secondary btn-icon" onclick="closeFoodModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="search-input-wrapper">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        <input id="food-search-input" class="search-input" placeholder="Search chicken, rice, banana..." oninput="searchFoods(this.value)">
      </div>
      <div id="food-results"></div>

      <div id="add-food-form" style="display:none;margin-top:16px;padding:16px;background:var(--surface2);border-radius:12px">
        <div style="font-weight:600;margin-bottom:12px" id="selected-food-name"></div>
        <div class="form-row" style="margin-bottom:12px">
          <div>
            <label class="form-label">Quantity (g)</label>
            <input id="food-quantity" type="number" class="form-input" value="100" min="1" oninput="updateCalcPreview()">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
            <div style="text-align:center;padding:8px;background:var(--surface);border-radius:8px">
              <div id="preview-cal" style="font-weight:700;color:var(--accent)">0</div>
              <div style="font-size:10px;color:var(--text-muted)">kcal</div>
            </div>
            <div style="text-align:center;padding:8px;background:var(--surface);border-radius:8px">
              <div id="preview-protein" style="font-weight:700;color:var(--accent3)">0</div>
              <div style="font-size:10px;color:var(--text-muted)">prot</div>
            </div>
            <div style="text-align:center;padding:8px;background:var(--surface);border-radius:8px">
              <div id="preview-carbs" style="font-weight:700;color:var(--warning)">0</div>
              <div style="font-size:10px;color:var(--text-muted)">carbs</div>
            </div>
          </div>
        </div>
        <button class="btn btn-primary" onclick="addFoodToLog()">✅ Add to Log</button>
      </div>
    </div>
  </div>
</div>

<!-- ===== CUSTOM FOOD MODAL ===== -->
<div id="custom-food-modal" class="modal-overlay">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <div class="modal-title">➕ Add Custom Food</div>
      <button class="btn btn-secondary btn-icon" onclick="document.getElementById('custom-food-modal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Food Name</label>
        <input id="custom-name" type="text" class="form-input" placeholder="My homemade dish">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Calories (per 100g)</label>
          <input id="custom-cal" type="number" class="form-input" placeholder="200">
        </div>
        <div class="form-group">
          <label class="form-label">Protein (g)</label>
          <input id="custom-protein" type="number" class="form-input" placeholder="15" step="0.1">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Carbs (g)</label>
          <input id="custom-carbs" type="number" class="form-input" placeholder="25" step="0.1">
        </div>
        <div class="form-group">
          <label class="form-label">Fat (g)</label>
          <input id="custom-fat" type="number" class="form-input" placeholder="8" step="0.1">
        </div>
      </div>
      <br>
      <button class="btn btn-primary" onclick="addCustomFood()">Add Food</button>
    </div>
  </div>
</div>

<script src="js/app.js"></script>
<script src="js/ai-coach.js"></script>
</body>
</html>
