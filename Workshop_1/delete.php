<?php
require __DIR__ . '/connect.php';

// Get the id from the link (delete.php?id=3)
$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: index.php');
    exit;
}

// Load the module and its image
$stmt = $pdo->prepare(
    'SELECT m.module_id, m.module_title, m.image_id, i.image_link
     FROM Modules m
     LEFT JOIN Image i ON i.image_id = m.image_id
     WHERE m.module_id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

// Only delete when the form was submitted (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Delete the module first (it points to the image)
    $stmt = $pdo->prepare('DELETE FROM Modules WHERE module_id = :id');
    $stmt->execute(['id' => $id]);

    // 2. Then delete its image row and the file
    if ($record['image_id'] !== null) {
        $stmt = $pdo->prepare('DELETE FROM Image WHERE image_id = :image_id');
        $stmt->execute(['image_id' => $record['image_id']]);

        $path = __DIR__ . '/uploads/' . basename($record['image_link']);
        if (is_file($path)) {
            unlink($path);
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
                    <a href="document.html">Documentation</a>
                </li>
                <li>
                    <i class="fa-solid fa-video"></i>
                    <a href="video.html">Videos</a>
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