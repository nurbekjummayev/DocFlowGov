<?php

namespace App\Services;

use App\Models\Attachment;

class OnlyOfficeService
{
    private string $serverUrl;

    private string $jwtSecret;

    private string $internalUrl;

    public function __construct()
    {
        $this->serverUrl = config('onlyoffice.url');
        $this->jwtSecret = config('onlyoffice.jwt_secret');
        $this->internalUrl = config('onlyoffice.internal_url');
    }

    /**
     * Generate the ONLYOFFICE editor configuration for an attachment.
     *
     * @return array<string, mixed>
     */
    public function getEditorConfig(Attachment $attachment, string $callbackUrl): array
    {
        $config = [
            'document' => [
                'fileType' => 'docx',
                'key' => $this->generateDocumentKey($attachment),
                'title' => $attachment->file_name,
                'url' => $this->getDocumentUrl($attachment),
            ],
            'editorConfig' => [
                'callbackUrl' => $callbackUrl,
                'mode' => 'edit',
                'lang' => 'en',
                'user' => [
                    'id' => (string) (auth()->id() ?? 1),
                    'name' => auth()->user()?->name ?? 'Anonymous',
                ],
                'customization' => [
                    'autosave' => true,
                    'forcesave' => true,
                ],
            ],
            'documentType' => 'word',
        ];

        $config['token'] = $this->generateJwt($config);

        return $config;
    }

    /**
     * Get the ONLYOFFICE Document Server URL.
     */
    public function getServerUrl(): string
    {
        return $this->serverUrl;
    }

    /**
     * Generate a unique document key for cache invalidation.
     */
    private function generateDocumentKey(Attachment $attachment): string
    {
        // Include attachment ID at the start for plugin to extract
        // Format: {attachmentId}_{hash}
        $hash = md5($attachment->id.'_'.$attachment->updated_at->timestamp);

        return $attachment->id.'_'.$hash;
    }

    /**
     * Get the document URL accessible by ONLYOFFICE Docker container.
     */
    private function getDocumentUrl(Attachment $attachment): string
    {
        return $this->internalUrl.'/storage/'.$attachment->file_path;
    }

    /**
     * Get the callback URL accessible by ONLYOFFICE Docker container.
     */
    public function getInternalCallbackUrl(Attachment $attachment): string
    {
        return $this->internalUrl.'/attachments/'.$attachment->id.'/callback';
    }

    /**
     * Generate JWT token for ONLYOFFICE authentication.
     */
    private function generateJwt(array $payload): string
    {
        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $headerEncoded = $this->base64UrlEncode(json_encode($header));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload));

        $signature = hash_hmac(
            'sha256',
            $headerEncoded.'.'.$payloadEncoded,
            $this->jwtSecret,
            true
        );

        $signatureEncoded = $this->base64UrlEncode($signature);

        return $headerEncoded.'.'.$payloadEncoded.'.'.$signatureEncoded;
    }

    /**
     * Base64 URL encode a string.
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Verify and decode a JWT token from ONLYOFFICE callback.
     *
     * @return array<string, mixed>|null
     */
    public function verifyJwt(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $signature = hash_hmac(
            'sha256',
            $headerEncoded.'.'.$payloadEncoded,
            $this->jwtSecret,
            true
        );

        $expectedSignature = $this->base64UrlEncode($signature);

        if (! hash_equals($expectedSignature, $signatureEncoded)) {
            return null;
        }

        return json_decode($this->base64UrlDecode($payloadEncoded), true);
    }

    /**
     * Base64 URL decode a string.
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
