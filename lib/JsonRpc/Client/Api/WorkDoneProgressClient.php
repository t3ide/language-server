<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Api;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServer\WorkDoneProgress\WorkDoneToken;
use T3IDE\LanguageServerProtocol\Notification\NotificationMethods;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\ProgressParams;
use T3IDE\LanguageServerProtocol\Structure\WorkDoneProgressCreateParams;

final class WorkDoneProgressClient
{
    public function __construct(private readonly RpcClientProxy $client)
    {
    }

    /**
     * @return Future<null>
     */
    public function create(WorkDoneToken $token): Future
    {
        return $this->client->request(
            RequestMethods::WORK_DONE_PROGRESS_CREATE_REQUEST,
            new WorkDoneProgressCreateParams($token->__toString())
        );
    }

    public function begin(
        WorkDoneToken $token,
        string $title,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void {
        self::assertIsValidPercentage($percentage);

        $this->notify($token, [
            'kind' => 'begin',
            'title' => $title,
            'message' => $message,
            'percentage' => $percentage,
            'cancellable' => $cancellable,
        ]);
    }

    public function report(
        WorkDoneToken $token,
        ?string $message = null,
        ?int $percentage = null,
        ?bool $cancellable = null
    ): void {
        self::assertIsValidPercentage($percentage);

        $this->notify($token, [
            'kind' => 'report',
            'message' => $message,
            'percentage' => $percentage,
            'cancellable' => $cancellable,
        ]);
    }

    public function end(WorkDoneToken $token, ?string $message = null): void
    {
        $this->notify($token, [
            'kind' => 'end',
            'message' => $message,
        ]);
    }

    private static function assertIsValidPercentage(?int $percentage): void
    {
        if (!($percentage === null || $percentage >= 0 && $percentage <= 100)) {
            throw new \InvalidArgumentException(
                'The percentage must be an integer comprised between 0 and 100.',
            );
        }
    }

    /**
     * @param array<string, bool|int|string|null> $value
     */
    private function notify(WorkDoneToken $token, array $value): void
    {
        assert(in_array($value['kind'], ['begin', 'report', 'end']));
        $this->client->notify(NotificationMethods::PROGRESS_NOTIFICATION, new ProgressParams((string)$token, $value));
    }
}
