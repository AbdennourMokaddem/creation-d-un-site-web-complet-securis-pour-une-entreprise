// public/api-client.js - helper functions to call backend API

// Configuration de l'URL de base (à adapter selon votre configuration WAMP)
const BASE_URL = 'http://localhost/PROJECT_CIMAT';

// Stockage du token CSRF
let csrfToken = null;

// Fonction pour récupérer le token CSRF
async function getCsrf() {
  try {
    const res = await fetch(`${BASE_URL}/backend/auth.php?action=csrf`, {
      credentials: 'include' // Important pour les cookies de session
    });
    const j = await res.json();
    csrfToken = j.csrf;
    return j.csrf;
  } catch (error) {
    console.error('Erreur lors de la récupération du CSRF:', error);
    throw error;
  }
}

// Fonction de connexion
async function login(email, password) {
  const csrf = await getCsrf();
  try {
    const res = await fetch(`${BASE_URL}/backend/auth.php?action=login`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      credentials: 'include',
      body: JSON.stringify({email, password, csrf})
    });
    return await res.json();
  } catch (error) {
    console.error('Erreur lors de la connexion:', error);
    return {error: 'Erreur réseau'};
  }
}

// Fonction d'inscription
async function register(username, email, password) {
  const csrf = await getCsrf();
  try {
    const res = await fetch(`${BASE_URL}/backend/auth.php?action=register`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      credentials: 'include',
      body: JSON.stringify({username, email, password, csrf})
    });
    return await res.json();
  } catch (error) {
    console.error('Erreur lors de l\'inscription:', error);
    return {error: 'Erreur réseau'};
  }
}

// Fonction de déconnexion
async function logout() {
  const csrf = await getCsrf();
  try {
    const res = await fetch(`${BASE_URL}/backend/logout.php`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      credentials: 'include',
      body: JSON.stringify({csrf})
    });
    return await res.json();
  } catch (error) {
    console.error('Erreur lors de la déconnexion:', error);
    return {error: 'Erreur réseau'};
  }
}

// Fonction générique pour les requêtes API
async function apiRequest(endpoint, options = {}) {
  if (!csrfToken && options.method === 'POST') {
    await getCsrf();
  }
  
  const defaultOptions = {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      ...options.headers
    }
  };
  
  try {
    const res = await fetch(`${BASE_URL}${endpoint}`, {
      ...defaultOptions,
      ...options
    });
    return await res.json();
  } catch (error) {
    console.error('Erreur API:', error);
    return {error: 'Erreur réseau'};
  }
}

// Initialiser le CSRF au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
  getCsrf().catch(err => console.error('Impossible de récupérer le token CSRF:', err));
});