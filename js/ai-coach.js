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

  // Get API key from meta tag (set by backend from .env)
  const API_KEY = document.querySelector('meta[name="anthropic-api-key"]')?.content || '';
  if (!API_KEY || API_KEY === 'YOUR_ANTHROPIC_API_KEY_HERE') {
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
  // ...existing code for demo responses...
}

// ==================== UI HELPERS ====================
function appendMessage(type, content) {
  // ...existing code for UI helpers...
}

function showTyping() {
  // ...existing code for showTyping...
}

function removeTyping(id) {
  // ...existing code for removeTyping...
}

function clearAIChat() {
  // ...existing code for clearAIChat...
}
