<?php

namespace Innomedia\RobotsTxt\Builders;

use Innomedia\RobotsTxt\Interfaces\DisallowSourceInterface;
use Innomedia\RobotsTxt\Interfaces\SitemapResolverInterface;
use Innomedia\RobotsTxt\Providers\ShowInSearchDisallowProvider;
use Innomedia\RobotsTxt\Providers\WillrSitemapDisallowProvider;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\SiteConfig\SiteConfig;

class RobotsTxtBuilder
{
    use Injectable;
    use Configurable;

    /**
     * @var string[]
     * @config
     */
    private static $default_disallowed_paths = [
        '/cms/',
        '/resources/',
        '/assets/error-*.html',
        '/assets/_combinedfiles/',
    ];

    /**
     * @var string[]
     * @config
     */
    private static $disallow_sources = [];

    /**
     * @var string|null
     * @config
     */
    private static $sitemap_resolver = null;

    public function build(): string
    {
        $lines = ['User-agent: *'];
        $disallowedPaths = $this->getDisallowedPaths();

        foreach ($disallowedPaths as $path) {
            $lines[] = sprintf('Disallow: %s', $path);
        }

        $sitemapUrl = $this->getSitemapUrl();
        if ($sitemapUrl) {
            $lines[] = '';
            $lines[] = sprintf('Sitemap: %s', $sitemapUrl);
        }

        $customLines = $this->getCustomLines();
        if ($customLines) {
            $lines[] = '';
            $lines[] = '# Zusätzliche manuelle Anweisungen';
            $lines[] = $customLines;
        }

        return implode("\n", $lines);
    }

    protected function getDisallowedPaths(): array
    {
        $config = SiteConfig::current_site_config();
        $paths = [];

        // 1. Default paths from YAML
        if ($config->IncludeDefaultDisallowedPaths) {
            $paths = array_merge($paths, (array) $this->config()->get('default_disallowed_paths'));
        }

        // 2. Paths from providers
        $sources = (array) $this->config()->get('disallow_sources');
        foreach ($sources as $sourceClass) {
            if ($sourceClass === ShowInSearchDisallowProvider::class && !$config->IncludeShowInSearchExclusions) {
                continue;
            }
            if ($sourceClass === WillrSitemapDisallowProvider::class && !$config->IncludeWillrNoindexExclusions) {
                continue;
            }

            /** @var DisallowSourceInterface $source */
            $source = \SilverStripe\Core\Injector\Injector::inst()->get($sourceClass);
            $paths = array_merge($paths, $source->getDisallowedPaths());
        }

        $paths = array_unique($paths);
        sort($paths);

        return $paths;
    }

    protected function getSitemapUrl(): ?string
    {
        $config = SiteConfig::current_site_config();
        if (!$config->IncludeSitemapReference) {
            return null;
        }

        $resolverClass = $this->config()->get('sitemap_resolver');
        if ($resolverClass) {
            /** @var SitemapResolverInterface $resolver */
            $resolver = \SilverStripe\Core\Injector\Injector::inst()->get($resolverClass);
            return $resolver->getSitemapUrl();
        }

        return null;
    }

    protected function getCustomLines(): ?string
    {
        $config = SiteConfig::current_site_config();
        return $config->AdditionalRobotsTxtLines ?: null;
    }
}
