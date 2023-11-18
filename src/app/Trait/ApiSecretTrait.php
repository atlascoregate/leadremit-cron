<?php

namespace App\Trait;

trait ApiSecretTrait
{
    /**
     * @param string $encrypted
     * @return false|string
     */
    public function decryptKey(string $encrypted): bool|string
    {
        $iv = config('encryption.ENCRYPTION_IV');
        $encryptionKey = config('encryption.ENCRYPTION_KEY');
        return openssl_decrypt($encrypted, 'AES-128-CBC', $encryptionKey, 0, $iv);
    }
}
