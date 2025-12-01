<?php
session_start();

$error = null;
$success = null;

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register</title>
    <link rel="stylesheet" href="../static/css/styles.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet" />
</head>
<body>
    <div class="container">
        <div class="left-panel">
            <p>Picture of Energy/Electric</p>
        </div>
        <div class="right-panel">
            <h2>Create Your Account</h2>
            
            <!-- Error Messages -->
            <?php if ($error): ?>
                <div class="error-message">
                    <?php 
                        if ($error === 'emptyfields') {
                            echo 'Please fill in all fields.';
                        } elseif ($error === 'invalidemail') {
                            echo 'Please enter a valid email address.';
                        } elseif ($error === 'userexists') {
                            echo 'Email or username already exists.';
                        } elseif ($error === 'passwordweak') {
                            echo 'Password must be at least 8 characters.';
                        } elseif ($error === 'dberror') {
                            echo 'Database error. Please try again.';
                        } elseif ($error === 'passwordmismatch') {
                            echo 'Passwords do not match.';
                        }
                    ?>
                </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if ($success === 'registered'): ?>
                <div class="success-message">
                    Registration successful! <a href="index.php">Login here</a>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form action="../php/register.php" method="POST" id="registerForm">
                <label for="userEmail">Email*</label>
                <input type="email" id="userEmail" name="userEmail" required placeholder="your@email.com" />
                
                <label for="username">Username*</label>
                <input type="text" id="username" name="username" required placeholder="Choose a username" />
                
                <label for="userPassw">Password*</label>
                <input type="text" id="userPassw" required placeholder="At least 8 characters" autocomplete="off" />

                <label for="confirmPassw">Confirm Password*</label>
                <input type="text" id="confirmPassw" required placeholder="Retype your password" autocomplete="off" />

                <button type="submit">Create Account</button>
            </form>

            <p class="extra-links">Already have an account? <a href="index.php">Sign in</a></p>
        </div>
    </div>

<script>
    // Delayed masking function for input elements
    function setupDelayedMasking(inputElement) {
        let actualValue = '';

        inputElement.addEventListener('input', function () {
            const val = inputElement.value;
            const lastChar = val[val.length - 1] || '';

            if (val.length < actualValue.length) {
                
                actualValue = actualValue.slice(0, val.length);
            } else if (val.length > actualValue.length) {
                
                actualValue += lastChar;
            } else {
                
            }

            // Display dots except last char visible
            if (actualValue.length > 1) {
                inputElement.value = '•'.repeat(actualValue.length - 1) + actualValue.slice(-1);
            } else {
                inputElement.value = actualValue;
            }

            // Set cursor at end
            inputElement.setSelectionRange(inputElement.value.length, inputElement.value.length);
        });

        return {
            getActualValue: () => actualValue
        };
    }

    const form = document.getElementById('registerForm');
    const pwdInput = document.getElementById('userPassw');
    const confirmInput = document.getElementById('confirmPassw');

    // Setup delayed masking on both password inputs
    const pwdMask = setupDelayedMasking(pwdInput);
    const confirmMask = setupDelayedMasking(confirmInput);

    // On submit, add hidden fields with actual password values
    form.addEventListener('submit', function (e) {
        
        const oldPwdInput = form.querySelector('input[name="userPassw"]');
        if (oldPwdInput) form.removeChild(oldPwdInput);
        const oldConfirmInput = form.querySelector('input[name="confirmPassw"]');
        if (oldConfirmInput) form.removeChild(oldConfirmInput);

        // Create hidden input for password
        const hiddenPwd = document.createElement('input');
        hiddenPwd.type = 'hidden';
        hiddenPwd.name = 'userPassw';
        hiddenPwd.value = pwdMask.getActualValue();
        form.appendChild(hiddenPwd);

        // Create hidden input for confirm password
        const hiddenConfirm = document.createElement('input');
        hiddenConfirm.type = 'hidden';
        hiddenConfirm.name = 'confirmPassw';
        hiddenConfirm.value = confirmMask.getActualValue();
        form.appendChild(hiddenConfirm);
    });
</script>

</body>
</html>
