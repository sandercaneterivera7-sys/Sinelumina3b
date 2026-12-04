import { useEffect, useState } from "react";
import { api } from "../api.js";

const REFRESH_MS = 3000;

export default function SeatMap({ user, screeningId, onBack }) {
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const [busySeat, setBusySeat] = useState(0);

  async function load() {
    try {
      const d = await api.get(`seats.php?screening_id=${screeningId}`);
      setData(d);
    } catch (err) {
      setError(err.message);
    }
  }

  useEffect(() => {
    load();
    const timer = setInterval(load, REFRESH_MS);
    return () => clearInterval(timer);
  }, [screeningId]);

  async function clickSeat(seat) {
    setMessage("");
    setError("");
    setBusySeat(seat.id);
    try {
      if (seat.status === "available") {
        await api.post("bookings.php", {
          screening_id: screeningId,
          seat_id: seat.id,
        });
        setMessage(`Seat ${seat.label} booked!`);
      } else if (seat.booking_id) {
        if (!confirm(`Cancel booking for seat ${seat.label}?`)) return;
        await api.del(`bookings.php?id=${seat.booking_id}`);
        setMessage(`Seat ${seat.label} is free again.`);
      }
    } catch (err) {
      setError(err.message);
    } finally {
      setBusySeat(0);
      load();
    }
  }

  if (!data) return <p>{error || "Loading seat map…"}</p>;
  const rows = {};
  for (const s of data.seats) (rows[s.seat_row] ||= []).push(s);
  const mineCount = data.seats.filter((s) => s.status === "mine").length;

  return (
    <section>
      <button className="link" onClick={onBack}>
        ← Back to screenings
      </button>
      <h2>{data.screening.movie_title}</h2>
      <p className="muted">
        {data.screening.screening_date} ·{" "}
        {(data.screening.screening_time || "").slice(0, 5)} ·{" "}
        {data.seats_available} free of {data.seats_total}
      </p>
      {user.role === "viewer" && (
        <p>
          You have <strong>{mineCount} / 4</strong> seats for this screening.
        </p>
      )}

      {message && <p className="ok">{message}</p>}
      {error && <p className="error">{error}</p>}

      <div className="legend">
        <span>
          <i className="seat available" /> Free
        </span>
        <span>
          <i className="seat mine" /> Yours
        </span>
        <span>
          <i className="seat booked" /> Taken
        </span>
      </div>

      <div className="screen">SCREEN</div>
      <div className="seatmap">
        {Object.entries(rows).map(([row, seats]) => (
          <div key={row} className="seat-row">
            <span className="row-label">{row}</span>
            {seats.map((s) => (
              <button
                key={s.id}
                className={`seat ${s.status}`}
                disabled={
                  busySeat === s.id ||
                  (s.status === "booked" && user.role !== "organizer")
                }
                onClick={() => clickSeat(s)}
                title={
                  s.booked_by ? `${s.label} – user #${s.booked_by}` : s.label
                }
              >
                {s.seat_number}
              </button>
            ))}
          </div>
        ))}
      </div>
      <p className="muted small">
        Refreshes every {REFRESH_MS / 1000} seconds. Click a free seat to book,
        or your seat to cancel.
      </p>
    </section>
  );
}
