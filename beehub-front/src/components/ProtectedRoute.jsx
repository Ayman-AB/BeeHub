import { Navigate } from 'react-router-dom'
import { useAuth } from '../AuthContext'

// Protège une page : pas connecté -> /login ; mauvais rôle -> accueil (même logique que le middleware role: côté API)
export default function ProtectedRoute({ roles, children }) {
  const { user, loading } = useAuth()
  if (loading) return <p className="p-6">Vérification de votre session...</p>
  if (!user) return <Navigate to="/login" replace />
  if (roles && !roles.includes(user.role)) return <Navigate to="/" replace />
  return children
}
