<?php

declare(strict_types=1);

use App\Repository\CategoryRepository;
use App\Infra\Database;

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();

header('Content-Type: text/html; charset=utf-8');

$pdo = Database::fromEnv($_ENV);

$busca = $_GET['search'] ?? '';

if (!is_string($busca)) {
    $busca = '';
}

$categoryRepository = new CategoryRepository($pdo);
$category = $categoryRepository->searchActive($busca);

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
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
