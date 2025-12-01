<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="../static/css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="left-panel">
            <div class="typing-container">
                <p class="typing-text" id="typing"></p>
                <span class="cursor">|</span>
            </div>
        </div>

        <div class="right-panel">
            <h2>Welcome!</h2>
            
            <!-- Display error messages if any -->
            <?php if (isset($_GET['error'])): ?>
                <div class="error-message">
                    <?php 
                        if ($_GET['error'] === 'emptyfields') {
                            echo 'Please fill in all fields';
                        } elseif ($_GET['error'] === 'invalidcredentials') {
                            echo 'Invalid email or password';
                        }
                    ?>
                </div>
            <?php endif; ?>
            
            <form action="../php/login.php" method="POST">
                <label for="userEmail">Email</label>
                <input type="email" id="userEmail" name="userEmail" required>
                
                <label for="userPassw">Password</label>
                <input type="password" id="userPassw" name="userPassw" required>
                
                <button type="submit">Login</button>
            </form>
            <p class="extra-links">No account? <a href="register.php">Register here</a></p>
            <p class="extra-links admin">You're an <strong>Admin?</strong> <a href="../admin/admin-login.html">Click here</a></p>
        </div>
    </div>

    <script>
        const text = "ENERGY CONSUMPTION PREDICTION SYSTEM";
        const typingElement = document.getElementById('typing');
        const cursor = document.querySelector('.cursor');
        
        let i = 0;
        const typingSpeed = 100; // milliseconds per character
        
        function typeWriter() {
            if (i < text.length) {
                typingElement.innerHTML += text.charAt(i);
                i++;
                setTimeout(typeWriter, typingSpeed);
            } else {
                cursor.style.display = 'none'; // Hide cursor when done
                // Optional: Restart animation after delay
                // setTimeout(resetAnimation, 3000);
            }
        }
        
        // Optional reset function
        function resetAnimation() {
            i = 0;
            typingElement.innerHTML = '';
            cursor.style.display = 'inline-block';
            typeWriter();
        }
        
        // Start animation when page loads
        window.onload = function() {
            setTimeout(typeWriter, 1000); // 1s delay before starting
        };
    </script>

</body>
</html>

