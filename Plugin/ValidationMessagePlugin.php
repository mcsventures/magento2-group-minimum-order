<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Plugin;

use Magento\Framework\Phrase;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use Magento\Quote\Model\Quote\Validator\MinimumOrderAmount\ValidationMessage;
use Mconnect\GroupMinimumOrder\Model\Config;
use Mconnect\GroupMinimumOrder\Model\FailedRule;
use Psr\Log\LoggerInterface;

class ValidationMessagePlugin
{
    /** @var FailedRule */
    private $failedRule;

    /** @var Config */
    private $config;

    /** @var PriceHelper */
    private $priceHelper;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        FailedRule $failedRule,
        Config $config,
        PriceHelper $priceHelper,
        LoggerInterface $logger
    ) {
        $this->failedRule = $failedRule;
        $this->config = $config;
        $this->priceHelper = $priceHelper;
        $this->logger = $logger;
    }

    /**
     * @param ValidationMessage $subject
     * @param Phrase|string $result
     * @return Phrase|string
     */
    public function afterGetMessage(ValidationMessage $subject, $result)
    {
        $rule = $this->failedRule->get();
        if ($rule === null) {
            return $result;
        }
        try {
            $amount = (string)$this->priceHelper->currencyByStore($rule['amount'], $rule['store_id'], true, false);
            if ($rule['message'] !== '') {
                return __($rule['message'], $amount);
            }
            $core = $this->config->getCoreDescription($rule['store_id']);
            if ($core !== '') {
                return __($core);
            }
            return __('Minimum order amount is %1', $amount);
        } catch (\Throwable $e) {
            $this->logger->error('Group minimum message failed, core message used: ' . $e->getMessage());
            return $result;
        }
    }
}
