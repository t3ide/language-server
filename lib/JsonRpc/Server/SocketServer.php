<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Server;

use Amp\Socket\BindContext;
use Amp\Socket\ServerSocket;
use Amp\Socket\ServerSocketFactory;
use Amp\Socket\SocketAddress;
use Amp\Socket\SocketException;
use Psr\Log\LoggerInterface as PsrLogger;
use Revolt\EventLoop;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\SocketClient;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionFactoryInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;

class SocketServer extends AbstractServer
{
    /**
     * @var array<string, array{SocketAddress, BindContext|null}>
     */
    private array $addresses = [];

    /**
     * @var list<ServerSocket>
     */
    private array $servers = [];

    public function __construct(
        ClientSessionFactoryInterface $clientSessionFactory,
        PsrLogger $logger,
        private readonly ServerSocketFactory $serverSocketFactory,
    ) {
        parent::__construct($clientSessionFactory, $logger);
    }

    /**
     * Listen for client connections on the given address. The socket server will be created using the
     * {@see ServerSocketFactory} provided to the constructor and the given {@see BindContext}.
     *
     * @throws SocketException
     */
    public function expose(SocketAddress|string $socketAddress, ?BindContext $bindContext = null): void
    {
        if (\is_string($socketAddress)) {
            $socketAddress = SocketAddress\fromString($socketAddress);
        }

        $name = $socketAddress->toString();
        if (isset($this->addresses[$name])) {
            throw new \Error(\sprintf('Already exposing %s on JSONRPC server', $name));
        }

        $this->addresses[$name] = [$socketAddress, $bindContext];
    }

    /**
     * May only be called when the server is running.
     *
     * @return list<ServerSocket>
     */
    public function getServers(): array
    {
        if ($this->status !== JsonRpcServerStatus::Started) {
            throw new \Error('Cannot get the list of socket servers when the JSONRPC server is not running');
        }

        return $this->servers;
    }

    protected function startPrepare(RequestHandlerInterface $requestHandler): void
    {
        /**
         * @var SocketAddress $address
         * @var BindContext|null $bindContext
         */
        foreach ($this->addresses as [$address, $bindContext]) {
            $this->servers[] = $this->serverSocketFactory->listen(
                $address,
                $bindContext
            );
        }
    }
    protected function startStart(RequestHandlerInterface $requestHandler): void
    {
        foreach ($this->servers as $server) {
            $serverName = $server->getAddress()->toString();

            $this->logger->info("Listening on {$serverName}");

            EventLoop::queue(fn() => $this->accept($server, $requestHandler));
        }
    }

    public function start(RequestHandlerInterface $requestHandler): void
    {
        if (empty($this->addresses)) {
            throw new \Error(\sprintf('No bind addresses specified; Call %s::expose() to add some', self::class));
        }
        parent::start($requestHandler);
    }

    private function accept(
        ServerSocket $server,
        RequestHandlerInterface $requestHandler,
    ): void {
        while ($socket = $server->accept()) {
            EventLoop::queue($this->handleClient(...), new SocketClient($socket), $requestHandler);
        }
    }

    protected function stopCleanup(): void
    {
        foreach ($this->servers as $server) {
            $server->close();
        }
    }

    protected function stopFinal(): void
    {
        $this->servers = [];
    }

    protected function clientHandled(): void
    {
    }
}
