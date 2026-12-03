<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;

/**
 * Group Rules table: customer group, minimum amount, optional message.
 * Built like core CatalogInventory Minsaleqty field.
 */
class GroupRules extends AbstractFieldArray
{
    /** @var CustomerGroupColumn|null */
    private $groupRenderer;

    private function getGroupRenderer(): CustomerGroupColumn
    {
        if ($this->groupRenderer === null) {
            /** @var CustomerGroupColumn $renderer */
            $renderer = $this->getLayout()->createBlock(
                CustomerGroupColumn::class,
                '',
                ['data' => ['is_render_to_js_template' => true]]
            );
            $renderer->setClass('customer_group_select admin__control-select');
            $renderer->setExtraParams('style="min-width:150px"');
            $this->groupRenderer = $renderer;
        }
        return $this->groupRenderer;
    }

    /**
     * @return void
     */
    protected function _prepareToRender()
    {
        $this->addColumn(
            'customer_group_id',
            ['label' => __('Customer Group'), 'renderer' => $this->getGroupRenderer()]
        );
        $this->addColumn(
            'minimum_amount',
            [
                'label' => __('Minimum Amount'),
                'class' => 'required-entry validate-number validate-zero-or-greater admin__control-text'
            ]
        );
        $this->addColumn(
            'message',
            ['label' => __('Message (optional)'), 'class' => 'admin__control-text', 'style' => 'min-width:260px']
        );
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add Rule');
    }

    /**
     * @param DataObject $row
     * @return void
     */
    protected function _prepareArrayRow(DataObject $row)
    {
        $options = [];
        $groupId = $row->getData('customer_group_id');
        if ($groupId !== null) {
            $options['option_' . $this->getGroupRenderer()->calcOptionHash($groupId)] = 'selected="selected"';
        }
        $row->setData('option_extra_attrs', $options);
    }
}
