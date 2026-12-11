import { useEffect, useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../AuthContext'
import { api } from '../api'

const weekdays = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche']

function dateKey(date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

function getCalendarDays(month) {
  const firstDay = new Date(month.getFullYear(), month.getMonth(), 1)
  const offset = (firstDay.getDay() + 6) % 7
  const firstCell = new Date(firstDay)
  firstCell.setDate(firstCell.getDate() - offset)

  return Array.from({ length: 42 }, (_, index) => {
    const date = new Date(firstCell)
    date.setDate(firstCell.getDate() + index)
    return date
  })
}

export default function Calendrier() {
  const { user } = useAuth()
  const isAdmin = user.role === 'ADMIN'
  const [month, setMonth] = useState(() => new Date(new Date().getFullYear(), new Date().getMonth(), 1))
  const [events, setEvents] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const days = useMemo(() => getCalendarDays(month), [month])
  const from = dateKey(days[0])
  const to = dateKey(days[days.length - 1])
  const monthName = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' }).format(month)
  const today = dateKey(new Date())

  useEffect(() => {
    let active = true
    setLoading(true)
    setError('')

    api(`/evenements?from=${from}&to=${to}`)
      .then((response) => {
        if (active) setEvents(response.data)
      })
      .catch((requestError) => {
        if (active) setError(requestError.message)
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => {
      active = false
    }
  }, [from, to])

  function changeMonth(offset) {
    setMonth((current) => new Date(current.getFullYear(), current.getMonth() + offset, 1))
  }

  function eventsOn(date) {
    const key = dateKey(date)
    return events.filter((event) => event.date_debut <= key && event.date_fin >= key)
  }

  return (
    <div>
      <section className="page-heading">
        <div>
          <p className="eyebrow">Équipe / Calendrier</p>
          <h1>Calendrier de l’équipe</h1>
          <p>Consultez les événements et les jours fériés de votre équipe.</p>
        </div>
        {isAdmin && <Link to="/calendrier/nouveau" className="button-primary">Ajouter un événement ou un jour férié</Link>}
      </section>

      <section className="calendar-card" aria-label="Calendrier des événements et jours fériés">
        <div className="calendar-toolbar">
          <div className="calendar-month-control">
            <h2>{monthName}</h2>
            <button type="button" className="button-secondary" onClick={() => setMonth(new Date(new Date().getFullYear(), new Date().getMonth(), 1))}>
              Aujourd’hui
            </button>
          </div>
          <div className="calendar-navigation">
            <button type="button" className="button-secondary" onClick={() => changeMonth(-1)}>Mois précédent</button>
            <button type="button" className="button-secondary" onClick={() => changeMonth(1)}>Mois suivant</button>
          </div>
        </div>

        <div className="calendar-legend" aria-label="Légende">
          <span><span className="legend-swatch event-swatch" /> Événement</span>
          <span><span className="legend-swatch holiday-swatch" /> Jour férié</span>
        </div>

        {error && <p className="alert-error" role="alert">{error}</p>}
        {loading && <p className="calendar-status" role="status">Chargement du calendrier...</p>}

        <div className="calendar-scroll">
          <table className="calendar-table">
            <thead>
              <tr>{weekdays.map((day) => <th scope="col" key={day}>{day}</th>)}</tr>
            </thead>
            <tbody>
              {Array.from({ length: 6 }, (_, weekIndex) => (
                <tr key={weekIndex}>
                  {days.slice(weekIndex * 7, weekIndex * 7 + 7).map((day) => {
                    const key = dateKey(day)
                    const dayEvents = eventsOn(day)
                    const classes = [
                      'calendar-day',
                      day.getMonth() === month.getMonth() ? '' : 'outside-month',
                      key === today ? 'today' : '',
                    ].filter(Boolean).join(' ')

                    return (
                      <td className={classes} key={key}>
                        <time className="calendar-date" dateTime={key}>{day.getDate()}</time>
                        <div className="calendar-day-events">
                          {dayEvents.map((event) => {
                            const holiday = event.type === 'JOUR_FERIE'
                            const eventClass = `calendar-event ${holiday ? 'calendar-holiday' : 'calendar-company-event'}`
                            const label = holiday ? 'Jour férié' : 'Événement'
                            const content = (
                              <>
                                <span className="calendar-event-type">{label}</span>
                                <span className="calendar-event-title">{event.titre}</span>
                              </>
                            )

                            return isAdmin
                              ? <Link key={event.id} to={`/calendrier/${event.id}/modifier`} className={eventClass}>{content}</Link>
                              : <div key={event.id} className={eventClass}>{content}</div>
                          })}
                        </div>
                      </td>
                    )
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!loading && !error && events.length === 0 && (
          <p className="calendar-status">Aucun événement ni jour férié sur cette période.</p>
        )}
      </section>
    </div>
  )
}
