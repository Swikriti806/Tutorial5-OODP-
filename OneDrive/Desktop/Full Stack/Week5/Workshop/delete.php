
<?php
require_once 'connect.php';

require_once 'auth_check.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT * FROM Courses WHERE CourseID = :id"
);

$stmt->execute(['id' => $id]);

$course = $stmt->fetch();

if (!$course) {
    exit("Course not found.");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM Courses WHERE CourseID = :id"
        );

        $stmt->execute(['id' => $id]);

        // Delete the uploaded image
        if (!empty($course['Image'])) {

            $imageName = basename($course['Image']);

            $imagePath = __DIR__ . '/images/' . $imageName;

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());
        $error = "Course could not be deleted.";

    }
}
?>

<h2>Delete Course</h2>

<?php if ($error): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<p>
    Are you sure you want to delete
    <strong><?= htmlspecialchars($course['Title']) ?></strong>?
</p>

<form method="post">

    <button type="submit">Yes, Delete</button>

    <a href="index.php">Cancel</a>

</form>
