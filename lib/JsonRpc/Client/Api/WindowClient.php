<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Api;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServerProtocol\Enumeration\MessageType;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\LogTraceParams;
use T3IDE\LanguageServerProtocol\Structure\LogMessageParams;
use T3IDE\LanguageServerProtocol\Structure\MessageActionItem;
use T3IDE\LanguageServerProtocol\Structure\ShowDocumentParams;
use T3IDE\LanguageServerProtocol\Structure\ShowDocumentResult;
use T3IDE\LanguageServerProtocol\Structure\ShowMessageParams;
use T3IDE\LanguageServerProtocol\Structure\ShowMessageRequestParams;

final class WindowClient
{
    public function __construct(private readonly RpcClientProxy $client)
    {
    }

    public function showError(string $message): void
    {
        $this->show(MessageType::TypeError, $message);
    }

    public function showWarning(string $message): void
    {
        $this->show(MessageType::TypeWarning, $message);
    }

    public function showInfo(string $message): void
    {
        $this->show(MessageType::TypeInfo, $message);
    }

    public function showLog(string $message): void
    {
        $this->show(MessageType::TypeLog, $message);
    }

    public function logError(string $message): void
    {
        $this->logInternal(MessageType::TypeError, $message);
    }

    public function logWarning(string $message): void
    {
        $this->logInternal(MessageType::TypeWarning, $message);
    }

    public function logInfo(string $message): void
    {
        $this->logInternal(MessageType::TypeInfo, $message);
    }

    public function log(string $message): void
    {
        $this->logInternal(MessageType::TypeLog, $message);
    }

    /**
     * @param list<MessageActionItem> $actions
     *
     * @return Future<MessageActionItem|null>
     */
    public function requestMessage(
        MessageType $type,
        string $message,
        array $actions = [],
    ): Future {
        return $this->client->request(RequestMethods::SHOW_MESSAGE_REQUEST, new ShowMessageRequestParams($type, $message, $actions));
    }

    /**
     * @return Future<ShowDocumentResult>
     */
    public function showDocument(ShowDocumentParams $params): Future
    {
        return $this->client->request(RequestMethods::SHOW_DOCUMENT_REQUEST, $params);
    }

    public function logTrace(string $message, ?string $verbose = null): void
    {
        $this->client->notify(NotificationMethods::LOG_TRACE_NOTIFICATION, new LogTraceParams($message, $verbose));
    }

    private function show(MessageType $type, string $message): void
    {
        $this->client->notify(NotificationMethods::SHOW_MESSAGE_NOTIFICATION, new ShowMessageParams($type, $message));
    }

    private function logInternal(MessageType $type, string $message): void
    {
        $this->client->notify(NotificationMethods::LOG_MESSAGE_NOTIFICATION, new LogMessageParams($type, $message));
    }
}
