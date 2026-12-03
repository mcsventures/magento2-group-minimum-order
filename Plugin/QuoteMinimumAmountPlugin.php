<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Plugin;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Mconnect\GroupMinimumOrder\Model\AmountChecker;
use Mconnect\GroupMinimumOrder\Model\Config;
use Mconnect\GroupMinimumOrder\Model\FailedRule;
use Psr\Log\LoggerInterface;

class QuoteMinimumAmountPlugin
{
    /** @var Config */
    private $config;

    /** @var AmountChecker */
    private $checker;

    /** @var FailedRule */
    private $failedRule;

    /** @var State */
    private $appState;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        AmountChecker $checker,
        FailedRule $failedRule,
        State $appState,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->checker = $checker;
        $this->failedRule = $failedRule;
        $this->appState = $appState;
        $this->logger = $logger;
    }

    /**
     * @param Quote $subject
     * @param bool $result
     * @param bool $multishipping
     * @return bool
     */
    public function afterValidateMinimumAmount(Quote $subject, $result, $multishipping = false)
    {
        $this->failedRule->clear();
        try {
            $websiteId = (int)$subject->getStore()->getWebsiteId();
            if (!$this->config->isEnabled($websiteId)) {
                return $result;
            }
            if (!$this->config->applyInAdmin($websiteId) && $this->isAdminArea()) {
                return $result;
            }
            $rules = $this->config->getRules($websiteId);
            $groupId = (int)$subject->getCustomerGroupId();
            if (!isset($rules[$groupId])) {
                return $result;
            }
            $rule = $rules[$groupId];
            $passed = $this->checker->check($subject, $rule['amount'], (bool)$multishipping);
            if ($passed === null) {
                return $result;
            }
            if (!$passed) {
                $this->failedRule->set($rule['amount'], $rule['message'], (int)$subject->getStoreId());
            }
            return $passed;
        } catch (\Throwable $e) {
            $this->failedRule->clear();
            $this->logger->error('Group minimum check failed, core result used: ' . $e->getMessage());
            return $result;
        }
    }

    private function isAdminArea(): bool
    {
        try {
            return $this->appState->getAreaCode() === Area::AREA_ADMINHTML;
        } catch (LocalizedException $e) {
            return false;
        }
    }
}
