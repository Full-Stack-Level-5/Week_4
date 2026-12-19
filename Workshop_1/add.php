<?php
require __DIR__ . '/connect.php';

$errors = [];
$title = '';
$description = '';
$category_id = '';

$stmt = $pdo->prepare('SELECT category_id, category_level, category_length FROM Category');
$stmt->execute();
$categories = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'];

    // Check the fields are not empty
    if ($title === '') {
        $errors[] = 'Title is required.';
    }
    if ($description === '') {
        $errors[] = 'Description is required.';
    }
    if ($category_id === '') {
        $errors[] = 'Please choose a category.';
    }

    // Image (optional)
    $imageName = null;

    if ($_FILES['file']['error'] === UPLOAD_ERR_OK) {

        // ---- IMAGE CHECK START (required by the workshop) ----
        $info = @getimagesize($_FILES['file']['tmp_name']);

        if ($_FILES['file']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } elseif ($info === false) {
            $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
        } elseif ($info['mime'] === 'image/jpeg') {
            $extension = 'jpg';
        } elseif ($info['mime'] === 'image/png') {
            $extension = 'png';
        } elseif ($info['mime'] === 'image/webp') {
            $extension = 'webp';
        } else {
            $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
        }
        // ---- IMAGE CHECK END ----

        // Move the file only if everything is fine
        if (!$errors) {
            $imageName = bin2hex(random_bytes(16)) . '.' . $extension;
            move_uploaded_file($_FILES['file']['tmp_name'], __DIR__ . '/uploads/' . $imageName);
        }
    }

    // Save to the database
    if (!$errors) {
        $image_id = null;

        if ($imageName !== null) {
            $stmt = $pdo->prepare('INSERT INTO Image (image_title, image_link) VALUES (:title, :link)');
            $stmt->execute(['title' => substr($title, 0, 50), 'link' => $imageName]);
            $image_id = $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare(
            'INSERT INTO Modules (module_title, module_description, image_id, category_id)
             VALUES (:title, :description, :image_id, :category_id)'
        );
        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'image_id' => $image_id,
            'category_id' => $category_id
        ]);

        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="icon" type="image/png" href="images/logo.png"><link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"
        integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer"/>
    <link rel="stylesheet" href="style.css">
    <title>Student Learning Platform</title>
    <title>Add Module</title>
</head>
<body>
<section class="main_section">
    <header>
        <nav>
            <div class="company_logo">
                <img src="images/Company%20logo.jpg" alt="Company logo">
            </div>
            <div class="nav_list">
                <span><a href="add.php">Add Module</a></span>
                <span><i class="fa-solid fa-bell"></i></span>
                <span><i class="fa-solid fa-circle-user"></i></span>
            </div>
        </nav>
    </header>
    <section class="main_body">
        <aside>
            <ul>
                <li>
                    <i class="fa-solid fa-layer-group"></i>
                    <a href="index.php">Dashboard</a>
                </li>
                <li>
                    <i class="fa-solid fa-graduation-cap"></i>
                    <a href="document.html">Documentation</a>
                </li>
                <li>
                    <i class="fa-solid fa-video"></i>
                    <a href="video.html">Videos</a>
                </li>
            </ul>
        </aside>

        <section class="sub_body">
            <h2>Add Module</h2>

            <?php if ($errors): ?>
                <ul class="errors">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" maxlength="50"
                       value="<?= htmlspecialchars($title) ?>">

                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5"><?= htmlspecialchars($description) ?></textarea>

                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">Choose one</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['category_id'] ?>"
                            <?= $category_id == $c['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['category_level'] . ' - ' . $c['category_length']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
                <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

                <button type="submit">Add</button>
                <a href="index.php">Cancel</a>
            </form>
        </section>
    </section>
</section>
</body>
</html>