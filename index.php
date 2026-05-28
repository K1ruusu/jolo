<?php
session_start();
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "pita_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("<div style='color:red; font-family:sans-serif; padding:20px;'>
            <h2>Database Connection Failed!</h2>
            <p>1. Make sure XAMPP MySQL is started.</p>
            <p>2. Make sure you created the database 'PITA_db' in phpMyAdmin.</p>
         </div>");
}

$error = ""; $message = "";

$programs = [
    "Computer Studies" => ["Associate in Computer Technology", "Bachelor of Science in Computer Science"],
    "Education" => ["Bachelor of Elementary Education", "Bachelor of Special Needs Education", "Bachelor of Secondary Education major in English", "Bachelor of Secondary Education major in Filipino", "Bachelor of Secondary Education major in Mathematics", "Bachelor of Secondary Education major in Social Studies"],
    "Business & Hospitality" => ["Bachelor of Science in Business Administration major in Financial Management", "Bachelor of Science in Business Administration major in Human Resource Management", "Bachelor of Science in Business Administration major in Marketing Management", "Bachelor of Science in Hospitality Management"],
    "TVET" => ["Bachelor of Technical-Vocational Teacher Education major in Automotive Technology", "Bachelor of Technical-Vocational Teacher Education major in Electrical Technology", "Bachelor of Technical-Vocational Teacher Education major in Electronics Technology", "Bachelor of Technical-Vocational Teacher Education major in Food and Service Management"]
];

if (isset($_POST['login'])) {
    $u = mysqli_real_escape_string($conn, $_POST['login-user']);
    $p = mysqli_real_escape_string($conn, $_POST['login-pass']);
    $res = mysqli_query($conn, "SELECT * FROM users WHERE username = '$u' AND password = '$p'");
    if ($res && mysqli_num_rows($res) === 1) {
        $user_data = mysqli_fetch_assoc($res);
        if($user_data['status'] === 'declined') { $error = "Registration declined by faculty."; }
        else { 
            $_SESSION['user'] = $user_data; 
            $_SESSION['role'] = $user_data['role']; 
            header("Location: index.php"); 
            exit; 
        }
    } else { $error = "Invalid Username or Password."; }
}

if (isset($_POST['register'])) {
    $fn = mysqli_real_escape_string($conn, $_POST['reg-fn'] . " " . $_POST['reg-ln']);
    $un = mysqli_real_escape_string($conn, $_POST['reg-username']);
    $ps = mysqli_real_escape_string($conn, $_POST['reg-pass']);
    $cs = $_POST['reg-course'];
    $yr = $_POST['reg-year'];
    
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$un'");
    if(mysqli_num_rows($check) > 0) { $error = "Username already taken."; }
    else {
        mysqli_query($conn, "INSERT INTO users (fullName, username, password, course, year, role, status, achievements, grade) VALUES ('$fn', '$un', '$ps', '$cs', '$yr', 'student', 'pending', 'None', 0)");
        $message = "Registration sent! Contact your Program Head for approval.";
    }
}

if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit; }

if (isset($_POST['approve_enrollment'])) {
    $id = intval($_POST['user_id']); $st = $_POST['approve_enrollment'];
    mysqli_query($conn, "UPDATE users SET status = '$st' WHERE id = $id");
}
if (isset($_POST['update_data'])) {
    $id = intval($_POST['user_id']); $gr = intval($_POST['new_grade']); $ac = mysqli_real_escape_string($conn, $_POST['new_achieve']);
    mysqli_query($conn, "UPDATE users SET grade = $gr, achievements = '$ac' WHERE id = $id");
}
if (isset($_POST['admin_create_teacher'])) {
    $fn = mysqli_real_escape_string($conn, $_POST['t-name']); $un = mysqli_real_escape_string($conn, $_POST['t-user']);
    $ps = mysqli_real_escape_string($conn, $_POST['t-pass']); $dp = $_POST['t-dept'];
    mysqli_query($conn, "INSERT INTO users (fullName, username, password, role, course, status) VALUES ('$fn', '$un', '$ps', 'teacher', '$dp', 'active')");
    $message = "Teacher account created successfully!";
}

$pending_count = 0;
if(isset($_SESSION['role']) && $_SESSION['role'] !== 'student') {
    $dept = $_SESSION['user']['course'];
    $sql_notif = ($_SESSION['role'] === 'admin') ? "SELECT COUNT(id) as total FROM users WHERE status = 'pending'" : "SELECT COUNT(id) as total FROM users WHERE status = 'pending' AND course = '$dept'";
    $res_notif = mysqli_query($conn, $sql_notif);
    if($res_notif) $pending_count = mysqli_fetch_assoc($res_notif)['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PITA Academic Portal</title>
    <style>
        :root { --blue: #0000ff; --bg: #f4f7fe; --white: #ffffff; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; margin: 0; background: var(--bg); display: flex; overflow-x: hidden; }
        .hidden { display: none; }
        
        .auth-screen { background: var(--blue); width: 100vw; height: 100vh; display: flex; align-items: center; justify-content: center; position: fixed; z-index: 999; }
        .card { background: white; padding: 30px; border-radius: 12px; width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        input, select { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        
        /* DASHBOARD */
        .sidebar { width: 280px; background: white; height: 100vh; position: fixed; border-right: 1px solid #ddd; padding: 25px; box-sizing: border-box; }
        .main { margin-left: 280px; padding: 40px; width: calc(100% - 280px); }
        .glass-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        
        /* UI ELEMENTS */
        .btn-blue { background: var(--blue); color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-weight: bold; width: 100%; margin-top: 10px; }
        .btn-blue:hover { opacity: 0.9; }
        .tab-btn { padding: 12px 20px; border: none; cursor: pointer; background: #e2e8f0; border-radius: 8px 8px 0 0; font-weight: bold; margin-right: 5px; }
        .active-tab { background: white; color: var(--blue); border: 1px solid #ddd; border-bottom: none; }
        .notif-btn { float: right; background: white; border: 1px solid #ddd; padding: 10px 15px; border-radius: 8px; cursor: pointer; position: relative; font-weight: bold; }
        .badge { position: absolute; top: -8px; right: -8px; background: #0000ff; color: white; border-radius: 50%; padding: 2px 7px; font-size: 11px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8fafc; color: #64748b; font-size: 13px; }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['role'])): ?>
    <div class="auth-screen">
        <div class="card">
            <h2 style="text-align:center; color:var(--blue); margin-bottom:20px;">PITA PORTAL</h2>
            
            <?php if($error) echo "<div style='background:#fee2e2; color:#b91c1c; padding:10px; border-radius:6px; margin-bottom:15px; font-size:14px;'>$error</div>"; ?>
            <?php if($message) echo "<div style='background:#dcfce7; color:#15803d; padding:10px; border-radius:6px; margin-bottom:15px; font-size:14px;'>$message</div>"; ?>
            
            <form id="login-form" method="POST">
                <label>Username</label>
                <input type="text" name="login-user" required>
                <label>Password</label>
                <input type="password" name="login-pass" required>
                <button type="submit" name="login" class="btn-blue">SIGN IN</button>
                <p style="text-align:center; font-size:14px;">Are you a student? <a href="#" onclick="toggleAuth()" style="color:var(--blue); font-weight:bold;">Register Here</a></p>
            </form>

            <form id="reg-form" class="hidden" method="POST">
                <div style="display:flex; gap:10px;">
                    <input type="text" name="reg-fn" placeholder="First Name" required>
                    <input type="text" name="reg-ln" placeholder="Last Name" required>
                </div>
                <input type="text" name="reg-username" placeholder="Desired Username" required>
                <select name="reg-course" required>
                    <option value="" disabled selected>Select Your Program</option>
                    <?php foreach($programs as $cat => $subs): ?>
                        <optgroup label="<?php echo $cat; ?>">
                            <?php foreach($subs as $s): ?><option value="<?php echo $s; ?>"><?php echo $s; ?></option><?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <select name="reg-year">
                    <option>1ST YEAR</option><option>2ND YEAR</option><option>3RD YEAR</option><option>4TH YEAR</option>
                </select>
                <input type="password" name="reg-pass" placeholder="Create Password" required>
                <button type="submit" name="register" class="btn-blue">SUBMIT REGISTRATION</button>
                <p style="text-align:center; font-size:14px;"><a href="#" onclick="toggleAuth()" style="color:var(--blue);">Back to Login</a></p>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="sidebar">
        <h2 style="color:var(--blue); border-bottom: 2px solid var(--blue); padding-bottom:10px;">PITA</h2>
        <div style="margin: 20px 0;">
            <p style="margin:0; font-weight:bold; color:#1e293b;"><?php echo $_SESSION['user']['fullName']; ?></p>
            <p style="margin:0; font-size:12px; color:#64748b; text-transform:uppercase;"><?php echo $_SESSION['role']; ?></p>
            <p style="margin:5px 0; font-size:11px; color:var(--blue);"><i><?php echo $_SESSION['user']['course']; ?></i></p>
        </div>
        <hr style="border:0; border-top:1px solid #eee;">
        <a href="?logout=1" style="text-decoration:none;"><button class="btn-blue" style="background:#f1f5f9; color:#475569; margin-top:20px;">Sign Out</button></a>
    </div>

    <div class="main">
        <?php if($_SESSION['role'] !== 'student'): ?>
            <button class="notif-btn" onclick="switchTab('pending-list')">
                Verification Requests <?php if($pending_count > 0) echo "<span class='badge'>$pending_count</span>"; ?>
            </button>
            <div style="margin-top:60px; display:flex;">
                <div class="tab-btn active-tab" id="btn-students" onclick="switchTab('students')">Enrolled Students</div>
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <div class="tab-btn" id="btn-faculty" onclick="switchTab('faculty')">Faculty Directory</div>
                    <div class="tab-btn" id="btn-add" onclick="switchTab('add-teacher')">+ New Teacher</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <h2 style="color:#1e293b;">Student Performance Dashboard</h2>
        <?php endif; ?>

        <div id="students" class="glass-card <?php echo ($_SESSION['role'] === 'student' ? 'hidden' : ''); ?>">
            <h3>Manage Student Grades</h3>
            <table>
                <thead><tr><th>Student Name</th><th>Year</th><th>Grade (%)</th><th>Achievements</th><th>Action</th></tr></thead>
                <tbody>
                <?php 
                $my_dept = $_SESSION['user']['course'];
                $query = ($_SESSION['role'] === 'admin') ? "SELECT * FROM users WHERE role='student' AND status='active'" : "SELECT * FROM users WHERE role='student' AND status='active' AND course='$my_dept'";
                $res_s = mysqli_query($conn, $query);
                while($row = mysqli_fetch_assoc($res_s)): ?>
                <tr>
                    <td><strong><?php echo $row['fullName']; ?></strong></td>
                    <td><?php echo $row['year']; ?></td>
                    <form method="POST">
                        <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                        <td><input type="number" name="new_grade" value="<?php echo $row['grade']; ?>" style="width:70px; margin:0;"></td>
                        <td><input type="text" name="new_achieve" value="<?php echo $row['achievements']; ?>" style="margin:0;"></td>
                        <td><button name="update_data" class="btn-blue" style="width:auto; padding:5px 15px; margin:0;">Update</button></td>
                    </form>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if($_SESSION['role'] === 'student'): ?>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                <div class="glass-card" style="text-align:center;">
                    <p style="color:#64748b; margin-bottom:0;">General Weighted Average</p>
                    <h1 style="font-size:64px; color:var(--blue); margin:10px 0;"><?php echo $_SESSION['user']['grade']; ?>%</h1>
                </div>
                <div class="glass-card" style="text-align:center;">
                    <p style="color:#64748b; margin-bottom:0;">Special Recognition</p>
                    <h2 style="color:#1e293b; margin-top:30px;">🏆 <?php echo $_SESSION['user']['achievements']; ?></h2>
                </div>
            </div>
            <div class="glass-card">
                <h3>Enrollment Details</h3>
                <p><strong>Status:</strong> <span style="color:green;">Verified & Active</span></p>
                <p><strong>Program:</strong> <?php echo $_SESSION['user']['course']; ?></p>
                <p><strong>Year Level:</strong> <?php echo $_SESSION['user']['year']; ?></p>
            </div>
        <?php endif; ?>

        <div id="pending-list" class="glass-card hidden">
            <h3>Pending Verification Requests</h3>
            <p><small>Only students from your department are shown below.</small></p>
            <table>
                <thead><tr><th>Name</th><th>Program</th><th>Year</th><th>Action</th></tr></thead>
                <?php 
                $sql_p = ($_SESSION['role'] === 'admin') ? "SELECT * FROM users WHERE status='pending'" : "SELECT * FROM users WHERE status='pending' AND course='$my_dept'";
                $res_p = mysqli_query($conn, $sql_p);
                while($p = mysqli_fetch_assoc($res_p)): ?>
                <tr>
                    <td><?php echo $p['fullName']; ?></td>
                    <td><?php echo $p['course']; ?></td>
                    <td><?php echo $p['year']; ?></td>
                    <td>
                        <form method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="user_id" value="<?php echo $p['id']; ?>">
                            <button name="approve_enrollment" value="active" style="color:white; background:green; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;">Accept</button>
                            <button name="approve_enrollment" value="declined" style="color:white; background:red; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;">Decline</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <?php if($_SESSION['role'] === 'admin'): ?>
            <!-- ADMIN TABS -->
            <div id="faculty" class="glass-card hidden">
                <h3>Faculty Directory</h3>
                <table>
                    <thead><tr><th>Name</th><th>Assigned Department</th></tr></thead>
                    <?php $resf = mysqli_query($conn, "SELECT * FROM users WHERE role='teacher'");
                    while($f = mysqli_fetch_assoc($resf)) echo "<tr><td><strong>".$f['fullName']."</strong></td><td>".$f['course']."</td></tr>"; ?>
                </table>
            </div>
            <div id="add-teacher" class="glass-card hidden">
                <h3>Onboard New Faculty</h3>
                <form method="POST" style="max-width:500px;">
                    <input type="text" name="t-name" placeholder="Full Name" required>
                    <input type="text" name="t-user" placeholder="Create Username" required>
                    <select name="t-dept">
                        <?php foreach($programs as $cat => $subs): ?>
                            <?php foreach($subs as $s): ?><option><?php echo $s; ?></option><?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                    <input type="password" name="t-pass" placeholder="Create Password" required>
                    <button name="admin_create_teacher" class="btn-blue">Create Teacher Account</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
    function toggleAuth() {
        document.getElementById('login-form').classList.toggle('hidden');
        document.getElementById('reg-form').classList.toggle('hidden');
    }

    function switchTab(id) {
        // Hide all tabs
        const tabs = ['students', 'faculty', 'pending-list', 'add-teacher'];
        tabs.forEach(t => {
            const el = document.getElementById(t);
            if(el) el.classList.add('hidden');
            
            const btn = document.getElementById('btn-' + t);
            if(btn) btn.classList.remove('active-tab');
        });
        
        document.getElementById(id).classList.remove('hidden');
        const activeBtn = document.getElementById('btn-' + id);
        if(activeBtn) activeBtn.classList.add('active-tab');
    }
</script>
</body>
</html>
