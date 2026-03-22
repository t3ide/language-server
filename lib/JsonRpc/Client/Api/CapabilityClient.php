<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Api;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\Registration;
use T3IDE\LanguageServerProtocol\Structure\RegistrationParams;
use T3IDE\LanguageServerProtocol\Structure\Unregistration;
use T3IDE\LanguageServerProtocol\Structure\UnregistrationParams;

final class CapabilityClient
{
    public function __construct(private readonly RpcClientProxy $client)
    {
    }

    /**
     * @return Future<null>
     */
    public function registerCapability(Registration ...$registrations): Future
    {
        return $this->client->request(RequestMethods::REGISTRATION_REQUEST, new RegistrationParams(array_values($registrations)));
    }

    /**
     * @return Future<null>
     */
    public function unregisterCapability(Unregistration ...$unregistrations): Future
    {
        return $this->client->request(RequestMethods::UNREGISTRATION_REQUEST, new UnregistrationParams(array_values($unregistrations)));
    }
}
