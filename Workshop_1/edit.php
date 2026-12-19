<?php
require __DIR__ . '/connect.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT m.module_id, m.module_title, m.module_description, m.category_id,
            m.image_id, m.video_id, i.image_link, v.video_link
     FROM Modules m
     LEFT JOIN Image i ON i.image_id = m.image_id
     LEFT JOIN Video v ON v.video_id = m.video_id
     WHERE m.module_id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$stmt = $pdo->prepare('SELECT category_id, category_level, category_length FROM Category');
$stmt->execute();
$categories = $stmt->fetchAll();

$errors = [];
$title = $record['module_title'];
$description = $record['module_description'] ?? '';
$category_id = $record['category_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $imageError = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $videoError = $_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE;
    $imageName = null;
    $videoName = null;

    if ($title === '') {
        $errors[] = 'Title is required.';
    }
    if ($description === '') {
        $errors[] = 'Description is required.';
    }
    if ($category_id === '') {
        $errors[] = 'Please choose a category.';
    }

    if ($imageError === UPLOAD_ERR_OK) {
        $info = @getimagesize($_FILES['file']['tmp_name']);

        if ($_FILES['file']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image is too large (maximum 2 MB).';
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
    } elseif ($imageError !== UPLOAD_ERR_NO_FILE) {
        $errors[] = 'The image could not be uploaded.';
    }

    if ($videoError === UPLOAD_ERR_OK) {
        $head = file_get_contents($_FILES['video']['tmp_name'], false, null, 4, 4);

        if ($_FILES['video']['size'] > 50 * 1024 * 1024) {
            $errors[] = 'Video is too large (maximum 50 MB).';
        } elseif ($head !== 'ftyp') {
            $errors[] = 'Only MP4 videos are allowed.';
        }
    } elseif ($videoError !== UPLOAD_ERR_NO_FILE) {
        $errors[] = 'The video is too large or could not be uploaded.';
    }

    if (!$errors) {
        if ($imageError === UPLOAD_ERR_OK) {
            $imageName = bin2hex(random_bytes(16)) . '.' . $extension;
            move_uploaded_file($_FILES['file']['tmp_name'], __DIR__ . '/uploads/' . $imageName);
        }
        if ($videoError === UPLOAD_ERR_OK) {
            $videoName = 'uploads/' . bin2hex(random_bytes(16)) . '.mp4';
            move_uploaded_file($_FILES['video']['tmp_name'], __DIR__ . '/' . $videoName);
        }

        $image_id = $record['image_id'];
        $video_id = $record['video_id'];

        if ($imageName !== null) {
            $stmt = $pdo->prepare('INSERT INTO Image (image_title, image_link) VALUES (:title, :link)');
            $stmt->execute(['title' => mb_substr($title, 0, 50), 'link' => $imageName]);
            $image_id = $pdo->lastInsertId();
        }

        if ($videoName !== null) {
            $stmt = $pdo->prepare('INSERT INTO Video (video_title, video_link) VALUES (:title, :link)');
            $stmt->execute(['title' => mb_substr($title, 0, 50), 'link' => $videoName]);
            $video_id = $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare(
            'UPDATE Modules
             SET module_title = :title,
                 module_description = :description,
                 image_id = :image_id,
                 video_id = :video_id,
                 category_id = :category_id
             WHERE module_id = :id'
        );
        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'image_id' => $image_id,
            'video_id' => $video_id,
            'category_id' => $category_id,
            'id' => $id
        ]);

        if ($imageName !== null && $record['image_id'] !== null) {
            $stmt = $pdo->prepare('DELETE FROM Image WHERE image_id = :image_id');
            $stmt->execute(['image_id' => $record['image_id']]);

            $oldImage = __DIR__ . '/uploads/' . basename($record['image_link']);
            if (is_file($oldImage)) {
                unlink($oldImage);
            }
        }

        if ($videoName !== null && $record['video_id'] !== null) {
            $stmt = $pdo->prepare('DELETE FROM Video WHERE video_id = :video_id');
            $stmt->execute(['video_id' => $record['video_id']]);

            if (strpos($record['video_link'], 'uploads/') === 0) {
                $oldVideo = __DIR__ . '/uploads/' . basename($record['video_link']);
                if (is_file($oldVideo)) {
                    unlink($oldVideo);
                }
            }
        }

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
    <link rel="icon" type="image/png" href="images/logo.png">
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"
        integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer"/>
    <link rel="stylesheet" href="style.css">
    <title>Edit Module</title>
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
                    <a href="document.php">Documentation</a>
                </li>
                <li>
                    <i class="fa-solid fa-video"></i>
                    <a href="video.php">Videos</a>
                </li>
            </ul>
        </aside>
        <section class="sub_body">
            <h2>Edit Module</h2>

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

                <?php if (!empty($record['image_link'])): ?>
                    <p>Current image:</p>
                    <img src="uploads/<?= rawurlencode($record['image_link']) ?>" alt="" width="150">
                <?php endif; ?>

                <label for="file">New image (leave empty to keep the current one)</label>
                <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

                <?php if (!empty($record['video_link'])): ?>
                    <p>Current video:</p>
                    <video src="<?= htmlspecialchars($record['video_link']) ?>" controls width="250"></video>
                <?php endif; ?>

                <label for="video">New video (leave empty to keep the current one)</label>
                <input type="file" id="video" name="video" accept="video/mp4">

                <button type="submit">Save changes</button>
                <a href="index.php">Cancel</a>
            </form>
        </section>
    </section>
</section>
</body>
</html>