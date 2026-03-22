<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\JsonRpc\Client\Api;

use Amp\Future;
use T3IDE\LanguageServer\JsonRpc\Client\RpcClientProxy;
use T3IDE\LanguageServerProtocol\Request\RequestMethods;
use T3IDE\LanguageServerProtocol\Structure\ApplyWorkspaceEditParams;
use T3IDE\LanguageServerProtocol\Structure\ApplyWorkspaceEditResult;
use T3IDE\LanguageServerProtocol\Structure\ConfigurationItem;
use T3IDE\LanguageServerProtocol\Structure\ConfigurationParams;
use T3IDE\LanguageServerProtocol\Structure\WorkspaceEdit;

final class WorkspaceClient
{
    public function __construct(private readonly RpcClientProxy $client)
    {
    }

    /**
     * @return Future<ApplyWorkspaceEditResult>
     */
    public function applyEdit(WorkspaceEdit $edit, ?string $label = null): Future
    {
        return $this->client->request(
            RequestMethods::APPLY_WORKSPACE_EDIT_REQUEST,
            new ApplyWorkspaceEditParams($edit, $label)
        );
    }

    /** @return Future<mixed> */
    public function configuration(ConfigurationItem ...$items): Future
    {
        return $this->client->request(
            RequestMethods::CONFIGURATION_REQUEST,
            new ConfigurationParams(array_values($items))
        );
    }

    /** @return Future<mixed> */
    public function workspaceFolders(): Future
    {
        return $this->client->request(RequestMethods::WORKSPACE_FOLDERS_REQUEST, null);
    }

    /** @return Future<null> */
    public function refreshCodeLens(): Future
    {
        return $this->client->request(RequestMethods::CODE_LENS_REFRESH_REQUEST, null);
    }

    /** @return Future<null> */
    public function refreshDiagnostics(): Future
    {
        return $this->client->request(RequestMethods::DIAGNOSTIC_REFRESH_REQUEST, null);
    }

    /** @return Future<null> */
    public function refreshInlayHints(): Future
    {
        return $this->client->request(RequestMethods::INLAY_HINT_REFRESH_REQUEST, null);
    }

    /** @return Future<null> */
    public function refreshInlineValues(): Future
    {
        return $this->client->request(RequestMethods::INLINE_VALUE_REFRESH_REQUEST, null);
    }

    /** @return Future<null> */
    public function refreshSemanticTokens(): Future
    {
        return $this->client->request(RequestMethods::SEMANTIC_TOKENS_REFRESH_REQUEST, null);
    }
}
