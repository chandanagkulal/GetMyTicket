<?php
session_start();
include('../includes/db.php');

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['movie_id'])) {
    header("Location: index.php");
    exit();
}

$movie_id = intval($_GET['movie_id']);

// Handle AJAX requests for dates and times
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    if ($_GET['action'] === 'get_dates' && isset($_GET['theater_id'])) {
        $theater_id = intval($_GET['theater_id']);
        $today = date('Y-m-d');

        $res = $conn->query("
            SELECT DISTINCT show_date 
            FROM shows 
            WHERE movie_id = $movie_id AND theater_id = $theater_id AND show_date > '$today'
            ORDER BY show_date
        ");
        $dates = [];
        while ($row = $res->fetch_assoc()) {
            $dates[] = $row['show_date'];
        }
        echo json_encode($dates);
        exit;
    }

    if ($_GET['action'] === 'get_times' && isset($_GET['theater_id']) && isset($_GET['date'])) {
        $theater_id = intval($_GET['theater_id']);
        $date = $conn->real_escape_string($_GET['date']);

        $res = $conn->query("
            SELECT DISTINCT show_time 
            FROM shows 
            WHERE movie_id = $movie_id AND theater_id = $theater_id AND show_date = '$date'
            ORDER BY show_time
        ");
        $times = [];
        while ($row = $res->fetch_assoc()) {
            $times[] = $row['show_time'];
        }
        echo json_encode($times);
        exit;
    }
}

// Fetch movie details for display
$movie_res = $conn->query("SELECT * FROM movies WHERE id = $movie_id");
if (!$movie_res || $movie_res->num_rows == 0) {
    die("Movie not found.");
}
$movie = $movie_res->fetch_assoc();

// Fetch theaters where this movie is playing (distinct theaters from shows)
$theater_res = $conn->query("
    SELECT DISTINCT t.id, t.name 
    FROM theaters t 
    INNER JOIN shows s ON t.id = s.theater_id 
    WHERE s.movie_id = $movie_id
    ORDER BY t.name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Book Ticket - <?php echo htmlspecialchars($movie['title']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
      /* Reset and base */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #0f2027, #203a43);
  color: #e0e0e0;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* Header */
header.header {
  background: #000000; /* pure black */
  padding: 20px 40px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.9);
  position: sticky;
  top: 0;
  z-index: 1000;
}

.header-container {
  max-width: 1200px;
  margin: auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.logo {
  font-size: 2.4rem;
  font-weight: 800;
  color: #ff4c60; /* coral red */
  letter-spacing: 3px;
  cursor: default;
  user-select: none;
  text-shadow: 0 0 6px #ff4c60cc;
}

.main-nav ul {
  list-style: none;
  display: flex;
  gap: 28px;
}

.main-nav ul li a {
  color: #e0e0e0;
  text-decoration: none;
  font-weight: 600;
  font-size: 1.1rem;
  padding: 8px 14px;
  border-radius: 10px;
  transition: background-color 0.3s ease, color 0.3s ease;
  box-shadow: 0 0 0 rgba(255, 76, 96, 0);
}

.main-nav ul li a:hover,
.main-nav ul li a:focus {
  background: #ff4c60;
  color: #fff;
  box-shadow: 0 0 12px #ff4c60cc;
  outline: none;
}

/* Main Content */
section.movie-details {
  max-width: 1100px;
  background: #1c1c1c; /* dark gray-black */
  margin: 48px auto;
  border-radius: 20px;
  display: flex;
  box-shadow: 0 14px 48px rgba(0, 0, 0, 0.85);
  overflow: hidden;
  transition: box-shadow 0.3s ease;
}

section.movie-details:hover {
  box-shadow: 0 20px 64px rgba(255, 76, 96, 0.8);
}

.movie-details-img {
  flex: 0 0 280px;
  max-height: 420px;
  overflow: visible;
  border-radius: 20px 0 0 20px;
  box-shadow: 0 6px 18px rgba(255, 76, 96, 0.3);
  cursor: pointer;
  background: #000000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 12px;
  transition: box-shadow 0.3s ease;
}

.movie-details-img:hover {
  box-shadow: 0 12px 40px rgba(255, 76, 96, 0.7);
}

.movie-details-img img {
  max-width: 100%;
  max-height: 100%;
  height: auto;
  width: auto;
  border-radius: 16px;
  object-fit: contain;
  transition: transform 0.4s ease;
}

.movie-details-img img:hover {
  transform: scale(1.08);
}

.movie-details-info {
  flex: 1;
  padding: 48px 50px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  color: #e0e0e0;
}

.movie-details-info h1 {
  font-size: 3rem;
  margin-bottom: 14px;
  color: #ff4c60;
  font-weight: 700;
  text-shadow: 0 0 8px rgba(255, 76, 96, 0.7);
}

.movie-details-info p {
  margin-bottom: 30px;
  line-height: 1.6;
  font-size: 1.1rem;
  color: #ccc;
}

form {
  margin-top: 30px;
}

form div {
  margin-bottom: 22px;
  display: flex;
  flex-direction: column;
}

label {
  font-weight: 700;
  margin-bottom: 8px;
  color: #e0e0e0;
  font-size: 1.1rem;
  letter-spacing: 0.02em;
}

select {
  padding: 14px 18px;
  border-radius: 10px;
  border: 2px solid transparent;
  font-size: 1.1rem;
  background: #222222;
  color: #f0f0f0;
  box-shadow: inset 0 0 6px #ff4c60aa;
  transition: background-color 0.3s ease, border-color 0.3s ease;
  cursor: pointer;
  font-weight: 600;
}

select:hover,
select:focus {
  background: #2f2f2f;
  border-color: #ff4c60;
  outline: none;
  box-shadow: 0 0 12px #ff4c60cc;
}

.book-ticket-button {
  background: #ff4c60;
  color: #fff;
  font-weight: 800;
  font-size: 1.25rem;
  padding: 16px 0;
  border: none;
  border-radius: 14px;
  cursor: pointer;
  box-shadow: 0 10px 30px rgba(255, 76, 96, 0.85);
  transition: background 0.3s ease, transform 0.2s ease;
  width: 100%;
  margin-top: 16px;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.book-ticket-button:hover {
  background: #e04357;
  transform: translateY(-5px);
  box-shadow: 0 15px 40px rgba(224, 67, 87, 1);
}

/* Footer */
footer.footer {
  background: #000000; /* pure black */
  padding: 22px 40px;
  text-align: center;
  color: #ff4c60;
  font-weight: 600;
  letter-spacing: 1.2px;
  margin-top: auto;
  user-select: none;
  text-shadow: 0 0 4px rgba(255, 76, 96, 0.8);
}

/* Responsive */
@media (max-width: 900px) {
  section.movie-details {
    flex-direction: column;
    margin: 36px 20px;
  }

  .movie-details-img {
    flex: none;
    max-width: 100%;
    max-height: 300px;
    border-radius: 20px 20px 0 0;
    padding: 8px;
    margin-bottom: 20px;
  }

  .movie-details-info {
    padding: 30px 25px;
  }

  .movie-details-info h1 {
    font-size: 2.4rem;
  }
}

@media (max-width: 480px) {
  .movie-details-info h1 {
    font-size: 2rem;
  }

  select {
    font-size: 1rem;
  }

  .book-ticket-button {
    font-size: 1.1rem;
    padding: 14px 0;
  }
}

    </style>
</head>
<body>
<header class="header">
    <div class="header-container">
        <div class="logo" style="color: orange; font-size: 32px; font-weight: bold;">Get My Ticket!!</div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if (!isset($_SESSION['user'])): ?>
                    <li><a href="login.php">Sign In</a></li>
                <?php else: ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<section class="movie-details">
    <div class="movie-details-img">
        <img src="../images/<?php echo htmlspecialchars($movie['poster']); ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>" />
    </div>
    <div class="movie-details-info">
        <h1><?php echo htmlspecialchars($movie['title']); ?></h1>
        <p><strong>Genre:</strong> <?php echo htmlspecialchars($movie['genre']); ?></p>
        <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($movie['description'])); ?></p>

        <form action="select_seat.php" method="GET" id="bookingForm">
            <input type="hidden" name="movie_id" value="<?php echo $movie['id']; ?>">

            <div>
                <label for="theater">Select Theater:</label>
                <select name="theater" id="theater" required>
                    <option value="">-- Select Theater --</option>
                    <?php while ($theater = $theater_res->fetch_assoc()): ?>
                        <option value="<?php echo $theater['id']; ?>">
                            <?php echo htmlspecialchars($theater['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label for="date">Select Date:</label>
                <select name="date" id="date" required disabled>
                    <option value="">-- Select Date --</option>
                    <!-- dates will be loaded dynamically -->
                </select>
            </div>

            <div>
                <label for="time">Select Time:</label>
                <select name="time" id="time" required disabled>
                    <option value="">-- Select Time --</option>
                    <!-- times will be loaded dynamically -->
                </select>
            </div>

            <button type="submit" class="book-ticket-button" id="submitBtn" disabled>Book Ticket</button>
        </form>
    </div>
</section>

<footer class="footer">
    <p>&copy; 2025 Get My Ticket!!. All rights reserved.</p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const theaterSelect = document.getElementById('theater');
    const dateSelect = document.getElementById('date');
    const timeSelect = document.getElementById('time');
    const submitBtn = document.getElementById('submitBtn');
    const movieId = <?php echo $movie['id']; ?>;

    // Disable date and time initially
    dateSelect.disabled = true;
    timeSelect.disabled = true;
    submitBtn.disabled = true;

    // Helper: clear dropdown options
    function resetDropdown(select, placeholder) {
        select.innerHTML = `<option value="">${placeholder}</option>`;
        select.value = "";
    }

    // Fetch dates for selected theater
    theaterSelect.addEventListener('change', () => {
        const theaterId = theaterSelect.value;
        resetDropdown(dateSelect, 'Loading dates...');
        resetDropdown(timeSelect, '-- Select Time --');
        timeSelect.disabled = true;
        submitBtn.disabled = true;

        if (!theaterId) {
            dateSelect.disabled = true;
            return;
        }

        fetch(`?action=get_dates&movie_id=${movieId}&theater_id=${theaterId}`)
            .then(res => res.json())
            .then(dates => {
                if (dates.length === 0) {
                    resetDropdown(dateSelect, 'No dates available');
                    dateSelect.disabled = true;
                } else {
                    let options = '<option value="">-- Select Date --</option>';
                    dates.forEach(date => {
                        options += `<option value="${date}">${date}</option>`;
                    });
                    dateSelect.innerHTML = options;
                    dateSelect.disabled = false;
                }
            })
            .catch(() => {
                resetDropdown(dateSelect, 'Error loading dates');
                dateSelect.disabled = true;
            });
    });

    // Fetch times for selected theater and date
    dateSelect.addEventListener('change', () => {
        const theaterId = theaterSelect.value;
        const selectedDate = dateSelect.value;
        resetDropdown(timeSelect, 'Loading times...');
        submitBtn.disabled = true;

        if (!selectedDate) {
            timeSelect.disabled = true;
            return;
        }

        fetch(`?action=get_times&movie_id=${movieId}&theater_id=${theaterId}&date=${selectedDate}`)
            .then(res => res.json())
            .then(times => {
                if (times.length === 0) {
                    resetDropdown(timeSelect, 'No times available');
                    timeSelect.disabled = true;
                } else {
                    let options = '<option value="">-- Select Time --</option>';
                    times.forEach(time => {
                        options += `<option value="${time}">${time}</option>`;
                    });
                    timeSelect.innerHTML = options;
                    timeSelect.disabled = false;
                }
            })
            .catch(() => {
                resetDropdown(timeSelect, 'Error loading times');
                timeSelect.disabled = true;
            });
    });

    // Enable submit when time selected
    timeSelect.addEventListener('change', () => {
        submitBtn.disabled = !timeSelect.value;
    });
});
</script>

</body>
</html>
