
<?php
require_once 'connect.php';

require_once 'auth_check.php';

$id = (int)($_GET['id'] ?? 0);

// Get the existing course
$stmt = $pdo->prepare("SELECT * FROM Courses WHERE CourseID = :id");
$stmt->execute([':id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found.");
}

// Get subjects for dropdown
$subjects = $pdo->query("SELECT * FROM Subjects")->fetchAll();

$errors = [];

// Existing course values
$title = $course['Title'];
$description = $course['Description'];
$image = $course['Image'];
$altText = $course['AltText'];
$level = $course['Level'];
$lengthWeeks = $course['LengthWeeks'];
$subjectID = $course['SubjectID'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get submitted form values
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $altText = trim($_POST['altText'] ?? '');
    $level = $_POST['level'] ?? '';
    $lengthWeeks = $_POST['lengthWeeks'] ?? '';
    $subjectID = $_POST['subjectID'] ?? '';

    // Validate required fields
    if ($title === '') {
        $errors[] = "Title is required.";
    }

    if ($description === '') {
        $errors[] = "Description is required.";
    }

    if ($altText === '') {
        $errors[] = "Alt text is required.";
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'])) {
        $errors[] = "Please select a valid level.";
    }

    if (
        filter_var($lengthWeeks, FILTER_VALIDATE_INT) === false ||
        (int)$lengthWeeks < 1
    ) {
        $errors[] = "Length must be a positive number.";
    }

    // Validate subject ID
    $validSubjects = array_map(
        'strval',
        array_column($subjects, 'SubjectID')
    );

    if (!in_array((string)$subjectID, $validSubjects)) {
        $errors[] = "Please select a valid subject.";
    }

    // Keep the old image unless a new one is uploaded
    $image = $course['Image'];
    $newImagePath = '';

    // Check whether a new image was selected
    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "There was an error uploading the image.";

        } else {

            $file = $_FILES['image'];

            // Check file size (maximum 2 MB)
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = "Image must be smaller than 2 MB.";

            } else {

                // Check actual file type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!array_key_exists($mime, $allowedTypes)) {
                    $errors[] = "Only JPG, PNG and WEBP images are allowed.";
                } else {

                    // Generate unique filename
                    $filename = bin2hex(random_bytes(16))
                        . '.' . $allowedTypes[$mime];

                    // Image upload folder
                    $uploadDir = __DIR__ . '/images/';

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    // Move uploaded image
                    if (move_uploaded_file(
                        $file['tmp_name'],
                        $uploadDir . $filename
                    )) {
                        $image = 'images/' . $filename;
                        $newImagePath = $uploadDir . $filename;

                    } else {
                        $errors[] = "Image upload failed.";
                    }
                }
            }
        }
    }

    // Update database if there are no errors
    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare("
                UPDATE Courses
                SET SubjectID = :subjectID,
                    Title = :title,
                    Description = :description,
                    Image = :image,
                    AltText = :altText,
                    Level = :level,
                    LengthWeeks = :lengthWeeks
                WHERE CourseID = :id
            ");

            $stmt->execute([
                ':subjectID' => $subjectID,
                ':title' => $title,
                ':description' => $description,
                ':image' => $image,
                ':altText' => $altText,
                ':level' => $level,
                ':lengthWeeks' => $lengthWeeks,
                ':id' => $id
            ]);

            // Delete old image after successful update
            if ($image !== $course['Image']) {

                $oldImage = __DIR__ . '/' . $course['Image'];

                if (file_exists($oldImage)) {
                    unlink($oldImage);
                }
            }

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            // Remove newly uploaded image if update fails
            if ($newImagePath !== '' && file_exists($newImagePath)) {
                unlink($newImagePath);
            }

            $errors[] = "Course could not be updated.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course</title>
</head>

<body>

    <h1>Edit Course</h1>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <p style="color: red;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Title</label>
        <input type="text" name="title"
            value="<?= htmlspecialchars($title) ?>" required>
        <br><br>

        <label>Description</label>
        <textarea name="description" required><?= htmlspecialchars($description) ?></textarea>
        <br><br>

        <label>Current Image</label>
        <br>
        <img src="<?= htmlspecialchars($course['Image']) ?>"
            alt="<?= htmlspecialchars($course['AltText']) ?>"
            width="150">
        <br><br>

        <label>Change Course Image</label>
        <input type="file" name="image"
            accept="image/jpeg,image/png,image/webp">
        <br><br>

        <label>Alt Text</label>
        <input type="text" name="altText"
            value="<?= htmlspecialchars($altText) ?>" required>
        <br><br>

        <label>Level</label>
        <select name="level" required>
            <option value="Beginner"
                <?= $level === 'Beginner' ? 'selected' : '' ?>>
                Beginner
            </option>

            <option value="Intermediate"
                <?= $level === 'Intermediate' ? 'selected' : '' ?>>
                Intermediate
            </option>

            <option value="Advanced"
                <?= $level === 'Advanced' ? 'selected' : '' ?>>
                Advanced
            </option>
        </select>
        <br><br>

        <label>Length (Weeks)</label>
        <input type="number" name="lengthWeeks"
            value="<?= htmlspecialchars((string)$lengthWeeks) ?>"
            min="1" required>
        <br><br>

        <label>Subject</label>
        <select name="subjectID" required>

            <?php foreach ($subjects as $subject): ?>

                <option value="<?= $subject['SubjectID'] ?>"
                    <?= (string)$subjectID === (string)$subject['SubjectID'] ? 'selected' : '' ?>>

                    <?= htmlspecialchars($subject['SubjectName']) ?>

                </option>

            <?php endforeach; ?>

        </select>
        <br><br>

        <button type="submit">Update Course</button>

        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
