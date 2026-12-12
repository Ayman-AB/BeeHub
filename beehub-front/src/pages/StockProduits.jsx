import { useCallback, useEffect, useMemo, useState } from 'react'
import { useAuth } from '../AuthContext'
import { api } from '../api'
import './StockProduits.css'

const EMPTY_PRODUCT = {
  reference: '',
  nom: '',
  unite: '',
  prix_unitaire: '',
  stock: '0',
  description: '',
}

function formatPrice(value) {
  return `${Number(value || 0).toFixed(2)} MAD`
}

export default function StockProduits() {
  const { user } = useAuth()
  const isAdmin = user.role === 'ADMIN'
  const [products, setProducts] = useState([])
  const [drafts, setDrafts] = useState({})
  const [rowErrors, setRowErrors] = useState({})
  const [rowSuccess, setRowSuccess] = useState({})
  const [savingId, setSavingId] = useState(null)
  const [deletingId, setDeletingId] = useState(null)
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [banner, setBanner] = useState('')

  const [isAddOpen, setIsAddOpen] = useState(false)
  const [newProduct, setNewProduct] = useState(EMPTY_PRODUCT)
  const [formErrors, setFormErrors] = useState({})
  const [creating, setCreating] = useState(false)

  const loadStocks = useCallback(() => {
    setLoading(true)
    return api('/stocks')
      .then((res) => {
        setProducts(res.data)
        const nextDrafts = {}
        for (const item of res.data) {
          nextDrafts[item.id] = String(item.stock)
        }
        setDrafts(nextDrafts)
        setError('')
      })
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false))
  }, [])

  useEffect(() => {
    loadStocks()
  }, [loadStocks])

  useEffect(() => {
    if (!isAddOpen) return undefined
    const onKeyDown = (e) => {
      if (e.key === 'Escape' && !creating) setIsAddOpen(false)
    }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [isAddOpen, creating])

  const filteredProducts = useMemo(() => {
    const term = search.trim().toLowerCase()
    if (!term) return products
    return products.filter((p) =>
      `${p.reference} ${p.nom} ${p.unite}`.toLowerCase().includes(term)
    )
  }, [products, search])

  const outOfStockCount = useMemo(
    () => products.filter((p) => p.stock === 0).length,
    [products]
  )

  async function updateStock(event, product) {
    event.preventDefault()
    setRowErrors((prev) => ({ ...prev, [product.id]: '' }))
    setRowSuccess((prev) => ({ ...prev, [product.id]: '' }))
    setSavingId(product.id)

    try {
      const updated = await api(`/stocks/${product.id}`, {
        method: 'PATCH',
        body: { stock: drafts[product.id] ?? '' },
      })

      setProducts((prev) => prev.map((item) => (item.id === updated.id ? updated : item)))
      setDrafts((prev) => ({ ...prev, [updated.id]: String(updated.stock) }))
      setRowSuccess((prev) => ({ ...prev, [updated.id]: 'Stock enregistré' }))
    } catch (err) {
      setRowErrors((prev) => ({
        ...prev,
        [product.id]: err.message || 'Quantité invalide.',
      }))
    } finally {
      setSavingId(null)
    }
  }

  async function createProduct(event) {
    event.preventDefault()
    setFormErrors({})
    setError('')
    setCreating(true)

    try {
      const created = await api('/produits', {
        method: 'POST',
        body: {
          reference: newProduct.reference || null,
          nom: newProduct.nom,
          unite: newProduct.unite,
          prix_unitaire: newProduct.prix_unitaire,
          stock: newProduct.stock,
          description: newProduct.description || null,
        },
      })

      const formatted = {
        ...created,
        disponible: created.stock > 0,
      }

      setProducts((prev) => [...prev, formatted].sort((a, b) => a.nom.localeCompare(b.nom)))
      setDrafts((prev) => ({ ...prev, [created.id]: String(created.stock) }))
      setNewProduct(EMPTY_PRODUCT)
      setIsAddOpen(false)
      setBanner(`Produit « ${created.nom} » (${created.reference}) ajouté avec succès.`)
    } catch (err) {
      if (err.status === 422) {
        setFormErrors(err.errors || {})
      } else {
        setError(err.message)
      }
    } finally {
      setCreating(false)
    }
  }

  async function deleteProduct(product) {
    if (!window.confirm(`Supprimer le produit « ${product.nom} » (${product.reference}) ?`)) return

    setError('')
    setBanner('')
    setDeletingId(product.id)

    try {
      await api(`/produits/${product.id}`, { method: 'DELETE' })
      setProducts((prev) => prev.filter((item) => item.id !== product.id))
      setBanner(`Produit « ${product.nom} » supprimé.`)
    } catch (err) {
      setError(err.message)
    } finally {
      setDeletingId(null)
    }
  }

  const formFieldError = (name) =>
    formErrors[name] && <p className="field-error">{formErrors[name][0]}</p>

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">{isAdmin ? 'Administration / Inventaire' : 'Espace fournisseur / Inventaire'}</p>
          <h1>{isAdmin ? 'Produits et stock' : 'Stock des produits'}</h1>
          <p>
            {isAdmin
              ? 'Ajoutez ou supprimez des produits et mettez à jour les quantités en stock.'
              : 'Consultez en temps réel les quantités en stock disponibles chez BeeHub.'}
          </p>
        </div>
        <div className="order-toolbar-controls">
          <button type="button" onClick={loadStocks} className="button-secondary">
            Actualiser
          </button>
          {isAdmin && (
            <button
              type="button"
              onClick={() => {
                setFormErrors({})
                setNewProduct(EMPTY_PRODUCT)
                setIsAddOpen(true)
              }}
              className="button-primary"
            >
              Ajouter un produit
            </button>
          )}
        </div>
      </section>

      {banner && <p className="alert-success" role="status">{banner}</p>}

      <div className="stock-summary-row">
        <div className="metric-card">
          <span className="metric-copy">
            <span>Produits suivis</span>
            <strong>{products.length}</strong>
          </span>
        </div>
        <div className="metric-card">
          <span className="metric-copy">
            <span>Produits indisponibles (stock = 0)</span>
            <strong>{outOfStockCount}</strong>
          </span>
        </div>
      </div>

      <section className="table-card" aria-label="Liste des stocks produits">
        <div className="table-toolbar">
          <div>
            <h2>État du stock</h2>
            <p>{filteredProducts.length} {filteredProducts.length === 1 ? 'produit affiché' : 'produits affichés'}</p>
          </div>
          <label className="search-wrap">
            <input
              aria-label="Rechercher un produit"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Nom, référence ou format"
              className="search-input"
            />
          </label>
        </div>

        {error && <p className="alert-error" role="alert">{error}</p>}

        <div className="table-scroll">
          <table className="employee-table">
            <thead>
              <tr>
                <th scope="col">Référence</th>
                <th scope="col">Produit</th>
                <th scope="col">Prix unitaire</th>
                <th scope="col">Quantité en stock</th>
                <th scope="col">Disponibilité</th>
                {isAdmin && <th scope="col">Mettre à jour</th>}
                {isAdmin && <th scope="col"><span className="sr-only">Actions</span></th>}
              </tr>
            </thead>
            <tbody>
              {filteredProducts.map((product) => (
                <tr key={product.id}>
                  <td className="employee-code">{product.reference}</td>
                  <td className="employee-name">
                    {product.nom}
                    <span>{product.unite}</span>
                  </td>
                  <td>{formatPrice(product.prix_unitaire)}</td>
                  <td>
                    <span className={`stock-qty-value${product.stock === 0 ? ' stock-qty-zero' : ''}`}>
                      {product.stock}
                    </span>
                  </td>
                  <td>
                    <span className={`stock-badge ${product.stock > 0 ? 'stock-badge-ok' : 'stock-badge-out'}`}>
                      {product.stock > 0 ? 'Disponible' : 'Indisponible'}
                    </span>
                  </td>
                  {isAdmin && (
                    <td>
                      <form onSubmit={(e) => updateStock(e, product)} noValidate className="stock-edit-form">
                        <input
                          type="text"
                          inputMode="numeric"
                          aria-label={`Quantité en stock pour ${product.nom}`}
                          value={drafts[product.id] ?? ''}
                          onChange={(e) => {
                            const value = e.target.value
                            setDrafts((prev) => ({ ...prev, [product.id]: value }))
                            setRowErrors((prev) => ({ ...prev, [product.id]: '' }))
                            setRowSuccess((prev) => ({ ...prev, [product.id]: '' }))
                          }}
                          className="stock-input"
                        />
                        <button
                          type="submit"
                          disabled={savingId === product.id}
                          className="stock-save-btn"
                        >
                          {savingId === product.id ? 'Enregistrement...' : 'Enregistrer'}
                        </button>
                      </form>
                      {rowErrors[product.id] && (
                        <p className="stock-row-error" role="alert">{rowErrors[product.id]}</p>
                      )}
                      {rowSuccess[product.id] && (
                        <p className="stock-row-success" role="status">{rowSuccess[product.id]}</p>
                      )}
                    </td>
                  )}
                  {isAdmin && (
                    <td>
                      <div className="row-actions">
                        <button
                          type="button"
                          disabled={deletingId === product.id}
                          onClick={() => deleteProduct(product)}
                          className="button-danger"
                        >
                          {deletingId === product.id ? 'Suppression...' : 'Supprimer'}
                        </button>
                      </div>
                    </td>
                  )}
                </tr>
              ))}
              {!loading && filteredProducts.length === 0 && (
                <tr>
                  <td colSpan={isAdmin ? 7 : 5} className="empty-state">
                    {search ? 'Aucun produit ne correspond à votre recherche.' : 'Aucun produit enregistré.'}
                  </td>
                </tr>
              )}
              {loading && (
                <tr>
                  <td colSpan={isAdmin ? 7 : 5} className="empty-state">Chargement du stock...</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>

      {isAdmin && isAddOpen && (
        <div
          className="modal-backdrop"
          onMouseDown={(e) => {
            if (e.target === e.currentTarget && !creating) setIsAddOpen(false)
          }}
        >
          <section
            className="modal-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="add-product-title"
          >
            <div className="modal-heading">
              <div>
                <h2 id="add-product-title">Ajouter un produit</h2>
                <p>Créez un nouveau produit disponible dans le catalogue et la gestion des commandes.</p>
              </div>
              <button
                type="button"
                className="button-secondary"
                disabled={creating}
                onClick={() => setIsAddOpen(false)}
              >
                Fermer
              </button>
            </div>

            <form onSubmit={createProduct} noValidate>
              <div className="form-grid">
                <div className="field">
                  <label htmlFor="prod_nom">
                    Nom du produit <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="prod_nom"
                    required
                    autoFocus
                    value={newProduct.nom}
                    onChange={(e) => setNewProduct((p) => ({ ...p, nom: e.target.value }))}
                    placeholder="Ex: Miel de lavande"
                    className="form-input"
                  />
                  {formFieldError('nom')}
                </div>

                <div className="field">
                  <label htmlFor="prod_unite">
                    Format / Unité <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="prod_unite"
                    required
                    value={newProduct.unite}
                    onChange={(e) => setNewProduct((p) => ({ ...p, unite: e.target.value }))}
                    placeholder="Ex: Pot 500 g"
                    className="form-input"
                  />
                  {formFieldError('unite')}
                </div>

                <div className="field">
                  <label htmlFor="prod_prix">
                    Prix unitaire (MAD) <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="prod_prix"
                    type="number"
                    step="0.01"
                    min="0.01"
                    required
                    value={newProduct.prix_unitaire}
                    onChange={(e) => setNewProduct((p) => ({ ...p, prix_unitaire: e.target.value }))}
                    placeholder="Ex: 145.00"
                    className="form-input"
                  />
                  {formFieldError('prix_unitaire')}
                </div>

                <div className="field">
                  <label htmlFor="prod_stock">
                    Stock initial <span className="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    id="prod_stock"
                    type="number"
                    min="0"
                    required
                    value={newProduct.stock}
                    onChange={(e) => setNewProduct((p) => ({ ...p, stock: e.target.value }))}
                    className="form-input"
                  />
                  {formFieldError('stock')}
                </div>

                <div className="field event-field-wide">
                  <label htmlFor="prod_ref">
                    Référence <span className="field-optional">(facultatif — générée automatiquement si vide)</span>
                  </label>
                  <input
                    id="prod_ref"
                    value={newProduct.reference}
                    onChange={(e) => setNewProduct((p) => ({ ...p, reference: e.target.value }))}
                    placeholder="Ex: PRD-010"
                    className="form-input"
                  />
                  {formFieldError('reference')}
                </div>

                <div className="field event-field-wide">
                  <label htmlFor="prod_desc">
                    Description <span className="field-optional">(facultatif)</span>
                  </label>
                  <textarea
                    id="prod_desc"
                    rows="3"
                    value={newProduct.description}
                    onChange={(e) => setNewProduct((p) => ({ ...p, description: e.target.value }))}
                    placeholder="Origine, notes aromatiques, usage..."
                    className="form-input form-textarea"
                  />
                  {formFieldError('description')}
                </div>
              </div>

              <div className="form-actions">
                <button
                  type="button"
                  disabled={creating}
                  onClick={() => setIsAddOpen(false)}
                  className="button-secondary"
                >
                  Annuler
                </button>
                <button type="submit" disabled={creating} className="button-primary">
                  {creating ? 'Ajout en cours...' : 'Ajouter le produit'}
                </button>
              </div>
            </form>
          </section>
        </div>
      )}
    </div>
  )
}
