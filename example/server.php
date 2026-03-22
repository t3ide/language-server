<?php

declare(strict_types=1);

use Amp\Socket\ResourceServerSocketFactory;
use Psr\Log\AbstractLogger;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionFactory;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;
use T3IDE\LanguageServer\JsonRpc\Request\ServerRequestInterface;
use T3IDE\LanguageServer\JsonRpc\Response\Response;
use T3IDE\LanguageServer\JsonRpc\Response\ResponseInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\ResponseMessage;
use T3IDE\LanguageServer\JsonRpc\Server\SocketServer;
use T3IDE\LanguageServer\Middleware\ErrorHandler;
use T3IDE\LanguageServer\SimpleMiddlewareRequestHandler;

use function Amp\trapSignal;

require_once __DIR__ . '/../vendor/autoload.php';

$logger = new class () extends AbstractLogger {
    /**
     * @var resource
     */
    private $err;
    /**
     * @var resource
     */
    private $log;
    public function __construct()
    {
        /* @phpstan-ignore assign.propertyType */
        $this->err = fopen('php://stderr', 'w');
        /* @phpstan-ignore assign.propertyType */
        $this->log = fopen('t3ide-lsp.log', 'w');
    }

    public function log($level, Stringable|string $message, array $context = []): void
    {
        $message = json_encode(
            [
                'level' => $level,
                'message' => $message,
                'context' => $context,
            ],
            JSON_PRETTY_PRINT
        ) . PHP_EOL . PHP_EOL;
        fwrite($this->err, $message);
        fwrite($this->log, $message);
    }
};

$logger->info('test language server starting');

$server = new SocketServer(
    new ClientSessionFactory(),
    $logger,
    new ResourceServerSocketFactory(),
);

$server->expose('tcp://127.0.0.1:2222');

$server->start(
    new SimpleMiddlewareRequestHandler(
        [
            new ErrorHandler($logger),
        ],
        new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(new ResponseMessage(0, ['test' => 1]));
            }
        },
    ),
);

$signal = trapSignal([\SIGHUP, \SIGINT, \SIGQUIT, \SIGTERM]);

$logger->info(sprintf('Received signal %d, stopping HTTP server', $signal));

$server->stop();
