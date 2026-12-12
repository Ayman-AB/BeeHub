import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { useAuth } from '../AuthContext'

export default function Login() {
  const { user, login } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to="/" replace />

  async function onSubmit(e) {
    e.preventDefault()
    setError('')
    setBusy(true)
    try {
      await login(email, password)
      navigate('/')
    } catch (err) {
      // Message générique renvoyé par l'API (ne dit pas quel champ est faux)
      setError(err.status === 401 ? err.message : 'Impossible de se connecter pour le moment. Réessayez dans quelques instants.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="login-page">
      <header className="login-header">
        <Link to="/login" className="login-brand">BeeHub<span>Portail de gestion</span></Link>
      </header>
      <main className="login-main">
        <form onSubmit={onSubmit} className="login-card" noValidate>
          <div className="login-card-heading">
            <p className="eyebrow">Accès à votre compte</p>
            <h1>Connexion</h1>
            <p>Saisissez l'adresse e-mail et le mot de passe associés à votre compte BeeHub.</p>
          </div>

          {error && <p className="alert-error" role="alert">{error}</p>}

          <div className="login-form">
            <div className="field">
              <label htmlFor="email">Adresse e-mail</label>
              <input id="email" type="email" autoComplete="email" required value={email}
                onChange={(e) => setEmail(e.target.value)} className="form-input" placeholder="vous@exemple.com" />
            </div>
            <div className="field">
              <label htmlFor="password">Mot de passe</label>
              <input id="password" type="password" autoComplete="current-password" required value={password}
                onChange={(e) => setPassword(e.target.value)} className="form-input" placeholder="Votre mot de passe" />
            </div>
            <button type="submit" disabled={busy} className="login-submit">
              {busy ? 'Connexion en cours' : 'Se connecter'}
            </button>
          </div>
          <p className="login-footnote">
            <Link to="/catalogue" className="button-link">Consulter le catalogue produits</Link>
            <br />
            Besoin d'aide ? Contactez l'administrateur de votre organisation.
          </p>
        </form>
      </main>
      <footer className="login-footer">BeeHub - Gestion des équipes</footer>
    </div>
  )
}
