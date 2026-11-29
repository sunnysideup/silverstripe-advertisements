<?php

namespace Sunnysideup\Advertisements\Model;

use Sunnysideup\DataobjectSorter\DataObjectSorterController;




use Page;
use SilverStripe\View\Requirements;
use SilverStripe\Core\Config\Config;
use Sunnysideup\Advertisements\Model\AdvertisementDecorator;
use SilverStripe\Assets\Folder;
use Sunnysideup\Advertisements\Model\AdvertisementStyle;
use Sunnysideup\Advertisements\Model\Advertisement;
use SilverStripe\Forms\FieldList;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\CheckboxSetField;
use SilverStripe\Forms\GridField\GridFieldPageCount;
use SilverStripe\Forms\GridField\GridFieldAddNewButton;
use SilverStripe\Forms\GridField\GridFieldToolbarHeader;
use SilverStripe\Forms\GridField\GridFieldConfig_RelationEditor;
use SilverStripe\Forms\GridField\GridFieldAddExistingAutocompleter;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Assets\File;
use SilverStripe\Forms\LiteralField;
use Sunnysideup\Advertisements\Cms\AdvertisementAdmin;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\TreeDropdownField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\CMS\Model\SiteTree;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\FieldType\DBField;

/**
 *@author nicolaas [at] sunnysideup.co.nz
 *
 *
 **/

class AdvertisementDecorator extends Extension
{

    /**
     * load an alternative collection of JS file to power your
     * slideslow
     * see yml files for example
     * @var Array
     */
    private static $alternative_javascript_file_array = [];

    /**
     * load an alternative collection of JS file to power your
     * slideslow
     * see yml files for example
     * @var Array
     */
    private static $add_advertisements_shown_on_no_pages_to_all_pages = true;

    public static function add_requirements($alternativeFileLocation = null)
    {
        Requirements::javascript('silverstripe/admin: thirdparty/jquery/jquery.js');
        $jsFileArray = Config::inst()->get(AdvertisementDecorator::class, "alternative_javascript_file_array");

        if (count($jsFileArray)) {
            foreach ($jsFileArray as $file) {
                Requirements::javascript($file);
            }
        } else {
            Requirements::javascript("sunnysideup/advertisements: client/javascript/Advertisements.js");
            $file = "";
            $customJavascript = Config::inst()->get(AdvertisementDecorator::class, "use_custom_javascript");
            if ($customJavascript) {
                $file = "app/client/javascript/AdvertisementsExecutive.js";
            } elseif ($alternativeFileLocation) {
                $file = $alternativeFileLocation;
            }
            if (!$file) {
                $file = "sunnysideup/advertisements: client/javascript/AdvertisementsExecutive.js";
            }
            Requirements::javascript($file);
            Requirements::themedCSS("client/css/Advertisements");
        }
    }

    private static $db = [
        "UseParentAdvertisements" => "Boolean"
    ];

    private static $has_one = [
        "AdvertisementsFolder" => Folder::class,
        "AdvertisementStyle" => AdvertisementStyle::class
    ];

    private static $many_many = [
        "Advertisements" => Advertisement::class
    ];

    private static $use_custom_javascript = false;

    private static $page_classes_without_advertisements = [];

    private static $specific_name_for_advertisements = "Advertisements";

    private static $page_classes_with_advertisements = [];

    private static $advertisements_dos = null;

    public function updateCMSFields(FieldList $fields)
    {
        if ($this->classHasAdvertisements($this->getOwner()->ClassName)  && $this->getOwner()->exists()) {
            $tabName = $this->MyTabName();
            //advertisements shown...
            if(! $this->getOwner()->UseParentAdvertisements) {
                $where = '1 = 1';
                if ($this->getOwner()->AdvertisementsFolderID) {
                    $images = Image::get()->filter(["ParentID" => $this->getOwner()->AdvertisementsFolderID]);
                    if ($images->count()) {
                        $where = '"AdvertisementImageID" IN ('.implode(",", $images->column("ID")).")";
                    } else {
                        $where = " 1 = 2";
                    }
                }

                $source = Advertisement::get();
                if ($source && $source->count()) {
                    $newSource = [];
                    foreach ($source as $ad) {
                        $newSource[$ad->ID] = $ad->getFullTitle('width: 150px!important;');
                    }
                    $fields->addFieldToTab(
                        $tabName,
                        CheckboxSetField::create(
                            'Advertisements',
                            'Select '.Config::inst()->get(Advertisement::class, "plural_name"),
                            $newSource
                        )
                    );
                }

                $fields->addFieldToTab(
                    $tabName,
                    LiteralField::create(
                        'Separator1',
                        '<hr /><hr />'
                    )
                );

                //$advertisementsCount = DB::query("SELECT COUNT(ID) FROM \"Advertisement\" $whereDB ;")->value();
                $advertisements = $this->getOwner()->Advertisements()->where($where);
                $txt = sprintf(_t("AdvertisementDecorator.ACTUAL", 'Current %1$s Shown'), Config::inst()->get(Advertisement::class, "plural_name"));
                $fields->addFieldToTab($tabName, $this->MyHeaderField($txt));
                $txt = sprintf(_t("AdvertisementDecorator.SELECT", 'Select %1$s to show ... '), Config::inst()->get(Advertisement::class, "plural_name"));
                $advertisementsGridField = GridField::create('AdvertisementsList', $txt, $this->getOwner()->Advertisements(), $config = GridFieldConfig_RelationEditor::create());
                $config->removeComponentsByType(
                    [
                        GridFieldAddNewButton::class,
                        GridFieldAddExistingAutocompleter::class,
                        GridFieldPageCount::class,
                        GridFieldToolbarHeader::class
                    ]
                );
                $fields->addFieldToTab($tabName, $advertisementsGridField);
                if (Config::inst()->get(Advertisement::class, "resize_images") == 'no') {
                    $totalSize = 0;
                    foreach ($this->getOwner()->Advertisements() as $advertisement) {
                        $totalSize += $advertisement->AdvertisementImage()->getAbsoluteSize();
                    }
                    $seconds = round(($totalSize + 1) / 524288)    ;
                    $fields->addFieldToTab($tabName, LiteralField::create("TotalSize", '<p><em>Total download size: '.File::format_size($totalSize).', good reception 3G network download time less than ~'.($seconds+1).' seconds.</em></p>'));
                }
                if (class_exists(DataObjectSorterController::class)) {
                    $shownAdvertisements = $this->getOwner()->getManyManyComponents('Advertisements');
                    if ($shownAdvertisements) {
                        $array = $shownAdvertisements->column("ID");
                        $idString = implode(",", $array);
                        $link = DataObjectSorterController::popup_link(Advertisement::class, $filterField = "ID", $filterValue = $idString, $linkText = "Sort ".Config::inst()->get(Advertisement::class, "plural_name"), $titleField = "FullTitle");
                        $fields->addFieldToTab($tabName, LiteralField::create("AdvertisementsSorter", $link));
                    }
                }
                if ($advertisements->count()) {
                } else {
                    $txt = sprintf(
                        _t("AdvertisementDecorator.CREATE", '<p>Please create <a href="admin/%1$s/">%2$s</a> on the <a href="admin/%1$s/">%3$s tab</a> first, or see below on how to create %2$s from a folder.</p>'),
                        Config::inst()->get(AdvertisementAdmin::class, "url_segment"),
                        Config::inst()->get(Advertisement::class, "plural_name"),
                        Config::inst()->get(AdvertisementAdmin::class, "menu_title")
                    );
                    $fields->addFieldToTab($tabName, LiteralField::create("AdvertisementsHowToCreate", $txt));
                }
            }
            if ($parent = $this->advertisementParent()) {
                $txt = sprintf(_t("AdvertisementDecorator.ORUSE", 'Use %1$s from  <i>%2$s</i>.'), Config::inst()->get(Advertisement::class, "plural_name"), $parent->Title);
                $fields->addFieldToTab($tabName, CheckboxField::create("UseParentAdvertisements", DBField::create_field('HTMLText', $txt)));
            }
            $fields->addFieldToTab(
                $tabName,
                LiteralField::create(
                    'Separator2',
                    '<hr /><hr />'
                )
            );

            $txt = _t('AdvertisementDecorator.ADVANCED', 'Advanced');
            $fields->addFieldToTab($tabName, $this->MyHeaderFieldLarge($txt));

            //create new advertisements
            $txt = sprintf(_t("AdvertisementDecorator.CREATE", 'Create new %1$s'), Config::inst()->get(Advertisement::class, "plural_name"));
            $fields->addFieldToTab($tabName, $this->MyHeaderField($txt));
            $txt = sprintf(
                _t(
                    "AdvertisementDecorator.CREATENEWFROMFOLDER_EXPLANATION",
                    'Create New %1$s from images in the folder selected - each image in the folder will be used to create a %3$s. %2$s'
                ),
                Config::inst()->get(Advertisement::class, "plural_name"),
                Advertisement::recommended_image_size_statement(),
                Config::inst()->get(Advertisement::class, "singular_name")
            );
            if (Folder::get()->count()) {
                $fields->addFieldToTab(
                    $tabName,
                    $treeDropdownField = TreeDropdownField::create('AdvertisementsFolderID', _t("AdvertisementDecorator.CREATENEWFROMFOLDER", "Create from folder"), Folder::class)
                );
                $treeDropdownField->setDescription($txt);
            }

            $styles = AdvertisementStyle::get();
            if ($styles->count()) {
                $fields->addFieldToTab($tabName, $this->MyHeaderField("Style"));
                $list = $styles->map("ID", "Title");
                $fields->addFieldToTab(
                    $tabName,
                    $selectStyleField = DropdownField::create("AdvertisementStyleID", _t("AdvertisementDecorator.STYLECREATED", "Select style"), $list)
                );
                $selectStyleField->setDescription(_t("AdvertisementDecorator.STYLECREATED_EXPLANATION", "Styles are created by your developer"));
            }


            $txt = sprintf(_t("AdvertisementDecorator.EDIT", 'Edit %1$s'), Config::inst()->get(Advertisement::class, "plural_name"));
            $txt = sprintf(
                _t("AdvertisementDecorator.PLEASEMANAGEEXISTING", '<p>Please manage existing %1$s on the <a href="admin/%2$s/">%3$s tab</a>.</p>'),
                Config::inst()->get(Advertisement::class, "plural_name"),
                Config::inst()->get(AdvertisementAdmin::class, "url_segment"),
                Config::inst()->get(AdvertisementAdmin::class, "menu_title")
            );
            $fields->addFieldToTab($tabName, LiteralField::create("ManageAdvertisements", $txt));
            $txt = sprintf(_t("AdvertisementDecorator.DELETE", 'Delete %1$s'), Config::inst()->get(Advertisement::class, "plural_name"));
            $fields->addFieldToTab($tabName, $this->MyHeaderField($txt));
            $page = SiteTree::get()->byID($this->getOwner()->ID);

            $txtRemove = sprintf(_t("AdvertisementDecorator.REMOVE", 'Remove all %1$s from this page (%1$s will not be deleted but are not longer associated with this page)'), Config::inst()->get(Advertisement::class, "plural_name"));
            $txtConfirmRemove = sprintf(_t("AdvertisementDecorator.CONFIRMREMOVE", 'Are you sure you want to remove all %1$s from this page?'), Config::inst()->get(Advertisement::class, "plural_name"));
            $removeallLink = 'advertisements/removealladvertisements/'.$this->getOwner()->ID.'/?SecurityID='.\SilverStripe\Security\SecurityToken::inst()->getValue();
            $jquery = "if(confirm('".$txtConfirmRemove."')) {jQuery('#removealladvertisements').load('".$removeallLink."');} return false;";
            $fields->addFieldToTab($tabName, LiteralField::create("removealladvertisements", '<p class="message warning"><a href="'.$removeallLink.'" onclick="'.$jquery.'"  id="removealladvertisements"  class="ss-ui-button">'.$txtRemove.'</a></p>'));

            $txtDelete = sprintf(_t("AdvertisementDecorator.DELETE", 'Delete all %1$s from this website (but not the images associated with them)'), Config::inst()->get(Advertisement::class, "plural_name"));
            $txtConfirmDelete = sprintf(_t("AdvertisementDecorator.CONFIRMDELETE", 'Are you sure you want to delete all %1$s - there is no UNDO?'), Config::inst()->get(Advertisement::class, "plural_name"));
            $deleteallLink = 'advertisements/deletealladvertisements/'.$this->getOwner()->ID.'/?SecurityID='.\SilverStripe\Security\SecurityToken::inst()->getValue();
            $jquery = "if(confirm('".$txtConfirmDelete."')) {jQuery('#deletealladvertisements').load('".$deleteallLink."');} return false;";
            $fields->addFieldToTab($tabName, LiteralField::create("deletealladvertisements", '<p class="message bad"><a href="'.$deleteallLink.'" onclick="'.$jquery.'"  id="deletealladvertisements" class="ss-ui-button">'.$txtDelete.'</a></p>'));
        }

        return $fields;
    }

    protected function MyTabName()
    {
        $code = preg_replace("/[^a-zA-Z0-9\s]/", " ", Config::inst()->get(AdvertisementAdmin::class, "menu_title"));
        $code = str_replace(" ", "", $code);
        return "Root.".$code;
    }

    protected function MyHeaderField($title)
    {
        $code = preg_replace("/[^a-zA-Z0-9\s]/", "", $title);
        $code = str_replace(" ", "", $code);
        return LiteralField::create($code, "<h4 style='margin-top: 20px'>$title</h4>");
    }

    protected function MyHeaderFieldLarge($title)
    {
        $code = preg_replace("/[^a-zA-Z0-9\s]/", "", $title);
        $code = str_replace(" ", "", $code);
        return LiteralField::create($code, "<h2 style='margin-top: 40px'>$title</h2>");
    }

    public function AdvertisementSet($style = null)
    {
        if ($this->classHasAdvertisements($this->getOwner()->ClassName)) {
            $browseSet = $this->getOwner()->advertisementsToShow();
            if ($browseSet) {
                $file = null;
                if ($this->getOwner()->AdvertisementStyleID) {
                    $style = $this->getOwner()->AdvertisementStyle();
                }
                if ($style) {
                    $file = $style->FileLocation;
                }
                self::add_requirements($file);

                return $browseSet;
            }
        }
    }

    public function advertisementParent()
    {
        $parent = null;
        if ($this->getOwner()->ParentID) {
            $parent = SiteTree::get()->byID($this->getOwner()->ParentID);
        } elseif ($this->getOwner()->URLSegment != "home") {
            $parent = SiteTree::get()->where("URLSegment = 'home' AND \"ClassName\" <> 'RedirectorPage'")->First();
            if (!$parent) {
                $parent = Page::get()->filter(["URLSegment" => "home"])->First();
            }
        }
        if ($parent) {
            if ($this->classHasAdvertisements($parent->ClassName)) {
                return $parent;
            }
        }
    }

    public function onBeforeWrite()
    {
        $bt = defined('DB::USE_ANSI_SQL') ? '"' : "`";
        if ($this->classHasAdvertisements($this->getOwner()->ClassName)) {
            $objects = [0 => 0];
            $images = [0 => 0];
            $dos1 = $this->advertisementsToShow();
            if ($dos1) {
                foreach ($dos1 as $obj) {
                    $images[$obj->ID] = $obj->AdvertisementImageID;
                    $objects[$obj->ID] = $obj->ID;
                }
            }
            //check for non-existing images and delete advertisements associated with it

            foreach ($images as $objectID => $imageID) {
                if (!Image::get()->byID($imageID)) {
                    $obj = Advertisement::get()->byID($objectID);
                    if ($obj) {
                        $obj->delete();
                        $obj->destroy();
                        unset($objects[$objectID]);
                    }
                }
            }
            //check if a folder has been set and create objects
            if ($this->getOwner()->AdvertisementsFolderID) {
                $dos2 = Image::get()
                    ->where('"File"."ParentID" = '.$this->getOwner()->AdvertisementsFolderID.' AND "Advertisement"."AdvertisementImageID" IS NULL ')
                    ->leftJoin(Advertisement::class, '"Advertisement"."AdvertisementImageID" = "File"."ID" ');
                if ($dos2->count()) {
                    $advertisementsToAdd = [];
                    foreach ($dos2 as $image) {
                        $newAdvertisement = Advertisement::create();
                        $newAdvertisement->AdvertisementImageID = $image->ID;
                        $newAdvertisement->Title = $image->Title;
                        $newAdvertisement->AutoAdded = true;
                        $newAdvertisement->write();
                        $objects[$newAdvertisement->ID] = $newAdvertisement->ID;
                    }
                    $this->getOwner()->Advertisements()->addMany($objects);
                }
            }
            if ($this->getOwner()->AdvertisementStyleID) {
                if (!AdvertisementStyle::get()->byID($this->getOwner()->AdvertisementStyleID)) {
                    $this->getOwner()->AdvertisementStyleID = 0;
                }
            }
            //remove advdertisements if parent is being used...
            if ($this->getOwner()->UseParentAdvertisements) {
                if ($this->advertisementParent()) {
                    $combos = $this->getOwner()->Advertisements();
                    if ($combos) {
                        $combos->removeAll();
                    }
                } else {
                    $this->getOwner()->UseParentAdvertisements  = false;
                }
            }
        }
    }

    /**
     *
     *
     * @return DataList
     */
    public function advertisementsToShow()
    {
        $array = [0 => 0];
        if ($this->getOwner()->exists()) {
            if ($this->getOwner()->UseParentAdvertisements) {
                $parent = $this->getOwner()->advertisementParent();
                if ($parent) {
                    return $parent->advertisementsToShow();
                }
            }
            //from page
            $objects1 = $this->getOwner()->Advertisements();
            if ($objects1->count()) {
                $array += $objects1->map('ID', 'ID')->toArray();
            }
            if (Config::inst()->get(self::class, 'add_advertisements_shown_on_no_pages_to_all_pages')) {
                //shown on all pages ...
                $objects2 = Advertisement::get()
                    ->leftJoin('SiteTree_Advertisements', 'Advertisement.ID = AdvertisementID')
                    ->where('AdvertisementID IS NULL');
                if ($objects2->count()) {
                    $array += $objects2->map('ID', 'ID')->toArray();
                }
            }
        }
        return Advertisement::get()->filter(['ID' => $array]);
    }

    /*
    protected function getResizedAdvertisements(){

    }
    */

    protected function classHasAdvertisements($className)
    {
        //assumptions:
        //1. in general YES
        //2. if list of WITH is shown then it must be in that
        //3. otherwise check if it is specifically excluded (WITHOUT)
        $result = true;
        $inc =  Config::inst()->get(AdvertisementDecorator::class, "page_classes_with_advertisements");
        $exc =  Config::inst()->get(AdvertisementDecorator::class, "page_classes_without_advertisements");
        if (is_array($inc) && count($inc)) {
            $result = false;
            if (in_array($className, $inc)) {
                $result = true;
            }
        } elseif (is_array($exc) && count($exc) && in_array($className, $exc)) {
            $result = false;
        }
        return $result;
    }
}
