<?php
require __DIR__ . '/connect.php';

$stmt = $pdo->prepare(
    'SELECT m.module_title, m.module_description, i.image_link
     FROM Modules m
     LEFT JOIN Image i ON i.image_id = m.image_id
     ORDER BY m.module_id'
);
$stmt->execute();
$modules = $stmt->fetchAll();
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
    <title>Student Learning Platform</title>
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
            <section class="module_list">
                <?php if (!$modules): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($modules as $module): ?>
                    <section class="module_card<?= empty($module['image_link']) ? ' single' : '' ?>">
                        <?php if (!empty($module['image_link'])): ?>
                            <div class="module_image">
                                <img src="uploads/<?= rawurlencode($module['image_link']) ?>" alt="<?= htmlspecialchars($module['module_title']) ?>">
                            </div>
                        <?php endif; ?>
                        <div class="module_text">
                            <h3><?= htmlspecialchars($module['module_title']) ?></h3>
                            <p><?= nl2br(htmlspecialchars($module['module_description'] ?? '')) ?></p>
                        </div>
                    </section>
                <?php endforeach; ?>
            </section>
        </section>
    </section>
</section>
</body>
</html>