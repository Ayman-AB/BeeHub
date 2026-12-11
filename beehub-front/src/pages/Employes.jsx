import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'

// Liste des employés (ADMIN) : recherche + pagination + suppression (US02, US03)
export default function Employes() {
  const [rows, setRows] = useState([])
  const [meta, setMeta] = useState({ page: 1, last_page: 1, total: 0 })
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [error, setError] = useState('')

  // Recharge à chaque changement de page/recherche (avec un petit délai pour ne pas appeler l'API à chaque lettre)
  useEffect(() => {
    const t = setTimeout(() => {
      api(`/employes?page=${page}&search=${encodeURIComponent(search)}`)
        .then((res) => { setRows(res.data); setMeta(res.meta); setError('') })
        .catch((e) => setError(e.message))
    }, 250)
    return () => clearTimeout(t)
  }, [page, search])

  async function onDelete(e) {
    if (!window.confirm(`Supprimer le compte de ${e.prenom} ${e.nom} et sa fiche employé ? Cette action est définitive.`)) return
    try {
      await api(`/employes/${e.id}`, { method: 'DELETE' })
      setRows((r) => r.filter((x) => x.id !== e.id))
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Administration / Équipe</p>
          <h1>Gestion des employés</h1>
          <p>Recherchez un employé, modifiez ses informations ou supprimez son compte.</p>
        </div>
        <Link to="/employes/new" className="button-primary">Ajouter un employé</Link>
      </section>

      <div className="metric-card">
        <span className="metric-copy">
          <span>Employés au total</span>
          <strong>{meta.total}</strong>
        </span>
      </div>

      <section className="table-card" aria-label="Liste des employés">
        <div className="table-toolbar">
          <div>
            <h2>Employés</h2>
            <p>{meta.total} {meta.total === 1 ? 'employé enregistré' : 'employés enregistrés'}</p>
          </div>
          <label className="search-wrap">
            <input aria-label="Rechercher un employé par nom, e-mail, matricule ou poste" value={search}
              onChange={(e) => { setSearch(e.target.value); setPage(1) }}
              placeholder="Nom, e-mail, matricule ou poste" className="search-input" />
          </label>
        </div>
        {error && <p className="alert-error" role="alert">{error}</p>}
        <div className="table-scroll">
          <table className="employee-table">
            <thead>
              <tr>
                <th scope="col">Matricule</th>
                <th scope="col">Employé</th>
                <th scope="col">Poste</th>
                <th scope="col">Statut</th>
                <th scope="col"><span className="sr-only">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              {rows.map((e) => (
                <tr key={e.id}>
                  <td className="employee-code">{e.matricule}</td>
                  <td className="employee-name">{e.prenom} {e.nom}<span>{e.email}</span></td>
                  <td>{e.poste}</td>
                  <td><span className={`status-badge ${e.actif ? 'status-active' : 'status-inactive'}`}>{e.actif ? 'Actif' : 'Désactivé'}</span></td>
                  <td>
                    <div className="row-actions">
                      <Link to={`/employes/${e.id}/edit`} className="button-link">Modifier</Link>
                      <button type="button" onClick={() => onDelete(e)} className="button-danger">Supprimer</button>
                    </div>
                  </td>
                </tr>
              ))}
              {rows.length === 0 && (
                <tr>
                  <td colSpan="5" className="empty-state">
                    {search ? 'Aucun employé ne correspond à votre recherche.' : 'Aucun employé enregistré pour le moment.'}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <div className="pagination">
          <span>Page {meta.page} sur {meta.last_page}</span>
          <div className="pagination-actions">
            <button type="button" disabled={page <= 1} onClick={() => setPage(page - 1)} className="pagination-button">Précédent</button>
            <button type="button" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)} className="pagination-button">Suivant</button>
          </div>
        </div>
      </section>
    </div>
  )
}
