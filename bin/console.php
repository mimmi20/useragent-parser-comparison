<?php

declare(strict_types = 1);

ini_set('memory_limit', '-1');
ini_set('max_execution_time', '-1');

require_once __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\Console\Application;

$application = new Application();

$parserHelper = new \UserAgentParserComparison\Command\Helper\Parsers();
$application->getHelperSet()->set($parserHelper);

$normalizeHelper = new \UserAgentParserComparison\Command\Helper\Normalize();
$application->getHelperSet()->set($normalizeHelper);

$testsHelper = new \UserAgentParserComparison\Command\Helper\Tests();
$application->getHelperSet()->set($testsHelper);

$application->addCommand(new \UserAgentParserComparison\Command\Test());
$application->addCommand(new \UserAgentParserComparison\Command\Normalize());
$application->addCommand(new \UserAgentParserComparison\Command\Parse());
$application->addCommand(new \UserAgentParserComparison\Command\Analyze());
$application->addCommand(new \UserAgentParserComparison\Command\Compare());

if (file_exists('config.php')) {
    include 'config.php';

    $basePath = '../gh-pages/v' . COMPARISON_VERSION;

    if (isset($pdo) && $pdo instanceof \PDO) {
        $resultHelper = new \UserAgentParserComparison\Command\Helper\Result($pdo);
        $application->getHelperSet()->set($resultHelper);

        $application->addCommand(new \UserAgentParserComparison\Command\InitDb($pdo));
        $application->addCommand(new \UserAgentParserComparison\Command\InitProvider($pdo));
        $application->addCommand(new \UserAgentParserComparison\Command\InitUseragents($pdo));
        $application->addCommand(new \UserAgentParserComparison\Command\InitResults($pdo));
        $application->addCommand(new \UserAgentParserComparison\Command\GenerateIndexPage($pdo, $basePath));
    }
}

$application->run();
