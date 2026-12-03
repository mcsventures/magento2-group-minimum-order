<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\Exception\LocalizedException;
use Mconnect\GroupMinimumOrder\Model\Config;

/**
 * Checks the Group Rules rows before they are saved as JSON.
 */
class GroupRules extends ArraySerialized
{
    /**
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            unset($value['__empty']);
            $clean = [];
            $seen = [];
            foreach ($value as $rowId => $row) {
                $rule = Config::normalizeRow($row);
                if ($rule === null) {
                    throw new LocalizedException(
                        __('Group Minimum Order: each rule needs a customer group and a minimum amount of 0 or more.')
                    );
                }
                if (isset($seen[$rule['group_id']])) {
                    throw new LocalizedException(
                        __('Group Minimum Order: a customer group can have only one rule per scope.')
                    );
                }
                $seen[$rule['group_id']] = true;
                $clean[(string)$rowId] = [
                    'customer_group_id' => (string)$rule['group_id'],
                    'minimum_amount' => (string)$rule['amount'],
                    'message' => $rule['message'],
                ];
            }
            $this->setValue($clean);
        }
        return parent::beforeSave();
    }
}
