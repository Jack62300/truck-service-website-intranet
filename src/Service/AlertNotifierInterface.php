<?php

namespace App\Service;

interface AlertNotifierInterface
{
    public function notify(string $message): void;
}
