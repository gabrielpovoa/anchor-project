<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;

final class PageController
{
    public function __construct(
        private readonly int $retentionDays,
    ) {
    }

    public function privacy(Request $request): Response
    {
        return new Response(render('privacy', [
            'retentionDays' => $this->retentionDays,
        ]));
    }
}
