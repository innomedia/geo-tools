<?php

namespace Innomedia\RobotsTxt\Tests\PHP;

use Innomedia\RobotsTxt\Builders\RobotsTxtBuilder;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\CMS\Model\SiteTree;

class RobotsTxtBuilderTest extends SapphireTest
{
    protected static $fixture_file = null;

    public function testDefaultDisallowedPaths()
    {
        $config = SiteConfig::current_site_config();
        $config->IncludeDefaultDisallowedPaths = true;
        $config->write();

        $builder = RobotsTxtBuilder::create();
        $output = $builder->build();

        $this->assertStringContainsString('Disallow: /cms/', $output);
        $this->assertStringContainsString('Disallow: /resources/', $output);
    }

    public function testNoDevByDefault()
    {
        $builder = RobotsTxtBuilder::create();
        $output = $builder->build();

        $this->assertStringNotContainsString('Disallow: /dev/', $output);
    }

    public function testShowInSearchExclusion()
    {
        $page = new SiteTree();
        $page->Title = 'Hidden Page';
        $page->ShowInSearch = false;
        $page->write();
        $page->copyVersionToStage('Stage', 'Live');

        $config = SiteConfig::current_site_config();
        $config->IncludeShowInSearchExclusions = true;
        $config->write();

        $builder = RobotsTxtBuilder::create();
        $output = $builder->build();

        $this->assertStringContainsString('Disallow: ' . $page->Link(), $output);
    }

    public function testCustomLines()
    {
        $config = SiteConfig::current_site_config();
        $config->AdditionalRobotsTxtLines = "Disallow: /custom-path/\nAllow: /custom-path/public/";
        $config->write();

        $builder = RobotsTxtBuilder::create();
        $output = $builder->build();

        $this->assertStringContainsString("# Custom additions\nDisallow: /custom-path/\nAllow: /custom-path/public/", $output);
    }
}
