<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';

$popup = "";
$popup_type = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $admno = trim($_POST['admno']);
    $raw_password = $_POST['password'];

   if (!preg_match("/^[A-Za-z]{2,}(?:\s[A-Za-z]{2,})+$/", $name)) {

    $popup = "Enter a valid full name";
    $popup_type = "error";

} elseif (!preg_match("/^[A-Za-z0-9]+$/", $admno)) {

    $popup = "Enter a valid adm.no.";
    $popup_type = "error";

} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $popup = "Enter a valid email address.";
    $popup_type = "error";

} elseif (strlen($raw_password) < 5) {

    $popup = "Password must be at least 5 characters.";
    $popup_type = "error";

} else {

        // CHECK EXISTING USER
        $check = mysqli_query($conn, "SELECT * FROM students WHERE adm_no='$admno'");

        if (mysqli_num_rows($check) > 0) {

            $popup = "Admission number already exists.";
            $popup_type = "error";

        } else {

            $password = password_hash($raw_password, PASSWORD_DEFAULT);

            // INSERT USER
           $sql = "INSERT INTO students (adm_no, username, email, password, role)
        VALUES ('$admno', '$name', '$email', '$password', 'student')";

            if (mysqli_query($conn, $sql)) {

                $popup = "Registered successfully!";
                $popup_type = "success";

            } else {

                $popup = "Database error: " . mysqli_error($conn);
                $popup_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Register</title>

<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<script src="script.js" defer></script>

<style>
/* ── Pill / badge alert ── */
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
    font-family: inherit;
    border: 1.5px solid transparent;
    box-shadow:none;
    opacity: 0;
    transform: translateY(-12px) scale(0.97);
    transition: opacity 0.3s ease, transform 0.3s ease;
    pointer-events: none;
    max-width: 320px;
    letter-spacing: 0.01em;
}
#pill-alert.show {
    opacity: 1;
    transform: translateY(0) scale(1);
    pointer-events: auto;
}
#pill-alert.success {
    background: none;
    color: #19ad2d;
    border-color: none;
}
#pill-alert.error {
    background: none;
    color: #a32d2d;
    border-color: none;
}
#pill-alert .pill-icon {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    flex-shrink: 0;
    font-weight: 700;
}
#pill-alert.success .pill-icon {
    background: none;
    color: #19ad2d;
}
#pill-alert.error .pill-icon {
    background: none;
    color: #a32d2d;
}

/* ── Inline field errors ── */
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

<!-- ── Pill / badge alert ── -->
<div id="pill-alert" class="<?php echo $popup_type; ?>" role="alert">
    <span class="pill-icon"><?php echo $popup_type === 'success' ? '✓' : '!'; ?></span>
    <span id="pill-text"><?php echo htmlspecialchars($popup); ?></span>
</div>

<div class="logo">
    <img src="images/logo.png" alt="NIBS Logo">
</div>

<div class="container">
<form class="auth-form" method="POST" id="registerForm" novalidate>

<h2>Create Account</h2>

<!-- Name -->
<div class="input-group">
    <i class="fa fa-user"></i>
    <input type="text" name="name" id="inp-name" required autocomplete="off"
           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
    <label>Name</label>
</div>
<div class="field-error-msg" id="err-name">enter name</div>

<!-- Email -->
<div class="input-group">
    <i class="fa fa-envelope"></i>
    <input type="email" name="email" id="inp-email" required autocomplete="off"
           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
    <label>Email</label>
</div>
<div class="field-error-msg" id="err-email">Enter a valid email address.</div>

<!-- Admission Number -->
<div class="input-group">
    <i class="fa fa-id-card"></i>
    <input type="text" name="admno" id="inp-admno" required autocomplete="off"
           value="<?php echo isset($_POST['admno']) ? htmlspecialchars($_POST['admno']) : ''; ?>">
    <label>Adm. No</label>
</div>
<div class="field-error-msg" id="err-admno">invalid admno.</div>

<!-- Password -->
<div class="input-group">
    <i class="fa fa-lock"></i>
    <input type="password" name="password" id="inp-password" required autocomplete="new-password">
    <label>Password</label>
</div>
<div class="field-error-msg" id="err-password">Password must be at least 5 characters.</div>

<button type="submit" name="register" a href="login.php">Register</button>

<div class="link">
    Already have an account? <a href="login.php">Login</a>
</div>

</form>
</div>

<script>
// ── Pill alert logic ──
(function () {
    const pill = document.getElementById('pill-alert');
    const text = document.getElementById('pill-text');

    <?php if ($popup !== ""): ?>
    pill.classList.add('show');
    setTimeout(() => closePill(), <?php echo $popup_type === 'success' ? 3000 : 5000; ?>);
    <?php endif; ?>
})();

function closePill() {
    const pill = document.getElementById('pill-alert');
    pill.classList.remove('show');
}

// ── Field order (blocks progression if current field invalid) ──
const fields = ['inp-name', 'inp-email', 'inp-admno', 'inp-password'];

// Validators per field
const validators = {
    'inp-name': v => /^[A-Za-z]{2,}(?:\s[A-Za-z]{2,})+$/.test(v.trim()),
    'inp-email':    v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()),
    'inp-admno':    v => /^[0-9]+$/.test(v.trim()) && v.trim().length > 0,
    'inp-password': v => v.length >= 5,
};

const errorIds = {
    'inp-name':     'err-name',
    'inp-email':    'err-email',
    'inp-admno':    'err-admno',
    'inp-password': 'err-password',
};

function showError(inputId) {
    document.getElementById(inputId).classList.add('input-invalid');
    document.getElementById(inputId).classList.remove('input-valid');
    document.getElementById(errorIds[inputId]).classList.add('visible');
}

function clearError(inputId) {
    document.getElementById(inputId).classList.remove('input-invalid');
    document.getElementById(errorIds[inputId]).classList.remove('visible');
}

function markValid(inputId) {
    document.getElementById(inputId).classList.add('input-valid');
    document.getElementById(inputId).classList.remove('input-invalid');
    document.getElementById(errorIds[inputId]).classList.remove('visible');
}

// Validate on blur — and block focus on next field if previous is invalid
fields.forEach((id, idx) => {
    const input = document.getElementById(id);
    if (!input) return;

    // Real-time: clear error while typing if now valid
    input.addEventListener('input', () => {
        if (validators[id](input.value)) {
            markValid(id);
        } else {
            clearError(id);
        }
    });

    // On blur: validate current field
    input.addEventListener('blur', () => {
        if (input.value === '') return; // don't nag on empty if untouched
        if (validators[id](input.value)) {
            markValid(id);
        } else {
            showError(id);
        }
    });

    // Block focus on next field if current is invalid
    if (idx < fields.length - 1) {
        const nextInput = document.getElementById(fields[idx + 1]);
        if (nextInput) {
            nextInput.addEventListener('focus', (e) => {
                // Check all previous fields
                for (let i = 0; i <= idx; i++) {
                    const prevId = fields[i];
                    const prevInput = document.getElementById(prevId);
                    if (!validators[prevId](prevInput.value)) {
                        e.preventDefault();
                        prevInput.focus();
                        showError(prevId);
                        // tiny shake on the offending field
                        prevInput.style.transform = 'translateX(5px)';
                        setTimeout(() => {
                            prevInput.style.transform = 'translateX(-5px)';
                            setTimeout(() => prevInput.style.transform = '', 80);
                        }, 80);
                        return;
                    }
                }
            });
        }
    }
});

// Final form submit guard
document.getElementById('registerForm').addEventListener('submit', function (e) {
    let firstBad = null;
    fields.forEach(id => {
        const input = document.getElementById(id);
        if (!validators[id](input.value)) {
            showError(id);
            if (!firstBad) firstBad = input;
        }
    });
    if (firstBad) {
        e.preventDefault();
        firstBad.focus();
    }
});
</script>

</body>
</html>