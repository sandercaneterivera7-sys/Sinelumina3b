import { useEffect, useState } from "react";
import { api } from "../api.js";
import { rowsOf, pagesOf, withQuery } from "../helpers.js";
import Pager from "./Pager.jsx";

const EMPTY = {
  movie_title: "",
  screening_date: "",
  screening_time: "",
  description: "",
};

// Everyone can list/search. Only organizers can add, edit, delete.
export default function Screenings({ user, onOpenSeatMap }) {
  const isOrganizer = user.role === "organizer";
  const [rows, setRows] = useState([]);
  const [page, setPage] = useState(1);
  const [pages, setPages] = useState(1);
  const [search, setSearch] = useState("");
  const [error, setError] = useState("");
  const [form, setForm] = useState(null);
  const [editingId, setEditingId] = useState(0);
  const [fieldErrors, setFieldErrors] = useState({});

  async function load() {
    try {
      const d = await api.get(
        withQuery("screenings.php", { page, per_page: 20, q: search }),
      );
      setRows(rowsOf(d));
      setPages(pagesOf(d));
      setError("");
    } catch (err) {
      setError(err.message);
    }
  }

  useEffect(() => {
    load();
  }, [page, search]); // eslint-disable-line react-hooks/exhaustive-deps

  function startAdd() {
    setForm(EMPTY);
    setEditingId(0);
    setFieldErrors({});
  }
  function startEdit(s) {
    setForm({
      movie_title: s.movie_title,
      screening_date: s.screening_date,
      screening_time: (s.screening_time || "").slice(0, 5),
      description: s.description || "",
    });
    setEditingId(s.id);
    setFieldErrors({});
  }

  async function save(e) {
    e.preventDefault();
    try {
      if (editingId) await api.put(`screenings.php?id=${editingId}`, form);
      else await api.post("screenings.php", form);
      setForm(null);
      load();
    } catch (err) {
      setFieldErrors(err.fields || {});
      setError(err.message);
    }
  }

  async function remove(s) {
    if (
      !confirm(`Delete "${s.movie_title}"? Its bookings will be removed too.`)
    )
      return;
    try {
      await api.del(`screenings.php?id=${s.id}`);
      load();
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <section>
      <div className="page-head">
        <h2>Screenings</h2>
        {isOrganizer && (
          <button className="primary" onClick={startAdd}>
            + Add screening
          </button>
        )}
      </div>

      <input
        className="search"
        placeholder="Search by title or description…"
        value={search}
        onChange={(e) => {
          setSearch(e.target.value);
          setPage(1);
        }}
      />
      {error && <p className="error">{error}</p>}

      {form && (
        <form className="card form" onSubmit={save}>
          <h3>{editingId ? "Edit screening" : "New screening"}</h3>
          <label>
            Movie title
            <input
              value={form.movie_title}
              onChange={(e) =>
                setForm({ ...form, movie_title: e.target.value })
              }
            />
            {fieldErrors.movie_title && (
              <small className="error">{fieldErrors.movie_title}</small>
            )}
          </label>
          <div className="row2">
            <label>
              Date
              <input
                type="date"
                value={form.screening_date}
                onChange={(e) =>
                  setForm({ ...form, screening_date: e.target.value })
                }
              />
              {fieldErrors.screening_date && (
                <small className="error">{fieldErrors.screening_date}</small>
              )}
            </label>
            <label>
              Time
              <input
                type="time"
                value={form.screening_time}
                onChange={(e) =>
                  setForm({ ...form, screening_time: e.target.value })
                }
              />
              {fieldErrors.screening_time && (
                <small className="error">{fieldErrors.screening_time}</small>
              )}
            </label>
          </div>
          <label>
            Description
            <textarea
              rows="2"
              value={form.description}
              onChange={(e) =>
                setForm({ ...form, description: e.target.value })
              }
            />
          </label>
          <div className="actions">
            <button className="primary">Save</button>
            <button type="button" onClick={() => setForm(null)}>
              Cancel
            </button>
          </div>
        </form>
      )}

      <div className="cards">
        {rows.map((s) => (
          <article key={s.id} className="card screening">
            <h3>{s.movie_title}</h3>
            <p className="muted">
              {s.screening_date} · {(s.screening_time || "").slice(0, 5)}
            </p>
            {s.description && <p>{s.description}</p>}
            <p className="seats-count">
              {s.seats_booked} / {s.seats_total} seats booked
            </p>
            <div className="actions">
              <button className="primary" onClick={() => onOpenSeatMap(s)}>
                Open seat map
              </button>
              {isOrganizer && (
                <button onClick={() => startEdit(s)}>Edit</button>
              )}
              {isOrganizer && (
                <button className="danger" onClick={() => remove(s)}>
                  Delete
                </button>
              )}
            </div>
          </article>
        ))}
        {rows.length === 0 && <p className="muted">No screenings found.</p>}
      </div>

      <Pager page={page} pages={pages} onChange={setPage} />
    </section>
  );
}
