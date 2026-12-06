<!DOCTYPE html>
<html>
<head>
    <title>Salesman</title>
    <link rel="stylesheet" href="public/css/styles.css">
</head>
<body>
    <div class="card">
        <h1>Welcome, <?= htmlspecialchars($_SESSION["role"]) ?></h1>
        <p>Hello <?= htmlspecialchars($_SESSION['first_name']) ?></p>
        <a href="index.php?route=logout">Log out</a>
    </div>
</body>
</html>
