<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();

header('Content-Type: text/html; charset=utf-8');

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $_ENV['DB_HOST'],
    $_ENV['DB_PORT'],
    $_ENV['DB_NAME'],
);

$pdo = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASSWORD'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$busca = $_GET['search'] ?? '';

if(!is_string($busca)) {
    $busca = '';
}

$stmt = $pdo->prepare('SELECT id, name FROM categories WHERE is_active = ? AND name LIKE ?');
$stmt->execute([1, '%' . $busca .'%']);

$category = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES,'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<body>
    <h1>Categories</h1>
    <form method="get">
        <label for="category">
            Enter a category:
            <input 
                type="text" 
                name="search" 
                value="<?=e($busca);?>" 
            />
        </label>

        <button type="submit">Search</button>
    </form>

    <div>
        <ul>
            <?php foreach ($category as $cat): ?>
                <li><?=  e($cat['name']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>