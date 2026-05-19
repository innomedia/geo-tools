<?php

namespace Innomedia\RobotsTxt\Services;

use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\SiteConfig\SiteConfig;
use TractorCow\Fluent\State\FluentState;

class LlmsService
{
    use Injectable;
    use Configurable;

    /**
     * @config
     * @var string
     */
    private static $gpt_model = 'gpt-4o';

    /**
     * Extracts plain text from a page, including Elemental areas if present.
     */
    public function extractTextFromPage(SiteTree $page): string
    {
        $content = [];

        // 1. Elemental areas have priority
        if ($page->hasMethod('ElementalArea')) {
            $area = $page->ElementalArea();
            if ($area && $area->exists()) {
                foreach ($area->Elements() as $element) {
                    $elementText = '';

                    // Try to get content intended for search indexing first, as it's cleaner.
                    // IMPORTANT: getContentForSearchIndex() often calls forTemplate() internally,
                    // so we MUST wrap this in a try-catch to prevent "Path cannot be empty" errors
                    // if a template is missing.
                    if ($element->hasMethod('getContentForSearchIndex')) {
                        try {
                            $elementText = $element->getContentForSearchIndex();
                        } catch (\Throwable $e) {
                            // Fail silently and move to fallbacks
                        }
                    }

                    // Fallback: If search index content was empty, try to render or check fields
                    if (empty(trim($elementText))) {
                        try {
                            // We use forTemplate() as a secondary option
                            $html = $element->forTemplate();
                            if ($html) {
                                $elementText = strip_tags($html);
                            }
                        } catch (\Throwable $e) {
                            // Catch both Exception and Error (like ValueError)
                            // If rendering fails, we continue with field fallback
                        }
                    }

                    // Second Fallback: If rendering was empty or failed, check common fields
                    if (empty(trim($elementText))) {
                        $fieldsToCheck = ['HTML', 'Content', 'Text', 'Body', 'Description', 'Title'];
                        foreach ($fieldsToCheck as $fieldName) {
                            if ($element->hasField($fieldName)) {
                                $elementText .= ' ' . strip_tags((string) $element->getField($fieldName));
                            }
                        }
                    }

                    if (!empty(trim($elementText))) {
                        $content[] = trim($elementText);
                    }
                }
            }
        }

        // 2. Standard Content field (only if no elements or as fallback)
        if (empty($content) && $page->Content) {
            $content[] = strip_tags($page->Content);
        }

        $fullText = implode("\n\n", $content);
        // Clean up whitespace: replace multiple spaces/newlines with a single space
        $fullText = preg_replace('/\s+/', ' ', $fullText);
        return trim($fullText);
    }

    /**
     * Sends text to GPT to generate a short summary.
     */
    public function generateSummary(string $text, string $apiKey, string $Locale = "de_DE"): ?string
    {
        if (!$apiKey || !$text) {
            return null;
        }

        $prompt = "Generiere eine kurze, prägnante Zusammenfassung (maximal 2-3 Sätze) für den folgenden Webseiten-Inhalt in dieser Sprache: ". $Locale .". Die Zusammenfassung soll für ein Sprachmodell (LLM) als Kontext dienen:\n\n" . $text;

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        $payload = json_encode([
            'model' => $this->config()->get('gpt_model'),
            'messages' => [
                ['role' => 'system', 'content' => 'Du bist ein hilfreicher Assistent, der Webseiten-Inhalte für LLMs zusammenfasst und da.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.5,
            'max_tokens' => 150
        ]);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return null;
        }

        $result = json_decode($response, true);
        return $result['choices'][0]['message']['content'] ?? null;
    }

    /**
     * Updates summaries for all pages linked in SiteConfig's LLMS chapters.
     */
    public function updateSummariesForSiteConfig(SiteConfig $config, bool $force = false)
    {
        $apiKey = $config->LlmsGptApiKey;
        if (!$apiKey) {
            return;
        }

        // If Fluent is available, we want to make sure we are working within the correct locale
        // especially when called from onAfterWrite.
        if (class_exists(FluentState::class)) {
            $locale = FluentState::singleton()->getLocale();
            if ($locale) {
                // Ensure the config is loaded for the current locale if it's not already
                // SiteConfig::current_site_config() usually does this, but we are passed a $config object
                $this->processSummariesForConfig($config, $apiKey, $force);
                return;
            }
        }

        $this->processSummariesForConfig($config, $apiKey, $force);
    }

    protected function processSummariesForConfig(SiteConfig $config, string $apiKey, bool $force = false)
    {
        $summaries = json_decode((string) $config->LlmsPageSummaries, true);
        if (!is_array($summaries) || $force) {
            $summaries = [];
        }

        $pagesToProcess = [];
        foreach ($config->LlmsChapters() as $chapter) {
            foreach ($chapter->Pages() as $page) {
                $pagesToProcess[$page->ID] = $page;
            }
        }

        $changed = false;
        foreach ($pagesToProcess as $id => $page) {
            // Only update if not already summarized or if forced.
            if ($force || empty($summaries[$id])) {
                $text = $this->extractTextFromPage($page);
                if ($text) {
                    $summary = $this->generateSummary($text, $apiKey, $page->Locale);
                    if ($summary) {
                        $summaries[$id] = $summary;
                        $changed = true;
                    }
                }
            }
        }
        if ($changed) {
            $config->LlmsPageSummaries = json_encode($summaries);
            // We use write() but we ensure in onAfterWrite that we don't loop.
            $config->write();
        }
    }
}
