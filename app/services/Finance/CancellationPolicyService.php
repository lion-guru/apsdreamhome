<?php

namespace App\Services\Finance;

use App\Core\Database;
use App\Traits\ServiceTenantTrait;

/**
 * CancellationPolicyService - single source of truth for the cancellation slab.
 *
 * The tiers live in service_configs[cancellation_policy].slab_tiers (JSON) so a
 * policy change is a dashboard edit, not a code change in every page. Every
 * consumer (statement card/PDF, cancel form, customer cancel page, public
 * policy page) reads this service.
 *
 * Tier shape: {label: string, pct: int, max_days: int|null}
 * The first tier whose max_days covers the booking age wins; null = no limit.
 */
class CancellationPolicyService
{
    use ServiceTenantTrait;

    /** Used when no config row exists or the JSON is invalid. */
    public const DEFAULT_TIERS = [
        ['label' => 'Within 1 year', 'pct' => 25, 'max_days' => 365],
        ['label' => '1 - 2 years', 'pct' => 20, 'max_days' => 730],
        ['label' => '2 - 3 years', 'pct' => 15, 'max_days' => 1095],
        ['label' => '3 - 5 years', 'pct' => 10, 'max_days' => 1825],
        ['label' => 'More than 5 years', 'pct' => 5, 'max_days' => null],
    ];

    private \PDO $db;

    /** @var array<int, array{label: string, pct: int, max_days: int|null}>|null */
    private ?array $cache = null;

    public function __construct(?\PDO $pdo = null)
    {
        $this->db = $pdo ?: Database::getInstance()->getConnection();
    }

    /**
     * @return array<int, array{label: string, pct: int, max_days: int|null}>
     */
    public function tiers(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $raw = '';
        try {
            $stmt = $this->db->prepare(
                "SELECT config_value FROM service_configs
                  WHERE group_name = 'cancellation_policy' AND config_key = 'slab_tiers' AND tenant_id = ?"
            );
            $stmt->execute([$this->tenantId()]);
            $raw = (string)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            error_log('CancellationPolicyService::tiers ' . $e->getMessage());
        }

        $decoded = json_decode($raw, true);
        $tiers = [];
        if (is_array($decoded)) {
            foreach ($decoded as $t) {
                if (!is_array($t) || !isset($t['label'], $t['pct'])) {
                    continue;
                }
                $tiers[] = [
                    'label' => (string)$t['label'],
                    'pct' => max(0, min(100, (int)$t['pct'])),
                    'max_days' => isset($t['max_days']) ? max(0, (int)$t['max_days']) : null,
                ];
            }
        }

        $this->cache = $tiers !== [] ? $tiers : self::DEFAULT_TIERS;
        return $this->cache;
    }

    /** Deduction percentage for a booking age in days. */
    public function percentForDays(int $days): int
    {
        $days = max(0, $days);
        $tiers = $this->tiers();
        foreach ($tiers as $t) {
            if ($t['max_days'] === null || $days <= $t['max_days']) {
                return $t['pct'];
            }
        }
        return (int)($tiers[count($tiers) - 1]['pct'] ?? 5);
    }

    /** Label of the tier that applies for a booking age in days. */
    public function labelForDays(int $days): string
    {
        $days = max(0, $days);
        foreach ($this->tiers() as $t) {
            if ($t['max_days'] === null || $days <= $t['max_days']) {
                return $t['label'];
            }
        }
        return (string)($this->tiers()[count($this->tiers()) - 1]['label'] ?? '');
    }

    /**
     * Compact [label, pct] pairs for display loops.
     * @return array<int, array{0: string, 1: int}>
     */
    public function slabTable(): array
    {
        return array_map(static fn($t) => [$t['label'], $t['pct']], $this->tiers());
    }
}
