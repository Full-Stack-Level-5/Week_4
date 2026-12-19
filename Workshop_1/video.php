<?php
require __DIR__ . '/connect.php';

$stmt = $pdo->prepare('SELECT video_title, video_link FROM Video ORDER BY video_id');
$stmt->execute();
$videos = $stmt->fetchAll();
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
            <section class="vid">
                <h2>Videos</h2>

                <?php if (!$videos): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($videos as $video): ?>
                    <div class="video_card">
                        <video src="<?= htmlspecialchars($video['video_link']) ?>" controls></video>
                        <h3><?= htmlspecialchars($video['video_title']) ?></h3>
                    </div>
                <?php endforeach; ?>
            </section>
        </section>
    </section>
</section>
</body>
</html>