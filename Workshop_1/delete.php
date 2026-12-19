<?php
require __DIR__ . '/connect.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT m.module_id, m.module_title, m.image_id, m.video_id, i.image_link, v.video_link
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM Modules WHERE module_id = :id');
    $stmt->execute(['id' => $id]);

    if ($record['image_id'] !== null) {
        $stmt = $pdo->prepare('DELETE FROM Image WHERE image_id = :image_id');
        $stmt->execute(['image_id' => $record['image_id']]);

        $imagePath = __DIR__ . '/uploads/' . basename($record['image_link']);
        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    if ($record['video_id'] !== null) {
        $stmt = $pdo->prepare('DELETE FROM Video WHERE video_id = :video_id');
        $stmt->execute(['video_id' => $record['video_id']]);

        if (strpos($record['video_link'], 'uploads/') === 0) {
            $videoPath = __DIR__ . '/uploads/' . basename($record['video_link']);
            if (is_file($videoPath)) {
                unlink($videoPath);
            }
        }
    }

    header('Location: index.php');
    exit;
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
    <title>Delete Module</title>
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
            <h2>Delete Module</h2>

            <p>Are you sure you want to delete
                <strong><?= htmlspecialchars($record['module_title']) ?></strong>?</p>

            <form method="post">
                <button type="submit">Yes, delete</button>
                <a href="index.php">Cancel</a>
            </form>
        </section>
    </section>
</section>
</body>
</html>