import { useEffect, useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../AuthContext'
import { api } from '../api'
import './Catalogue.css'

function formatPrice(value) {
  return `${Number(value || 0).toFixed(2)} MAD`
}

export default function Catalogue() {
  const { user } = useAuth()
  const [products, setProducts] = useState([])
  const [search, setSearch] = useState('')
  const [onlyAvailable, setOnlyAvailable] = useState(false)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    api('/catalogue')
      .then((res) => setProducts(res.data))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false))
  }, [])

  const visibleProducts = useMemo(() => {
    const term = search.trim().toLowerCase()
    return products.filter((product) => {
      if (onlyAvailable && !product.disponible) return false
      if (!term) return true
      return `${product.nom} ${product.description || ''} ${product.unite}`
        .toLowerCase()
        .includes(term)
    })
  }, [products, search, onlyAvailable])

  return (
    <div className="catalogue-page">
      <header className="catalogue-header">
        <Link to="/catalogue" className="catalogue-brand">
          <strong>BeeHub</strong>
          <span>Catalogue des produits</span>
        </Link>
        {user ? (
          <Link to="/" className="button-secondary">Mon espace</Link>
        ) : (
          <Link to="/login" className="button-primary">Connexion</Link>
        )}
      </header>

      <main className="catalogue-main">
        <section className="catalogue-hero">
          <div>
            <p className="eyebrow">Produits apicoles BeeHub</p>
            <h1>Catalogue des produits</h1>
            <p>
              Découvrez nos miels, pollens et produits de la ruche avec leurs descriptions,
              formats et tarifs avant de passer commande.
            </p>
          </div>
          {user && (user.role === 'ADMIN' || user.role === 'EMPLOYE') && (
            <Link to="/commandes-client/nouvelle" className="button-primary">
              Passer une commande client
            </Link>
          )}
        </section>

        <div className="catalogue-controls">
          <div className="catalogue-search">
            <input
              type="search"
              aria-label="Rechercher dans le catalogue"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Rechercher un produit ou une saveur..."
              className="search-input"
            />
          </div>

          <div className="catalogue-filter-pills" role="group" aria-label="Filtrer par disponibilité">
            <button
              type="button"
              onClick={() => setOnlyAvailable(false)}
              className={`catalogue-filter-btn${!onlyAvailable ? ' is-active' : ''}`}
            >
              Tous les produits ({products.length})
            </button>
            <button
              type="button"
              onClick={() => setOnlyAvailable(true)}
              className={`catalogue-filter-btn${onlyAvailable ? ' is-active' : ''}`}
            >
              Disponibles ({products.filter((p) => p.disponible).length})
            </button>
          </div>
        </div>

        {error && <p className="alert-error" role="alert">{error}</p>}

        {loading ? (
          <p className="empty-state">Chargement du catalogue...</p>
        ) : visibleProducts.length === 0 ? (
          <p className="empty-state">Aucun produit ne correspond à votre recherche.</p>
        ) : (
          <section className="catalogue-grid" aria-label="Liste des produits">
            {visibleProducts.map((product) => (
              <article
                key={product.id}
                className={`catalogue-card${!product.disponible ? ' is-unavailable' : ''}`}
              >
                <div>
                  <div className="catalogue-card-top">
                    <span className="catalogue-unit">{product.unite}</span>
                    <span
                      className={`catalogue-status ${
                        product.disponible
                          ? 'catalogue-status-available'
                          : 'catalogue-status-unavailable'
                      }`}
                    >
                      {product.disponible ? 'Disponible' : 'Indisponible'}
                    </span>
                  </div>
                  <h2>{product.nom}</h2>
                  <p className="catalogue-description">
                    {product.description || 'Produit apicole sélectionné par BeeHub.'}
                  </p>
                </div>

                <div className="catalogue-card-footer">
                  <span className="catalogue-price">{formatPrice(product.prix_unitaire)}</span>
                  {product.disponible ? (
                    <span className="catalogue-order-state catalogue-order-ok">
                      En stock ({product.stock})
                    </span>
                  ) : (
                    <button
                      type="button"
                      disabled
                      className="catalogue-order-state catalogue-order-disabled"
                    >
                      Indisponible
                    </button>
                  )}
                </div>
              </article>
            ))}
          </section>
        )}
      </main>

      <footer className="catalogue-footer">
        BeeHub — Catalogue public des produits apicoles
      </footer>
    </div>
  )
}
