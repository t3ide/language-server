<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Request;

use Amp\Cancellation;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Request\Message as RequestMessage;
use T3IDE\LanguageServer\JsonRpc\Rpc\Message;

/**
 * @phpstan-import-type BodyType from RequestMessage
 */
class ServerRequest extends RequestMessage implements ServerRequestInterface
{
    private const PROTOCOL_VERSION = '2.0';

    /**
     * @var array<string, mixed>
     */
    protected array $attributes = [];

    /**
     * @var array<array-key, mixed>|null
     */
    protected ?array $parsedBody = null;
    protected ?Message $concreteMessage;
    protected ClientSessionInterface $client;
    protected ?Cancellation $cancellation = null;

    /**
     * Constructor, the only place to set all parameters of this Request.
     *
     * @param BodyType $body
     * @param array<array-key, mixed> $headers
     */
    public function __construct(ClientSessionInterface $client, $body = null, array $headers = [])
    {
        parent::__construct(self::PROTOCOL_VERSION, $body, $headers);
        $this->client = $client;
    }

    public function getClient(): ClientSessionInterface
    {
        return $this->client;
    }

    /**
     * Retrieve concrete RPC Message types.
     *
     * @return Message|null The deserialized body parameters, if any.
     *                      These will typically be an array or object.
     */
    public function getMessage(): ?Message
    {
        return $this->concreteMessage;
    }

    /**
     * Return an instance with the specified RPC message.
     *
     * These MAY be injected during instantiation.
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated body parameters.
     *
     * @param Message|null $data The concrete RPC Message
     *
     * @throws \InvalidArgumentException if an unsupported argument type is
     *                                   provided
     *
     * @return static
     */
    public function withMessage(?Message $data): self
    {
        $clonedObject = clone $this;
        $clonedObject->concreteMessage = $data;
        return $clonedObject;
    }

    /**
     * Retrieve parsed body array.
     *
     * @return array<array-key, mixed>|null the deserialized body array, if any
     */
    public function getParsedBody(): ?array
    {
        return $this->parsedBody;
    }

    /**
     * Return parsed body array.
     *
     * These MAY be injected during instantiation.
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated body parameters.
     *
     * @param array<array-key, mixed>|null $data The concrete RPC Message
     *
     * @throws \InvalidArgumentException if an unsupported argument type is
     *                                   provided
     *
     * @return static
     */
    public function withParsedBody(?array $data): self
    {
        $clonedObject = clone $this;
        $clonedObject->parsedBody = $data;
        return $clonedObject;
    }

    /**
     * Retrieve attributes derived from the request.
     *
     * The request "attributes" may be used to allow injection of any
     * parameters derived from the request: e.g., the results of path
     * match operations; the results of decrypting cookies; the results of
     * deserializing non-form-encoded message bodies; etc. Attributes
     * will be application and request specific, and CAN be mutable.
     *
     * @return array attributes derived from the request
     */
    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Retrieve a single derived request attribute.
     *
     * Retrieves a single derived request attribute as described in
     * getAttributes(). If the attribute has not been previously set, returns
     * the default value as provided.
     *
     * This method obviates the need for a hasAttribute() method, as it allows
     * specifying a default value to return if the attribute is not found.
     *
     * @see getAttributes()
     *
     * @param string $name the attribute name
     * @param mixed $default default value to return if the attribute does not exist
     *
     * @return mixed
     */
    public function getAttribute(string $name, $default = null)
    {
        return $this->attributes[$name] ?? $default;
    }

    /**
     * Return an instance with the specified derived request attribute.
     *
     * This method allows setting a single derived request attribute as
     * described in getAttributes().
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated attribute.
     *
     * @see getAttributes()
     *
     * @param string $name the attribute name
     * @param mixed $value the value of the attribute
     *
     * @return static
     */
    public function withAttribute(string $name, $value): ServerRequestInterface
    {
        $clonedObject = clone $this;
        $clonedObject->attributes[$name] = $value;
        return $clonedObject;
    }

    /**
     * Return an instance that removes the specified derived request attribute.
     *
     * This method allows removing a single derived request attribute as
     * described in getAttributes().
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that removes
     * the attribute.
     *
     * @see getAttributes()
     *
     * @param string $name the attribute name
     *
     * @return static
     */
    public function withoutAttribute(string $name): ServerRequestInterface
    {
        $clonedObject = clone $this;
        if (!isset($clonedObject->attributes[$name])) {
            return $clonedObject;
        }
        unset($clonedObject->attributes[$name]);
        return $clonedObject;
    }

    /**
     * Returns the cancellation instance.
     *
     * Depending on the client/server and the specific protocol, long running methods
     * could be canceled by the client. This method returns the cancellation instance
     * that can be used to cancel the request.
     */
    public function getCancellation(): ?Cancellation
    {
        return $this->cancellation;
    }

    /**
     * Return an instance with the specified cancellation.
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated cancellation.
     *
     * @return static
     */
    public function withCancellation(Cancellation $cancellation): self
    {
        $clonedObject = clone $this;
        $clonedObject->cancellation = $cancellation;
        return $clonedObject;
    }

    /**
     * Return an instance that removes the specified cancellation.
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated cancellation.
     *
     * @return static
     */
    public function withoutCancellation(): self
    {
        $clonedObject = clone $this;
        $clonedObject->cancellation = null;
        return $clonedObject;
    }
}
