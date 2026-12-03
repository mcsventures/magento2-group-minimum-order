<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Model;

/**
 * Holds the group rule that failed in the last Quote::validateMinimumAmount() call of this request,
 * so the core validation message can show the group amount. Shared instance, reset on every check.
 */
class FailedRule
{
    /** @var array{amount: float, message: string, store_id: int}|null */
    private $rule;

    public function set(float $amount, string $message, int $storeId): void
    {
        $this->rule = ['amount' => $amount, 'message' => $message, 'store_id' => $storeId];
    }

    /**
     * @return array{amount: float, message: string, store_id: int}|null
     */
    public function get(): ?array
    {
        return $this->rule;
    }

    public function clear(): void
    {
        $this->rule = null;
    }
}
