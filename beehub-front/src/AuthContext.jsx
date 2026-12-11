import { createContext, useContext, useEffect, useState } from 'react'
import { api, getToken, setToken, clearToken } from './api'

const AuthContext = createContext(null)
export const useAuth = () => useContext(AuthContext)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(!!getToken())

  // Au chargement de l'app : s'il y a un jeton, on récupère l'utilisateur (session restaurée après F5)
  useEffect(() => {
    if (!getToken()) return
    api('/auth/me')
      .then(setUser)
      .catch(() => clearToken())
      .finally(() => setLoading(false))
  }, [])

  // Appelée par la page de connexion : stocke le jeton et l'utilisateur
  async function login(email, password) {
    const data = await api('/auth/login', { method: 'POST', body: { email, password } })
    setToken(data.jeton)
    setUser({ ...data.utilisateur, role: data.role })
    return data.role
  }

  // Révoque le jeton côté serveur puis nettoie le client
  async function logout() {
    try { await api('/auth/logout', { method: 'POST' }) } catch {}
    clearToken()
    setUser(null)
  }

  return <AuthContext.Provider value={{ user, loading, login, logout }}>{children}</AuthContext.Provider>
}
