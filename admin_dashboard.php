<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

function get_db_connection() {
    // Use explicit host + port to avoid socket/localhost mismatch; adjust if using custom port
    $dbHost = '127.0.0.1';
    $dbPort = 3306;
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'ccs_monitoring';

    $conn = @new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error . ".\n" .
            "Verify MySQL is running in XAMPP and the user/password/port are correct.");
    }
    return $conn;
}

$conn = get_db_connection();

// verify the connection is usable; if not, reconnect (avoid mysqli::ping deprecation)
$result = $conn->query('SELECT 1');
if ($result === false) {
    $conn->close();
    $conn = get_db_connection();
    $result = $conn->query('SELECT 1');
    if ($result === false) {
        die('Database check query failed after reconnect: ' . $conn->error);
    }
}

// ensure sitins table exists
try {
    $conn->query("CREATE TABLE IF NOT EXISTS sitins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        id_number VARCHAR(50) NULL,
        student_name VARCHAR(255) NULL,
        course VARCHAR(50) NULL,
        course_level INT NULL,
        checkin_time DATETIME NOT NULL,
        checkout_time DATETIME NULL,
        notes TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (mysqli_sql_exception $e) {
    if (str_contains($e->getMessage(), 'MySQL server has gone away')) {
        $conn->close();
        $conn = get_db_connection();
        $conn->query("CREATE TABLE IF NOT EXISTS sitins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            id_number VARCHAR(50) NULL,
            student_name VARCHAR(255) NULL,
            course VARCHAR(50) NULL,
            course_level INT NULL,
            checkin_time DATETIME NOT NULL,
            checkout_time DATETIME NULL,
            notes TEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        die('Database setup error: ' . $e->getMessage());
    }
}

$notice = '';

// actions: checkin and checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['check_in'])) {
        $id_number = trim($_POST['id_number']);
        $note = trim($_POST['notes']);

        if (!empty($id_number)) {
            $user_id = null;
            $student_name = null;
            $course = null;
            $course_level = null;

            $stmt = $conn->prepare('SELECT id, last_name, first_name, course, course_level FROM users WHERE id_number = ? LIMIT 1');
            $stmt->bind_param('s', $id_number);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                $u = $result->fetch_assoc();
                $user_id = $u['id'];
                $student_name = $u['first_name'] . ' ' . $u['last_name'];
                $course = $u['course'];
                $course_level = $u['course_level'];
            }
            $stmt->close();

            $stmt = $conn->prepare('INSERT INTO sitins (user_id, id_number, student_name, course, course_level, checkin_time, notes) VALUES (?, ?, ?, ?, ?, NOW(), ?)');
            $stmt->bind_param('isssis', $user_id, $id_number, $student_name, $course, $course_level, $note);
            if ($stmt->execute()) {
                $notice = 'Student checked in successfully.';
            } else {
                $notice = 'Checkin failed: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $notice = 'Please enter an ID Number for check-in.';
        }
    }

    if (isset($_POST['checkout_id'])) {
        $checkoutId = (int)$_POST['checkout_id'];
        $stmt = $conn->prepare('UPDATE sitins SET checkout_time = NOW() WHERE id = ? AND checkout_time IS NULL');
        $stmt->bind_param('i', $checkoutId);
        if ($stmt->execute()) {
            $notice = 'Student checked out successfully.';
        } else {
            $notice = 'Checkout failed: ' . $stmt->error;
        }
        $stmt->close();
    }

    if (isset($_POST['clear_history'])) {
        if ($conn->query('DELETE FROM sitins WHERE checkout_time IS NOT NULL')) {
            $notice = 'Sit-in records history cleared successfully.';
        } else {
            $notice = 'Failed to clear history: ' . $conn->error;
        }
    }

    if (isset($_POST['add_student'])) {
        $id_number = trim($_POST['id_number']);
        $last_name = trim($_POST['last_name']);
        $first_name = trim($_POST['first_name']);
        $course = $_POST['course'];
        $course_level = (int)$_POST['course_level'];
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if (!empty($id_number) && !empty($last_name) && !empty($first_name) && !empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (id_number, last_name, first_name, course, course_level, email, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'student')");
            $stmt->bind_param("ssssiss", $id_number, $last_name, $first_name, $course, $course_level, $email, $hashed_password);
            if ($stmt->execute()) {
                $notice = 'New student added successfully.';
            } else {
                $notice = 'Failed to add student: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $notice = 'Please fill in all required fields to add a student.';
        }
    }

    if (isset($_POST['edit_student'])) {
        $user_id = (int)$_POST['user_id'];
        $id_number = trim($_POST['id_number']);
        $last_name = trim($_POST['last_name']);
        $first_name = trim($_POST['first_name']);
        $middle_name = trim($_POST['middle_name']);
        $course = $_POST['course'];
        $course_level = (int)$_POST['course_level'];
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);

        if (!empty($id_number) && !empty($last_name) && !empty($first_name)) {
            $stmt = $conn->prepare("UPDATE users SET id_number=?, last_name=?, first_name=?, middle_name=?, course=?, course_level=?, email=?, address=? WHERE id=?");
            $stmt->bind_param("sssssissi", $id_number, $last_name, $first_name, $middle_name, $course, $course_level, $email, $address, $user_id);
            if ($stmt->execute()) {
                $notice = 'Student details updated successfully.';
            } else {
                $notice = 'Failed to update student: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $notice = 'Required fields cannot be empty.';
        }
    }
}

// search
$searchTerm = '';
$searchResults = [];
if (isset($_GET['search_term']) && $_GET['search_term'] !== '') {
    $searchTerm = trim($_GET['search_term']);
    $likeTerm = '%' . $searchTerm . '%';
    $stmt = $conn->prepare("SELECT id, id_number, first_name, last_name, middle_name, course, course_level, email, address, profile_pic FROM users WHERE id_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? LIMIT 50");
    $stmt->bind_param('sss', $likeTerm, $likeTerm, $likeTerm);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $searchResults[] = $row;
    }
    $stmt->close();
}

$currentSitins = [];
$records = [];

$res = $conn->query('SELECT s.*, u.profile_pic FROM sitins s LEFT JOIN users u ON s.user_id = u.id WHERE s.checkout_time IS NULL ORDER BY s.checkin_time DESC');
while ($r = $res->fetch_assoc()) {
    $currentSitins[] = $r;
}

$res2 = $conn->query('SELECT s.*, u.profile_pic FROM sitins s LEFT JOIN users u ON s.user_id = u.id WHERE s.checkout_time IS NOT NULL ORDER BY s.checkout_time DESC LIMIT 200');
while ($r2 = $res2->fetch_assoc()) {
    $records[] = $r2;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | CCS Monitoring</title>
  <style>
    :root { --primary:#2c3e50; --accent:#27ae60; --bg:#f4f6f9; --glass:#ffffffcc; --shadow:0 6px 16px rgba(0,0,0,0.1); --radius:10px; }
    body { margin:0; font-family:'Inter',sans-serif; background:var(--bg); color:#333; display: flex; flex-direction: column; min-height: 100vh; }
    .navbar { display:flex; justify-content:space-between; align-items:center; padding:15px 30px; background:var(--primary); color:#fff; box-shadow:var(--shadow); }
    .nav-links a { color:#fff; margin-left:16px; text-decoration:none; }
    .main { padding:30px; display:grid; grid-template-columns:1fr; gap:20px; flex: 1; }
    .card { background:var(--glass); border-radius:var(--radius); box-shadow:var(--shadow); padding:20px; }
    h2 { margin-top:0; }
    .form-inline { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
    .form-inline input { padding:8px 10px; border:1px solid #ccc; border-radius:6px; }
    .form-inline button { padding:9px 15px; border:none; border-radius:6px; background:var(--accent); color:#fff; cursor:pointer; }
    table { width:100%; border-collapse:collapse; margin-top:12px; }
    th, td { border:1px solid #ddd; padding:8px; text-align:left; }
    th { background:var(--primary); color:#fff; }
    .alert { margin-bottom:12px; padding:10px; border-radius:8px; background:#e8f5e9; color:#2e7d32; }
    .btn-checkout { background:#e74c3c; color:#fff; border:none; border-radius:6px; padding:5px 10px; cursor:pointer; }
    .btn-logout { background:#fff; color:var(--primary); border:1px solid #fff; border-radius:6px; padding:6px 12px; cursor:pointer; }
    .btn-clear { background:#e67e22; color:#fff; border:none; border-radius:6px; padding:8px 15px; cursor:pointer; font-weight:bold; }
    .btn-clear:hover { background:#d35400; }
    .footer { background: var(--primary); color: #fff; text-align: center; padding: 15px; margin-top: auto; }

    /* Modal Styles */
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
    .modal-content { background-color: #fff; margin: 10% auto; padding: 25px; border-radius: 10px; width: 450px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); position: relative; animation: slideDown 0.3s ease; }
    .close-modal { position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer; color: #666; }
    .modal-header { border-bottom: 1px solid #eee; margin-bottom: 15px; padding-bottom: 10px; }
    .modal-body p { margin: 10px 0; font-size: 1rem; }
    .modal-body strong { color: var(--primary); width: 120px; display: inline-block; }
    .student-link { color: var(--accent); cursor: pointer; text-decoration: underline; font-weight: 600; }
    .student-link:hover { color: #219150; }
    .btn-edit-modal { background: var(--primary); color: #fff; border: none; padding: 8px 15px; border-radius: 6px; cursor: pointer; margin-top: 15px; width: 100%; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: var(--primary); }
    .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }

    @keyframes slideDown { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
  </style>
</head>
<body>
  <header class="navbar">
    <div><strong>Admin Dashboard</strong> (<?php echo htmlspecialchars($_SESSION['id_number']); ?>)</div>
    <nav class="nav-links">
      <a href="logout.php"><button class="btn-logout" style="color: #fff; background:#c0392b; border:1px solid #c0392b;">Logout</button></a>
    </nav>
  </header>
  <main class="main">
    <?php if (!empty($notice)): ?>
      <div class="alert"><?php echo htmlspecialchars($notice); ?></div>
    <?php endif; ?>

    <div class="card">
      <h2>1) Search Students</h2>
      <form method="GET" class="form-inline">
        <input type="text" name="search_term" placeholder="ID, first name or last name" value="<?php echo htmlspecialchars($searchTerm); ?>">
        <button type="submit">Search</button>
      </form>

      <?php if (!empty($searchResults)): ?>
        <table>
          <thead><tr><th>Profile</th><th>ID</th><th>Student</th><th>Course</th><th>Level</th><th>Email</th></tr></thead>
          <tbody>
            <?php foreach ($searchResults as $s): ?>
              <tr>
                <td style="text-align:center;">
                  <img src="uploads/<?php echo htmlspecialchars($s['profile_pic'] ?: 'blank.png'); ?>" alt="Profile" style="width:40px; height:40px; border-radius:50%; object-fit:cover; border:1px solid #ddd;">
                </td>
                <td><?php echo htmlspecialchars($s['id_number']); ?></td>
                <td>
                  <span class="student-link" onclick="showStudentDetails(<?php echo htmlspecialchars(json_encode($s)); ?>)">
                    <?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?>
                  </span>
                </td>
                <td><?php echo htmlspecialchars($s['course']); ?></td>
                <td><?php echo htmlspecialchars($s['course_level']); ?></td>
                <td><?php echo htmlspecialchars($s['email']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php elseif($searchTerm !== ''): ?>
        <p>No students found.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>2) Add New Student</h2>
      <form method="POST" class="form-inline">
        <input type="text" name="id_number" placeholder="ID Number" required>
        <input type="text" name="first_name" placeholder="First Name" required>
        <input type="text" name="last_name" placeholder="Last Name" required>
        <select name="course" required style="padding:8px; border-radius:6px; border:1px solid #ccc;">
          <option value="">Select Course</option>
          <option value="BSIT">BSIT</option>
          <option value="BSCS">BSCS</option>
          <option value="CSCIE">CSCIE</option>
          <option value="CST">CST</option>
        </select>
        <input type="number" name="course_level" placeholder="Level" value="1" min="1" max="5" style="width:60px;">
        <input type="email" name="email" placeholder="Email (optional)">
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="add_student">Add Student</button>
      </form>
    </div>

    <div class="card">
      <h2>3) Sit-in Management</h2>
      <form method="POST" class="form-inline">
        <input type="text" name="id_number" placeholder="Student ID Number" required>
        <input type="text" name="notes" placeholder="Purpose (optional)">
        <button type="submit" name="check_in">Check-in</button>
      </form>

      <h3 style="margin-top:20px;">Current Sit-ins</h3>
      <?php if (!empty($currentSitins)): ?>
        <table>
          <thead><tr><th>#</th><th>Student</th><th>ID</th><th>Course</th><th>Check-in</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($currentSitins as $row): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['id']); ?></td>
                <td><?php echo htmlspecialchars($row['student_name'] ?: 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($row['id_number']); ?></td>
                <td><?php echo htmlspecialchars($row['course']); ?></td>
                <td><?php echo htmlspecialchars($row['checkin_time']); ?></td>
                <td>
                  <form method="POST" style="margin:0; display:inline-block;">
                    <input type="hidden" name="checkout_id" value="<?php echo htmlspecialchars($row['id']); ?>">
                    <button type="submit" class="btn-checkout">Checkout</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No active sit-ins currently.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>4) Sit-in Records</h2>
        <?php if (!empty($records)): ?>
          <form method="POST" onsubmit="return confirm('Are you sure you want to permanently clear all sit-in records history?');">
            <button type="submit" name="clear_history" class="btn-clear">Clear History</button>
          </form>
        <?php endif; ?>
      </div>
      <?php if (!empty($records)): ?>
        <table>
          <thead><tr><th>#</th><th>Student</th><th>ID</th><th>Course</th><th>Check-in</th><th>Checkout</th><th>Purpose</th></tr></thead>
          <tbody>
            <?php foreach ($records as $row): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['id']); ?></td>
                <td><?php echo htmlspecialchars($row['student_name'] ?: 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($row['id_number']); ?></td>
                <td><?php echo htmlspecialchars($row['course']); ?></td>
                <td><?php echo htmlspecialchars($row['checkin_time']); ?></td>
                <td><?php echo htmlspecialchars($row['checkout_time']); ?></td>
                <td><?php echo htmlspecialchars($row['notes']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No sit-in records yet.</p>
      <?php endif; ?>
    </div>
  </main>
  <!-- Footer -->
  <footer class="footer">
    &copy; 2026 College of Computer Studies
  </footer>

  <!-- Student Details Modal -->
  <div id="studentModal" class="modal">
    <div class="modal-content">
      <span class="close-modal" onclick="closeModal()">&times;</span>
      <div class="modal-header">
        <h2 id="modalTitle">Student Details</h2>
      </div>
      <div class="modal-body" id="modalBody">
        <!-- Details will be injected here -->
      </div>
      <button class="btn-edit-modal" id="editBtn">Edit Student Details</button>
    </div>
  </div>

  <!-- Edit Student Modal -->
  <div id="editStudentModal" class="modal">
    <div class="modal-content" style="width: 500px;">
      <span class="close-modal" onclick="closeEditModal()">&times;</span>
      <div class="modal-header">
        <h2>Edit Student Details</h2>
      </div>
      <div class="modal-body">
        <form method="POST">
          <input type="hidden" name="user_id" id="edit_user_id">
          <div class="form-group">
            <label>ID Number</label>
            <input type="text" name="id_number" id="edit_id_number" required>
          </div>
          <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div class="form-group">
              <label>First Name</label>
              <input type="text" name="first_name" id="edit_first_name" required>
            </div>
            <div class="form-group">
              <label>Middle Name</label>
              <input type="text" name="middle_name" id="edit_middle_name">
            </div>
          </div>
          <div class="form-group">
            <label>Last Name</label>
            <input type="text" name="last_name" id="edit_last_name" required>
          </div>
          <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div class="form-group">
              <label>Course</label>
              <select name="course" id="edit_course" required>
                <option value="BSIT">BSIT</option>
                <option value="BSCS">BSCS</option>
                <option value="CSCIE">CSCIE</option>
                <option value="CST">CST</option>
              </select>
            </div>
            <div class="form-group">
              <label>Year Level</label>
              <input type="number" name="course_level" id="edit_course_level" required min="1" max="5">
            </div>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" id="edit_email">
          </div>
          <div class="form-group">
            <label>Address</label>
            <textarea name="address" id="edit_address" rows="2"></textarea>
          </div>
          <button type="submit" name="edit_student" class="btn-primary">Update Student</button>
        </form>
      </div>
    </div>
  </div>

  <script>
    let currentStudent = null;

    function showStudentDetails(student) {
      currentStudent = student;
      const modal = document.getElementById('studentModal');
      const body = document.getElementById('modalBody');
      
      body.innerHTML = `
        <div style="text-align:center; margin-bottom:20px;">
          <img src="uploads/${student.profile_pic || 'blank.png'}" style="width:100px; height:100px; border-radius:50%; object-fit:cover; border:2px solid var(--accent);">
        </div>
        <p><strong>ID Number:</strong> ${student.id_number}</p>
        <p><strong>First Name:</strong> ${student.first_name}</p>
        <p><strong>Middle Name:</strong> ${student.middle_name || 'N/A'}</p>
        <p><strong>Last Name:</strong> ${student.last_name}</p>
        <p><strong>Course:</strong> ${student.course}</p>
        <p><strong>Year Level:</strong> ${student.course_level}</p>
        <p><strong>Email:</strong> ${student.email || 'N/A'}</p>
        <p><strong>Address:</strong> ${student.address || 'N/A'}</p>
      `;
      
      document.getElementById('editBtn').onclick = function() {
        closeModal();
        openEditModal(student);
      };

      modal.style.display = "block";
    }

    function closeModal() {
      document.getElementById('studentModal').style.display = "none";
    }

    function openEditModal(student) {
      document.getElementById('edit_user_id').value = student.id;
      document.getElementById('edit_id_number').value = student.id_number;
      document.getElementById('edit_first_name').value = student.first_name;
      document.getElementById('edit_middle_name').value = student.middle_name || '';
      document.getElementById('edit_last_name').value = student.last_name;
      document.getElementById('edit_course').value = student.course;
      document.getElementById('edit_course_level').value = student.course_level;
      document.getElementById('edit_email').value = student.email || '';
      document.getElementById('edit_address').value = student.address || '';
      
      document.getElementById('editStudentModal').style.display = "block";
    }

    function closeEditModal() {
      document.getElementById('editStudentModal').style.display = "none";
    }

    // Close modal when clicking outside of it
    window.onclick = function(event) {
      const viewModal = document.getElementById('studentModal');
      const editModal = document.getElementById('editStudentModal');
      if (event.target == viewModal) closeModal();
      if (event.target == editModal) closeEditModal();
    }
  </script>
</body>
</html>
