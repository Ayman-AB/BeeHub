import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../AuthContext'

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const initials = `${user.prenom?.[0] ?? ''}${user.nom?.[0] ?? ''}`.toUpperCase()

  async function onLogout() {
    await logout()
    navigate('/login')
  }

  return (
    <div className="app-shell">
      <aside className="sidebar">
        <Link to="/" className="brand" aria-label="BeeHub, accueil">
          <span>
            <span className="brand-name">BeeHub</span>
            <span className="brand-caption">Gestion d'équipe</span>
          </span>
        </Link>

        <div className="sidebar-menu">
          <p className="sidebar-label">Navigation</p>
          <nav className="sidebar-nav" aria-label="Navigation principale">
            {user.role === 'ADMIN' && (
              <NavLink to="/employes" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Employés</span>
              </NavLink>
            )}
            {user.role === 'ADMIN' && (
              <NavLink to="/demandes-conge" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Demandes de congé</span>
              </NavLink>
            )}
            {user.role === 'ADMIN' && (
              <NavLink to="/suivi-commandes" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Suivi des commandes</span>
              </NavLink>
            )}
            {(user.role === 'ADMIN' || user.role === 'EMPLOYE') && (
              <NavLink to="/calendrier" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Calendrier</span>
              </NavLink>
            )}
            {(user.role === 'ADMIN' || user.role === 'EMPLOYE') && (
              <NavLink to="/commandes-client" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Commandes client</span>
              </NavLink>
            )}
            {(user.role === 'ADMIN' || user.role === 'FOURNISSEUR') && (
              <NavLink to="/stocks" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>{user.role === 'ADMIN' ? 'Produits & stock' : 'Stock produits'}</span>
              </NavLink>
            )}
            {user.role === 'EMPLOYE' && (
              <NavLink to="/mon-profil" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Mon profil</span>
              </NavLink>
            )}
            {user.role === 'EMPLOYE' && (
              <NavLink to="/mes-conges" className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Mes congés</span>
              </NavLink>
            )}
            {user.role === 'FOURNISSEUR' && (
              <NavLink to="/" end className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}>
                <span>Accueil</span>
              </NavLink>
            )}
          </nav>
        </div>

        <div className="sidebar-footer">
          <span className="avatar" aria-hidden="true">{initials}</span>
          <div className="sidebar-user">
            <strong>{user.prenom} {user.nom}</strong>
            <span>{user.role === 'ADMIN' ? 'Administrateur' : user.role === 'EMPLOYE' ? 'Employé' : 'Fournisseur'}</span>
          </div>
          <button type="button" onClick={onLogout} className="logout-button">Déconnexion</button>
        </div>
      </aside>

      <div className="main-area">
        <header className="topbar">
          <div>
            <span className="topbar-kicker">BeeHub / Espace de gestion</span>
            <span className="role-pill">
              {user.role === 'ADMIN' ? 'Administrateur' : user.role === 'EMPLOYE' ? 'Employé' : 'Fournisseur'}
            </span>
          </div>
          <span className="topbar-user">{user.prenom} {user.nom}</span>
        </header>
        <main className="content-area">
          <Outlet />
        </main>
        <footer className="app-footer">BeeHub - Gestion des employés</footer>
      </div>
    </div>
  )
}
