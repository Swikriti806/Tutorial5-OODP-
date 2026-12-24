
<?php
require_once 'session_config.php';
require_once 'connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Find the user
    $stmt = $pdo->prepare(
        'SELECT * FROM users WHERE username = ?'
    );

    $stmt->execute([trim($_POST['username'] ?? '')]);

    $user = $stmt->fetch();

    // Check the password
    if ($user && password_verify(
        $_POST['password'] ?? '',
        $user['password']
    )) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        header('Location: index.php');
        exit;
    }

    $error = 'Incorrect username or password.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SP Learning Platform</title>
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
            <h2>Login</h2>

            <p>Login to your account.</p>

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

                <button type="submit">Login</button>

            </form>

            <p>Don't have an account?
                <a href="register.php">Register here</a>.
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
