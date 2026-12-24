
<?php
require_once 'connect.php';
require_once 'auth_check.php';


$errors = [];

$title = '';
$description = '';
$image = '';
$altText = '';
$level = '';
$lengthWeeks = '';
$subjectID = '';

$subjects = $pdo->query(
    "SELECT * FROM Subjects"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {

        $file = $_FILES['image'];

        // Check file size (maximum 2 MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image must be smaller than 2 MB.";
        } else {

            // Check actual file type
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!array_key_exists($mime, $allowedTypes)) {
                $errors[] = "Only JPG, PNG and WEBP images are allowed.";
            } else {

                // Generate a unique filename
                $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];

                // Create images folder if it doesn't exist
                $uploadDir = __DIR__ . '/images/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // Move uploaded image
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    $image = 'images/' . $filename;
                } else {
                    $errors[] = "Image upload failed.";
                }
            }
        }

    } else {
        $errors[] = "Please select an image.";
    }
    $altText = trim($_POST['altText'] ?? '');
    $level = $_POST['level'] ?? '';
    $lengthWeeks = $_POST['lengthWeeks'] ?? '';
    $subjectID = $_POST['subjectID'] ?? '';

    if ($title === '') {
        $errors[] = "Title is required.";
    }

    if ($description === '') {
        $errors[] = "Description is required.";
    }

    if ($image === '' || $altText === '') {
        $errors[] = "Image and Alt Text are required.";
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'])) {
        $errors[] = "Select a valid level.";
    }

    if (filter_var($lengthWeeks, FILTER_VALIDATE_INT) === false
        || $lengthWeeks < 1) {
        $errors[] = "Enter a valid number of weeks.";
    }

    $validSubjects = array_column($subjects, 'SubjectID');

    if (!in_array($subjectID, array_map('strval', $validSubjects))) {
        $errors[] = "Select a valid subject.";
    }

    if (!$errors) {

        $stmt = $pdo->prepare(
            "INSERT INTO Courses
            (SubjectID, Title, Description, Image, AltText, Level, LengthWeeks)
            VALUES
            (:subjectID, :title, :description, :image, :altText, :level, :weeks)"
        );

        $stmt->execute([
            'subjectID' => $subjectID,
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'altText' => $altText,
            'level' => $level,
            'weeks' => $lengthWeeks
        ]);

        header('Location: index.php');
        exit;
    }
}
?>

<h2>Add New Course</h2>

<?php foreach ($errors as $error): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endforeach; ?>

<form method="POST" enctype="multipart/form-data">

    <label>Title</label>
    <input type="text" name="title"
        value="<?= htmlspecialchars($title) ?>"><br><br>

    <label>Description</label>
    <textarea name="description"><?= htmlspecialchars($description) ?></textarea><br><br>

    <label>Subject</label>
    <select name="subjectID">
        <option value="">Select Subject</option>
        <?php foreach ($subjects as $subject): ?>
            <option value="<?= $subject['SubjectID'] ?>"
                <?= $subjectID == $subject['SubjectID'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($subject['SubjectName']) ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Course Image</label>
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
    <br><br>

    <label>Alt Text</label>
    <input type="text" name="altText"
        value="<?= htmlspecialchars($altText) ?>"><br><br>

    <label>Level</label>
    <select name="level">
        <option value="">Select Level</option>
        <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $option): ?>
            <option value="<?= $option ?>"
                <?= $level === $option ? 'selected' : '' ?>>
                <?= $option ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Length (Weeks)</label>
    <input type="number" name="lengthWeeks"
        value="<?= htmlspecialchars($lengthWeeks) ?>"><br><br>

    <button type="submit">Add Course</button>

    <a href="index.php">Cancel</a>

</form>
