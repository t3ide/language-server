<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Diagnostics;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use T3IDE\LanguageServerProtocol\Structure\Diagnostic;
use T3IDE\LanguageServerProtocol\Structure\TextDocumentItem;

/**
 * Runs multiple diagnostics providers and merges their results.
 */
final class AggregateDiagnosticsProvider implements DiagnosticsProviderInterface
{
    /**
     * @param list<DiagnosticsProviderInterface> $providers
     */
    public function __construct(private readonly array $providers, private readonly LoggerInterface $logger = new NullLogger())
    {
    }

    public function name(): string
    {
        return implode(', ', array_map(static fn (DiagnosticsProviderInterface $provider): string => $provider->name(), $this->providers));
    }

    /**
     * @return list<Diagnostic>
     */
    public function provideDiagnostics(TextDocumentItem $textDocument): array
    {
        $diagnostics = [];
        foreach ($this->providers as $provider) {
            try {
                foreach ($provider->provideDiagnostics($textDocument) as $diagnostic) {
                    if ($diagnostic->code === null) {
                        $diagnostic->code = $provider->name();
                    }
                    $diagnostics[] = $diagnostic;
                }
            } catch (\Throwable $exception) {
                $this->logger->error(sprintf('Diagnostics provider "%s" failed: %s', $provider->name(), $exception->getMessage()));
            }
        }

        return $diagnostics;
    }
}
