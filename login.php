<?php
session_start();
require 'db.php';

$popup = "";
$popup_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $admno = trim($_POST['admno']);
    $password = $_POST['password'];

    if (empty($admno) || empty($password)) {
       $popup = "Invalid admno or password.";
$popup_type = "error";
    } else {

        // FIXED: use adm_no (NOT email)
        $stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE adm_no = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $admno);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {

            // SESSION (consistent naming)
            $_SESSION['name'] = $user['username'];
            $_SESSION['admno'] = $user['adm_no'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];   

            // ROLE REDIRECT
            if ($user['role'] === 'admin') {
                header("Location: admin-dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();

        } else {
            $popup = "Invalid admno or password.";
$popup_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Login</title>

<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!-- ⭐ SWEETALERT2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="script.js" defer></script>
<style>
#pill-alert {
    position: fixed;
    top: 24px;
    right: 24px;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 100px;
    font-size: 13px;
    font-weight: 600;
    box-shadow: 0 4px 20px rgba(0,0,0,0.13);
    opacity: 0;
    transform: translateY(-12px) scale(0.97);
    transition: 0.3s ease;
}

#pill-alert.show {
    opacity: 1;
    transform: translateY(0) scale(1);
}

#pill-alert.error {
    background: #fcebeb;
    color: #7a1f1f;
}

#pill-alert.success {
    background: #fff;
    color: #07f527;
}
.input-group {
    position: relative;
}
.field-error-msg {
    display: none;
    font-size: 11.5px;
    color: #a32d2d;
    margin-top: 4px;
    margin-bottom: 2px;
    padding-left: 2px;
    font-weight: 500;
    animation: errSlide 0.2s ease;
}
@keyframes errSlide {
    from { opacity: 0; transform: translateY(-4px); }
    to   { opacity: 1; transform: translateY(0); }
}
.field-error-msg.visible {
    display: flex;
    align-items: center;
    gap: 5px;
}
.field-error-msg::before {
    content: '';
    display: inline-block;
    width: 14px;
    height: 14px;
    background: none;
    border-radius: 50%;
    color: #a32d2d;
    font-size: 9px;
    font-weight: 700;
    text-align: center;
    line-height: 14px;
    flex-shrink: 0;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 14 14'%3E%3Ccircle cx='7' cy='7' r='7' fill='%23E24B4A'/%3E%3Ctext x='7' y='10.5' text-anchor='middle' fill='white' font-size='9' font-weight='700' font-family='sans-serif'%3E!%3C/text%3E%3C/svg%3E");
    background-size: cover;
    background-repeat: no-repeat;
}
.input-group input.input-invalid {
    border-color: #E24B4A !important;
    box-shadow:  0 0 0 1px rgba(226,75,74,0.12);
    outline: none;
}
.input-group input.input-valid {
    border-color: #1e4dbf !important;
    box-shadow:  0 0 0 1px rgba(29,158,117,0.10);;
    outline: none;
}
</style>
</head>

<body>

<div id="pill-alert" class="<?php echo $popup_type; ?>" role="alert">
    <span class="pill-icon"><?php echo $popup_type === 'success' ? '✓' : '!'; ?></span>
    <span id="pill-text"><?php echo htmlspecialchars($popup); ?></span>
    <button class="pill-close" onclick="closePill()" aria-label="Close">✕</button>
</div>

<div class="logo">
    <img src="images/logo.png" alt="NIBS Logo">
</div>

<div class="container">
<form class="auth-form" method="POST">

<h2>Login</h2>

<div class="input-group">
<i class="fa fa-user"></i>
<input type="text" name="admno" minlength="5" required>
<label>adm.no</label>
</div>
<div class="field-error-msg" id="err-admno">Enter a valid admno</div>

<div class="input-group">
<i class="fa fa-lock"></i>
<input type="password" name="password" minlength="5" required>
<label>password</label>
</div>
<div class="field-error-msg" id="err-password">incorrect password</div>

<button type="submit" name="submit">Login</button>

<div class="link">
    <a href="forget.html" class="forgot-link">Forgot Password?</a>
</div>

<div class="link">
    Don't have an account? <a href="register.php">Register</a>
</div>

</form>
</div>

<!-- ⭐ POPUP TRIGGER -->
 <script>
// FIELD ORDER
const fields = ['admno', 'password'];

// VALIDATORS
const validators = {
    'admno': v => /^[A-Za-z0-9]+$/.test(v.trim()) && v.trim().length > 0,
    'password': v => v.length >= 5
};

// ERROR DISPLAY
function showError(input) {
    input.style.borderColor = "#E24B4A";
}

function clearError(input) {
    input.style.borderColor = "#1e4dbf";
}

// VALIDATION EVENTS
fields.forEach((name, idx) => {
    const input = document.querySelector(`input[name="${name}"]`);

    input.addEventListener('input', () => {
        if (validators[name](input.value)) {
            clearError(input);
        }
    });

    input.addEventListener('blur', () => {
        if (!validators[name](input.value)) {
            showError(input);
        }
    });

    // Block next field
    if (idx < fields.length - 1) {
        const next = document.querySelector(`input[name="${fields[idx+1]}"]`);

        next.addEventListener('focus', (e) => {
            if (!validators[name](input.value)) {
                e.preventDefault();
                input.focus();
                showError(input);
            }
        });
    }
});

// FINAL SUBMIT CHECK
document.querySelector("form").addEventListener("submit", function(e) {

    let admnoInput = document.querySelector("input[name='admno']");
    let passwordInput = document.querySelector("input[name='password']");

    let valid = true;

    if (!validators['admno'](admnoInput.value)) {
        valid = false;
        showError(admnoInput);
    }

    if (!validators['password'](passwordInput.value)) {
        valid = false;
        showError(passwordInput);
    }

    if (!valid) {
        e.preventDefault();
    }
});
</script>
<?php if (!empty($error)): ?>
<script>
const pill = document.getElementById('pill-alert');
document.getElementById('pill-text').innerText = "<?php echo $error; ?>";
pill.classList.add('error','show');

setTimeout(() => {
    pill.classList.remove('show');
}, 4000);
</script>
<?php endif; ?>
</body>
</html>