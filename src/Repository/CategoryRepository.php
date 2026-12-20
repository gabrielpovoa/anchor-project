<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class CategoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array{id: int, name: string}>
    */
    public function searchActive(string $term): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name FROM categories WHERE is_active = ? AND name LIKE ?');
        $stmt->execute([1, '%' . $term . '%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
