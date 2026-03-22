<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Request;

use Amp\Cancellation;
use Psr\Http\Message\MessageInterface;
use T3IDE\LanguageServer\JsonRpc\Client\Session\ClientSessionInterface;
use T3IDE\LanguageServer\JsonRpc\Rpc\Message;

interface ServerRequestInterface extends MessageInterface
{
    public function getClient(): ClientSessionInterface;

    /**
     * Retrieve concrete RPC Message types.
     *
     * @return Message|null The deserialized body parameters, if any.
     *                      These will typically be an array or object.
     */
    public function getMessage(): ?Message;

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
    public function withMessage(?Message $data): self;

    /**
     * Retrieve concrete RPC Message types.
     *
     * @return array<array-key, mixed>|null The deserialized body array
     */
    public function getParsedBody(): ?array;

    /**
     * Return an instance with the specified RPC message.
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
    public function withParsedBody(?array $data): self;

    /**
     * Retrieve attributes derived from the request.
     *
     * The request "attributes" may be used to allow injection of any
     * parameters derived from the request: e.g., the results of path
     * match operations; the results of decrypting cookies; the results of
     * deserializing non-form-encoded message bodies; etc. Attributes
     * will be application and request specific, and CAN be mutable.
     *
     * @return array<string, mixed> attributes derived from the request
     */
    public function getAttributes(): array;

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
    public function getAttribute(string $name, $default = null);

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
    public function withAttribute(string $name, $value): self;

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
    public function withoutAttribute(string $name): self;

    /**
     * Returns the cancellation instance.
     *
     * Depending on the client/server and the specific protocol, long running methods
     * could be canceled by the client. This method returns the cancellation instance
     * that can be used to cancel the request.
     */
    public function getCancellation(): ?Cancellation;

    /**
     * Return an instance with the specified cancellation.
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated cancellation.
     *
     * @return static
     */
    public function withCancellation(Cancellation $cancellation): self;

    /**
     * Return an instance that removes the specified cancellation.
     *
     * This method MUST be implemented in such a way as to retain the
     * immutability of the message, and MUST return an instance that has the
     * updated cancellation.
     *
     * @return static
     */
    public function withoutCancellation(): self;
}
