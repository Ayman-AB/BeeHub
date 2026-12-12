import { useCallback, useEffect, useMemo, useState } from 'react'
import { useAuth } from '../AuthContext'
import { api } from '../api'
import './StockProduits.css'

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
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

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

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">{isAdmin ? 'Administration / Inventaire' : 'Espace fournisseur / Inventaire'}</p>
          <h1>Stock des produits</h1>
          <p>
            {isAdmin
              ? 'Consultez et mettez à jour les quantités en stock pour chaque produit.'
              : 'Consultez en temps réel les quantités en stock disponibles chez BeeHub.'}
          </p>
        </div>
        <button type="button" onClick={loadStocks} className="button-secondary">
          Actualiser
        </button>
      </section>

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
                </tr>
              ))}
              {!loading && filteredProducts.length === 0 && (
                <tr>
                  <td colSpan={isAdmin ? 6 : 5} className="empty-state">
                    {search ? 'Aucun produit ne correspond à votre recherche.' : 'Aucun produit enregistré.'}
                  </td>
                </tr>
              )}
              {loading && (
                <tr>
                  <td colSpan={isAdmin ? 6 : 5} className="empty-state">Chargement du stock...</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  )
}
