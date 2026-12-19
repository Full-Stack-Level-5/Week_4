<?php
require __DIR__ . '/connect.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.module_title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'm.category_id = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Modules m
             LEFT JOIN Image i ON i.image_id = m.image_id
             LEFT JOIN Video v ON v.video_id = m.video_id
             LEFT JOIN Category c ON c.category_id = m.category_id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.module_id, m.module_title, m.module_description,
               i.image_link, v.video_link, c.category_level, c.category_length'
    . $fromSql . $whereSql
    . ' ORDER BY m.module_id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT category_id, category_level, category_length FROM Category');
$stmt->execute();
$categories = $stmt->fetchAll();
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
            <section class="dashboard">
                <section class="doc">
                    <h2>Documentation</h2>

                    <form method="get" action="index.php">
                        <input type="search" name="q" placeholder="Search"
                               value="<?= htmlspecialchars($search) ?>">
                        <select name="filter">
                            <option value="">All</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['category_id'] ?>"
                                    <?= $filter === (string) $c['category_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['category_level'] . ' - ' . $c['category_length']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Search</button>
                        <a href="index.php">Reset</a>
                    </form>

                    <?php if (!$rows): ?>
                        <p>No records found.</p>
                    <?php endif; ?>

                    <?php foreach ($rows as $row): ?>
                        <article class="module_card<?= empty($row['video_link']) ? ' single' : '' ?>">
                            <?php if (!empty($row['video_link'])): ?>
                                <div class="module_video">
                                    <video src="<?= htmlspecialchars($row['video_link']) ?>#t=2" controls preload="metadata"></video>
                                </div>
                            <?php endif; ?>
                            <div class="module_text">
                                <?php if (!empty($row['image_link'])): ?>
                                    <img src="uploads/<?= rawurlencode($row['image_link']) ?>" alt="<?= htmlspecialchars($row['module_title']) ?>">
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($row['module_title']) ?></h3>
                                <p><?= htmlspecialchars($row['module_description'] ?? '') ?></p>
                                <span><?= htmlspecialchars(($row['category_level'] ?? '') . ' ' . ($row['category_length'] ?? '')) ?></span>
                                <a href="edit.php?id=<?= (int) $row['module_id'] ?>">Edit</a>
                                <a href="delete.php?id=<?= (int) $row['module_id'] ?>">Delete</a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <?php
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $linkParams = ['page' => $i];
                        if ($search !== '') {
                            $linkParams['q'] = $search;
                        }
                        if ($filter !== '') {
                            $linkParams['filter'] = $filter;
                        }
                        $url = 'index.php?' . http_build_query($linkParams);
                        echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
                    }
                    ?>
                </section>
            </section>
        </section>
    </section>
</section>
</body>
</html>