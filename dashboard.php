<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// --- SEARCH FUNCTIONALITY ---
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

// --- PAGINATION ---
$limit = 6; // Posts per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// --- COUNT TOTAL POSTS FOR PAGINATION ---
$countQuery = "SELECT COUNT(*) FROM posts WHERE user_id = ? ";
$params = [$_SESSION['user_id']];
if ($search) {
    $countQuery .= "AND title LIKE ?";
    $params[] = "%$search%";
}
$stmt = $conn->prepare($countQuery);
$stmt->execute($params);
$totalPosts = $stmt->fetchColumn();
$totalPages = ceil($totalPosts / $limit);

// --- FETCH POSTS ---
$query = "SELECT * FROM posts WHERE user_id = ? ";
if ($search) {
    $query .= "AND title LIKE ? ";
}
$query .= "ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $conn->prepare($query);
if ($search) {
    $stmt->execute([$_SESSION['user_id'], "%$search%"]);
} else {
    $stmt->execute([$_SESSION['user_id']]);
}
$posts = $stmt->fetchAll();

// Handle image upload
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image']) && isset($_POST['title'])) {
    $title = htmlspecialchars(trim($_POST['title']));
    $imageName = null;

    if ($_FILES['image']['name']) {
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, JPEG, PNG, and GIF images are allowed.";
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $error = "Image must be less than 2MB.";
        } else {
            $imageName = uniqid('img_') . "." . $ext;
            $uploadDir = "uploads/";
            if (!is_dir($uploadDir)) mkdir($uploadDir,0777,true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                $stmt = $conn->prepare("INSERT INTO posts (user_id, title, image) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $title, $imageName]);
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Error uploading image. Try again.";
            }
        }
    } else {
        $error = "Please select an image.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard | My Flower Shop</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Pacifico&family=Quicksand:wght@400;700&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Quicksand', sans-serif;
    background: url('images/flowers-dashboard.jpg') no-repeat center center fixed;
    background-size: cover;
}
.container-bg {
    background: rgba(255,255,255,0.95);
    padding: 30px;
    border-radius: 12px;
    margin-top: 30px;
}
h1 {
    font-family: 'Pacifico', cursive;
    color: #d63384;
    text-align: center;
    margin-bottom: 20px;
}
.card img {
    height: 200px;
    object-fit: cover;
}
.navbar-brand {
    font-family: 'Pacifico', cursive;
    font-size: 24px;
}
.upload-btn {
    background: #d63384;
    color: #fff;
    font-weight: bold;
    border-radius: 8px;
}
.upload-btn:hover {
    background: #b52d6d;
}
.pagination .page-link {
    color: #d63384;
}
.pagination .active .page-link {
    background-color: #d63384;
    border-color: #d63384;
}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container container-bg">
    <h1>My Flower Arrangements</h1>

    <!-- Upload Form -->
    <form class="row g-3 mb-4" method="POST" enctype="multipart/form-data">
        <div class="col-md-4">
            <input type="text" name="title" class="form-control" placeholder="Arrangement Name" required>
        </div>
        <div class="col-md-4">
            <input type="file" name="image" class="form-control" accept="image/*" required>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn upload-btn w-100">Upload</button>
        </div>
        <?php if ($error): ?>
        <div class="col-12 text-danger fw-bold mt-2"><?= $error ?></div>
        <?php endif; ?>
    </form>

    <!-- Search Bar -->
    <form class="input-group mb-4" method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search by title" value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-outline-secondary" type="submit">Search</button>
    </form>

    <!-- Posts Grid -->
    <div class="row">
        <?php if (empty($posts)): ?>
            <p class="text-center">No posts found. Upload your first arrangement!</p>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <img src="uploads/<?= htmlspecialchars($post['image']) ?>" class="card-img-top" alt="Flower Image">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($post['title']) ?></h5>
                        <p class="card-text"><small class="text-muted">Uploaded on <?= htmlspecialchars($post['created_at']) ?></small></p>
                        <a href="edit_post.php?id=<?= $post['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <a href="delete_post.php?id=<?= $post['id'] ?>" onclick="return confirm('Delete this post?')" class="btn btn-sm btn-outline-danger">Delete</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i === $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
