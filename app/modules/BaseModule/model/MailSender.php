<?php

namespace CMS\Model;

use Nette\Mail\SmtpMailer;
use Nette\Mail\SendmailMailer;

class MailSender {

    /** SmtpMailer */
    protected $mailer;

    public function __construct()
    {
        $this->mailer = new SmtpMailer([
            'host' => '%%SMTP_HOST%%',
            'port' => 587,
            'username' => '%%SMTP_USERNAME%%',
            'password' => '%%SMTP_PASSWORD%%',
            'secure' => 'tls',
            'context' => [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => true,
                ],
            ],
        ]);
    }

    /**
     * @param \Nette\Mail\Message $message
     * @return void
     */
    public function send($message)
    {
        $this->mailer->send($message);
    }

}
