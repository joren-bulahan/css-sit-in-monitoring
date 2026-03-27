<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "ccs_monitoring");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = "";

// fetch existing data
$stmt = $conn->prepare("SELECT id_number, last_name, first_name, middle_name, course_level, email, course, address, password, profile_pic FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $course_level = (int)$_POST['course_level'];
    $email = trim($_POST['email']);
    $course = $_POST['course'];
    $address = trim($_POST['address']);

    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($course)) $errors[] = "Course is required.";

    // handle profile picture upload
    $profile_pic = $user['profile_pic'];
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileName = $_FILES['profile_pic']['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg');
        if (in_array($fileExtension, $allowedfileExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $uploadFileDir = './uploads/';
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

    // handle password change if provided
    if (!empty($_POST['password']) || !empty($_POST['repeat_password'])) {
        if ($_POST['password'] !== $_POST['repeat_password']) {
            $errors[] = "Passwords do not match.";
        } else {
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
    }

    if (empty($errors)) {
        // always update password param (either hashed or current value)
        $sql = "UPDATE users SET last_name=?, first_name=?, middle_name=?, course_level=?, email=?, course=?, address=?, password=?, profile_pic=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $errors[] = "Prepare failed: " . $conn->error;
        } else {
            // determine password value
            $pwd_param = isset($hashed_password) ? $hashed_password : ($user['password'] ?? '');
            
            $stmt->bind_param("sssisssssi", $last_name, $first_name, $middle_name, $course_level, $email, $course, $address, $pwd_param, $profile_pic, $user_id);
            if ($stmt->execute()) {
                $success_message = "Profile updated successfully.";
                // refresh user data
                $user['last_name'] = $last_name;
                $user['first_name'] = $first_name;
                $user['middle_name'] = $middle_name;
                $user['course_level'] = $course_level;
                $user['email'] = $email;
                $user['course'] = $course;
                $user['address'] = $address;
                $user['profile_pic'] = $profile_pic;
            } else {
                $errors[] = "Update failed: " . $stmt->error;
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
  <title>Edit Profile | CCS Monitoring</title>
  <style>
    /* reuse styles from other pages */
    :root {
      --primary: #2c3e50;
      --accent: #3498db;
      --bg: #f4f6f9;
      --glass-bg: rgba(255,255,255,0.95);
      --shadow: 0 6px 16px rgba(0,0,0,0.1);
      --radius: 10px;
    }
    body { font-family: 'Inter', sans-serif; background: var(--bg); margin:0; display:flex; flex-direction:column; min-height:100vh; color:#333; }
    .navbar { display:flex; justify-content:space-between; align-items:center; padding:15px 40px; background:var(--primary); color:#fff; box-shadow:var(--shadow); }
    .nav-links a { color:#fff; margin-left:20px; text-decoration:none; transition:0.3s; }
    .nav-links a:hover { color:var(--accent); }
    .main-container { flex:1; display:flex; justify-content:center; align-items:flex-start; padding:40px; }
    .card { background:var(--glass-bg); border-radius:var(--radius); padding:30px; box-shadow:var(--shadow); width:400px; }
    .form-title { text-align:center; margin-bottom:20px; font-weight:600; color:var(--primary); }
    .floating-label { position:relative; margin-bottom:20px; }
    .floating-label input, .floating-label textarea { width:100%; padding:12px; border:1px solid #ccc; border-radius:var(--radius); background:transparent; transition: border-color 0.3s, box-shadow 0.3s; }
    .floating-label label { position:absolute; top:12px; left:12px; color:#666; transition:0.3s; pointer-events:none; }
    .floating-label input:focus, .floating-label textarea:focus { border-color:var(--accent); box-shadow:0 0 8px rgba(52,152,219,0.3); }
    .floating-label input:focus + label, .floating-label input:not(:placeholder-shown) + label, .floating-label textarea:focus + label, .floating-label textarea:not(:placeholder-shown) + label { top:-8px; left:8px; font-size:0.8rem; color:var(--primary); }
    .floating-label textarea { resize: none; }
    /* select dropdown styling */
    .select-group { margin-bottom:20px; display:flex; flex-direction:column; }
    .select-group label { margin-bottom:6px; font-size:0.9rem; color:#555; }
    .select-group select { padding:12px; border:1px solid #ccc; border-radius:var(--radius); background:#fff; transition: border-color 0.3s, box-shadow 0.3s; }
    .select-group select:focus { border-color:var(--accent); box-shadow:0 0 8px rgba(52,152,219,0.3); }
    .btn-primary { background:var(--accent); color:#fff; border:none; padding:12px; border-radius:var(--radius); width:100%; cursor:pointer; transition:transform 0.2s, background 0.3s; }
    .btn-primary:hover { background:#2980b9; transform:translateY(-2px); }
    .alert { padding:10px; border-radius:var(--radius); margin-bottom:15px; text-align:center; font-size:0.9rem; }
    .alert.error { background:rgba(255,0,0,0.1); color:#b30000; }
    .alert.success { background:rgba(0,255,0,0.1); color:#006600; }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="navbar-title">Edit Profile</div>
    <div class="nav-links">
      <a href="dashboard.php">Dashboard</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>
  <main class="main-container">
    <div class="card">
      <h2 class="form-title">Update Your Information</h2>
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
      
      <div style="text-align:center; margin-bottom: 20px;">
        <img src="uploads/<?php echo htmlspecialchars($user['profile_pic'] ?: 'blank.png'); ?>" alt="Profile" style="width:100px; height:100px; border-radius:50%; object-fit:cover; border:2px solid var(--accent);">
      </div>

      <form action="" method="POST" enctype="multipart/form-data">
        <div class="select-group">
          <label for="profile_pic">Change Profile Picture</label>
          <input type="file" name="profile_pic" id="profile_pic" accept="image/*" style="padding: 10px; border: 1px solid #ccc; border-radius: var(--radius); background: #fff;">
        </div>
        <hr style="margin-bottom: 20px;">
        <div class="floating-label">
          <input type="text" name="last_name" placeholder=" " required value="<?php echo htmlspecialchars($user['last_name']); ?>">
          <label>Last Name</label>
        </div>
        <div class="floating-label">
          <input type="text" name="first_name" placeholder=" " required value="<?php echo htmlspecialchars($user['first_name']); ?>">
          <label>First Name</label>
        </div>
        <div class="floating-label">
          <input type="text" name="middle_name" placeholder=" " value="<?php echo htmlspecialchars($user['middle_name']); ?>">
          <label>Middle Name</label>
        </div>
        <div class="floating-label">
          <input type="email" name="email" placeholder=" " required value="<?php echo htmlspecialchars($user['email']); ?>">
          <label>Email</label>
        </div>
        <div class="select-group">
          <label for="course">Course</label>
          <select name="course" id="course" required>
            <option value="">Select Course</option>
            <?php
            $courses = ["BSIT", "BSCS", "CSCIE", "CST"];
            foreach($courses as $c) {
                $sel = ($user['course'] === $c) ? "selected" : "";
                echo "<option value=\"$c\" $sel>$c</option>";
            }
            ?>
          </select>
        </div>
        <div class="floating-label">
          <input type="number" name="course_level" placeholder=" " value="<?php echo htmlspecialchars($user['course_level']); ?>">
          <label>Course Level</label>
        </div>
        <div class="floating-label">
          <textarea name="address" rows="2" placeholder=" "><?php echo htmlspecialchars($user['address']); ?></textarea>
          <label>Address</label>
        </div>
        <hr>
        <div class="floating-label">
          <input type="password" name="password" placeholder=" ">
          <label>New Password</label>
        </div>
        <div class="floating-label">
          <input type="password" name="repeat_password" placeholder=" ">
          <label>Repeat Password</label>
        </div>
        <button type="submit" class="btn-primary">Save Changes</button>
      </form>
    </div>
  </main>
</body>
</html>