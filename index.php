<?php
$conn = new mysqli("localhost", "root", "", "ccs_monitoring");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

<?php
session_start();

$error_msg = '';
$id_number = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_number = trim($_POST['id_number']);
    $password = $_POST['password'];

    if (empty($id_number) || empty($password)) {
        $error_msg = "Please fill in all fields.";
    } else {
        // Hardcoded admin fallback (moved from admin_login.php)
        $defaultAdminUsername = 'admin';
        $defaultAdminPassword = 'admin123';

        if ($id_number === $defaultAdminUsername && $password === $defaultAdminPassword) {
            $_SESSION['user_id'] = 0; // special ID for hardcoded admin
            $_SESSION['id_number'] = $id_number;
            $_SESSION['role'] = 'admin';
            header("Location: admin_dashboard.php");
            exit();
        }

        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE id_number = ?");
        $stmt->bind_param("s", $id_number);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['id_number'] = $id_number;
                $_SESSION['role'] = $user['role'] ?? 'student';

                if ($_SESSION['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $error_msg = "Invalid password.";
            }
        } else {
            $error_msg = "User not found.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - CCS Sit-in Monitoring</title>

  <!-- Inline CSS -->
  <style>
    :root {
      --primary: #2c3e50;   /* Dark slate for navbar/footer */
      --accent: #3498db;    /* Softer blue accent */
      --bg: #f4f6f9;        /* Neutral background */
      --glass-bg: rgba(255,255,255,0.9);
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
      align-items: center;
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
      width: 350px;
      animation: fadeInUp 0.6s ease;
    }
    .form-title {
      text-align: center;
      margin-bottom: 20px;
      font-weight: 600;
      color: var(--primary);
    }

    /* Floating Labels */
    .floating-label {
      position: relative;
      margin-bottom: 20px;
    }
    .floating-label input {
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
    .floating-label input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 8px rgba(52,152,219,0.3);
    }
    .floating-label input:focus + label,
    .floating-label input:not(:placeholder-shown) + label {
      top: -8px;
      left: 8px;
      font-size: 0.8rem;
      color: var(--primary);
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
      <a href="index.php" class="active">Login</a>
      <a href="register.php">Register</a>
    </div>
  </nav>

  <!-- Main Content -->
  <main class="main-container">
    <div class="logo-wrapper">
      <img src="ccs.png" alt="CCS Shield Logo" style="max-width:250px;">
    </div>

    <div class="card">
      <h2 class="form-title">Welcome Back</h2>
      <?php if(!empty($error_msg)): ?>
        <div class="alert error"><?php echo $error_msg; ?></div>
      <?php endif; ?>

      <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
        <div class="floating-label">
          <input type="text" name="id_number" placeholder=" " required value="<?php echo htmlspecialchars($id_number); ?>">
          <label>ID Number</label>
        </div>

        <div class="floating-label">
          <input type="password" name="password" placeholder=" " required>
          <label>Password</label>
        </div>

        <div style="display:flex;justify-content:space-between;margin-bottom:15px;font-size:0.9rem;">
          <label><input type="checkbox" name="remember"> Remember me</label>
          <a href="#" class="forgot-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-primary">Login</button>

        <div style="text-align:center;margin-top:15px;">
          Don’t have an account? <a href="register.php">Register</a>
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
