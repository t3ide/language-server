<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentIdentifier;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;
use T3IDE\LanguageServerProtocol\Structure\VersionedTextDocumentIdentifier;

/**
 * @implements \IteratorAggregate<string,TextDocumentItem>
 */
class Workspace implements \Countable, \IteratorAggregate
{
    /**
     * @var TextDocumentItem[]
     */
    private $documents = [];

    /**
     * @var array<string,int>
     */
    private $documentVersions = [];

    private LoggerInterface $logger;

    public function __construct(?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?: new NullLogger();
    }

    public function has(string $uri): bool
    {
        return isset($this->documents[$uri]);
    }

    public function get(string $uri): TextDocumentItem
    {
        if (!isset($this->documents[$uri])) {
            throw new UnknownDocumentException($uri);
        }

        return $this->documents[$uri];
    }

    public function open(TextDocumentItem $textDocument): void
    {
        $this->documents[$textDocument->uri] = $textDocument;
        $this->documentVersions[$textDocument->uri] = $textDocument->version;
    }

    public function update(VersionedTextDocumentIdentifier $textDocument, string $updatedText): void
    {
        if (!isset($this->documents[$textDocument->uri])) {
            throw new UnknownDocumentException($textDocument->uri);
        }

        $currentVersion = $this->documentVersions[$textDocument->uri];
        if ($currentVersion > $textDocument->version) {
            $this->logger->info(sprintf(
                'Version "%s" of incoming document (%s) is older than current version (%s), ignoring',
                $textDocument->version,
                $textDocument->uri,
                $currentVersion
            ));
            return;
        }

        $this->documents[$textDocument->uri]->text = $updatedText;
        $this->documents[$textDocument->uri]->version = $textDocument->version;
        $this->documentVersions[$textDocument->uri] = $textDocument->version;
    }

    /**
     * @return int<0,max>
     */
    public function openFiles(): int
    {
        return count($this->documents);
    }

    public function remove(TextDocumentIdentifier $identifier): void
    {
        if (!isset($this->documents[$identifier->uri])) {
            return;
        }

        unset($this->documents[$identifier->uri]);
        unset($this->documentVersions[$identifier->uri]);
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return $this->openFiles();
    }

    /**
     * @return \ArrayIterator<string,TextDocumentItem>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->documents);
    }
}
