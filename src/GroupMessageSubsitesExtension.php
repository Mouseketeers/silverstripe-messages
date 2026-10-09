<?php

namespace Mouseketeers\Messages;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Subsites\Model\Subsite;
use SilverStripe\Subsites\State\SubsiteState;

class GroupMessageSubsitesExtension extends Extension
{
    private static $has_one = [
        'Subsite' => Subsite::class,
    ];

    private static $defaults = [
        'SubsiteID' => 0,
    ];

    public function onAfterPopulateDefaults()
    {
        if (!$this->getOwner()->SubsiteID) {
            $this->getOwner()->SubsiteID = (int) SubsiteState::singleton()->getSubsiteId();
            if (!$this->getOwner()->SubsiteID) {
                $this->getOwner()->SubsiteID = 0;
            }
        }
    }

    public function updateSummaryFields(&$fields)
    {
        $fields['Subsite.Title'] = 'Site';
    }

    public function updateCMSFields(FieldList $fields)
    {

        $subsiteField = DropdownField::create(
            'SubsiteID',
            'Send from Site',
            Subsite::all_sites()->map('ID', 'Title')
        )->setEmptyString('Select site...');

        if ($fields->dataFieldByName('Groups')) {
            $fields->insertAfter('Groups', $subsiteField);
            return;
        }

        $fields->addFieldToTab('Root.Main', $subsiteField);
    }
}