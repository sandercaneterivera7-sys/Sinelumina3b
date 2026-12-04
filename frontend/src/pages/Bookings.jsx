import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { rowsOf, pagesOf, withQuery } from '../helpers.js'
import Pager from './Pager.jsx'

// Viewers see only their own (PHP filters it). Organizers see all and can move bookings.
export default function Bookings({ user }) {
  const isOrganizer = user.role === 'organizer'
  const [rows, setRows] = useState([])
  const [page, setPage] = useState(1)
  const [pages, setPages] = useState(1)
  const [search, setSearch] = useState('')
  const [error, setError] = useState('')
  const [editing, setEditing] = useState(null)

  async function load() {
    try {
      const d = await api.get(withQuery('bookings.php', { page, per_page: 20, q: search }))
      setRows(rowsOf(d))
      setPages(pagesOf(d))
      setError('')
    } catch (err) {
      setError(err.message)
    }
  }

  useEffect(() => { load() }, [page, search]) // eslint-disable-line react-hooks/exhaustive-deps

  async function cancel(b) {
    if (!confirm(`Cancel seat ${b.seat_label} for ${b.movie_title}?`)) return
    try {
      await api.del(`bookings.php?id=${b.id}`)
      load()
    } catch (err) {
      setError(err.message)
    }
  }

  async function saveEdit(e) {
    e.preventDefault()
    try {
      await api.put(`bookings.php?id=${editing.id}`, {
        screening_id: Number(editing.screening_id),
        seat_id: Number(editing.seat_id),
      })
      setEditing(null)
      load()
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <section>
      <h2>{isOrganizer ? 'All bookings' : 'My bookings'}</h2>
      <input
        className="search"
        placeholder="Search by movie, name or seat (e.g. A3)…"
        value={search}
        onChange={(e) => { setSearch(e.target.value); setPage(1) }}
      />
      {error && <p className="error">{error}</p>}

      {editing && (
        <form className="card form" onSubmit={saveEdit}>
          <h3>Move booking #{editing.id}</h3>
          <div className="row2">
            <label>Screening ID
              <input type="number" value={editing.screening_id} onChange={(e) => setEditing({ ...editing, screening_id: e.target.value })} />
            </label>
            <label>Seat ID
              <input type="number" value={editing.seat_id} onChange={(e) => setEditing({ ...editing, seat_id: e.target.value })} />
            </label>
          </div>
          <div className="actions">
            <button className="primary">Save</button>
            <button type="button" onClick={() => setEditing(null)}>Cancel</button>
          </div>
        </form>
      )}

      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Movie</th><th>Date</th><th>Seat</th>
              {isOrganizer && <th>Booked by</th>}
              <th></th>
            </tr>
          </thead>
          <tbody>
            {rows.map((b) => (
              <tr key={b.id}>
                <td>{b.movie_title}</td>
                <td>{b.screening_date} {(b.screening_time || '').slice(0, 5)}</td>
                <td><strong>{b.seat_label}</strong></td>
                {isOrganizer && <td>{b.user_name}</td>}
                <td className="actions">
                  {isOrganizer && (
                    <button onClick={() => setEditing({ id: b.id, screening_id: b.screening_id, seat_id: b.seat_id })}>Move</button>
                  )}
                  <button className="danger" onClick={() => cancel(b)}>Cancel</button>
                </td>
              </tr>
            ))}
            {rows.length === 0 && <tr><td colSpan="5" className="muted">No bookings yet.</td></tr>}
          </tbody>
        </table>
      </div>

      <Pager page={page} pages={pages} onChange={setPage} />
    </section>
  )
}