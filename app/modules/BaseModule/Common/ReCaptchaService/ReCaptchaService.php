<?php

use ReCaptcha\ReCaptcha;

class ReCaptchaService
{
    private $secretKey;

    public function __construct(string $secretKey)
    {
        $this->secretKey = $secretKey;
    }

    public function validate(string $token, string $remoteIp = null): bool
    {
        $recaptcha = new ReCaptcha($this->secretKey);
        $response = $recaptcha->verify($token, $remoteIp);

        return $response->isSuccess();
    }
}