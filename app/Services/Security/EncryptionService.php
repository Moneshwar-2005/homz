<?php

class EncryptionService
{
    private string $key;
    private string $method = 'aes-256-cbc';

    public function __construct()
    {
        $this->key = getenv('APP_ENCRYPTION_KEY');
        if (empty($this->key)) {
            throw new Exception("APP_ENCRYPTION_KEY not found in environment.");
        }
    }

    /**
     * Encrypt data
     */
    public function encrypt(string $data): string
    {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->method));
        $encrypted = openssl_encrypt($data, $this->method, $this->key, 0, $iv);
        // Combine IV and encrypted data as base64
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt data
     */
    public function decrypt(string $data): string
    {
        $decoded = base64_decode($data);
        $iv_len = openssl_cipher_iv_length($this->method);
        $iv = substr($decoded, 0, $iv_len);
        $encrypted_data = substr($decoded, $iv_len);
        return openssl_decrypt($encrypted_data, $this->method, $this->key, 0, $iv);
    }
}
