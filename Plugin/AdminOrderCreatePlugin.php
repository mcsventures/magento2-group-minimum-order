<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Plugin;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Validator\MinimumOrderAmount\ValidationMessage;
use Magento\Sales\Model\AdminOrder\Create;
use Mconnect\GroupMinimumOrder\Model\Config;
use Mconnect\GroupMinimumOrder\Model\FailedRule;
use Psr\Log\LoggerInterface;

/**
 * Core leaves MinimumAmountValidationRule out of the adminhtml quote validators
 * (Magento/Quote/etc/adminhtml/di.xml), so admin-created orders skip the minimum check.
 * When "Apply to Admin-Created Orders" is Yes, this checks the group rule before the order is submitted.
 * Only a failed group rule blocks the order; the core minimum stays unchecked in the admin, as in core.
 */
class AdminOrderCreatePlugin
{
    /** @var Config */
    private $config;

    /** @var FailedRule */
    private $failedRule;

    /** @var ValidationMessage */
    private $validationMessage;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        FailedRule $failedRule,
        ValidationMessage $validationMessage,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->failedRule = $failedRule;
        $this->validationMessage = $validationMessage;
        $this->logger = $logger;
    }

    /**
     * @param Create $subject
     * @return null
     * @throws LocalizedException
     */
    public function beforeCreateOrder(Create $subject)
    {
        $message = null;
        try {
            $quote = $subject->getQuote();
            $websiteId = (int)$quote->getStore()->getWebsiteId();
            if (!$this->config->isEnabled($websiteId) || !$this->config->applyInAdmin($websiteId)) {
                return null;
            }
            if (!$quote->validateMinimumAmount() && $this->failedRule->get() !== null) {
                $message = (string)$this->validationMessage->getMessage();
            }
        } catch (\Throwable $e) {
            $this->logger->error('Group minimum admin order check failed, order not blocked: ' . $e->getMessage());
            return null;
        }
        if ($message !== null) {
            throw new LocalizedException(__($message));
        }
        return null;
    }
}
