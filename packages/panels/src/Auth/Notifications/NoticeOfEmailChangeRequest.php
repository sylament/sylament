<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Notifications;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;

class NoticeOfEmailChangeRequest extends TemplatedEmail
{
    public function __construct()
    {
        parent::__construct();

        $this->htmlTemplate('@SylamentPanels/partials/Email/NoticeOfEmailChangeRequest.html.twig');
    }
}
