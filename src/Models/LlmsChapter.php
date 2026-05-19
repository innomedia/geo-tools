<?php

namespace Innomedia\RobotsTxt\Models;

use Innomedia\RobotsTxt\Extensions\RobotsTxtSiteConfigExtension;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ListboxField;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\DataObject;
use SilverStripe\SiteConfig\SiteConfig;
use TractorCow\Fluent\State\FluentState;

/**
 * @property string $Title
 * @property int $SortOrder
 * @property int $SiteConfigID
 * @method SiteConfig SiteConfig()
 * @method \SilverStripe\ORM\ManyManyList Pages()
 */
class LlmsChapter extends DataObject
{
    private static $table_name = 'RobotsTxt_LlmsChapter';

    private static $singular_name = 'LLMs Kapitel';

    private static $plural_name = 'LLMs Kapitel';

    private static $db = [
        'Title' => 'Varchar(255)',
        'SortOrder' => 'Int',
    ];

    private static $has_one = [
        'SiteConfig' => SiteConfig::class,
    ];

    private static $many_many = [
        'Pages' => SiteTree::class,
    ];

    private static $summary_fields = [
        'Title' => 'Kapitel Titel',
        'Pages.Count' => 'Anzahl Seiten',
    ];

    private static $default_sort = 'SortOrder';

    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields) {
            $fields->removeByName(['SiteConfigID', 'SortOrder', 'Pages']);

            $pages = SiteTree::get();

            // If Fluent is active, we should ensure we get the pages in the current locale context
            if (class_exists(FluentState::class)) {
                $locale = FluentState::singleton()->getLocale();
                if ($locale) {
                    $pages = $pages->setDataQueryParam('Fluent.Locale', $locale);
                }
            }

            $pagesMap = [];
            foreach ($pages as $page) {
                $title = $page->MenuTitle ?: $page->Title;
                // Remove formatting tags like [b], [/b], [i], etc.
                $title = preg_replace('/\[\/?[a-zA-Z*]+\]/', '', (string) $title);
                $pagesMap[$page->ID] = $title;
            }
            
            $fields->addFieldsToTab('Root.Main', [
                TextField::create('Title', 'Kapitel Titel'),
                ListboxField::create('Pages', 'Relevante Seiten', $pagesMap)
                    ->setDescription('Wählen Sie die Seiten aus, die diesem Kapitel zugeordnet werden sollen.')
            ]);
        });

        return parent::getCMSFields();
    }
}
