import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './AuthContext'
import Layout from './components/Layout'
import ProtectedRoute from './components/ProtectedRoute'
import Login from './pages/Login'
import Employes from './pages/Employes'
import EmployeForm from './pages/EmployeForm'
import Calendrier from './pages/Calendrier'
import EvenementForm from './pages/EvenementForm'
import MonProfil from './pages/MonProfil'
import MesDemandesConge from './pages/MesDemandesConge'
import DemandesCongeAdmin from './pages/DemandesCongeAdmin'
import CommandesClient from './pages/CommandesClient'
import CommandeClientForm from './pages/CommandeClientForm'
import StockProduits from './pages/StockProduits'
import Catalogue from './pages/Catalogue'
import SuiviCommandesAdmin from './pages/SuiviCommandesAdmin'

// Après connexion, chaque rôle arrive sur "son" écran (US01 - CA1)
function Home() {
  const { user } = useAuth()
  if (user.role === 'ADMIN') return <Navigate to="/employes" replace />
  if (user.role === 'EMPLOYE') return <Navigate to="/mon-profil" replace />
  return (
    <div className="welcome-card">
      <p className="eyebrow">Espace fournisseur</p>
      <h1>Bienvenue, {user.prenom}</h1>
      <p>Aucune fonctionnalité fournisseur n’est encore disponible dans BeeHub.</p>
    </div>
  )
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route path="/catalogue" element={<Catalogue />} />
      <Route element={<ProtectedRoute><Layout /></ProtectedRoute>}>
        <Route path="/" element={<Home />} />
        <Route path="/calendrier" element={<ProtectedRoute roles={['ADMIN', 'EMPLOYE']}><Calendrier /></ProtectedRoute>} />
        <Route path="/calendrier/nouveau" element={<ProtectedRoute roles={['ADMIN']}><EvenementForm /></ProtectedRoute>} />
        <Route path="/calendrier/:id/modifier" element={<ProtectedRoute roles={['ADMIN']}><EvenementForm /></ProtectedRoute>} />
        <Route path="/employes" element={<ProtectedRoute roles={['ADMIN']}><Employes /></ProtectedRoute>} />
        <Route path="/employes/new" element={<ProtectedRoute roles={['ADMIN']}><EmployeForm /></ProtectedRoute>} />
        <Route path="/employes/:id/edit" element={<ProtectedRoute roles={['ADMIN']}><EmployeForm /></ProtectedRoute>} />
        <Route path="/mon-profil" element={<ProtectedRoute roles={['EMPLOYE']}><MonProfil /></ProtectedRoute>} />
        <Route path="/mes-conges" element={<ProtectedRoute roles={['EMPLOYE']}><MesDemandesConge /></ProtectedRoute>} />
        <Route path="/demandes-conge" element={<ProtectedRoute roles={['ADMIN']}><DemandesCongeAdmin /></ProtectedRoute>} />
        <Route path="/commandes-client" element={<ProtectedRoute roles={['ADMIN', 'EMPLOYE']}><CommandesClient /></ProtectedRoute>} />
        <Route path="/commandes-client/nouvelle" element={<ProtectedRoute roles={['ADMIN', 'EMPLOYE']}><CommandeClientForm /></ProtectedRoute>} />
        <Route path="/suivi-commandes" element={<ProtectedRoute roles={['ADMIN']}><SuiviCommandesAdmin /></ProtectedRoute>} />
        <Route path="/stocks" element={<ProtectedRoute roles={['ADMIN', 'FOURNISSEUR']}><StockProduits /></ProtectedRoute>} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
