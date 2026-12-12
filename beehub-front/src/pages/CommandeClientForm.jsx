import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { api } from '../api'
import './CommandeClient.css'

const EMPTY_CLIENT = {
  client_nom: '',
  client_telephone: '',
  client_email: '',
  client_adresse: '',
  client_ville: '',
  notes: '',
}

function formatPrice(value) {
  return `${Number(value || 0).toFixed(2)} MAD`
}

export default function CommandeClientForm() {
  const navigate = useNavigate()
  const [products, setProducts] = useState([])
  const [catalogSearch, setCatalogSearch] = useState('')
  const [quantities, setQuantities] = useState({})
  const [client, setClient] = useState(EMPTY_CLIENT)
  const [errors, setErrors] = useState({})
  const [globalError, setGlobalError] = useState('')
  const [loadingProducts, setLoadingProducts] = useState(true)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api('/produits')
      .then((res) => setProducts(res.data))
      .catch((err) => setGlobalError(err.message))
      .finally(() => setLoadingProducts(false))
  }, [])

  const filteredProducts = useMemo(() => {
    const term = catalogSearch.trim().toLowerCase()
    if (!term) return products
    return products.filter((p) =>
      `${p.reference} ${p.nom} ${p.unite}`.toLowerCase().includes(term)
    )
  }, [products, catalogSearch])

  const selectedLines = useMemo(() => {
    return products
      .filter((p) => (quantities[p.id] || 0) > 0)
      .map((p) => {
        const quantite = quantities[p.id]
        return {
          produit: p,
          quantite,
          sous_total: Number((p.prix_unitaire * quantite).toFixed(2)),
        }
      })
  }, [products, quantities])

  const totalItems = useMemo(
    () => selectedLines.reduce((sum, line) => sum + line.quantite, 0),
    [selectedLines]
  )

  const totalAmount = useMemo(
    () => selectedLines.reduce((sum, line) => sum + line.sous_total, 0),
    [selectedLines]
  )

  function updateQuantity(productId, nextQty) {
    setErrors((prev) => {
      if (!prev.lignes) return prev
      const copy = { ...prev }
      delete copy.lignes
      return copy
    })
    setQuantities((prev) => {
      const parsed = Number.parseInt(nextQty, 10)
      if (Number.isNaN(parsed) || parsed <= 0) {
        const copy = { ...prev }
        delete copy[productId]
        return copy
      }
      const product = products.find((p) => p.id === productId)
      const maxStock = product && product.stock > 0 ? product.stock : 10000
      return { ...prev, [productId]: Math.min(parsed, maxStock) }
    })
  }

  function updateClientField(e) {
    const { name, value } = e.target
    setClient((prev) => ({ ...prev, [name]: value }))
  }

  async function submitOrder(e) {
    e.preventDefault()
    setErrors({})
    setGlobalError('')
    setSaving(true)

    const body = {
      ...client,
      client_email: client.client_email || null,
      client_ville: client.client_ville || null,
      notes: client.notes || null,
      lignes: selectedLines.map((line) => ({
        produit_id: line.produit.id,
        quantite: line.quantite,
      })),
    }

    try {
      const created = await api('/commandes-client', { method: 'POST', body })
      navigate('/commandes-client', { state: { createdOrder: created } })
    } catch (err) {
      if (err.status === 422) {
        setErrors(err.errors || {})
      } else {
        setGlobalError(err.message)
      }
    } finally {
      setSaving(false)
    }
  }

  const fieldError = (name) => errors[name] && <p className="field-error">{errors[name][0]}</p>
  const lineErrors = Object.entries(errors)
    .filter(([key]) => key === 'lignes' || key.startsWith('lignes.'))
    .map(([, msgs]) => msgs[0])

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Ventes / Commandes</p>
          <h1>Nouvelle commande client</h1>
          <p>Sélectionnez les produits et quantités, renseignez les coordonnées du client puis enregistrez la commande.</p>
        </div>
        <Link to="/commandes-client" className="button-secondary">Retour aux commandes</Link>
      </section>

      {globalError && <p className="alert-error" role="alert">{globalError}</p>}

      <form onSubmit={submitOrder} noValidate className="order-builder-grid">
        <section className="order-panel" aria-label="Catalogue des produits">
          <div className="order-panel-header">
            <div>
              <h2>1. Sélection des produits</h2>
              <p>Choisissez les produits apicoles et ajustez les quantités.</p>
            </div>
          </div>

          <div className="order-catalog-search">
            <input
              type="search"
              aria-label="Rechercher un produit"
              placeholder="Rechercher par nom, référence ou format..."
              value={catalogSearch}
              onChange={(e) => setCatalogSearch(e.target.value)}
              className="search-input"
            />
          </div>

          <div className="product-list">
            {loadingProducts && <p className="empty-state">Chargement du catalogue...</p>}
            {!loadingProducts && filteredProducts.length === 0 && (
              <p className="empty-state">Aucun produit ne correspond à votre recherche.</p>
            )}
            {filteredProducts.map((product) => {
              const qty = quantities[product.id] || 0
              return (
                <div key={product.id} className={`product-item${qty > 0 ? ' is-selected' : ''}`}>
                  <div className="product-info">
                    <div className="product-title-row">
                      <span className="product-ref">{product.reference}</span>
                      <span className="product-name">{product.nom}</span>
                      <span className="product-unit">({product.unite})</span>
                      {product.stock <= 0 ? (
                        <span className="order-status order-status-annulee">Indisponible</span>
                      ) : (
                        <span className="product-unit">· Stock : {product.stock}</span>
                      )}
                    </div>
                    {product.description && <p className="product-desc">{product.description}</p>}
                  </div>

                  <div className="product-actions">
                    <span className="product-price">{formatPrice(product.prix_unitaire)}</span>
                    {product.stock <= 0 ? (
                      <button type="button" disabled className="button-secondary">
                        Indisponible
                      </button>
                    ) : qty === 0 ? (
                      <button
                        type="button"
                        onClick={() => updateQuantity(product.id, 1)}
                        className="button-secondary"
                      >
                        Ajouter
                      </button>
                    ) : (
                      <div className="qty-stepper" aria-label={`Quantité pour ${product.nom}`}>
                        <button
                          type="button"
                          className="qty-btn"
                          aria-label={`Diminuer ${product.nom}`}
                          onClick={() => updateQuantity(product.id, qty - 1)}
                        >
                          −
                        </button>
                        <input
                          type="number"
                          min="1"
                          max={product.stock}
                          aria-label={`Quantité ${product.nom}`}
                          value={qty}
                          onChange={(e) => updateQuantity(product.id, e.target.value)}
                          className="qty-input"
                        />
                        <button
                          type="button"
                          className="qty-btn"
                          aria-label={`Augmenter ${product.nom}`}
                          onClick={() => updateQuantity(product.id, qty + 1)}
                        >
                          +
                        </button>
                      </div>
                    )}
                  </div>
                </div>
              )
            })}
          </div>
        </section>

        <div className="order-right-stack">
          <section className="order-panel" aria-label="Récapitulatif des produits sélectionnés">
            <div className="order-panel-header">
              <div>
                <h2>2. Produits sélectionnés ({totalItems})</h2>
                <p>Vérifiez les quantités avant l’enregistrement.</p>
              </div>
            </div>
            <div className="order-panel-body">
              {lineErrors.map((msg, idx) => (
                <p key={idx} className="field-error">{msg}</p>
              ))}
              {selectedLines.length === 0 ? (
                <p className="empty-state">Aucun produit sélectionné. Ajoutez au moins un article depuis le catalogue.</p>
              ) : (
                <div className="order-summary-lines">
                  {selectedLines.map(({ produit, quantite, sous_total }) => (
                    <div key={produit.id} className="order-summary-line">
                      <div className="order-summary-line-info">
                        <strong>{produit.nom}</strong>
                        <span>{produit.unite} · {formatPrice(produit.prix_unitaire)}</span>
                      </div>
                      <div className="order-summary-line-right">
                        <div className="qty-stepper">
                          <button
                            type="button"
                            className="qty-btn"
                            aria-label={`Diminuer ${produit.nom}`}
                            onClick={() => updateQuantity(produit.id, quantite - 1)}
                          >
                            −
                          </button>
                          <input
                            type="number"
                            min="1"
                            max="10000"
                            value={quantite}
                            onChange={(e) => updateQuantity(produit.id, e.target.value)}
                            className="qty-input"
                          />
                          <button
                            type="button"
                            className="qty-btn"
                            aria-label={`Augmenter ${produit.nom}`}
                            onClick={() => updateQuantity(produit.id, quantite + 1)}
                          >
                            +
                          </button>
                        </div>
                        <span className="order-line-subtotal">{formatPrice(sous_total)}</span>
                        <button
                          type="button"
                          onClick={() => updateQuantity(produit.id, 0)}
                          className="button-danger"
                        >
                          Retirer
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              )}

              <div className="order-total-bar">
                <span>Total de la commande</span>
                <strong>{formatPrice(totalAmount)}</strong>
              </div>
            </div>
          </section>

          <section className="order-panel" aria-label="Coordonnées du client">
            <div className="order-panel-header">
              <div>
                <h2>3. Coordonnées du client</h2>
                <p>Les champs suivis d’un astérisque (*) sont obligatoires.</p>
              </div>
            </div>

            <div className="order-panel-body">
              <div className="form-grid">
                <div className="field">
                  <label htmlFor="client_nom">
                    Nom complet / Client <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="client_nom"
                    name="client_nom"
                    required
                    value={client.client_nom}
                    onChange={updateClientField}
                    placeholder="Ex: Nadia Benali"
                    className="form-input"
                  />
                  {fieldError('client_nom')}
                </div>

                <div className="field">
                  <label htmlFor="client_telephone">
                    Téléphone <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="client_telephone"
                    name="client_telephone"
                    type="tel"
                    required
                    value={client.client_telephone}
                    onChange={updateClientField}
                    placeholder="Ex: 0612345678"
                    className="form-input"
                  />
                  {fieldError('client_telephone')}
                </div>

                <div className="field">
                  <label htmlFor="client_email">
                    Adresse e-mail <span className="field-optional">(facultatif)</span>
                  </label>
                  <input
                    id="client_email"
                    name="client_email"
                    type="email"
                    value={client.client_email}
                    onChange={updateClientField}
                    placeholder="client@exemple.com"
                    className="form-input"
                  />
                  {fieldError('client_email')}
                </div>

                <div className="field">
                  <label htmlFor="client_ville">
                    Ville <span className="field-optional">(facultatif)</span>
                  </label>
                  <input
                    id="client_ville"
                    name="client_ville"
                    value={client.client_ville}
                    onChange={updateClientField}
                    placeholder="Ex: Rabat"
                    className="form-input"
                  />
                  {fieldError('client_ville')}
                </div>

                <div className="field order-field-wide">
                  <label htmlFor="client_adresse">
                    Adresse de livraison <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="client_adresse"
                    name="client_adresse"
                    required
                    value={client.client_adresse}
                    onChange={updateClientField}
                    placeholder="Rue, numéro, quartier..."
                    className="form-input"
                  />
                  {fieldError('client_adresse')}
                </div>

                <div className="field order-field-wide">
                  <label htmlFor="notes">
                    Notes <span className="field-optional">(facultatif)</span>
                  </label>
                  <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    maxLength={2000}
                    value={client.notes}
                    onChange={updateClientField}
                    placeholder="Instructions de livraison, créneau souhaité..."
                    className="form-input form-textarea"
                  />
                  {fieldError('notes')}
                </div>
              </div>

              <div className="form-actions">
                <Link to="/commandes-client" className="button-secondary">Annuler</Link>
                <button type="submit" disabled={saving} className="button-primary">
                  {saving ? 'Enregistrement en cours...' : 'Enregistrer la commande'}
                </button>
              </div>
            </div>
          </section>
        </div>
      </form>
    </div>
  )
}
