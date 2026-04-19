// js/ai-coach.js — NutriCoach AI powered by Claude API

let aiChatHistory = [];
let aiIsLoading = false;

// ==================== QUICK ACTIONS ====================
async function askAI(type) {
  const user = appState.user;
  const summary = appState.summary;

  const prompts = {
    meal_plan: `Generate a detailed 7-day meal plan for me. Here is my profile:
- Goal: ${user?.goal || 'maintain'}
- Daily calorie target: ${user?.daily_calorie_goal || 2000} kcal
- Weight: ${user?.weight_kg || 70} kg
- Height: ${user?.height_cm || 175} cm
- Activity level: ${user?.activity_level || 'moderate'}

Please give me a full 7-day meal plan with breakfast, lunch, dinner and snack for each day. Include approximate calories for each meal. Format it clearly day by day.`,

    workout_plan: `Create a personalized weekly workout program for me. My profile:
- Goal: ${user?.goal || 'maintain'}
- Weight: ${user?.weight_kg || 70} kg
- Activity level: ${user?.activity_level || 'moderate'}
- Daily calories: ${user?.daily_calorie_goal || 2000} kcal

Give me a complete 7-day training program. Include: exercise names, sets, reps, rest time, and estimated calories burned per session. Adapt to my goal (${user?.goal}).`,

    analyze_day: `Analyze my nutrition for today and give me advice:
- Calories consumed: ${summary?.calories_in || 0} kcal
- Calorie goal: ${summary?.calorie_goal || 2000} kcal
- Protein: ${summary?.protein || 0}g
- Carbs: ${summary?.carbs || 0}g
- Fat: ${summary?.fat || 0}g
- Calories burned through exercise: ${summary?.calories_burned || 0} kcal
- Net calories: ${summary?.net_calories || 0} kcal
- My goal: ${user?.goal || 'maintain'}

Analyze this and give me specific advice to improve and reach my goal.`,

    tips: `Give me 10 practical nutrition and fitness tips to help me reach my goal.
My profile:
- Goal: ${user?.goal || 'maintain'}
- Daily calories: ${user?.daily_calorie_goal || 2000} kcal
- Activity: ${user?.activity_level || 'moderate'}
- Weight: ${user?.weight_kg || 70} kg

Make the tips specific, actionable and motivating!`
  };

  const msg = prompts[type];
  if (!msg) return;

  document.getElementById('ai-input').value = msg;
  sendAIMessage();
}

// ==================== SEND MESSAGE ====================
async function sendAIMessage() {
  if (aiIsLoading) return;

  const input = document.getElementById('ai-input');
  const userMsg = input.value.trim();
  if (!userMsg) return;

  input.value = '';
  input.style.height = '44px';

  // Add user message to UI
  appendMessage('user', userMsg);

  // Add to history
  aiChatHistory.push({ role: 'user', content: userMsg });

  // Show typing indicator
  const typingId = showTyping();
  aiIsLoading = true;

  const sendBtn = document.getElementById('ai-send-btn');
  if (sendBtn) { sendBtn.disabled = true; sendBtn.style.opacity = '0.5'; }

  try {
    const systemPrompt = buildSystemPrompt();
    const response = await callClaudeAPI(systemPrompt, aiChatHistory);

    removeTyping(typingId);

    if (response) {
      appendMessage('bot', response);
      aiChatHistory.push({ role: 'assistant', content: response });

      // Keep history manageable (last 20 messages)
      if (aiChatHistory.length > 20) {
        aiChatHistory = aiChatHistory.slice(-20);
      }
    } else {
      appendMessage('bot', '⚠️ Erreur de connexion. Vérifie ta clé API dans le fichier js/ai-coach.js');
    }
  } catch (err) {
    removeTyping(typingId);
    appendMessage('bot', '⚠️ Erreur: ' + err.message);
  }

  aiIsLoading = false;
  if (sendBtn) { sendBtn.disabled = false; sendBtn.style.opacity = '1'; }
}

// ==================== CLAUDE API CALL ====================
async function callClaudeAPI(systemPrompt, messages) {
  // ⚠️ IMPORTANT: Remplace cette clé par ta vraie clé API Anthropic
  // Obtenir sur: https://console.anthropic.com/
  const API_KEY = 'YOUR_ANTHROPIC_API_KEY_HERE';

  if (API_KEY === 'YOUR_ANTHROPIC_API_KEY_HERE') {
    // Demo mode — simulate response
    await new Promise(r => setTimeout(r, 1500));
    return getDemoResponse(messages[messages.length - 1]?.content || '');
  }

  const response = await fetch('https://api.anthropic.com/v1/messages', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'x-api-key': API_KEY,
      'anthropic-version': '2023-06-01',
      'anthropic-dangerous-direct-browser-access': 'true'
    },
    body: JSON.stringify({
      model: 'claude-haiku-4-5-20251001',
      max_tokens: 1500,
      system: systemPrompt,
      messages: messages
    })
  });

  if (!response.ok) {
    const err = await response.json();
    throw new Error(err.error?.message || 'API Error');
  }

  const data = await response.json();
  return data.content?.[0]?.text || '';
}

// ==================== SYSTEM PROMPT ====================
function buildSystemPrompt() {
  const user = appState.user || {};
  const summary = appState.summary || {};

  const goalLabels = {
    lose_weight: 'perte de poids',
    maintain: 'maintien du poids',
    gain_weight: 'prise de masse musculaire'
  };

  const activityLabels = {
    sedentary: 'sédentaire',
    light: 'légèrement actif',
    moderate: 'modérément actif',
    active: 'très actif',
    very_active: 'athlète'
  };

  return `Tu es NutriCoach AI, un coach nutrition et fitness expert intégré dans l'application NutriTrack Pro.

PROFIL DE L'UTILISATEUR:
- Nom: ${user.first_name || 'Utilisateur'}
- Âge: ${user.age || '?'} ans
- Genre: ${user.gender === 'male' ? 'Homme' : 'Femme'}
- Poids: ${user.weight_kg || '?'} kg
- Taille: ${user.height_cm || '?'} cm
- Niveau d'activité: ${activityLabels[user.activity_level] || 'modéré'}
- Objectif: ${goalLabels[user.goal] || 'maintien'}
- Objectif calorique journalier: ${user.daily_calorie_goal || 2000} kcal
- BMR: ${user.bmr || '?'} kcal
- TDEE: ${user.tdee || '?'} kcal

DONNÉES DU JOUR:
- Calories consommées: ${summary.calories_in || 0} kcal
- Calories brûlées (sport): ${summary.calories_burned || 0} kcal
- Calories nettes: ${summary.net_calories || 0} kcal
- Protéines: ${summary.protein || 0}g
- Glucides: ${summary.carbs || 0}g
- Lipides: ${summary.fat || 0}g

INSTRUCTIONS:
- Réponds en français (ou en arabe dialectal tunisien si l'utilisateur écrit en arabe)
- Sois précis, pratique et motivant
- Pour les programmes makla: donne des repas réalistes avec les quantités en grammes et les calories
- Pour les programmes sport: donne séries, répétitions, temps de repos
- Utilise des emojis pour rendre la réponse plus lisible
- Formate bien avec des titres et des listes
- Adapte TOUJOURS tes recommandations au profil et objectif de l'utilisateur`;
}

// ==================== DEMO RESPONSES ====================
function getDemoResponse(userMsg) {
  const msg = userMsg.toLowerCase();

  if (msg.includes('meal_plan') || msg.includes('makla') || msg.includes('alimentation') || msg.includes('manger')) {
    return `🍽️ **Programme Makla — 7 Jours** (${appState.user?.daily_calorie_goal || 2000} kcal/jour)

---

**📅 Jour 1 — Lundi**

🌅 **Petit déjeuner** (~450 kcal)
- Flocons d'avoine 80g avec lait 200ml
- 1 banane
- 2 œufs brouillés

☀️ **Déjeuner** (~650 kcal)
- Blanc de poulet grillé 180g
- Riz complet 150g cuit
- Salade verte + tomates + huile d'olive 1 c.s

🌙 **Dîner** (~500 kcal)
- Saumon 150g au four
- Brocoli vapeur 200g
- Patate douce 120g

🍎 **Collation** (~200 kcal)
- Yaourt grec 150g
- Amandes 20g

---

**📅 Jour 2 — Mardi**

🌅 **Petit déjeuner** (~420 kcal)
- Pain complet 2 tranches
- Œufs au plat 2
- Fromage blanc 100g

☀️ **Déjeuner** (~680 kcal)
- Thon en boîte 160g
- Couscous 180g cuit
- Légumes grillés

🌙 **Dîner** (~480 kcal)
- Lentilles 200g
- Légumes sautés
- Pain complet 1 tranche

🍎 **Collation** (~180 kcal)
- Pomme + 15 amandes

---

💡 **Conseils:**
- Bois 2-3L d'eau par jour
- Mange toutes les 3-4 heures
- Prépare tes repas en avance (meal prep)

⚠️ *Mode démo — Configure ta clé API Anthropic pour des recommandations 100% personnalisées!*`;
  }

  if (msg.includes('workout') || msg.includes('entrainement') || msg.includes('sport') || msg.includes('programme sport')) {
    return `🏋️ **Programme Entraînement — ${appState.user?.goal === 'lose_weight' ? 'Perte de Poids' : appState.user?.goal === 'gain_weight' ? 'Prise de Masse' : 'Maintien'}**

---

**📅 SEMAINE TYPE**

**Lundi — 💪 Musculation Haut du Corps**
- Pompes: 4 × 15 reps (repos 60s)
- Tractions ou Tirage: 3 × 12 reps (repos 90s)
- Développé épaules: 3 × 12 reps
- Biceps curl: 3 × 15 reps
🔥 ~300 kcal brûlées

**Mardi — 🏃 Cardio HIIT**
- 5 min échauffement
- 8 rounds: 40s effort / 20s repos
  (Course, burpees, jumping jacks)
- 5 min récupération
🔥 ~400 kcal brûlées

**Mercredi — 😴 Repos actif**
- Marche 30 min
- Étirements 15 min

**Jeudi — 🦵 Musculation Bas du Corps**
- Squats: 4 × 15 reps (repos 60s)
- Fentes: 3 × 12 reps chaque jambe
- Mollets: 4 × 20 reps
- Gainage: 3 × 45 secondes
🔥 ~280 kcal brûlées

**Vendredi — 🏊 Cardio Modéré**
- Course ou vélo 45 min à intensité modérée
🔥 ~350 kcal brûlées

**Samedi — Full Body**
- Circuit 3 rounds complet
🔥 ~320 kcal brûlées

**Dimanche — 😴 Repos total**

---

💡 **Tips importants:**
- Dors 7-8h pour la récupération
- Mange des protéines après l'entraînement
- Hydrate-toi bien pendant l'effort

⚠️ *Mode démo — Configure ta clé API pour un programme 100% personnalisé!*`;
  }

  return `👋 Bonjour! Je suis NutriCoach AI.

Je peux t'aider avec:
🍽️ **Programme makla** — Clique sur la carte "Programme Makla"
🏋️ **Programme sport** — Clique sur "Programme Entraînement"  
📊 **Analyse** de ta journée — Clique sur "Analyse Journalière"
💡 **Conseils** personnalisés

**Pour activer l'IA complète**, configure ta clé API Anthropic dans le fichier \`js/ai-coach.js\` à la ligne:
\`const API_KEY = 'YOUR_ANTHROPIC_API_KEY_HERE';\`

Obtenir une clé gratuite sur: console.anthropic.com 🔑`;
}

// ==================== UI HELPERS ====================
function appendMessage(type, content) {
  const container = document.getElementById('ai-messages');
  if (!container) return;

  const isBot = type === 'bot';
  const div = document.createElement('div');
  div.style.cssText = 'display:flex;align-items:flex-start;gap:10px;' + (isBot ? '' : 'flex-direction:row-reverse');

  const avatar = document.createElement('div');
  avatar.style.cssText = 'width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;' +
    (isBot ? 'background:linear-gradient(135deg,var(--accent),var(--accent3))' : 'background:linear-gradient(135deg,var(--accent2),#ff4757)');
  avatar.textContent = isBot ? '🤖' : '👤';

  const bubble = document.createElement('div');
  bubble.style.cssText = 'padding:12px 16px;max-width:80%;font-size:14px;line-height:1.7;white-space:pre-wrap;' +
    (isBot
      ? 'background:var(--surface2);border:1px solid var(--border);border-radius:0 14px 14px 14px;'
      : 'background:linear-gradient(135deg,rgba(0,229,160,0.15),rgba(0,229,160,0.08));border:1px solid rgba(0,229,160,0.2);border-radius:14px 0 14px 14px;');

  // Format markdown-like bold and headers
  const formatted = content
    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
    .replace(/^# (.*$)/gm, '<div style="font-family:var(--font-display);font-size:16px;font-weight:700;margin:8px 0 4px">$1</div>')
    .replace(/^## (.*$)/gm, '<div style="font-family:var(--font-display);font-size:14px;font-weight:700;margin:6px 0 2px;color:var(--accent)">$1</div>');

  bubble.innerHTML = formatted;

  div.appendChild(avatar);
  div.appendChild(bubble);
  container.appendChild(div);
  container.scrollTop = container.scrollHeight;
}

function showTyping() {
  const container = document.getElementById('ai-messages');
  if (!container) return null;

  const id = 'typing-' + Date.now();
  const div = document.createElement('div');
  div.id = id;
  div.style.cssText = 'display:flex;align-items:flex-start;gap:10px';
  div.innerHTML = `
    <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent3));display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0">🤖</div>
    <div style="background:var(--surface2);border:1px solid var(--border);border-radius:0 14px 14px 14px;padding:12px 16px">
      <div style="display:flex;gap:5px;align-items:center">
        <div style="width:8px;height:8px;border-radius:50%;background:var(--accent);animation:bounce 0.8s infinite"></div>
        <div style="width:8px;height:8px;border-radius:50%;background:var(--accent);animation:bounce 0.8s 0.15s infinite"></div>
        <div style="width:8px;height:8px;border-radius:50%;background:var(--accent);animation:bounce 0.8s 0.3s infinite"></div>
      </div>
    </div>
  `;

  // Add bounce keyframes if not added
  if (!document.getElementById('bounce-style')) {
    const style = document.createElement('style');
    style.id = 'bounce-style';
    style.textContent = '@keyframes bounce{0%,80%,100%{transform:translateY(0)}40%{transform:translateY(-8px)}}';
    document.head.appendChild(style);
  }

  container.appendChild(div);
  container.scrollTop = container.scrollHeight;
  return id;
}

function removeTyping(id) {
  if (id) {
    const el = document.getElementById(id);
    if (el) el.remove();
  }
}

function clearAIChat() {
  aiChatHistory = [];
  const container = document.getElementById('ai-messages');
  if (container) {
    container.innerHTML = `
      <div style="display:flex;align-items:flex-start;gap:10px">
        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent3));display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0">🤖</div>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:0 14px 14px 14px;padding:12px 16px;font-size:14px;line-height:1.6">
          Chat effacé! 🗑️ Comment puis-je t'aider? 💪
        </div>
      </div>
    `;
  }
}
