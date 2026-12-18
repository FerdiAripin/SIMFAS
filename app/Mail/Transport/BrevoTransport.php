<?php

namespace App\Mail\Transport;

use App\Services\Integrations\BrevoMailService;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $recipients = [];
        foreach ($email->getTo() as $address) {
            $recipients[] = array_filter([
                'email' => $address->getAddress(),
                'name' => $address->getName(),
            ]);
        }

        $result = app(BrevoMailService::class)->send(
            $recipients,
            (string) $email->getSubject(),
            $email->getHtmlBody(),
            $email->getTextBody()
        );

        if (! $result['ok']) {
            throw new TransportException($result['message']);
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
