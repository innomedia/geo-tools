<?php

namespace Innomedia\RobotsTxt\Extensions;

use Innomedia\RobotsTxt\Models\LlmsChapter;
use Innomedia\RobotsTxt\Services\LlmsService;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\DataExtension;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use Innomedia\RobotsTxt\Builders\LlmsTxtBuilder;

/**
 * @property string $AdditionalRobotsTxtLines
 * @property bool $IncludeDefaultDisallowedPaths
 * @property bool $IncludeShowInSearchExclusions
 * @property bool $IncludeWillrNoindexExclusions
 * @property bool $IncludeSitemapReference
 * @property string $LlmsSiteDescription
 * @property string $LlmsGptApiKey
 * @property string $LlmsPageSummaries
 * @property string $LlmsContactInfo
 * @method \SilverStripe\ORM\HasManyList LlmsChapters()
 */
class RobotsTxtSiteConfigExtension extends DataExtension
{
    private static $db = [
        'AdditionalRobotsTxtLines' => 'Text',
        'IncludeDefaultDisallowedPaths' => 'Boolean',
        'IncludeShowInSearchExclusions' => 'Boolean',
        'IncludeWillrNoindexExclusions' => 'Boolean',
        'IncludeSitemapReference' => 'Boolean',
        'LlmsSiteDescription' => 'Text',
        'LlmsGptApiKey' => 'Varchar(255)',
        'LlmsPageSummaries' => 'Text', // JSON storage for page summaries
        'ForceLlmsSummariesUpdate' => 'Boolean',
        'LlmsContactInfo' => 'Text',
    ];

    private static $has_many = [
        'LlmsChapters' => LlmsChapter::class,
    ];

    private static $defaults = [
        'IncludeDefaultDisallowedPaths' => true,
        'IncludeShowInSearchExclusions' => true,
        'IncludeWillrNoindexExclusions' => true,
        'IncludeSitemapReference' => true,
    ];

    public function updateCMSFields(FieldList $fields)
    {
        // Robots.txt Tab
        $fields->addFieldsToTab('Root.RobotsTxt', [
            CheckboxField::create('IncludeDefaultDisallowedPaths', 'Standardmäßig blockierte Pfade einschließen')
                ->setDescription('Schließt allgemeine technische Verzeichnisse (z. B. /cms/, /resources/) automatisch aus, um Suchmaschinen sauber zu halten.'),
            CheckboxField::create('IncludeShowInSearchExclusions', 'Seiten ausschließen, die nicht in der Suche erscheinen sollen')
                ->setDescription('Berücksichtigt die Einstellung "In Suche anzeigen" in den Seiteneinstellungen und blockiert diese Seiten für Crawler.'),
            CheckboxField::create('IncludeWillrNoindexExclusions', 'Sitemap-Ausschlüsse berücksichtigen')
                ->setDescription('Wenn ein SEO-Sitemap-Modul installiert ist, werden Seiten, die dort ausgeschlossen wurden, hier ebenfalls blockiert.'),
            CheckboxField::create('IncludeSitemapReference', 'Link zur Sitemap hinzufügen')
                ->setDescription('Fügt automatisch eine "Sitemap: ..." Zeile hinzu, damit Suchmaschinen Ihre Sitemap sofort finden.'),
            TextareaField::create('AdditionalRobotsTxtLines', 'Zusätzliche robots.txt Anweisungen')
                ->setDescription('Hier können Sie manuell eigene Zeilen hinzufügen. Diese werden exakt so übernommen, wie sie hier stehen. Eine falsche Syntax kann die Indexierung Ihrer Website beeinflussen – Nutzung auf eigene Gefahr.')
                ->setRows(10),
        ], 'Main');

        $fields->fieldByName('Root.RobotsTxt')->setTitle('Robots.txt');

        // LLMS.txt Tab
        $fields->addFieldsToTab('Root.LLMsTxt', [
            HeaderField::create('LLMsTxtHeader', 'LLMs.txt Konfiguration'),
            TextareaField::create('LlmsSiteDescription', 'Seitenbeschreibung')
                ->setDescription('Geben Sie eine kurze, prägnante Beschreibung Ihrer Website an, die für Sprachmodelle (LLMs) hilfreich ist.'),
            TextareaField::create('LlmsContactInfo', 'Kontaktinformationen')
                ->setDescription('Geben Sie hier Kontaktinformationen an (z.B. E-Mail, Telefon), die in der llms.txt erscheinen sollen.')
                ->setRows(2),
            TextField::create('LlmsGptApiKey', 'GPT API Key')
                ->setDescription('Wird benötigt, um automatisch Zusammenfassungen für die verknüpften Seiten zu generieren.'),
            CheckboxField::create('ForceLlmsSummariesUpdate', 'Zusammenfassungen für alle Seiten neu generieren')
                ->setDescription('Aktivieren Sie dieses Feld und speichern Sie, um die KI-Zusammenfassungen für alle in den Kapiteln ausgewählten Seiten sofort zu aktualisieren (bestehende Texte werden überschrieben).'),
            GridField::create(
                'LlmsChapters',
                'Kapitel für LLMs.txt',
                $this->owner->LlmsChapters(),
                GridFieldConfig_RecordEditor::create()
                    ->addComponent(new GridFieldOrderableRows('SortOrder'))
            )->setDescription('Definieren Sie bis zu 10 Kapitel mit relevanten Seiten. Das System generiert automatisch KI-Zusammenfassungen für diese Seiten.'),
            HeaderField::create('LlmsPreviewHeader', 'Vorschau der generierten llms.txt'),
            LiteralField::create('LlmsPreview', sprintf(
                '<div class="field"><label class="left">Vorschau</label><div class="middleColumn"><pre style="background: #f4f4f4; padding: 10px; border: 1px solid #ccc; white-space: pre-wrap; word-break: break-all;">%s</pre></div></div>',
                $this->owner->getLlmsPreview()
            ))
        ]);

        $fields->fieldByName('Root.LLMsTxt')->setTitle('LLMs.txt');
    }

    public function onBeforeWrite()
    {
        parent::onBeforeWrite();

        // One-shot trigger: run generation whenever checkbox is set on save
        if (!$this->owner->ForceLlmsSummariesUpdate) {
            return;
        }

        // Always unset the checkbox after handling this save trigger
        $this->owner->ForceLlmsSummariesUpdate = false;

        if (!$this->owner->LlmsGptApiKey) {
            return;
        }

        // Persisting happens in the current write cycle (no nested write required)
        LlmsService::create()->updateSummariesForSiteConfig($this->owner, true, false);
    }

    public function getLlmsPreview()
    {
        return htmlspecialchars(LlmsTxtBuilder::create()->build());
    }
}
