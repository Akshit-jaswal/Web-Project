<?php
include "db_connect.php";

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $mobile     = trim($_POST['mobile']);
    $dob        = $_POST['dob'];
    $gender     = $_POST['gender'];
    $password   = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $name = $first_name . " " . $last_name;

    /* VALIDATION */
    if(empty($first_name)) $errors['first_name'] = "First name is required!";
    if(empty($last_name)) $errors['last_name'] = "Last name is required!";
    if(empty($email)) $errors['email'] = "Email is required!";
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Invalid email!";
    if(empty($mobile)) $errors['mobile'] = "Mobile required!";
    elseif(!preg_match('/^[0-9]{10,15}$/', $mobile)) $errors['mobile'] = "Invalid mobile!";
    if(empty($dob)) $errors['dob'] = "DOB required!";
    if(empty($gender)) $errors['gender'] = "Gender required!";
    
    // --- SERVER SIDE PASSWORD VALIDATION ---
    $num_matches = preg_match_all('/[0-9]/', $password);
    if(empty($password)) {
        $errors['password'] = "Password required!";
    } elseif(strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password) || $num_matches < 3) {
        $errors['password'] = "Password does not meet security requirements!";
    }

    if($password !== $confirm_password)
        $errors['confirm_password'] = "Passwords do not match!";

    /* DUPLICATE EMAIL */
    if(!isset($errors['email'])){
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $stmt->store_result();
        if($stmt->num_rows>0){
            $errors['email']="Email already registered!";
        }
        $stmt->close();
    }

    /* INSERT */
    if(empty($errors)){
        $hash = password_hash($password,PASSWORD_DEFAULT);

        $stmt=$conn->prepare(
        "INSERT INTO users(email,name,password,mobile,dob,gender)
         VALUES(?,?,?,?,?,?)");

        $stmt->bind_param("ssssss",
            $email,$name,$hash,$mobile,$dob,$gender);

        if($stmt->execute()){
            header("Location: login.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient Registration | Healthcare Portal</title>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --accent: #2563eb;
    --accent-hover: #1d4ed8;
    --text-dark: #0f172a;
    --glass-white: rgba(255, 255, 255, 0.82);
    --glass-blue: rgba(15, 23, 42, 0.88);
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
    -webkit-font-smoothing: antialiased;
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 30px 20px;
    
    background: 
        radial-gradient(circle at 10% 10%, rgba(37, 99, 235, 0.15), transparent),
        linear-gradient(rgba(15, 23, 42, 0.65), rgba(15, 23, 42, 0.65)),
        url('https://images.unsplash.com/photo-1516549655169-df83a0774514?q=80&w=2000&auto=format&fit=crop') 
        center center/cover no-repeat fixed;
}

.container {
    width: 100%;
    max-width: 1050px;
    background: var(--glass-white);
    backdrop-filter: blur(25px);
    -webkit-backdrop-filter: blur(25px);
    display: grid;
    grid-template-columns: 360px 1fr;
    border-radius: 32px;
    border: 1px solid rgba(255, 255, 255, 0.5);
    overflow: hidden;
    box-shadow: 0 40px 100px rgba(0, 0, 0, 0.35);
}

.left-panel {
    background: var(--glass-blue);
    color: white;
    padding: 60px 40px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    justify-content: center;
    position: relative;
}

.dr-avatar {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: url('https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?q=80&w=500&auto=format&fit=crop') center center/cover;
    border: 6px solid rgba(255, 255, 255, 0.15);
    margin-bottom: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.left-panel h1 {
    font-size: 32px;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 15px;
    letter-spacing: -1.5px;
}

.left-panel p {
    font-size: 14px;
    opacity: 0.8;
    line-height: 1.6;
}

.right-panel {
    padding: 50px 65px;
}

.right-panel h2 {
    color: var(--text-dark);
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 35px;
    letter-spacing: -0.5px;
}

form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px 30px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

label {
    font-size: 11px;
    font-weight: 800;
    color: var(--text-dark);
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.8px;
}

input, select {
    padding: 13px 18px;
    border-radius: 12px;
    border: 1px solid rgba(0, 0, 0, 0.08);
    background: rgba(255, 255, 255, 0.6);
    font-size: 14px;
    transition: all 0.3s ease;
    outline: none;
}

input:focus, select:focus {
    border-color: var(--accent);
    background: #fff;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
}

.inline-row {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: 1fr 1fr 1.2fr;
    gap: 25px;
}

/* PASSWORD TRACKER STYLE */
.pass-tracker {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
    margin-top: 10px;
}
.req-item {
    font-size: 10px;
    font-weight: 700;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: 0.3s;
}
.req-item.valid { color: #10b981; }

.actions {
    grid-column: 1 / -1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 30px;
    padding-top: 25px;
    border-top: 1px solid rgba(0,0,0,0.06);
}

.links a {
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    margin-right: 20px;
    transition: 0.2s;
}

.links a:hover {
    color: var(--accent);
}

button {
    background: var(--accent);
    color: white;
    border: none;
    padding: 15px 45px;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    text-transform: uppercase;
    box-shadow: 0 10px 25px rgba(37, 99, 235, 0.25);
}

button:hover {
    background: var(--accent-hover);
    transform: translateY(-2px);
    box-shadow: 0 15px 30px rgba(37, 99, 235, 0.35);
}

.error-msg {
    color: #ef4444;
    font-size: 10px;
    font-weight: 700;
    margin-top: 5px;
}

@media (max-width: 900px) {
    .container { grid-template-columns: 1fr; }
    .inline-row { grid-template-columns: 1fr; }
    form { grid-template-columns: 1fr; }
    .pass-tracker { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<div class="container">
    <div class="left-panel">
        <div class="dr-avatar"></div>
        <h1>World-Class<br>Patient Care</h1>
        <p>Access your private medical records and connect with specialists securely across our global network.</p>
    </div>

    <div class="right-panel">
        <h2>Register Account</h2>
        <form method="POST">
            <div class="form-group">
                <label>First Name</label>
                <input type="text" name="first_name" value="<?php echo $first_name ?? ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Last Name</label>
                <input type="text" name="last_name" value="<?php echo $last_name ?? ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" value="<?php echo $email ?? ''; ?>" required>
                <?php if(isset($errors['email'])) echo "<span class='error-msg'>".$errors['email']."</span>"; ?>
            </div>
            <div class="form-group">
                <label>Mobile Number</label>
                <input type="tel" name="mobile" value="<?php echo $mobile ?? ''; ?>" required>
            </div>

            <div class="inline-row">
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" value="<?php echo $dob ?? ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Age</label>
                    <input type="number" name="age" min="0">
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">Select</option>
                        <option <?php echo (isset($gender) && $gender=='Male')?'selected':''; ?>>Male</option>
                        <option <?php echo (isset($gender) && $gender=='Female')?'selected':''; ?>>Female</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="grid-column: 1 / -1;">
                <label>New Password</label>
                <input type="password" name="password" id="mainPass" required>
                <div class="pass-tracker">
                    <div class="req-item" id="req-len">○ Min 8 Characters</div>
                    <div class="req-item" id="req-cap">○ 1 Capital Letter</div>
                    <div class="req-item" id="req-spec">○ 1 Special Character</div>
                    <div class="req-item" id="req-num">○ 3 Numbers</div>
                </div>
                <?php if(isset($errors['password'])) echo "<span class='error-msg'>".$errors['password']."</span>"; ?>
            </div>

            <div class="form-group" style="grid-column: 1 / -1;">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
                <?php if(isset($errors['confirm_password'])) echo "<span class='error-msg'>".$errors['confirm_password']."</span>"; ?>
            </div>

            <div class="actions">
                <div class="links">
                    <a href="login.php">Log In</a>
                    <a href="admin_login.php">Admin Portal</a>
                </div>
                <button type="submit">Complete Registration</button>
            </div>
        </form>
    </div>
</div>

<script>
    const passInput = document.getElementById('mainPass');
    const rLen = document.getElementById('req-len');
    const rCap = document.getElementById('req-cap');
    const rSpec = document.getElementById('req-spec');
    const rNum = document.getElementById('req-num');

    passInput.addEventListener('input', function() {
        const val = this.value;

        // Length Check
        if(val.length >= 8) { rLen.classList.add('valid'); rLen.innerHTML = '✓ Min 8 Characters'; }
        else { rLen.classList.remove('valid'); rLen.innerHTML = '○ Min 8 Characters'; }

        // Capital Check
        if(/[A-Z]/.test(val)) { rCap.classList.add('valid'); rCap.innerHTML = '✓ 1 Capital Letter'; }
        else { rCap.classList.remove('valid'); rCap.innerHTML = '○ 1 Capital Letter'; }

        // Special Check
        if(/[^A-Za-z0-9]/.test(val)) { rSpec.classList.add('valid'); rSpec.innerHTML = '✓ 1 Special Character'; }
        else { rSpec.classList.remove('valid'); rSpec.innerHTML = '○ 1 Special Character'; }

        // 3 Numbers Check
        const numbers = val.match(/\d/g);
        if(numbers && numbers.length >= 3) { rNum.classList.add('valid'); rNum.innerHTML = '✓ 3 Numbers'; }
        else { rNum.classList.remove('valid'); rNum.innerHTML = '○ 3 Numbers'; }
    });
</script>

</body>
</html>