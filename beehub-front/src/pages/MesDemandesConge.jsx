import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'

const EMPTY = { date_debut: '', date_fin: '', motif: '' }

function displayDate(value) {
  return new Intl.DateTimeFormat('fr-FR').format(new Date(`${value}T00:00:00`))
}

export default function MesDemandesConge() {
  const [form, setForm] = useState(EMPTY)
  const [requests, setRequests] = useState([])
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [isFormOpen, setIsFormOpen] = useState(false)

  const loadRequests = useCallback(async () => {
    const response = await api('/demandes-conge')
    setRequests(response.data)
  }, [])

  useEffect(() => {
    loadRequests()
      .catch((requestError) => setError(requestError.message))
      .finally(() => setLoading(false))
  }, [loadRequests])

  useEffect(() => {
    if (!isFormOpen) return undefined

    function handleKeyDown(event) {
      if (event.key === 'Escape' && !saving) setIsFormOpen(false)
    }

    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [isFormOpen, saving])

  function updateField(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }))
  }

  async function submit(event) {
    event.preventDefault()
    setErrors({})
    setError('')
    setSaving(true)

    try {
      await api('/demandes-conge', { method: 'POST', body: form })
      setForm(EMPTY)
      setIsFormOpen(false)
      try {
        await loadRequests()
      } catch (requestError) {
        setError(requestError.message)
      }
    } catch (requestError) {
      if (requestError.status === 422) setErrors(requestError.errors || {})
      else setError(requestError.message)
    } finally {
      setSaving(false)
    }
  }

  function fieldError(name) {
    return errors[name] && <p className="field-error">{errors[name][0]}</p>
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
          <p className="eyebrow">Votre espace / Congés</p>
          <h1>Mes demandes de congé</h1>
          <p>Soumettez une demande et consultez son statut.</p>
        </div>
        <button type="button" className="button-primary" onClick={() => {
          setErrors({})
          setError('')
          setIsFormOpen(true)
        }}>
          Nouvelle demande
        </button>
      </section>

      {isFormOpen && (
        <div
          className="modal-backdrop"
          onMouseDown={(event) => {
            if (event.target === event.currentTarget && !saving) setIsFormOpen(false)
          }}
        >
          <section className="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="leave-request-title">
            <div className="modal-heading">
              <div>
                <h2 id="leave-request-title">Nouvelle demande de congé</h2>
                <p>Les trois champs sont obligatoires. Votre demande sera enregistrée « En attente ».</p>
              </div>
              <button type="button" className="button-secondary" onClick={() => setIsFormOpen(false)} disabled={saving}>
                Fermer
              </button>
            </div>
            {error && <p className="alert-error" role="alert">{error}</p>}

            <form onSubmit={submit} noValidate>
              <div className="form-grid">
                <div className="field">
                  <label htmlFor="date_debut">Date de début <span className="required-mark" aria-hidden="true">*</span></label>
                  <input id="date_debut" name="date_debut" type="date" required autoFocus value={form.date_debut} onChange={updateField} className="form-input" />
                  {fieldError('date_debut')}
                </div>
                <div className="field">
                  <label htmlFor="date_fin">Date de fin <span className="required-mark" aria-hidden="true">*</span></label>
                  <input id="date_fin" name="date_fin" type="date" min={form.date_debut || undefined} required value={form.date_fin} onChange={updateField} className="form-input" />
                  {fieldError('date_fin')}
                </div>
                <div className="field leave-reason">
                  <label htmlFor="motif">Motif <span className="required-mark" aria-hidden="true">*</span></label>
                  <textarea id="motif" name="motif" rows="4" maxLength={2000} required value={form.motif} onChange={updateField} className="form-input form-textarea" />
                  {fieldError('motif')}
                </div>
              </div>
              <div className="form-actions">
                <button type="button" onClick={() => setIsFormOpen(false)} disabled={saving} className="button-secondary">
                  Annuler
                </button>
                <button type="submit" disabled={saving} className="button-primary">
                  {saving ? 'Envoi en cours' : 'Envoyer la demande'}
                </button>
              </div>
            </form>
          </section>
        </div>
      )}

      <section className="table-card leave-list" aria-label="Historique de mes demandes de congé">
        <div className="table-toolbar">
          <div>
            <h2>Historique de mes demandes</h2>
            <p>{requests.length} {requests.length === 1 ? 'demande' : 'demandes'}</p>
          </div>
        </div>
        {error && <p className="alert-error" role="alert">{error}</p>}
        <div className="table-scroll">
          <table className="employee-table">
            <thead>
              <tr>
                <th scope="col">Début</th>
                <th scope="col">Fin</th>
                <th scope="col">Motif</th>
                <th scope="col">Statut</th>
              </tr>
            </thead>
            <tbody>
              {requests.map((request) => (
                <tr key={request.id}>
                  <td>{displayDate(request.date_debut)}</td>
                  <td>{displayDate(request.date_fin)}</td>
                  <td className="leave-reason-cell">{request.motif}</td>
                  <td><span className={`leave-status leave-status-${request.statut.toLowerCase()}`}>{statusLabel(request.statut)}</span></td>
                </tr>
              ))}
              {!loading && requests.length === 0 && (
                <tr><td colSpan="4" className="empty-state">Vous n’avez pas encore soumis de demande.</td></tr>
              )}
              {loading && <tr><td colSpan="4" className="empty-state">Chargement des demandes...</td></tr>}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  )
}
