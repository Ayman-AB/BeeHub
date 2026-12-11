import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api'

const EMPTY = { nom: '', prenom: '', email: '', password: '', matricule: '', poste: '', telephone: '', date_embauche: '', actif: true }

// Même formulaire pour créer (/employes/new) et modifier (/employes/:id/edit)
export default function EmployeForm() {
  const { id } = useParams()
  const isEdit = !!id
  const navigate = useNavigate()
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})
  const [globalError, setGlobalError] = useState('')
  const [busy, setBusy] = useState(false)

  // En modification : on pré-remplit avec l'employé existant
  useEffect(() => {
    if (!isEdit) return
    api(`/employes/${id}`)
      .then((e) => setForm({ ...EMPTY, ...e, telephone: e.telephone ?? '', date_embauche: e.date_embauche ?? '' }))
      .catch((e) => setGlobalError(e.message))
  }, [id, isEdit])

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })

  async function onSubmit(e) {
    e.preventDefault()
    setErrors({}); setGlobalError(''); setBusy(true)
    const body = { ...form, telephone: form.telephone || null, date_embauche: form.date_embauche || null }
    if (isEdit && !body.password) delete body.password   // mot de passe vide = inchangé
    try {
      await api(isEdit ? `/employes/${id}` : '/employes', { method: isEdit ? 'PUT' : 'POST', body })
      navigate('/employes')
    } catch (err) {
      if (err.status === 422) setErrors(err.errors || {})   // erreurs de validation Laravel, champ par champ
      else setGlobalError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const field = (k, label, type = 'text', required = true) => (
    <div className="field">
      <label htmlFor={k}>
        {label}
        {required
          ? <span className="required-mark" aria-hidden="true">*</span>
          : <span className="field-optional"> (facultatif)</span>}
      </label>
      <input id={k} type={type} required={required} value={form[k]} onChange={set(k)} className="form-input" />
      {errors[k] && <p className="field-error">{errors[k][0]}</p>}
    </div>
  )

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Administration / Équipe</p>
          <h1>{isEdit ? 'Modifier un employé' : 'Créer un compte employé'}</h1>
          <p>{isEdit ? 'Mettez à jour le compte et la fiche de cet employé.' : 'Créez un compte de connexion et renseignez la fiche de l’employé.'}</p>
        </div>
      </section>
      <form onSubmit={onSubmit} className="form-card">
        <div className="form-heading">
          <h2>Compte et fiche employé</h2>
          <p>Les champs suivis d’un astérisque (*) sont obligatoires.</p>
        </div>
        {globalError && <p className="alert-error" role="alert">{globalError}</p>}

        <div className="form-grid">
          {field('prenom', 'Prénom')}
          {field('nom', 'Nom')}
          {field('email', 'Adresse e-mail', 'email')}
          {field('password', isEdit ? 'Nouveau mot de passe' : 'Mot de passe (8 caractères minimum)', 'password', !isEdit)}
          {field('matricule', 'Matricule')}
          {field('poste', 'Poste')}
          {field('telephone', 'Téléphone', 'text', false)}
          {field('date_embauche', "Date d'embauche", 'date', false)}
        </div>

      {isEdit && (
        <label className="checkbox-field">
          <input type="checkbox" checked={form.actif} onChange={set('actif')} /> Compte actif - l’employé peut se connecter
        </label>
      )}

        <div className="form-actions">
          <Link to="/employes" className="button-secondary">Annuler</Link>
          <button type="submit" disabled={busy} className="button-primary">
            {busy ? 'Enregistrement en cours' : 'Enregistrer'}
          </button>
        </div>
      </form>
    </div>
  )
}
