# 🥗 NutriTrack Pro — Calorie  Tracker

## Complete PHP + MySQL + JavaScript Calorie Tracking System

---

## 📁 PROJECT STRUCTURE

```
calorie-tracker/
├── index.php              ← Main app (HTML + all pages)
├── database.sql           ← Database schema + seed data
├── includes/
│   └── config.php         ← DB config + helper functions
├── php/
│   ├── auth.php           ← Register, Login, Profile API
│   ├── food.php           ← Food search, log, tracker API
│   └── plans.php          ← Meal plans + Exercise API
├── css/
│   └── style.css          ← Full dark theme stylesheet
└── js/
    └── app.js             ← All frontend JavaScript logic
```

---

define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'calorie_tracker');
define('SITE_URL', 'http://localhost/calorie-tracker');

## ⚙️ SETUP INSTRUCTIONS (DOCKER + .env)

### 1. Requirements
- Docker & Docker Compose

### 2. Configure Environment Variables
Copy `.env.example` to `.env` and edit as needed:
```
DB_HOST=db
DB_USER=nutripro
DB_PASS=nutripass
DB_NAME=calorie_tracker
SITE_URL=http://localhost:8080
ANTHROPIC_API_KEY=YOUR_ANTHROPIC_API_KEY_HERE
```

### 3. Build & Run with Docker Compose
From the project root:
```bash
docker compose up --build
```
This will start both the PHP app and MySQL database, and initialize the schema.

### 4. Access the App
Open your browser at:
```
http://localhost:8080/
```

### 5. AI Coach (Claude API)
- To enable real AI responses, set your Anthropic API key in `.env` (`ANTHROPIC_API_KEY`).
- By default, the AI Coach runs in demo mode if no key is set.

### 6. Best Practices
- All sensitive config is managed via `.env` (never hardcoded)
- Database, API keys, and site URL are loaded from environment variables
- Use Docker for consistent local development and deployment

---

---

## ✨ FEATURES

### 👤 User Management
- Registration with profile setup (age, gender, height, weight)
- Automatic BMR + TDEE + calorie goal calculation
- Profile editing with instant goal recalculation

### 🍽️ Food Tracker
- Search from 30+ common foods (Arabic/French/English)
- Log foods by meal: Breakfast, Lunch, Dinner, Snack
- Real-time calorie + macro preview before adding
- Add custom foods with full macros
- Navigate between dates to view history

### 🏋️ Exercise Tracker
- 15+ exercise types with calorie burn estimation (MET method)
- Calories burned factored into daily net calories
- Exercise history by date

### 🥗 Meal Plans (AI-Generated)
- Auto-generates 7-day meal plan based on your goal
- Adapts macros: Lose Weight / Maintain / Gain Muscle
- Day-by-day breakdown by meal type
- Regenerate anytime

### 📊 Reports
- Weekly calories bar chart (consumed vs burned vs goal)
- Weight progress line chart (last 30 days)
- Visual macro progress bars

### 🧮 Nutrition Calculator
- BMR (Harris-Benedict equation)
- TDEE based on activity level
- Calorie goal based on objective
- BMI with visual scale indicator
- Ideal protein intake
- Ideal body weight

### 📈 Dashboard
- Animated calorie ring (with color warnings)
- Daily macro breakdown
- Net calories (food in - exercise burned)

---

## 🔐 SECURITY NOTES
- Passwords hashed with bcrypt (password_hash)
- PDO prepared statements (SQL injection protection)
- Session-based authentication
- Server-side validation on all inputs

For production: add HTTPS, CSRF tokens, rate limiting, and input sanitization.

---

## 🎨 DESIGN
- Dark theme with neon green + blue accents
- Syne + DM Sans fonts (Google Fonts)
- Fully responsive (mobile sidebar)
- Chart.js for data visualizations
