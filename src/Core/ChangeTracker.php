<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Computes structured old_values, new_values, and changed_fields diffs with masking applied.
 */
final class ChangeTracker
{
    public function __construct(private readonly DataMasker $masker)
    {
    }

    /**
     * @param array<string, mixed>|null $oldAttributes
     * @param array<string, mixed>|null $newAttributes
     * @param string[] $extraMaskedKeys
     * @param string[] $excludedKeys
     * @return array{old_values: ?array, new_values: ?array, changed_fields: array<int, string>}
     */
    public function computeDiff(
        string $event,
        ?array $oldAttributes,
        ?array $newAttributes,
        array $extraMaskedKeys = [],
        array $excludedKeys = ['updated_at', 'remember_token']
    ): array {
        $oldFiltered = $this->exclude($oldAttributes, $excludedKeys);
        $newFiltered = $this->exclude($newAttributes, $excludedKeys);

        if ($event === 'created') {
            $maskedNew = $this->masker->maskPayload($newFiltered, $extraMaskedKeys);
            return [
                'old_values' => null,
                'new_values' => $maskedNew,
                'changed_fields' => array_keys($maskedNew ?? []),
            ];
        }

        if ($event === 'deleted') {
            $maskedOld = $this->masker->maskPayload($oldFiltered, $extraMaskedKeys);
            return [
                'old_values' => $maskedOld,
                'new_values' => null,
                'changed_fields' => array_keys($maskedOld ?? []),
            ];
        }

        $oldDiff = [];
        $newDiff = [];
        $changedFields = [];

        $allKeys = array_unique(array_merge(
            array_keys($oldFiltered ?? []),
            array_keys($newFiltered ?? [])
        ));

        foreach ($allKeys as $key) {
            $oldVal = $oldFiltered[$key] ?? null;
            $newVal = $newFiltered[$key] ?? null;

            if ($oldVal !== $newVal) {
                $oldDiff[$key] = $oldVal;
                $newDiff[$key] = $newVal;
                $changedFields[] = (string) $key;
            }
        }

        return [
            'old_values' => $this->masker->maskPayload($oldDiff, $extraMaskedKeys),
            'new_values' => $this->masker->maskPayload($newDiff, $extraMaskedKeys),
            'changed_fields' => $changedFields,
        ];
    }

    /**
     * @param array<string, mixed>|null $attributes
     * @param string[] $excludedKeys
     * @return array<string, mixed>|null
     */
    private function exclude(?array $attributes, array $excludedKeys): ?array
    {
        if ($attributes === null) {
            return null;
        }

        $excludedLower = array_map('strtolower', $excludedKeys);
        $filtered = [];
        foreach ($attributes as $key => $value) {
            if (!in_array(strtolower((string) $key), $excludedLower, true)) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }
}
