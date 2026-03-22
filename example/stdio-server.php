<?php

declare(strict_types=1);

use Amp\CancelledException;
use Amp\DeferredCancellation;
use Psr\Log\AbstractLogger;
use Symfony\Component\EventDispatcher\EventDispatcher;
use T3IDE\LanguageServer\Core\Client\Session\LspClientSessionFactory;
use T3IDE\LanguageServer\Core\Dispatcher\RpcDispatcher;
use T3IDE\LanguageServer\Core\Dispatcher\Strategy\CallableStrategy;
use T3IDE\LanguageServer\Core\Handler\Attribute\RpcRequestMethod;
use T3IDE\LanguageServer\Core\Handler\CanRegisterCapabilitiesInterface;
use T3IDE\LanguageServer\Handler\Core\CancelRequestHandler;
use T3IDE\LanguageServer\Handler\Core\ExitAndShutdownHandler;
use T3IDE\LanguageServer\Handler\Core\InitializationHandler;
use T3IDE\LanguageServer\Handler\TextDocument\TextDocumentHandler;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\NotificationMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Server\StdioServer;
use T3IDE\LanguageServer\Middleware\CancellationMiddleware;
use T3IDE\LanguageServer\Middleware\ErrorHandler;
use T3IDE\LanguageServer\Middleware\ExitAndShutdown;
use T3IDE\LanguageServer\Middleware\InitializationConditions;
use T3IDE\LanguageServer\SimpleMiddlewareRequestHandler;
use T3IDE\LanguageServerProtocol\Enumeration\CompletionItemKind;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\CompletionItem;
use T3IDE\LanguageServerProtocol\Structure\CompletionList;
use T3IDE\LanguageServerProtocol\Structure\CompletionOptions;
use T3IDE\LanguageServerProtocol\Structure\CompletionParams;
use T3IDE\LanguageServerProtocol\Structure\ServerCapabilities;

use function Amp\trapSignal;

require_once __DIR__ . '/../vendor/autoload.php';

$completion = new class () implements CanRegisterCapabilitiesInterface {
    /**
     * @return CompletionItem[]|CompletionList|null
     */
    #[RpcRequestMethod(RequestMethods::COMPLETION_REQUEST)]
    public function completion(
        CompletionParams $completionParams,
        ServerRequestInterface $request
    ) {
        $ret = [
            new CompletionItem('Test', null, CompletionItemKind::KindConstant),
            new CompletionItem('Test2', null, CompletionItemKind::KindConstant),
        ];

        if ($request->getCancellation() && $request->getCancellation()->isRequested()) {
            return null;
        }

        return $ret;
    }

    public function registerCapabilities(ServerCapabilities $serverCapabilities): void
    {
        if (!$serverCapabilities->completionProvider) {
            $serverCapabilities->completionProvider = new CompletionOptions([':']);
        } else {
            $serverCapabilities->completionProvider->triggerCharacters = array_merge(
                $serverCapabilities->completionProvider->triggerCharacters,
                [':']
            );
        }
    }
};

$logger = new class () extends AbstractLogger {
    /**
     * @var resource
     */
    private $err;
    /**
     * @var resource
     */
    private $log;
    /**
     * @var resource
     */
    private $flow;
    public function __construct()
    {
        /* @phpstan-ignore assign.propertyType */
        $this->err = fopen('php://stderr', 'w');
        /* @phpstan-ignore assign.propertyType */
        $this->log = fopen(__DIR__ . '/stdio-test-lsp.log', 'w');
        $this->flow = fopen(__DIR__ . '/stdio-test-lsp.flow.log', 'w');
    }

    public function log($level, Stringable|string $message, array $context = []): void
    {
        $time = explode('.', (string)microtime(true));
        $message = json_encode(
            [
                'level' => $level,
                'time' => date('H:i:s.', (int)$time[0]) . $time[1],
                'microtime' => $time,
                'message' => $message,
                'context' => $context,
            ],
            JSON_PRETTY_PRINT
        ) . PHP_EOL . PHP_EOL;
        fwrite($this->err, $message);
        fwrite($this->log, $message);
        if (is_array($context) && isset($context['body'])) {
            $flowContent = '';
            foreach ($context['headers'] ?? [] as $headerName => $headerValues) {
                foreach ($headerValues as $headerValue) {
                    $flowContent .= $headerName . ': ' . $headerValue . "\r\n";
                }
            }
            $flowContent .= "\r\n";
            $flowContent .= $context['body'] . "\r\n";
            fwrite($this->flow, $flowContent);
        }
    }

    public function close()
    {
        fclose($this->err);
        fclose($this->log);
        fclose($this->flow);
    }
};

$logger->info('test language server starting');

$server = new StdioServer(
    new LspClientSessionFactory(),
    $logger,
);

$cancellation = new DeferredCancellation();
$server->onStop(static function () use ($cancellation) {
    $cancellation->cancel();
});

$eventDispatcher = new EventDispatcher();
$rpcDispatcher = new RpcDispatcher(
    new CallableStrategy(RequestMessage::class),
    new CallableStrategy(NotificationMessage::class)
);
$rpcDispatcher
    ->addHandler(new ExitAndShutdownHandler($eventDispatcher))
    ->addHandler(new CancelRequestHandler())
    ->addHandler(new InitializationHandler($logger))
    ->addHandler(new TextDocumentHandler())
    ->addHandler(new $completion());

$server->start(
    new SimpleMiddlewareRequestHandler(
        [
            new ErrorHandler($logger),
            new CancellationMiddleware(),
            new ExitAndShutdown(),
            new InitializationConditions(),
        ],
        $rpcDispatcher
    ),
);
$signal = 0;
try {
    $signal = trapSignal([\SIGHUP, \SIGINT, \SIGQUIT, \SIGTERM], true, $cancellation->getCancellation());
} catch (CancelledException) {
}

$logger->info(sprintf('Received signal %d, stopping LSP server', $signal));

$server->stop();

$logger->close();
