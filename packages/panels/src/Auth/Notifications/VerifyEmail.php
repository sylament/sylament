<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Notifications;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;

class VerifyEmail extends TemplatedEmail
{
    public function __construct()
    {
        parent::__construct();

        $this->htmlTemplate('@SylamentPanels/partials/Email/VerifyEmail.html.twig');
    }
}
