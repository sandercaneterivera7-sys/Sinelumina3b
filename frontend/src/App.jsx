import { useEffect, useState } from "react";
import { api } from "./api.js";
import Login from "./pages/Login.jsx";
import Screenings from "./pages/Screenings.jsx";
import SeatMap from "./pages/SeatMap.jsx";
import Bookings from "./pages/Bookings.jsx";
import Seats from "./pages/Seats.jsx";
// App remembers who is logged in and which page is open.
export default function App() {
  const [user, setUser] = useState(null);
  const [checking, setChecking] = useState(true);
  const [page, setPage] = useState("screenings");
  const [screening, setScreening] = useState(null);

  // On first load, ask PHP "am I still logged in?" (GET login.php)
  useEffect(() => {
    api
      .get("login.php")
      .then((d) => setUser(d.user))
      .catch(() => setUser(null))
      .finally(() => setChecking(false));
  }, []);

  async function logout() {
    await api.del("login.php").catch(() => {});
    setUser(null);
    setPage("screenings");
  }

  function openSeatMap(s) {
    setScreening(s);
    setPage("seatmap");
  }

  if (checking) return <p className="center">Loading…</p>;
  if (!user) return <Login onLogin={setUser} />;

  const isOrganizer = user.role === "organizer";

  return (
    <div className="app">
      <header className="topbar">
        <strong className="brand">SineLumina</strong>
        <nav>
          <button
            className={page === "screenings" ? "active" : ""}
            onClick={() => setPage("screenings")}
          >
            Screenings
          </button>
          <button
            className={page === "bookings" ? "active" : ""}
            onClick={() => setPage("bookings")}
          >
            {isOrganizer ? "All bookings" : "My bookings"}
          </button>
          {isOrganizer && (
            <button
              className={page === "seats" ? "active" : ""}
              onClick={() => setPage("seats")}
            >
              Seats
            </button>
          )}
        </nav>
        <div className="who">
          <span>
            {user.name} <em>({user.role})</em>
          </span>
          <button className="link" onClick={logout}>
            Log out
          </button>
        </div>
      </header>

      <main>
        {page === "screenings" && (
          <Screenings user={user} onOpenSeatMap={openSeatMap} />
        )}
        {page === "seatmap" && screening && (
          <SeatMap
            user={user}
            screeningId={screening.id}
            onBack={() => setPage("screenings")}
          />
        )}
        {page === "bookings" && <Bookings user={user} />}
        {page === "seats" && isOrganizer && <Seats />}
      </main>
    </div>
  );
}
