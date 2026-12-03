<?php
declare(strict_types=1);

namespace Mconnect\GroupMinimumOrder\Block\Adminhtml\Form\Field;

use Magento\Customer\Api\GroupManagementInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Html\Select;

/**
 * Customer group select for one column of the Group Rules table.
 * Same group list as core CatalogInventory Customergroup renderer, without the ALL GROUPS option.
 */
class CustomerGroupColumn extends Select
{
    /** @var GroupManagementInterface */
    private $groupManagement;

    /** @var GroupRepositoryInterface */
    private $groupRepository;

    /** @var SearchCriteriaBuilder */
    private $searchCriteriaBuilder;

    public function __construct(
        Context $context,
        GroupManagementInterface $groupManagement,
        GroupRepositoryInterface $groupRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->groupManagement = $groupManagement;
        $this->groupRepository = $groupRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setInputName($value)
    {
        return $this->setName($value);
    }

    /**
     * @return string
     */
    public function _toHtml()
    {
        if (!$this->getOptions()) {
            $groups = [];
            $notLoggedIn = $this->groupManagement->getNotLoggedInGroup();
            $groups[(int)$notLoggedIn->getId()] = (string)$notLoggedIn->getCode();
            foreach ($this->groupRepository->getList($this->searchCriteriaBuilder->create())->getItems() as $group) {
                $groups[(int)$group->getId()] = (string)$group->getCode();
            }
            ksort($groups);
            foreach ($groups as $id => $code) {
                $this->addOption($id, addslashes($code));
            }
        }
        return parent::_toHtml();
    }
}
