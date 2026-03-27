<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// If admin logs in, they should go to admin_dashboard.php
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit;
}

// Database connection
$conn = new mysqli("localhost", "root", "", "ccs_monitoring");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch user info
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT first_name, last_name, course, email, profile_pic, id_number FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | CCS Monitoring</title>

  <style>
    :root {
      --primary: #2c3e50;   /* Dark slate for navbar/footer */
      --accent: #3498db;    /* Softer blue accent */
      --bg: #f4f6f9;        /* Neutral background */
      --glass-bg: rgba(255,255,255,0.95);
      --shadow: 0 6px 16px rgba(0,0,0,0.1);
      --radius: 10px;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--bg);
      margin: 0;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      color: #333;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 40px;
      background: var(--primary);
      color: #fff;
      box-shadow: var(--shadow);
    }
    .nav-links a {
      color: #fff;
      margin-left: 20px;
      text-decoration: none;
      transition: 0.3s;
    }
    .nav-links a:hover {
      color: var(--accent);
    }
    /* ensure edit button shows primary color instead of white */
    .nav-links a.btn-edit {
      color: var(--primary);
    }
    .nav-links a.btn-edit:hover {
      color: #fff;
      background: var(--primary);
    }

    .main-container {
      flex: 1;
      padding: 40px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 30px;
    }

    .welcome-card {
      grid-column: 1 / -1;
      background: linear-gradient(135deg, var(--primary), var(--accent));
      color: #fff;
      border-radius: var(--radius);
      padding: 30px;
      box-shadow: var(--shadow);
      text-align: center;
      animation: fadeInUp 0.6s ease;
    }
    .welcome-card h2 {
      margin: 0 0 10px 0;
      font-size: 2rem;
    }
    .welcome-card p {
      margin: 0;
      font-size: 1.1rem;
      opacity: 0.9;
    }

    .card {
      background: var(--glass-bg);
      border-radius: var(--radius);
      padding: 25px;
      box-shadow: var(--shadow);
      animation: fadeInUp 0.6s ease;
    }
    .card h3 {
      margin-top: 0;
      color: var(--primary);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .profile-info p {
      margin: 10px 0;
      font-size: 1rem;
    }

    .notifications {
      list-style: none;
      padding: 0;
    }
    .notifications li {
      padding: 8px 0;
      border-bottom: 1px solid #eee;
    }
    .notifications li:last-child {
      border-bottom: none;
    }

    .sessions-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }
    .sessions-table th, .sessions-table td {
      padding: 10px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    .sessions-table th {
      background: var(--primary);
      color: #fff;
    }
    .btn-view-more {
      display: inline-block;
      margin-top: 15px;
      color: var(--accent);
      text-decoration: none;
      font-weight: bold;
    }
    .btn-view-more:hover {
      text-decoration: underline;
    }

    .actions {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .btn-action {
      display: inline-block;
      padding: 10px 15px;
      background: var(--accent);
      color: #fff;
      text-decoration: none;
      border-radius: var(--radius);
      text-align: center;
      transition: transform 0.2s, background 0.3s;
    }
    .btn-action:hover {
      background: #2980b9;
      transform: translateY(-2px);
    }

    /* new components styling */
    .student-info-card .student-header {
      display: flex;
      align-items: center;
      gap: 15px;
    }
    .avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid var(--accent);
    }
    .student-details p {
      margin: 4px 0;
    }

    .announcement-card .announcements {
      list-style: none;
      padding: 0;
    }
    .announcement-card .announcements li {
      margin-bottom: 8px;
      padding-left: 20px;
      position: relative;
    }
    .announcement-card .announcements li:before {
      content: "\1F4E2";
      position: absolute;
      left: 0;
    }

    .rules-card .rules-list {
      padding-left: 20px;
    }

    .stats-card {
      background: linear-gradient(135deg, var(--glass-bg), rgba(52, 152, 219, 0.1));
    }
    .stats {
      display: flex;
      justify-content: space-around;
      margin-top: 20px;
    }
    .stat {
      text-align: center;
    }
    .stat-number {
      display: block;
      font-size: 2rem;
      font-weight: bold;
      color: var(--primary);
    }
    .stat-label {
      font-size: 0.9rem;
      color: #666;
    }

    .footer {
      background: var(--primary);
      color: #fff;
      text-align: center;
      padding: 15px;
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .btn-logout {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 8px 16px;
      border-radius: var(--radius);
      cursor: pointer;
      transition: transform 0.2s, background 0.3s;
    }
    .btn-logout:hover {
      background: #2980b9;
      transform: translateY(-2px);
    }

    .btn-edit {
      background: #fff;
      color: var(--primary);
      border: 1px solid var(--primary);
      padding: 6px 12px;
      border-radius: var(--radius);
      text-decoration: none;
      margin-right: 10px;
      transition: background 0.3s, color 0.3s;
    }
    .btn-edit:hover {
      background: var(--primary);
      color: #fff;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar">
    <div class="navbar-title">CCS Sit-in Monitoring Dashboard</div>
    <div class="nav-links">
      <span>Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!</span>
      <a href="update_profile.php" class="btn-edit">Edit Profile</a>
      <a href="logout.php"><button class="btn-logout">Logout</button></a>
    </div>
  </nav>

  <!-- Main Content -->
  <main class="main-container">
    <div class="card student-info-card">
      <h3>👤 Student Information</h3>
      <div class="student-header">
        <img src="uploads/<?php echo htmlspecialchars($user['profile_pic'] ?: 'blank.png'); ?>" alt="Avatar" class="avatar">
        <div class="student-details">
          <p><strong><?php echo htmlspecialchars($user['first_name'] . " " . $user['last_name']); ?></strong></p>
          <p>ID: <?php echo htmlspecialchars($user['id_number']); ?></p>
          <p><?php echo htmlspecialchars($user['course']); ?></p>
        </div>
      </div>
    </div>

    <div class="card announcement-card">
      <h3>📢 Announcements</h3>
      <ul class="announcements">
        <li>Welcome to the CCS Sit-in Monitoring System!</li>
        <li>New rules updates will be posted here.</li>
      </ul>
    </div>

    <div class="card rules-card">
      <h3>📜 Rules & Regulations</h3>
      <ol class="rules-list">
        <li>Students must check in before the session.</li>
        <li>Maintain academic honesty at all times.</li>
        <li>No food or drinks allowed in the lab.</li>
        <li>Report any suspicious activity immediately.</li>
      </ol>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">
    &copy; 2026 College of Computer Studies
  </footer>
</body>
</html>
