<?php

declare(strict_types=1);

namespace App\Contact;

/**
 * An in-memory stand-in for the service an application hands a contact message to, such as a mailer or a
 * ticket system.
 */
final class ContactInbox
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $messages = [];

    /**
     * @param array<string, mixed> $message the form's values, keyed by field name
     */
    public function receive(array $message): void
    {
        $this->messages[] = $message;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function messages(): array
    {
        return $this->messages;
    }
}
