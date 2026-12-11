import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api'

const EMPTY = {
  titre: '',
  description: '',
  type: 'EVENEMENT',
  date_debut: '',
  date_fin: '',
}

export default function EvenementForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [loadError, setLoadError] = useState(false)
  const [loading, setLoading] = useState(isEdit)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    if (!isEdit) return

    api(`/evenements/${id}`)
      .then((event) => setForm({ ...EMPTY, ...event, description: event.description ?? '' }))
      .catch((requestError) => {
        setMessage(requestError.message)
        setLoadError(true)
      })
      .finally(() => setLoading(false))
  }, [id, isEdit])

  function updateField(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }))
  }

  async function submit(event) {
    event.preventDefault()
    setErrors({})
    setMessage('')
    setSaving(true)

    try {
      const body = { ...form, description: form.description || null }
      await api(isEdit ? `/evenements/${id}` : '/evenements', {
        method: isEdit ? 'PUT' : 'POST',
        body,
      })
      navigate('/calendrier')
    } catch (requestError) {
      if (requestError.status === 422) setErrors(requestError.errors || {})
      else setMessage(requestError.message)
    } finally {
      setSaving(false)
    }
  }

  async function remove() {
    if (!window.confirm(`Supprimer « ${form.titre} » du calendrier ? Cette action est définitive.`)) return

    try {
      await api(`/evenements/${id}`, { method: 'DELETE' })
      navigate('/calendrier')
    } catch (requestError) {
      setMessage(requestError.message)
    }
  }

  function fieldError(name) {
    return errors[name] && <p className="field-error">{errors[name][0]}</p>
  }

  if (loading) return <p className="calendar-status">Chargement de l’événement...</p>

  if (loadError) {
    return (
      <div>
        <p className="alert-error" role="alert">{message}</p>
        <Link to="/calendrier" className="button-secondary">Retour au calendrier</Link>
      </div>
    )
  }

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Équipe / Calendrier</p>
          <h1>{isEdit ? 'Modifier une date' : 'Ajouter une date au calendrier'}</h1>
          <p>Créez un événement d’équipe ou ajoutez un jour férié visible par tous les employés.</p>
        </div>
      </section>

      <form className="form-card event-form" onSubmit={submit} noValidate>
        <div className="form-heading">
          <h2>Détails</h2>
          <p>Les champs suivis d’un astérisque (*) sont obligatoires. Les dates de début et de fin sont inclusives.</p>
        </div>
        {message && <p className="alert-error" role="alert">{message}</p>}

        <div className="form-grid">
          <div className="field event-field-wide">
            <label htmlFor="titre">Titre <span className="required-mark" aria-hidden="true">*</span></label>
            <input id="titre" name="titre" required maxLength={160} value={form.titre} onChange={updateField} className="form-input" />
            {fieldError('titre')}
          </div>
          <div className="field">
            <label htmlFor="type">Type <span className="required-mark" aria-hidden="true">*</span></label>
            <select id="type" name="type" required value={form.type} onChange={updateField} className="form-input">
              <option value="EVENEMENT">Événement</option>
              <option value="JOUR_FERIE">Jour férié</option>
            </select>
            {fieldError('type')}
          </div>
          <div className="field">
            <label htmlFor="date_debut">Date de début <span className="required-mark" aria-hidden="true">*</span></label>
            <input id="date_debut" name="date_debut" type="date" required value={form.date_debut} onChange={updateField} className="form-input" />
            {fieldError('date_debut')}
          </div>
          <div className="field">
            <label htmlFor="date_fin">Date de fin <span className="required-mark" aria-hidden="true">*</span></label>
            <input id="date_fin" name="date_fin" type="date" min={form.date_debut || undefined} required value={form.date_fin} onChange={updateField} className="form-input" />
            {fieldError('date_fin')}
          </div>
          <div className="field event-field-wide">
            <label htmlFor="description">Description <span className="field-optional">(facultatif)</span></label>
            <textarea id="description" name="description" rows="4" maxLength={5000} value={form.description} onChange={updateField} className="form-input form-textarea" />
            {fieldError('description')}
          </div>
        </div>

        <div className="form-actions event-form-actions">
          <Link to="/calendrier" className="button-secondary">Annuler</Link>
          {isEdit && <button type="button" onClick={remove} className="button-danger">Supprimer</button>}
          <button type="submit" disabled={saving} className="button-primary">
            {saving ? 'Enregistrement en cours' : isEdit ? 'Enregistrer les modifications' : 'Ajouter au calendrier'}
          </button>
        </div>
      </form>
    </div>
  )
}
