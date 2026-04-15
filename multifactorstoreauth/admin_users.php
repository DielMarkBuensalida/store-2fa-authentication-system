    <?php
    session_start();
    include 'db.php';

    if($_SESSION['role'] !== 'admin'){
        die("Access denied.");
    }

    $message = "";

    /* =========================
    CREATE USER
    ========================= */
    if(isset($_POST['create'])){
        $employee_id = trim($_POST['employee_id']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $role = $_POST['role'];

        if(empty($employee_id) || empty($username) || empty($password)){
            $message = "All fields are required.";
        } elseif(strlen($password) < 6){
            $message = "Password must be at least 6 characters.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE employee_id=? OR username=?");
            $check->bind_param("ss", $employee_id, $username);
            $check->execute();
            $check->store_result();

            if($check->num_rows > 0){
                $message = "Employee ID or Username already exists.";
            } else {
                $stmt = $conn->prepare("INSERT INTO users (employee_id, username, password, role) VALUES (?,?,?,?)");
                $stmt->bind_param("ssss",
                    $employee_id,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role
                );
                $stmt->execute() ? $message="User created." : $message="Error: ".$conn->error;
            }
        }
    }

    /* =========================
    RESET PASSWORD
    ========================= */
    if(isset($_POST['reset'])){
        if(strlen($_POST['new_password']) < 6){
            $message = "Password must be at least 6 characters.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param("si",
                password_hash($_POST['new_password'], PASSWORD_DEFAULT),
                $_POST['user_id']
            );
            $stmt->execute() ? $message="Password reset." : $message="Error: ".$conn->error;
        }
    }

    /* =========================
    EDIT USER
    ========================= */
    if(isset($_POST['edit'])){
        $employee_id = trim($_POST['employee_id']);
        $username = trim($_POST['username']);
        $role = $_POST['role'];
        $user_id = $_POST['user_id'];

        $check = $conn->prepare("SELECT id FROM users WHERE (employee_id=? OR username=?) AND id!=?");
        $check->bind_param("ssi", $employee_id, $username, $user_id);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $message = "Employee ID or Username already exists.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET employee_id=?, username=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $employee_id, $username, $role, $user_id);
            $stmt->execute() ? $message="User updated." : $message="Error: ".$conn->error;
        }
    }

    /* =========================
    ARCHIVE USER
    ========================= */
    if(isset($_POST['archive'])){
        $stmt = $conn->prepare("UPDATE users SET is_archived=1 WHERE id=?");
        $stmt->bind_param("i", $_POST['user_id']);
        $stmt->execute() ? $message="User archived." : $message="Error: ".$conn->error;
    }


    /* =========================
    RESTORE USER
    ========================= */
    if(isset($_POST['restore'])){
        $stmt = $conn->prepare("UPDATE users SET is_archived=0 WHERE id=?");
        $stmt->bind_param("i", $_POST['user_id']);
        $stmt->execute() ? $message="User restored." : $message="Error: ".$conn->error;
    }

    /* =========================
    FETCH USERS
    ========================= */
    $users = $conn->query("SELECT id, employee_id, username, role FROM users WHERE is_archived=0 ORDER BY id ASC");
    $archived_users = $conn->query("SELECT id, employee_id, username, role FROM users WHERE is_archived=1 ORDER BY id ASC");

    // After successful login validation, before redirecting
if($login_success) {
    // Generate OTP
    $otp = sprintf("%06d", mt_rand(0, 999999));
    $otp_expiry = date('Y-m-d H:i:s', time() + 300); // 5 minutes
    
    // Store OTP in database
    $update_otp = $conn->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE id=?");
    $update_otp->bind_param("ssi", $otp, $otp_expiry, $user_id);
    $update_otp->execute();
    
    // Store pending user in session
    $_SESSION['pending_user'] = $user_id;
    $_SESSION['pending_role'] = $user_role;
    $_SESSION['otp_debug'] = $otp; // Remove in production
    
    // Send OTP email
    sendOTPEmail($user_email, $otp, $username);
    
    header("Location: otp.php");
    exit;
}

    ?>

    <!DOCTYPE html>
    <html>
    <head>
    <title>Manage Users</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        /* Input fields - default text color */
    .form-control, .form-select {
        color: var(--input-text);
        background-color: var(--input-bg);
    }

    /* Input fields - placeholder text */
    .form-control::placeholder, .form-select::placeholder {
        color: #888888; /* subtle placeholder */
    }

    /* Input fields - focus */
    .form-control:focus, .form-select:focus {
        color: var(--input-text); /* keeps text visible */
        background-color: var(--input-bg);
        border-color: #4A7FA7;
        box-shadow: 0 0 0 2px rgba(74,127,167,0.3);
    }

        /* Placeholder text in night mode */
    body.night ::placeholder {
        color: #cfd5e0; /* light grey for readability */
    }
    /* FIX TABLE TEXT (CLEAR IN DAY MODE) */
    .table th{
        color: #ffffff !important; /* header always white */
    }

    .table td{
        color: #0A1931 !important; /* strong dark text */
    }

    /* Dark mode override */
    body.night .table td{
        color: #e1e5eb !important;
    }
    /* TOGGLE ICON FIX */
    .toggle-btn i{
        color: #fff;
    }

    .toggle-btn i {
        color: #fff; /* night mode fallback */
    }
    body:not(.night) .toggle-btn i {
        color: #ffffff; /* ensure visible on dark sidebar in day mode */
    }
    /* Buttons */
    body.night .btn {
        color: #fff;
    }

    body.night .btn-warning { background-color: #f0ad4e; color: #121820; }
    body.night .btn-info { background-color: #17a2b8; color: #121820; }
    body.night .btn-danger { background-color: #dc3545; color: #fff; }
    body.night .btn-success { background-color: #28a745; color: #fff; }
    body.night .btn-secondary { background-color: #6c757d; color: #fff; }
    :root{
        --bg:#F6FAFD;
        --text:#0A1931;
        --sidebar:#0A1931;
        --navbar:#ffffff;

        /* UPDATED */
        --card-bg:#ffffff;
        --card-text:#0A1931;
    --table-row:#ffffff;
    --table-bg:#e9eff5;   /* slightly darker */
    --table-hover:#dbe7f3;

        --input-bg:#ffffff;
        --input-text:#0A1931;

        --table-border:#d1d9e6;
    }
    body.night{
        --bg:#121820;
        --text:#e1e5eb;
        --sidebar:#1a2538;
        --navbar:#1f2a3c;

        /* UPDATED */
        --card-bg:#1e2b45;
        --card-text:#e1e5eb;
        --table-bg:#162235;        /* darker table */
        --table-row:#1e2b45;
        --table-hover:#243552;

        --input-bg:#1a2538;
        --input-text:#e1e5eb;

        --table-border:#3a4b63;
    }
    body{
        background: var(--bg);
        color: var(--text);
        font-family: 'Segoe UI', sans-serif;
        transition: all 0.3s;
    }

    /* SIDEBAR */
    .sidebar{
        height:100vh;
        background: var(--sidebar);
        position:fixed;
        width:250px;
        top:0;
        left:0;
        padding-top:10px;
        transition:.3s;
    }
    .sidebar.collapsed{width:70px;}
    .sidebar-header{display:flex;justify-content:space-between;align-items:center;padding:10px 15px;color:white;}
    .sidebar h4{margin:0;font-size:18px;}
    .toggle-btn, .mode-btn{background:none;border:none;color:white;font-size:18px;cursor:pointer;}
    .mode-btn{ color: var(--text);}
    .mode-btn:hover{opacity:0.7;}
    .sidebar a{color:#dbe9f4;display:flex;align-items:center;padding:12px 20px;margin:6px 10px;border-radius:10px;text-decoration:none;}
    .sidebar a:hover{background: var(--card-bg);}
    .sidebar.collapsed span{display:none;}

    /* NAVBAR */
    .navbar-custom{
        height:60px;
        background: var(--navbar);
        box-shadow:0 2px 10px rgba(0,0,0,0.08);
        position:fixed;
        top:0;
        left:250px;
        right:0;
        display:flex;
        align-items:center;
        justify-content:space-between;
        padding:0 20px;
        transition:.3s;
    }
    .navbar-custom.collapsed{left:70px;}

    .navbar-custom .toggle-btn {
        font-size: 20px;
        background: none;
        border: none;
        color: var(--text);
        cursor: pointer;
    }

    /* CONTENT */
    .content{margin-left:250px;margin-top:70px;padding:25px;transition:.3s;}
    .content.collapsed{margin-left:70px;}

    /* CARD */
    .card{
        background: var(--card-bg);
        color: var(--card-text);
        border-radius:12px;
        box-shadow:0 4px 12px rgba(0,0,0,0.08);
        transition: all 0.3s;
    }

    /* FORM */
    .form-control, .form-select{
        background: var(--input-bg);
        color: var(--input-text);
        border-radius:6px;
        border:1px solid var(--table-border);
    }
    .form-control:focus, .form-select:focus{
        box-shadow:0 0 0 2px rgba(74,127,167,0.3);
        border-color: #4A7FA7;
    }

    /* TABLE */
    /* PREMIUM TABLE DESIGN */
    /* TABLE FIXES */

    /* Table container background */
    .table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        background: var(--table-bg) !important;
        border-radius: 12px;
        overflow: hidden;
    }

    /* Table header */
    .table thead {
        background: var(--sidebar) !important; /* dark sidebar color */
        color: #ffffff !important; /* always white for contrast */
    }

    /* Table cells - day mode */
    body:not(.night) .table td {
        color: #0A1931 !important; /* strong dark text */
    }

    /* Table cells - night mode */
    body.night .table td {
        color: #e1e5eb !important; /* light text in night mode */
    }

    /* Rows background */
    .table tbody tr {
        background: var(--table-row);
        transition: 0.2s;
    }

    /* Alternate rows (striped effect) */
    .table tbody tr:nth-child(even) {
        background: var(--table-bg);
    }

    /* Hover effect */
    .table tbody tr:hover {
        background: var(--table-hover) !important;
    }

    /* Remove Bootstrap default white override */
    .table > :not(caption) > * > * {
        background: transparent !important;
        color: inherit !important;
    }

    /* Ensure badges visible in both modes */
    .badge-admin {
        background-color: #dc3545;
        color: #fff;
    }
    .badge-staff {
        background-color: #17a2b8;
        color: #fff;
    }
    </style>
    </head>

    <body>

    <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
    <h4>IMS</h4>
    </div>
    <a href="admin_dashboard.php"><i class="fa fa-gauge"></i><span> Dashboard</span></a>
    <a href="admin_users.php"><i class="fa fa-users"></i><span> Manage Users</span></a>
    <a href="add_product.php"><i class="fa fa-box"></i><span> Add Product</span></a>
    <a href="add_sale.php"><i class="fa fa-cart-plus"></i><span> Add Sale</span></a>
    <a href="sales_report.php"><i class="fa fa-file"></i><span> Sales Reports</span></a>
    </div>

    <div class="navbar-custom" id="navbar">
    <div style="display:flex; align-items:center; gap:10px;">
        <button class="toggle-btn me-2" id="toggleBtn"><i class="fa fa-bars"></i></button>
        <h5 class="mb-0">Manage Users</h5>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <button class="mode-btn" id="modeBtn"><i class="fa fa-moon"></i></button>
        <a href="logout.php" style="text-decoration:none; color:inherit;">
        <i class="fa fa-right-from-bracket"></i> Logout
        </a>
    </div>
    </div>

    <div class="content" id="content">
    <?php if($message): ?>
    <div id="alertMessage" class="alert alert-info"><?= $message ?></div>
    <?php endif; ?>

    <!-- CREATE USER -->
    <div class="card p-4 mb-4">
    <h5>Create New User</h5>
    <form method="POST" class="row g-3">
    <div class="col-md-3">
    <input type="text" name="employee_id" class="form-control" placeholder="Employee ID" required>
    </div>
    <div class="col-md-3">
    <input type="text" name="username" class="form-control" placeholder="Username" required>
    </div>
    <div class="col-md-3">
    <input type="password" name="password" class="form-control" placeholder="Password (min 6 chars)" required>
    </div>
    <div class="col-md-2">
    <select name="role" class="form-select">
    <option value="staff">Staff</option>
    <option value="admin">Admin</option>
    </select>
    </div>
    <div class="col-md-1">
    <button name="create" class="btn btn-primary w-100">Add</button>
    </div>
    </form>
    </div>

    <!-- USERS TABLE -->
    <div class="card p-4">
    <h5>User List</h5>
    <div class="table-responsive">
    <table class="table table-bordered text-center align-middle">
    <thead>
    <tr>
    <th>ID</th>
    <th>Employee ID</th>
    <th>Username</th>
    <th>Role</th>
    <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php while($row=$users->fetch_assoc()): ?>
    <tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['employee_id'] ?></td>
    <td><?= $row['username'] ?></td>
    <td><span class="badge <?= $row['role']=='admin'?'badge-admin':'badge-staff' ?>"><?= ucfirst($row['role']) ?></span></td>
    <td>
    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= $row['id'] ?>">Edit</button>
    <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#reset<?= $row['id'] ?>">Reset</button>
    <form method="POST" style="display:inline;">
    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
    <button name="archive" class="btn btn-danger btn-sm" onclick="return confirm('Archive this user?')">Archive</button>
    </form>
    </td>
    </tr>

    <!-- EDIT MODAL -->
    <div class="modal fade" id="edit<?= $row['id'] ?>">
    <div class="modal-dialog">
    <div class="modal-content p-3">
    <form method="POST">
    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
    <h5>Edit User</h5>
    <input type="text" name="employee_id" value="<?= $row['employee_id'] ?>" class="form-control mb-2" required>
    <input type="text" name="username" value="<?= $row['username'] ?>" class="form-control mb-2" required>
    <select name="role" class="form-select mb-3">
    <option value="staff" <?= $row['role']=='staff'?'selected':'' ?>>Staff</option>
    <option value="admin" <?= $row['role']=='admin'?'selected':'' ?>>Admin</option>
    </select>
    <button name="edit" class="btn btn-warning w-100">Update</button>
    </form>
    </div>
    </div>
    </div>

    <!-- RESET MODAL -->
    <div class="modal fade" id="reset<?= $row['id'] ?>">
    <div class="modal-dialog">
    <div class="modal-content p-3">
    <form method="POST">
    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
    <h5>Reset Password</h5>
    <input type="password" name="new_password" class="form-control mb-3" required>
    <button name="reset" class="btn btn-info w-100">Reset</button>
    </form>
    </div>
    </div>
    </div>

    <?php endwhile; ?>
    </tbody>
    </table>
    </div>
    </div>

    <!-- ARCHIVED USERS -->
    <div class="mt-3 text-end">
    <button class="btn btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#archivedUsers">
    <i class="fa fa-archive"></i> View Archived Users
    </button>

    <div class="collapse mt-3" id="archivedUsers">
    <div class="card p-4">
    <h5>Archived Users</h5>
    <div class="table-responsive">
    <table class="table table-bordered text-center align-middle">
    <thead>
    <tr>
    <th>ID</th>
    <th>Employee ID</th>
    <th>Username</th>
    <th>Role</th>
    <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php while($row = $archived_users->fetch_assoc()): ?>
    <tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['employee_id'] ?></td>
    <td><?= $row['username'] ?></td>
    <td><span class="badge <?= $row['role']=='admin'?'badge-admin':'badge-staff' ?>"><?= ucfirst($row['role']) ?></span></td>
    <td>
    <form method="POST" style="display:inline;">
    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
    <button name="restore" class="btn btn-success btn-sm" onclick="return confirm('Restore this user?')">Restore</button>
    </form>
    </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
    </table>
    </div>
    </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const modeBtn = document.getElementById("modeBtn");
    const modeIcon = modeBtn.querySelector("i");

    function updateModeIcon() {
        if(document.body.classList.contains("night")){
            modeIcon.classList.replace("fa-moon","fa-sun");
            modeIcon.style.color = "#FFD700";
        } else {
            modeIcon.classList.replace("fa-sun","fa-moon");
            modeIcon.style.color = "#0A1931";
        }
    }

    modeBtn.onclick = function(){
        document.body.classList.toggle("night");
        updateModeIcon();
        localStorage.setItem("darkMode", document.body.classList.contains("night"));
    };


    window.onload = function(){
        if(localStorage.getItem("darkMode") === "true"){
            document.body.classList.add("night");
        } else {
            document.body.classList.remove("night");
        }
        updateModeIcon();

        const alertMsg = document.getElementById('alertMessage');
        if(alertMsg){
            setTimeout(() => {
                alertMsg.style.transition = 'opacity 0.5s';
                alertMsg.style.opacity = 0;
                setTimeout(() => alertMsg.remove(), 500);
            }, 3000);
        }
    };


    const toggleBtn = document.getElementById("toggleBtn");
    const sidebar = document.getElementById("sidebar");
    const content = document.getElementById("content");
    const navbar = document.getElementById("navbar");

    if(toggleBtn){
        toggleBtn.addEventListener("click", function(){
            sidebar.classList.toggle("collapsed");
            content.classList.toggle("collapsed");
            navbar.classList.toggle("collapsed");

            localStorage.setItem("sidebarCollapsed", sidebar.classList.contains("collapsed"));
        });
    }

    // Load sidebar state
    window.addEventListener("load", function(){
        if(localStorage.getItem("sidebarCollapsed") === "true"){
            sidebar.classList.add("collapsed");
            content.classList.add("collapsed");
            navbar.classList.add("collapsed");
        }
    });
    </script>
    </body>
    </html>