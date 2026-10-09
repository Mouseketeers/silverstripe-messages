<?php

namespace Mouseketeers\Messages;

use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\View\SSViewer;
use SilverStripe\Subsites\Model\Subsite;
use SilverStripe\Subsites\State\SubsiteState;
use SilverStripe\Forms\ReadonlyField;

class MessageSubsitesExtension extends Extension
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

    public function updateCMSValidator(RequiredFieldsValidator $requiredFields)
    {
        $requiredFields->addRequiredField('SubsiteID');
    }

    public function updateCMSFields(FieldList $fields)
    {
        if ($this->getOwner()->IsSent) {
            $fields->removeByName('SubsiteID');
            $subsite = $this->getOwner()->Subsite();
            $fields->addFieldToTab(
                'Root.Main',
                ReadonlyField::create(
                    'SubsiteTitle',
                    'Send from Site',
                    $subsite->exists() ? $subsite->Title : ''
                )
            );
            return;
        }

        $subsiteField = DropdownField::create(
            'SubsiteID',
            'Send from Site',
            Subsite::all_sites()->map('ID', 'Title')
        )->setEmptyString('Select site...');

        if ($fields->dataFieldByName('MemberID')) {
            $fields->insertBefore('MemberID', $subsiteField);
            return;
        }

        $fields->addFieldToTab('Root.Main', $subsiteField);
    }

    public function beforeSendMessageEmail()
    {
        if (!$this->getOwner()->SubsiteID) {
            return;
        }

        $subsite = Subsite::get()->byID((int) $this->getOwner()->SubsiteID);
        if ($subsite && $subsite->Theme) {
            SSViewer::set_themes([$subsite->Theme, '$default']);
        }
    }
}