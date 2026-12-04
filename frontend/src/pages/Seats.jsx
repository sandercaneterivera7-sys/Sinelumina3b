import { useEffect, useState } from "react";
import { api } from "../api.js";
import { rowsOf, pagesOf, withQuery } from "../helpers.js";
import Pager from "./Pager.jsx";

export default function Seats() {
  const [rows, setRows] = useState([]);
  const [page, setPage] = useState(1);
  const [pages, setPages] = useState(1);
  const [search, setSearch] = useState("");
  const [error, setError] = useState("");
  const [form, setForm] = useState({ seat_row: "", seat_number: "" });
  const [editingId, setEditingId] = useState(0);

  async function load() {
    try {
      const d = await api.get(withQuery("seats.php", { page, q: search }));
      setRows(rowsOf(d));
      setPages(pagesOf(d));
      setError("");
    } catch (err) {
      setError(err.message);
    }
  }

  useEffect(() => {
    load();
  }, [page, search]);

  function resetForm() {
    setEditingId(0);
    setForm({ seat_row: "", seat_number: "" });
  }

  async function save(e) {
    e.preventDefault();
    const body = {
      seat_row: form.seat_row.toUpperCase(),
      seat_number: Number(form.seat_number),
    };
    try {
      if (editingId) await api.put(`seats.php?id=${editingId}`, body);
      else await api.post("seats.php", body);
      resetForm();
      load();
    } catch (err) {
      setError(err.message);
    }
  }

  async function remove(s) {
    if (
      !confirm(
        `Delete seat ${s.seat_row}${s.seat_number}? Its bookings will be removed too.`,
      )
    )
      return;
    try {
      await api.del(`seats.php?id=${s.id}`);
      load();
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <section>
      <h2>Seats</h2>

      <form className="card form inline" onSubmit={save}>
        <label>
          Row
          <input
            maxLength="1"
            value={form.seat_row}
            onChange={(e) => setForm({ ...form, seat_row: e.target.value })}
            required
          />
        </label>
        <label>
          Number
          <input
            type="number"
            min="1"
            max="99"
            value={form.seat_number}
            onChange={(e) => setForm({ ...form, seat_number: e.target.value })}
            required
          />
        </label>
        <button className="primary">{editingId ? "Save" : "+ Add seat"}</button>
        {editingId > 0 && (
          <button type="button" onClick={resetForm}>
            Cancel
          </button>
        )}
      </form>

      <input
        className="search"
        placeholder="Search seat (e.g. B4)…"
        value={search}
        onChange={(e) => {
          setSearch(e.target.value);
          setPage(1);
        }}
      />
      {error && <p className="error">{error}</p>}

      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Seat</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {rows.map((s) => (
              <tr key={s.id}>
                <td>{s.id}</td>
                <td>
                  <strong>
                    {s.seat_row}
                    {s.seat_number}
                  </strong>
                </td>
                  <td className="actions">
                  <button
                    onClick={() => {
                      setEditingId(s.id);
                      setForm({
                        seat_row: s.seat_row,
                        seat_number: String(s.seat_number),
                      });
                      window.scrollTo({ top: 0, behavior: "smooth" });
                    }}
                  >
                    Edit
                  </button>
                  <button className="danger" onClick={() => remove(s)}>
                    Delete
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <Pager page={page} pages={pages} onChange={setPage} />
    </section>
  );
}
