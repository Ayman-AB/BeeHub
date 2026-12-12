import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import './CommandeClient.css'

const STATUS_LABELS = {
  EN_ATTENTE: 'Nouvelle',
  CONFIRMEE: 'Confirmée',
  LIVREE: 'Livrée',
  ANNULEE: 'Annulée',
}

const EMPTY_COUNTS = {
  EN_ATTENTE: 0,
  CONFIRMEE: 0,
  LIVREE: 0,
  ANNULEE: 0,
}

function formatPrice(value) {
  return `${Number(value || 0).toFixed(2)} MAD`
}

function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(new Date(value))
}

export default function SuiviCommandesAdmin() {
  const [orders, setOrders] = useState([])
  const [meta, setMeta] = useState({ page: 1, last_page: 1, total: 0, counts: EMPTY_COUNTS })
  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [banner, setBanner] = useState('')
  const [selectedOrder, setSelectedOrder] = useState(null)
  const [busyId, setBusyId] = useState(null)

  const loadOrders = useCallback(() => {
    setLoading(true)
    const params = new URLSearchParams({ page: String(page) })
    if (search.trim()) params.set('search', search.trim())
    if (statusFilter) params.set('statut', statusFilter)

    return api(`/commandes-client?${params.toString()}`)
      .then((res) => {
        setOrders(res.data)
        setMeta({
          ...res.meta,
          counts: res.meta?.counts || EMPTY_COUNTS,
        })
        setError('')
      })
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false))
  }, [page, search, statusFilter])

  useEffect(() => {
    const timer = setTimeout(loadOrders, 200)
    return () => clearTimeout(timer)
  }, [loadOrders])

  useEffect(() => {
    if (!selectedOrder) return undefined
    const onKeyDown = (e) => {
      if (e.key === 'Escape' && busyId === null) setSelectedOrder(null)
    }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [selectedOrder, busyId])

  async function openOrder(id) {
    setError('')
    try {
      const detail = await api(`/commandes-client/${id}`)
      setSelectedOrder(detail)
    } catch (err) {
      setError(err.message)
    }
  }

  async function updateOrderStatus(order, nextStatus) {
    if (order.statut === nextStatus) return
    setError('')
    setBusyId(order.id)

    try {
      const updated = await api(`/commandes-client/${order.id}/statut`, {
        method: 'PATCH',
        body: { statut: nextStatus },
      })

      setBanner(`Commande ${updated.reference} mise à jour : ${STATUS_LABELS[updated.statut] || updated.statut}.`)
      if (selectedOrder?.id === updated.id) {
        setSelectedOrder(updated)
      }
      await loadOrders()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusyId(null)
    }
  }

  const counts = meta.counts || EMPTY_COUNTS

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Administration / Commandes</p>
          <h1>Suivi des commandes reçues</h1>
          <p>Consultez toutes les commandes clients reçues et mettez à jour leur statut en temps réel.</p>
        </div>
        <button type="button" onClick={loadOrders} className="button-secondary">
          Actualiser
        </button>
      </section>

      {banner && <p className="alert-success" role="status">{banner}</p>}

      <div className="order-toolbar-controls" style={{ marginBottom: '20px' }}>
        {Object.entries(STATUS_LABELS).map(([key, label]) => (
          <button
            key={key}
            type="button"
            onClick={() => {
              setStatusFilter((prev) => (prev === key ? '' : key))
              setPage(1)
            }}
            className="metric-card"
            style={{
              marginBottom: 0,
              cursor: 'pointer',
              borderColor: statusFilter === key ? 'var(--forest)' : undefined,
              background: statusFilter === key ? '#f5f9f5' : undefined,
              textAlign: 'left',
            }}
          >
            <span className="metric-copy">
              <span>{label}</span>
              <strong>{counts[key] ?? 0}</strong>
            </span>
          </button>
        ))}
      </div>

      <section className="table-card" aria-label="Suivi des commandes administrateur">
        <div className="table-toolbar">
          <div>
            <h2>Commandes reçues</h2>
            <p>{meta.total} {meta.total === 1 ? 'commande correspondante' : 'commandes correspondantes'}</p>
          </div>
          <div className="order-toolbar-controls">
            <select
              aria-label="Filtrer par statut"
              value={statusFilter}
              onChange={(e) => {
                setStatusFilter(e.target.value)
                setPage(1)
              }}
              className="order-status-select"
            >
              <option value="">Tous les statuts</option>
              {Object.entries(STATUS_LABELS).map(([value, label]) => (
                <option key={value} value={value}>{label}</option>
              ))}
            </select>

            <label className="search-wrap">
              <input
                aria-label="Rechercher une commande"
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value)
                  setPage(1)
                }}
                placeholder="Référence, client, téléphone ou ville"
                className="search-input"
              />
            </label>
          </div>
        </div>

        {error && <p className="alert-error" role="alert">{error}</p>}

        <div className="table-scroll">
          <table className="employee-table">
            <thead>
              <tr>
                <th scope="col">Référence</th>
                <th scope="col">Client</th>
                <th scope="col">Produits</th>
                <th scope="col">Total</th>
                <th scope="col">Date</th>
                <th scope="col">Statut</th>
                <th scope="col">Mise à jour</th>
                <th scope="col"><span className="sr-only">Détails</span></th>
              </tr>
            </thead>
            <tbody>
              {orders.map((order) => {
                const articleCount = order.lignes.reduce((sum, l) => sum + l.quantite, 0)
                return (
                  <tr key={order.id}>
                    <td className="employee-code">{order.reference}</td>
                    <td className="employee-name order-client-cell">
                      {order.client_nom}
                      <span>{order.client_telephone}</span>
                      <span className="order-client-address">
                        {order.client_adresse}
                        {order.client_ville ? `, ${order.client_ville}` : ''}
                      </span>
                    </td>
                    <td>{articleCount} {articleCount > 1 ? 'articles' : 'article'} ({order.lignes.length} réf.)</td>
                    <td><strong>{formatPrice(order.total)}</strong></td>
                    <td>{formatDate(order.created_at)}</td>
                    <td>
                      <span className={`order-status order-status-${order.statut.toLowerCase()}`}>
                        {STATUS_LABELS[order.statut] || order.statut}
                      </span>
                    </td>
                    <td>
                      <select
                        aria-label={`Changer le statut de ${order.reference}`}
                        value={order.statut}
                        disabled={busyId === order.id}
                        onChange={(e) => updateOrderStatus(order, e.target.value)}
                        className="order-status-select"
                      >
                        {Object.entries(STATUS_LABELS).map(([value, label]) => (
                          <option key={value} value={value}>{label}</option>
                        ))}
                      </select>
                    </td>
                    <td>
                      <div className="row-actions">
                        <button type="button" onClick={() => openOrder(order.id)} className="button-link">
                          Détails
                        </button>
                      </div>
                    </td>
                  </tr>
                )
              })}
              {!loading && orders.length === 0 && (
                <tr>
                  <td colSpan="8" className="empty-state">
                    {search || statusFilter
                      ? 'Aucune commande ne correspond à vos critères.'
                      : 'Aucune commande reçue pour le moment.'}
                  </td>
                </tr>
              )}
              {loading && (
                <tr>
                  <td colSpan="8" className="empty-state">Chargement des commandes...</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>

        <div className="pagination">
          <span>Page {meta.page} sur {meta.last_page}</span>
          <div className="pagination-actions">
            <button
              type="button"
              disabled={page <= 1}
              onClick={() => setPage((p) => p - 1)}
              className="pagination-button"
            >
              Précédent
            </button>
            <button
              type="button"
              disabled={page >= meta.last_page}
              onClick={() => setPage((p) => p + 1)}
              className="pagination-button"
            >
              Suivant
            </button>
          </div>
        </div>
      </section>

      {selectedOrder && (
        <div
          className="modal-backdrop"
          onMouseDown={(e) => {
            if (e.target === e.currentTarget && busyId === null) setSelectedOrder(null)
          }}
        >
          <section
            className="modal-dialog order-detail-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="admin-order-detail-title"
          >
            <div className="modal-heading">
              <div>
                <h2 id="admin-order-detail-title">Commande {selectedOrder.reference}</h2>
                <p>Reçue le {formatDate(selectedOrder.created_at)}</p>
              </div>
              <button
                type="button"
                className="button-secondary"
                disabled={busyId !== null}
                onClick={() => setSelectedOrder(null)}
              >
                Fermer
              </button>
            </div>

            <div className="order-detail-grid">
              <div className="order-detail-item">
                <span>Client</span>
                <strong>{selectedOrder.client_nom}</strong>
              </div>
              <div className="order-detail-item">
                <span>Téléphone</span>
                <strong>{selectedOrder.client_telephone}</strong>
              </div>
              <div className="order-detail-item">
                <span>E-mail</span>
                <strong>{selectedOrder.client_email || '—'}</strong>
              </div>
              <div className="order-detail-item">
                <span>Ville</span>
                <strong>{selectedOrder.client_ville || '—'}</strong>
              </div>
              <div className="order-detail-item order-field-wide">
                <span>Adresse de livraison</span>
                <strong>{selectedOrder.client_adresse}</strong>
              </div>
              {selectedOrder.notes && (
                <div className="order-detail-item order-field-wide">
                  <span>Notes</span>
                  <strong>{selectedOrder.notes}</strong>
                </div>
              )}
              {selectedOrder.enregistree_par && (
                <div className="order-detail-item order-field-wide">
                  <span>Enregistrée par</span>
                  <strong>{selectedOrder.enregistree_par.prenom} {selectedOrder.enregistree_par.nom}</strong>
                </div>
              )}
            </div>

            <div className="table-scroll">
              <table className="employee-table">
                <thead>
                  <tr>
                    <th scope="col">Produit</th>
                    <th scope="col">Format</th>
                    <th scope="col">Prix unit.</th>
                    <th scope="col">Qté</th>
                    <th scope="col">Sous-total</th>
                  </tr>
                </thead>
                <tbody>
                  {selectedOrder.lignes.map((ligne) => (
                    <tr key={ligne.id}>
                      <td><strong>{ligne.produit_nom}</strong></td>
                      <td>{ligne.produit_unite}</td>
                      <td>{formatPrice(ligne.prix_unitaire)}</td>
                      <td>{ligne.quantite}</td>
                      <td><strong>{formatPrice(ligne.sous_total)}</strong></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="order-total-bar">
              <span>Total commande</span>
              <strong>{formatPrice(selectedOrder.total)}</strong>
            </div>

            <div className="order-status-bar">
              <span className={`order-status order-status-${selectedOrder.statut.toLowerCase()}`}>
                Statut : {STATUS_LABELS[selectedOrder.statut] || selectedOrder.statut}
              </span>
              <div className="order-status-actions">
                {Object.entries(STATUS_LABELS).map(([value, label]) => (
                  <button
                    key={value}
                    type="button"
                    disabled={busyId === selectedOrder.id || selectedOrder.statut === value}
                    onClick={() => updateOrderStatus(selectedOrder, value)}
                    className="pagination-button"
                  >
                    {label}
                  </button>
                ))}
              </div>
            </div>
          </section>
        </div>
      )}
    </div>
  )
}
