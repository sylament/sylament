<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Notifications;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;

class ResetPassword extends TemplatedEmail
{
    public function __construct()
    {
        parent::__construct();

        $this->htmlTemplate('@SylamentPanels/partials/Email/ResetPassword.html.twig');
    }
}
