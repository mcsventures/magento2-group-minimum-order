<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Model;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;

/**
 * Compares quote totals with a minimum amount the same way core does in
 * Quote::validateMinimumAmount() and Quote\Address::validateMinimumAmount().
 */
class AmountChecker
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @return bool|null true = reaches the minimum, false = below it, null = no address to check (keep core result)
     */
    public function check(Quote $quote, float $minimum, bool $multishipping): ?bool
    {
        if ($minimum <= 0) {
            return true;
        }
        $storeId = (int)$quote->getStoreId();
        $includeDiscount = $this->config->includeDiscount($storeId);
        $includeTax = $this->config->includeTax($storeId);
        $isVirtual = (bool)$quote->getIsVirtual();

        $total = 0.0;
        $checked = false;
        foreach ($quote->getAllAddresses() as $address) {
            /** @var Address $address */
            if (!$multishipping) {
                // Same address selection as core Address::validateMinimumAmount():
                // shipping address for physical quotes, billing address for virtual quotes.
                $isShipping = $address->getAddressType() == Address::TYPE_SHIPPING;
                if (!$isVirtual xor $isShipping) {
                    continue;
                }
            }
            $total += $this->addressAmount($address, $includeDiscount, $includeTax);
            $checked = true;
            if (!$multishipping) {
                break;
            }
        }
        if (!$checked) {
            return null;
        }
        // ($x > $y - 0.0001) means ($x >= $y) for floats, as in core
        return $total > $minimum - 0.0001;
    }

    private function addressAmount(Address $address, bool $includeDiscount, bool $includeTax): float
    {
        $taxes = $includeTax
            ? (float)$address->getBaseTaxAmount() + (float)$address->getBaseDiscountTaxCompensationAmount()
            : 0.0;
        $subtotal = $includeDiscount
            ? (float)$address->getBaseSubtotalWithDiscount()
            : (float)$address->getBaseSubtotal();
        return $subtotal + $taxes;
    }
}
