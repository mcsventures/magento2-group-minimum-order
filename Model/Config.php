<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

class Config
{
    private const PREFIX = 'mconnect_group_minimum_order/general/';

    public const XML_PATH_CORE_DESCRIPTION = 'sales/minimum_order/description';
    public const XML_PATH_CORE_INCLUDE_DISCOUNT = 'sales/minimum_order/include_discount_amount';
    public const XML_PATH_CORE_TAX_INCLUDING = 'sales/minimum_order/tax_including';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    /** @var Json */
    private $json;

    /** @var LoggerInterface */
    private $logger;

    /** @var array<int, array<int, array{amount: float, message: string}>> */
    private $rulesCache = [];

    public function __construct(ScopeConfigInterface $scopeConfig, Json $json, LoggerInterface $logger)
    {
        $this->scopeConfig = $scopeConfig;
        $this->json = $json;
        $this->logger = $logger;
    }

    public function isEnabled(int $websiteId): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'enabled', ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    public function applyInAdmin(int $websiteId): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'apply_admin', ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * Rules for one website, keyed by customer group ID.
     *
     * @return array<int, array{amount: float, message: string}>
     */
    public function getRules(int $websiteId): array
    {
        if (isset($this->rulesCache[$websiteId])) {
            return $this->rulesCache[$websiteId];
        }
        $rules = [];
        $raw = (string)$this->scopeConfig->getValue(self::PREFIX . 'rules', ScopeInterface::SCOPE_WEBSITE, $websiteId);
        if ($raw !== '') {
            try {
                $rows = $this->json->unserialize($raw);
            } catch (\InvalidArgumentException $e) {
                $this->logger->error('Group rules config is not valid JSON: ' . $e->getMessage());
                $rows = [];
            }
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $rule = self::normalizeRow($row);
                    if ($rule !== null) {
                        $rules[$rule['group_id']] = ['amount' => $rule['amount'], 'message' => $rule['message']];
                    }
                }
            }
        }
        $this->rulesCache[$websiteId] = $rules;
        return $rules;
    }

    /**
     * @param mixed $row
     * @return array{group_id: int, amount: float, message: string}|null
     */
    public static function normalizeRow($row): ?array
    {
        if (!is_array($row) || !isset($row['customer_group_id'], $row['minimum_amount'])) {
            return null;
        }
        $group = trim((string)$row['customer_group_id']);
        $amount = trim((string)$row['minimum_amount']);
        if ($group === '' || !preg_match('/^[0-9]+$/', $group) || $amount === '' || !is_numeric($amount) || (float)$amount < 0) {
            return null;
        }
        return [
            'group_id' => (int)$group,
            'amount' => (float)$amount,
            'message' => trim((string)($row['message'] ?? '')),
        ];
    }

    public function includeDiscount(int $storeId): bool
    {
        return (bool)$this->scopeConfig->getValue(self::XML_PATH_CORE_INCLUDE_DISCOUNT, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function includeTax(int $storeId): bool
    {
        return (bool)$this->scopeConfig->getValue(self::XML_PATH_CORE_TAX_INCLUDING, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getCoreDescription(int $storeId): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_CORE_DESCRIPTION, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
