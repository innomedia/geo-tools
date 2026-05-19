<?php

namespace Innomedia\RobotsTxt\Controllers;

use Innomedia\RobotsTxt\Builders\RobotsTxtBuilder;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;

class RobotsTxtController extends Controller
{
    private static $allowed_actions = [
        'index',
    ];

    public function index(HTTPRequest $request): HTTPResponse
    {
        /** @var RobotsTxtBuilder $builder */
        $builder = RobotsTxtBuilder::create();
        $content = $builder->build();

        $response = $this->getResponse();
        $response->addHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->setBody($content);

        return $response;
    }
}
