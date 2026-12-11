const BASE = (import.meta.env.VITE_API_URL || '') + '/api'

export const getToken = () => localStorage.getItem('jeton')
export const setToken = (t) => localStorage.setItem('jeton', t)
export const clearToken = () => localStorage.removeItem('jeton')

// Toutes les pages passent par cette fonction pour parler à Laravel.
// Elle ajoute "Authorization: Bearer <jeton>" et transforme les erreurs en objet { status, message, errors }.
export async function api(path, { method = 'GET', body } = {}) {
  const token = getToken()
  const res = await fetch(BASE + path, {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(token && { Authorization: `Bearer ${token}` }),
    },
    body: body ? JSON.stringify(body) : undefined,
  })

  // Jeton expiré/invalide sur une route protégée -> retour à la connexion
  if (res.status === 401 && path !== '/auth/login') {
    clearToken()
    window.location.href = '/login'
  }

  const data = res.status === 204 ? null : await res.json().catch(() => null)
  if (!res.ok) {
    throw { status: res.status, message: data?.message || 'Erreur serveur', errors: data?.errors }
  }
  return data
}
