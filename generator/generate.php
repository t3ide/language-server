<?php

declare(strict_types=1);

use Nette\PhpGenerator\Literal;
use Nette\PhpGenerator\PhpFile;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Notification\NotificationDefinitions;

require_once __DIR__ . '/../vendor/autoload.php';

const PATH = __DIR__ . '/../lib/Event/Notifications/';
const CLASS_NAMESPACE = 'T3IDE\LanguageServer\Event\Notifications';

$eventMappings = [];

foreach (NotificationDefinitions::REQUESTS_MAPPING as $method => $config) {
    $exploded = explode('/', $method);
    if ($exploded[0] === '$') {
        array_shift($exploded);
    }
    $explodedUcFirst = array_map('ucfirst', $exploded);
    $namespaceCandidates = $explodedUcFirst;
    array_pop($namespaceCandidates);
    $className = preg_replace('/notification$/i', '', $config['typeName']) . 'Event';
    $classNamespace = CLASS_NAMESPACE . (empty($namespaceCandidates) ? '' : '\\' . implode('\\', $namespaceCandidates));
    $eventMappings[$method] = new Literal('\\' . $classNamespace . '\\' . $className . '::class');

    $file = new PhpFile()
        ->addComment('This file is auto-generated')
        ->setStrictTypes();

    $namespace = $file
        ->addNamespace($classNamespace);
    $class = $namespace->addClass($className)
        ->setReadOnly();

    $constructor = $class->addMethod('__construct');

    if (($config['params'] ?? null) && $config['params'] !== 'null') {
        $constructor
            ->addPromotedParameter('parameter')
            ->setType($config['params'])
            ->setPublic()
        ;
    }

    $constructor
        ->addPromotedParameter('request')
        ->setType(ServerRequestInterface::class)
        ->setPublic()
    ;

    $path = PATH . implode('/', $namespaceCandidates) . '/';
    if (!file_exists($path)) {
        mkdir($path, 0o777, true);
    }
    file_put_contents($path . $className . '.php', (string)$file);
}

$eventMappingFile = new PhpFile()
    ->addComment('This file is auto-generated.')
    ->setStrictTypes();
$eventMappingConstant = $eventMappingFile->addNamespace(CLASS_NAMESPACE)
    ->addClass('LspEventMappings')
    ->addConstant('MAPPING', $eventMappings);

file_put_contents(PATH . 'LspEventMappings.php', (string)$eventMappingFile);
