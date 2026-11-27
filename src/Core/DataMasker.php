<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Protects sensitive attributes before audit records leave the application.
 */
final class DataMasker
{
    private const DEFAULT_FULL_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'secret',
        'api_key',
        'token',
        'access_token',
        'refresh_token',
        'pin',
        'cvv',
    ];

    private const DEFAULT_PARTIAL_KEYS = [
        'ic_number',
        'nric',
        'passport_no',
        'credit_card',
        'card_number',
        'bank_account',
        'phone',
        'mobile',
    ];

    /** @var string[] */
    private array $fullMaskKeys;

    /** @var string[] */
    private array $partialMaskKeys;

    public function __construct(
        private readonly bool $enabled = true,
        private readonly string $maskChar = '*',
        private readonly int $keepVisibleEnd = 4,
        array $fullMaskKeys = self::DEFAULT_FULL_KEYS,
        array $partialMaskKeys = self::DEFAULT_PARTIAL_KEYS,
    ) {
        $this->fullMaskKeys = array_map('strtolower', $fullMaskKeys);
        $this->partialMaskKeys = array_map('strtolower', $partialMaskKeys);
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            enabled: (bool) ($config['enabled'] ?? true),
            maskChar: (string) ($config['mask_char'] ?? '*'),
            keepVisibleEnd: (int) ($config['keep_visible_end'] ?? 4),
            fullMaskKeys: $config['full_mask_keys'] ?? self::DEFAULT_FULL_KEYS,
            partialMaskKeys: $config['partial_mask_keys'] ?? self::DEFAULT_PARTIAL_KEYS,
        );
    }

    /**
     * Recursively masks sensitive keys in a payload.
     *
     * @param array<string, mixed>|null $payload
     * @param string[] $extraMaskedKeys
     * @return array<string, mixed>|null
     */
    public function maskPayload(?array $payload, array $extraMaskedKeys = []): ?array
    {
        if ($payload === null || !$this->enabled) {
            return $payload;
        }

        $extraLower = array_map('strtolower', $extraMaskedKeys);
        $result = [];

        foreach ($payload as $key => $value) {
            $keyStr = strtolower((string) $key);

            if (is_array($value)) {
                $result[$key] = $this->maskPayload($value, $extraMaskedKeys);
                continue;
            }

            if ($this->matchesAny($keyStr, $this->fullMaskKeys) || $this->matchesAny($keyStr, $extraLower)) {
                $result[$key] = $this->maskFull($value);
                continue;
            }

            if ($this->matchesAny($keyStr, $this->partialMaskKeys)) {
                $result[$key] = $this->maskPartial($value);
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private function matchesAny(string $key, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if ($key === $pattern || str_contains($key, $pattern)) {
                return true;
            }
        }
        return false;
    }

    private function maskFull(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }
        return str_repeat($this->maskChar, 8);
    }

    private function maskPartial(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $str = (string) $value;
        $length = mb_strlen($str);
        if ($length <= $this->keepVisibleEnd) {
            return str_repeat($this->maskChar, $length);
        }

        $visible = mb_substr($str, -$this->keepVisibleEnd);
        $maskedLength = max(4, $length - $this->keepVisibleEnd);
        return str_repeat($this->maskChar, $maskedLength) . $visible;
    }
}
