<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Server;

use Amp\CompositeException;
use Amp\Future;
use Psr\Log\LoggerInterface as PsrLogger;
use T3IDE\LanguageServer\JsonRpc\Client\Connection\AbstractClientConnection;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionFactoryInterface;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Request\RequestHandlerInterface;

use function Amp\async;

abstract class AbstractServer implements JsonRpcServerInterface
{
    protected JsonRpcServerStatus $status = JsonRpcServerStatus::Stopped;

    /**
     * @var array<int,ClientSessionInterface>
     */
    protected array $clientSessions = [];

    /**
     * @var list<\Closure(JsonRpcServerInterface):void>
     */
    protected array $onStart = [];

    /**
     * @var list<\Closure(JsonRpcServerInterface):void>
     */
    protected array $onStop = [];

    public function __construct(
        protected readonly ClientSessionFactoryInterface $clientSessionFactory,
        protected readonly PsrLogger $logger,
    ) {
    }

    abstract protected function startPrepare(RequestHandlerInterface $requestHandler): void;
    abstract protected function startStart(RequestHandlerInterface $requestHandler): void;
    abstract protected function stopCleanup(): void;
    abstract protected function stopFinal(): void;
    abstract protected function clientHandled(): void;

    public function getStatus(): JsonRpcServerStatus
    {
        return $this->status;
    }

    public function onStart(\Closure $onStart): void
    {
        $this->onStart[] = $onStart;
    }

    public function onStop(\Closure $onStop): void
    {
        $this->onStop[] = $onStop;
    }

    public function start(RequestHandlerInterface $requestHandler): void
    {
        if ($this->status !== JsonRpcServerStatus::Stopped) {
            throw new \Error('Cannot start server: ' . $this->status->getLabel());
        }

        if (\ini_get('zend.assertions') === '1') {
            $this->logger->warning(
                'Running in production with assertions enabled is not recommended; it has a negative impact ' .
                'on performance. Disable assertions in php.ini (zend.assertions = -1) for best performance.'
            );
        }

        if (\extension_loaded('xdebug')) {
            $this->logger->warning("The 'xdebug' extension is loaded, which has a major impact on performance.");
        }

        $this->logger->debug('Starting server');
        $this->status = JsonRpcServerStatus::Starting;

        try {
            $futures = [];
            foreach ($this->onStart as $onStart) {
                $futures[] = async($onStart, $this);
            }

            [$exceptions] = Future\awaitAll($futures);

            if (!empty($exceptions)) {
                throw new CompositeException($exceptions);
            }

            $this->startPrepare($requestHandler);

            $this->logger->info('Started server');
            $this->status = JsonRpcServerStatus::Started;

            $this->startStart($requestHandler);
        } catch (\Throwable $exception) {
            try {
                $this->logger->error('Exception while starting server', [$exception->getMessage()]);
                $this->status = JsonRpcServerStatus::Started;
                $this->stop();
            } finally {
                throw $exception;
            }
        }
    }

    protected function handleClient(
        AbstractClientConnection $connection,
        RequestHandlerInterface $requestHandler,
    ): void {
        $id = $connection->id;
        try {
            if ($this->status !== JsonRpcServerStatus::Started) {
                $connection->close();
                return;
            }

            $this->clientSessions[$id] = $clientSession = $this->clientSessionFactory->createClientSession(
                $requestHandler,
                $connection,
                $this->logger
            );

            try {
                $clientSession->start();
            } finally {
                unset($this->clientSessions[$id]);
            }
        } catch (\Throwable $exception) {
            $this->logger->error(
                sprintf('Exception while handling client (id: %d)', $id),
                array_merge(
                    $connection->getLogContext(),
                    [
                        'exception' => $exception,
                        'exceptionType' => get_class($exception),
                        'exceptionMessage' => $exception->getMessage(),
                        $exception->getTraceAsString(),
                    ]
                )
            );
            $connection->close();
        }
        $this->clientHandled();
    }

    public function stop(): void
    {
        if ($this->status === JsonRpcServerStatus::Stopped || $this->status === JsonRpcServerStatus::Stopping) {
            return;
        }

        if ($this->status !== JsonRpcServerStatus::Started) {
            throw new \Error('Cannot stop server: ' . $this->status->getLabel());
        }

        $this->logger->info('Stopping server');
        $this->status = JsonRpcServerStatus::Stopping;

        $this->stopCleanup();

        $futures = [];
        foreach ($this->onStop as $onStop) {
            $futures[] = async($onStop, $this);
        }

        [$onStopExceptions] = Future\awaitAll($futures);

        $futures = [];
        foreach ($this->clientSessions as $clientSession) {
            $futures[] = async($clientSession->getDriver()->stop(...));
        }

        [$driverExceptions] = Future\awaitAll($futures);

        $exceptions = \array_merge($onStopExceptions, $driverExceptions);

        $this->logger->debug('Stopped server');
        $this->status = JsonRpcServerStatus::Stopped;

        $this->stopFinal();

        if (!empty($exceptions)) {
            throw new CompositeException($exceptions);
        }
    }
}
