<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\CategoryRepository;

final class CategoryController
{
    public function __construct(
        private readonly CategoryRepository $categories,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = $request->query['search'] ?? '';

        if (!is_string($search) || mb_strlen($search) > 100) {
            $search = '';
        }

        $categories = $this->categories->searchActive($search);

        return new Response(render('categories', [
            'categories' => $categories,
            'search' => $search,
        ]));
    }
}
