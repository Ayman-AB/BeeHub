import { Link, Navigate } from 'react-router-dom'
import { useAuth } from '../AuthContext'

// Protège une page : pas connecté -> /login ; mauvais rôle -> accueil (même logique que le middleware role: côté API)
export default function ProtectedRoute({ roles, children }) {
  const { user, loading } = useAuth()
  if (loading) return <p className="p-6">Vérification de votre session...</p>
  if (!user) return <Navigate to="/login" replace />
  if (roles && !roles.includes(user.role)) {
    return (
      <section className="welcome-card" role="alert">
        <p className="eyebrow">Erreur 403</p>
        <h1>Accès refusé</h1>
        <p>Votre rôle ne vous autorise pas à accéder à cette page.</p>
        <Link to="/" className="button-secondary">Retour à l’accueil</Link>
      </section>
    )
  }
  return children
}
