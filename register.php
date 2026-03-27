<?php
$conn = new mysqli("localhost", "root", "", "ccs_monitoring");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ensure role column exists for users (student/admin)
$roleColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($roleColumn && $roleColumn->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'student'");
}

$errors = [];
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_number = trim($_POST['id_number']);
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $course_level = (int)$_POST['course_level'];
    $password = $_POST['password'];
    $repeat_password = $_POST['repeat_password'];
    $email = trim($_POST['email']);
    $course = $_POST['course'];
    $address = trim($_POST['address']);

    // Validation
    if (empty($id_number)) $errors[] = "ID Number is required.";
    if (empty($last_name)) $errors[] = "Last Name is required.";
    if (empty($first_name)) $errors[] = "First Name is required.";
    if (empty($password)) $errors[] = "Password is required.";
    if ($password !== $repeat_password) $errors[] = "Passwords do not match.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($course)) $errors[] = "Course is required.";

    if (empty($errors)) {
         $profile_pic = 'blank.png'; // Default if none uploaded
         
         if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
            $fileName = $_FILES['profile_pic']['name'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg');
            if (in_array($fileExtension, $allowedfileExtensions)) {
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $uploadFileDir = './uploads/';
                if (!is_dir($uploadFileDir)) mkdir($uploadFileDir, 0777, true);
                $dest_path = $uploadFileDir . $newFileName;
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $profile_pic = $newFileName;
                } else {
                    $errors[] = "Error moving the uploaded file.";
                }
            } else {
                $errors[] = "Upload failed. Allowed file types: " . implode(',', $allowedfileExtensions);
            }
        }

        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (id_number, last_name, first_name, middle_name, course_level, password, email, course, address, role, profile_pic) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $role = 'student';
            $stmt->bind_param("ssssissssss", $id_number, $last_name, $first_name, $middle_name, $course_level, $hashed_password, $email, $course, $address, $role, $profile_pic);
            if ($stmt->execute()) {
                $success_message = "Registration successful! You can now <a href='index.php'>login</a>.";
            } else {
                $errors[] = "Registration failed: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register | CCS Monitoring</title>

  <!-- Inline CSS -->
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

    /* Main Layout */
    .main-container {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      gap: 60px;
      padding: 40px;
      flex-wrap: wrap;
    }

    /* Card */
    .card {
      background: var(--glass-bg);
      border-radius: var(--radius);
      padding: 30px;
      box-shadow: var(--shadow);
      width: 400px;
      animation: fadeInUp 0.6s ease;
    }
    .form-title {
      text-align: center;
      margin-bottom: 20px;
      font-weight: 600;
      color: var(--primary);
    }

    /* Floating Labels (inputs & textarea only) */
    .floating-label {
      position: relative;
      margin-bottom: 20px;
    }
    .floating-label input,
    .floating-label textarea {
      width: 100%;
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: var(--radius);
      background: transparent;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    .floating-label label {
      position: absolute;
      top: 12px;
      left: 12px;
      color: #666;
      transition: 0.3s;
      pointer-events: none;
    }
    .floating-label input:focus,
    .floating-label textarea:focus {
      border-color: var(--accent);
      box-shadow: 0 0 8px rgba(52,152,219,0.3);
    }
    .floating-label input:focus + label,
    .floating-label input:not(:placeholder-shown) + label,
    .floating-label textarea:focus + label,
    .floating-label textarea:not(:placeholder-shown) + label {
      top: -8px;
      left: 8px;
      font-size: 0.8rem;
      color: var(--primary);
    }

    /* Select dropdowns (static label above) */
    .select-group {
      margin-bottom: 20px;
      display: flex;
      flex-direction: column;
    }
    .select-group label {
      margin-bottom: 6px;
      font-size: 0.9rem;
      color: #555;
    }
    .select-group select {
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: var(--radius);
      background: #fff;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    .select-group select:focus {
      border-color: var(--accent);
      box-shadow: 0 0 8px rgba(52,152,219,0.3);
    }

    /* Buttons */
    .btn-primary {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 12px;
      border-radius: var(--radius);
      width: 100%;
      cursor: pointer;
      transition: transform 0.2s, background 0.3s;
      position: relative;
      overflow: hidden;
    }
    .btn-primary:hover {
      background: #2980b9;
      transform: translateY(-2px);
    }
    .btn-primary:active {
      transform: scale(0.98);
    }

    /* Alerts */
    .alert {
      padding: 10px;
      border-radius: var(--radius);
      margin-bottom: 15px;
      text-align: center;
      font-size: 0.9rem;
    }
    .alert.error {
      background: rgba(255,0,0,0.1);
      color: #b30000;
    }
    .alert.success {
      background: rgba(0,255,0,0.1);
      color: #006600;
    }

    /* Footer */
    .footer {
      background: var(--primary);
      color: #fff;
      text-align: center;
      padding: 15px;
    }

    /* Animations */
    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar">
    <div class="navbar-title">CCS Sit-in Monitoring System</div>
    <div class="nav-links">
      <a href="index.php">Login</a>
      <a href="Register.php" class="active">Register</a>
    </div>
  </nav>

  <!-- Main Content -->
  <main class="main-container">
    <div class="card">
      <h2 class="form-title">Create Your Account</h2>

      <?php if(!empty($errors)): ?>
        <div class="alert error">
          <?php foreach($errors as $err): ?>
            <div><?php echo htmlspecialchars($err); ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if(!empty($success_message)): ?>
        <div class="alert success"><?php echo htmlspecialchars($success_message); ?></div>
      <?php endif; ?>

      <form action="" method="POST" enctype="multipart/form-data">
        <div class="floating-label">
          <input type="text" name="id_number" placeholder=" " required>
          <label>ID Number</label>
        </div>
        <div class="floating-label">
          <input type="text" name="last_name" placeholder=" " required>
          <label>Last Name</label>
        </div>
        <div class="floating-label">
          <input type="text" name="first_name" placeholder=" " required>
          <label>First Name</label>
        </div>
        <div class="floating-label">
          <input type="text" name="middle_name" placeholder=" ">
          <label>Middle Name</label>
        </div>
        <div class="floating-label">
          <input type="number" name="course_level" placeholder=" " value="1">
          <label>Course Level</label>
        </div>

        <div class="floating-label">
          <input type="password" name="password" placeholder=" " required>
          <label>Password</label>
        </div>
        <div class="floating-label">
          <input type="password" name="repeat_password" placeholder=" " required>
          <label>Repeat Password</label>
        </div>
        <div class="floating-label">
          <input type="email" name="email" placeholder=" " required>
          <label>Email</label>
        </div>

        <!-- Profile Picture Upload -->
        <div class="select-group">
          <label for="profile_pic">Profile Picture</label>
          <input type="file" name="profile_pic" id="profile_pic" accept="image/*" style="padding: 10px; border: 1px solid #ccc; border-radius: var(--radius); background: #fff;">
        </div>

        <!-- Fixed Course Select -->
        <div class="select-group">
          <label for="course">Course</label>
          <select name="course" id="course" required>
            <option value="">Select Course</option>
            <option value="BSIT">BSIT</option>
            <option value="BSCS">BSCS</option>
            <option value="CSCIE">CSCIE</option>
            <option value="CST">CST</option>
          </select>
        </div>

        <div class="floating-label">
          <textarea name="address" rows="2" placeholder=" "></textarea>
          <label>Address</label>
        </div>

        <button type="submit" class="btn-primary">Register</button>

        <div style="text-align:center;margin-top:15px;">
          Already have an account? <a href="index.php">Login</a>
        </div>
      </form>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">
    &copy; 2026 College of Computer Studies
  </footer>

  <!-- Inline JS -->
  <script>
    // Ripple effect
    document.querySelectorAll(".btn-primary").forEach(btn => {
      btn.addEventListener("click", function(e) {
        const circle = document.createElement("span");
        const diameter = Math.max(this.clientWidth, this.clientHeight);
        const radius = diameter / 2;
        circle.style.width = circle.style.height = `${diameter}px`;
        circle.style.left = `${e.clientX - this.offsetLeft - radius}px`;
        circle.style.top = `${e.clientY - this.offsetTop - radius}px`;
        circle.style.position = "absolute";
        circle.style.borderRadius = "50%";
        circle.style.background = "rgba(255,255,255,0.5)";
        circle.style.transform = "scale(0)";
        circle.style.opacity = "0.7";
        circle.style.animation = "ripple 0.6s linear";
        this.appendChild(circle);
        setTimeout(() => circle.remove(), 600);
      });
    });

    // Ripple animation keyframes
    const style = document.createElement("style");
    style.innerHTML = `
      @keyframes ripple {
        to {
          transform: scale(4);
          opacity: 0;
        }
      }
    `;
    document.head.appendChild(style);
  </script>
</body>
</html>