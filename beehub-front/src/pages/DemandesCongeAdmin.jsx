import { useEffect, useState } from 'react'
import { api } from '../api'

function displayDate(value) {
  return new Intl.DateTimeFormat('fr-FR').format(new Date(`${value}T00:00:00`))
}

export default function DemandesCongeAdmin() {
  const [requests, setRequests] = useState([])
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)
  const [busyId, setBusyId] = useState(null)

  useEffect(() => {
    api('/demandes-conge')
      .then((response) => setRequests(response.data))
      .catch((requestError) => setError(requestError.message))
      .finally(() => setLoading(false))
  }, [])

  async function decide(request, status) {
    const decisionLabel = status === 'ACCEPTEE' ? 'accepter' : 'refuser'
    if (!window.confirm(`Confirmer la décision de ${decisionLabel} la demande de ${request.employe.prenom} ${request.employe.nom} ?`)) return

    setError('')
    setBusyId(request.id)
    try {
      const updated = await api(`/demandes-conge/${request.id}`, {
        method: 'PATCH',
        body: { statut: status },
      })
      setRequests((current) => current.map((item) => item.id === updated.id ? updated : item))
    } catch (requestError) {
      setError(requestError.message)
    } finally {
      setBusyId(null)
    }
  }

  function statusLabel(status) {
    if (status === 'EN_ATTENTE') return 'En attente'
    if (status === 'ACCEPTEE') return 'Acceptée'
    if (status === 'REFUSEE') return 'Refusée'
    return status
  }

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Administration / Congés</p>
          <h1>Demandes de congé</h1>
          <p>Consultez les demandes soumises par les employés.</p>
        </div>
      </section>

      <section className="table-card" aria-label="Toutes les demandes de congé">
        <div className="table-toolbar">
          <div>
            <h2>Demandes reçues</h2>
            <p>{requests.length} {requests.length === 1 ? 'demande' : 'demandes'}</p>
          </div>
        </div>
        {error && <p className="alert-error" role="alert">{error}</p>}
        <div className="table-scroll">
          <table className="employee-table">
            <thead>
              <tr>
                <th scope="col">Employé</th>
                <th scope="col">Matricule</th>
                <th scope="col">Début</th>
                <th scope="col">Fin</th>
                <th scope="col">Motif</th>
                <th scope="col">Statut</th>
                <th scope="col">Décision</th>
              </tr>
            </thead>
            <tbody>
              {requests.map((request) => (
                <tr key={request.id}>
                  <td>{request.employe.prenom} {request.employe.nom}</td>
                  <td className="employee-code">{request.employe.matricule}</td>
                  <td>{displayDate(request.date_debut)}</td>
                  <td>{displayDate(request.date_fin)}</td>
                  <td className="leave-reason-cell">{request.motif}</td>
                  <td><span className={`leave-status leave-status-${request.statut.toLowerCase()}`}>{statusLabel(request.statut)}</span></td>
                  <td>
                    {request.statut === 'EN_ATTENTE' ? (
                      <div className="leave-decision-actions">
                        <button type="button" disabled={busyId === request.id} onClick={() => decide(request, 'ACCEPTEE')} className="leave-decision-accept">
                          Accepter
                        </button>
                        <button type="button" disabled={busyId === request.id} onClick={() => decide(request, 'REFUSEE')} className="leave-decision-refuse">
                          Refuser
                        </button>
                      </div>
                    ) : <span className="leave-decision-complete">Traitée</span>}
                  </td>
                </tr>
              ))}
              {!loading && requests.length === 0 && (
                <tr><td colSpan="7" className="empty-state">Aucune demande de congé reçue.</td></tr>
              )}
              {loading && <tr><td colSpan="7" className="empty-state">Chargement des demandes...</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  )
}
