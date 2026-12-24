
<?php
require_once 'session_config.php';
require_once 'connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Please fill in all fields.';

    } else {

        // Check if username already exists
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = ?'
        );

        $stmt->execute([$username]);

        if ($stmt->fetch()) {

            $error = 'That username is already taken.';

        } else {

            // Hash the password before saving
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (username, password) VALUES (?, ?)'
            );

            $stmt->execute([$username, $hash]);

            header('Location: login.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | SP Learning Platform</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a class="logo" href="index.php">SP Learning Platform</a>

    <nav>
        <ul class="nav-bar">
            <li class="nav-item"><a href="index.php">Home</a></li>
            <li class="nav-item"><a href="index.php#courses">Courses</a></li>
            <li class="nav-item"><a href="index.php#videos">Videos</a></li>
            <li class="nav-item"><a href="index.php#audio">Audio</a></li>
            <li class="nav-item"><a href="index.php#resources">Resources</a></li>
            <li class="nav-item"><a href="index.php#contact">Contact</a></li>
        </ul>
    </nav>
</header>

<div class="layout">
    <main>

        <section>
            <h2>Create an Account</h2>

            <p>Register to use the SP Learning Platform.</p>

            <?php if ($error): ?>
                <p style="color:red;">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form method="post">

                <input
                    type="text"
                    name="username"
                    placeholder="Username"
                    required
                >

                <br><br>

                <input
                    type="password"
                    name="password"
                    placeholder="Password"
                    required
                >

                <br><br>

                <button type="submit">Register</button>

            </form>

            <p>Already have an account?
                <a href="login.php">Login here</a>.
            </p>

        </section>

    </main>
</div>

<footer id="contact">
    <div>
        <h3>SP Learning Platform</h3>
        <p>Free learning resources for students.</p>
    </div>

    <div>
        <h3>Contact</h3>
        <p>Herald College Kathmandu</p>
        <p>learningplatform@gmail.com</p>
    </div>

    <div>
        <h3>Explore</h3>
        <ul>
            <li><a href="index.php#courses">Courses</a></li>
            <li><a href="index.php#resources">Resources</a></li>
            <li><a href="index.php#videos">Videos</a></li>
        </ul>
    </div>

    <p class="copyright">2026 SP Learning Platform.</p>
</footer>

</body>
</html>
