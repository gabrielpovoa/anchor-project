<?php declare(strict_types=1) ?>
<?php
/**
 * Lista de categorias com busca. Variáveis recebidas do index.php:
 *
 * @var list<array{id: int, name: string}> $categories
 * @var string $search
 */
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
                value="<?=e($search);?>"
            />
        </label>

        <button type="submit">Search</button>
    </form>

    <div>
        <ul>
            <?php foreach ($categories as $category): ?>
                <li><?=  e($category['name']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>
