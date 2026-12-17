<?php declare(strict_types=1) ?>
<?php
/**
 * Lista de categorias com busca. Variáveis recebidas do index.php:
 *
 * @var list<array{id: int, name: string}> $category
 * @var string $busca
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
