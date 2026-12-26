<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/helpers.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php#courses');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM Courses WHERE CourseID = ?');
$stmt->execute([$id]);
$course = $stmt->fetch();
if (!$course) {
    http_response_code(404);
    exit('Course not found.');
}

$values = [
    'title' => (string) $course['CourseTitle'],
    'description' => (string) $course['CourseDescription'],
    'image_url' => (string) ($course['CourseImage'] ?? ''),
    'image_alt' => (string) $course['ImageAlt'],
    'category' => (string) $course['CategoryName'],
    'level' => (string) $course['CourseLevel'],
    'duration_weeks' => (string) $course['DurationWeeks'],
    'course_link' => (string) $course['CourseLink'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = course_form_values($_POST);
    $errors = validate_course_values($values);
    $uploadedImage = null;

    if (!$errors) {
        [$uploadedImage, $uploadError] = store_course_image($_FILES['image'] ?? []);
        if ($uploadError !== null) {
            $errors[] = $uploadError;
        }
    }

    if (!$errors) {
        $image = $uploadedImage ?? ($values['image_url'] !== '' ? $values['image_url'] : null);
        $imageAlt = $values['image_alt'] !== '' ? $values['image_alt'] : $values['title'];
        try {
            $stmt = $pdo->prepare(
                'UPDATE Courses
                 SET CourseTitle = ?, CourseDescription = ?, CourseImage = ?, ImageAlt = ?,
                     CategoryName = ?, CourseLevel = ?, DurationWeeks = ?, CourseLink = ?
                 WHERE CourseID = ?'
            );
            $stmt->execute([
                $values['title'],
                $values['description'],
                $image,
                $imageAlt,
                $values['category'],
                $values['level'],
                (int) $values['duration_weeks'],
                $values['course_link'],
                $id,
            ]);
            if ($course['CourseImage'] !== $image) {
                remove_course_image($course['CourseImage']);
            }
            header('Location: index.php#courses');
            exit;
        } catch (PDOException $exception) {
            if ($uploadedImage !== null) {
                remove_course_image($uploadedImage);
            }
            error_log($exception->getMessage());
            $errors[] = 'The course could not be updated. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit a course | EduSphere</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php"><span class="brand-mark">E</span><span>Edu<span class="brand-accent">Sphere</span><small>STUDENT LEARNING HUB</small></span></a>
        <nav class="main-nav" aria-label="Main navigation"><a href="index.php#courses">Courses</a><a href="index.php#resources">Resources</a></nav>
        <a class="header-cta" href="index.php">Back to home <span>↗</span></a>
    </div>
</header>
<main class="container form-page">
    <p class="eyebrow">COURSE MANAGEMENT</p>
    <h1>Edit course</h1>
    <p class="form-intro">Update the course details. Leave the image URL as it is to keep the current image.</p>
    <section class="form-panel">
        <?php if ($errors): ?>
            <ul class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <form class="course-form" method="post" enctype="multipart/form-data">
            <label for="title">Course title</label>
            <input id="title" name="title" type="text" maxlength="150" required value="<?= h($values['title']) ?>">

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" maxlength="2000" required><?= h($values['description']) ?></textarea>

            <div class="form-grid">
                <div><label for="category">Category</label><input id="category" name="category" type="text" maxlength="80" required value="<?= h($values['category']) ?>"></div>
                <div><label for="level">Level</label><select id="level" name="level" required>
                    <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $level): ?>
                        <option value="<?= h($level) ?>"<?= $values['level'] === $level ? ' selected' : '' ?>><?= h($level) ?></option>
                    <?php endforeach; ?>
                </select></div>
                <div><label for="duration_weeks">Duration in weeks</label><input id="duration_weeks" name="duration_weeks" type="number" min="1" max="52" step="1" required value="<?= h($values['duration_weeks']) ?>"></div>
            </div>

            <label for="course_link">Learning link</label>
            <input id="course_link" name="course_link" type="url" maxlength="500" required value="<?= h($values['course_link']) ?>">

            <label for="image_url">Image URL <span>(optional)</span></label>
            <input id="image_url" name="image_url" type="text" maxlength="500" value="<?= h($values['image_url']) ?>" placeholder="https://example.com/image.jpg or an existing upload path">

            <label for="image">Or upload a replacement image <span>(JPG, PNG or WEBP; max 2 MB)</span></label>
            <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

            <label for="image_alt">Image description <span>(optional)</span></label>
            <input id="image_alt" name="image_alt" type="text" maxlength="255" value="<?= h($values['image_alt']) ?>">

            <div class="form-actions"><button class="button button-primary" type="submit">Save changes</button><a class="text-link" href="index.php#courses">Cancel</a></div>
        </form>
    </section>
</main>
</body>
</html>
