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
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorias</title>
</head>
<body>
    <header>
        <h1>Apito</h1>
        <p>Canal de denúncias</p>
    </header>

    <main>
        <form method="get">
            <fieldset>
                <legend>Buscar categoria</legend>

                <p>
                    <label>
                        Nome da categoria:
                        <input
                            type="search"
                            name="search"
                            value="<?= e($search) ?>"
                            maxlength="100"
                        >
                    </label>
                </p>

                <p>
                    <button type="submit">Buscar</button>
                </p>
            </fieldset>
        </form>

        <section>
            <h2>Categorias</h2>

            <?php if ($categories === []) : ?>
                <p>Nenhuma categoria encontrada.</p>
            <?php else : ?>
                <ul>
                    <?php foreach ($categories as $category) : ?>
                        <li><?= e($category['name']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>