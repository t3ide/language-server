<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Tests\Unit\Handler\Core;

use PHPUnit\Framework\TestCase;
use T3IDE\LanguageServer\Core\Constants\LspClientAttributes;
use T3IDE\LanguageServer\Handler\Core\SetTraceHandler;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServerProtocol\Enumeration\TraceValue;
use T3IDE\LanguageServerProtocol\Structure\SetTraceParams;

final class SetTraceHandlerTest extends TestCase
{
    public function testStoresTraceLevelOnClientSession(): void
    {
        $client = $this->createMock(ClientSessionInterface::class);
        $client->expects(self::once())->method('setAttribute')->with(LspClientAttributes::TRACE_LEVEL, TraceValue::ValueVerbose);
        $request = $this->createMock(ServerRequestInterface::class);
        $request->expects(self::once())->method('getClient')->willReturn($client);

        (new SetTraceHandler())->setTrace(new SetTraceParams(TraceValue::ValueVerbose), $request);
    }
}
