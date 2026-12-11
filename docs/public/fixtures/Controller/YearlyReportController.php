<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;

final class YearlyReportController
{
    public function __invoke(int $year): Response
    {
        return new Response("Report for {$year}");
    }
}
