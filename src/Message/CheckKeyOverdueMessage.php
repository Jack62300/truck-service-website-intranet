<?php

namespace App\Message;

/**
 * Message déclenché avec un délai (Messenger + Delay)
 * pour vérifier si une clé est toujours empruntée.
 */
class CheckKeyOverdueMessage
{
    private int $keyId;

    public function __construct(int $keyId)
    {
        $this->keyId = $keyId;
    }

    public function getKeyId(): int
    {
        return $this->keyId;
    }
}
