import { useEffect, useState } from 'react'
import { api } from '../api'

// L'employé consulte ses propres informations (UC06)
export default function MonProfil() {
  const [e, setE] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api('/employes/me').then(setE).catch((err) => setError(err.message))
  }, [])

  if (error) return <p className="rounded bg-red-100 px-3 py-2 text-red-700">{error}</p>
  if (!e) return <p>Chargement de votre profil...</p>

  const rows = [
    ['Adresse e-mail', e.email], ['Matricule', e.matricule],
    ['Poste', e.poste], ['Téléphone', e.telephone || '—'], ["Date d'embauche", e.date_embauche || '—'],
  ]
  const initials = `${e.prenom?.[0] ?? ''}${e.nom?.[0] ?? ''}`.toUpperCase()

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Votre espace</p>
          <h1>Mes informations</h1>
          <p>Consultez les informations associées à votre compte BeeHub.</p>
        </div>
      </section>
      <section className="profile-card" aria-label="Profil de l'employé">
        <div className="profile-cover" />
        <div className="profile-identity">
          <span className="profile-avatar" aria-hidden="true">{initials}</span>
          <div className="profile-title">
            <h2>{e.prenom} {e.nom}</h2>
            <p>{e.poste}</p>
          </div>
        </div>
        <dl className="profile-details">
          {rows.map(([k, v]) => (
            <div key={k} className="profile-detail"><dt>{k}</dt><dd><strong>{v}</strong></dd></div>
          ))}
        </dl>
      </section>
    </div>
  )
}
