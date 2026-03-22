<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Workspace;

class UnknownDocumentException extends \Exception
{
    public function __construct(string $documentUri)
    {
        parent::__construct(sprintf(
            'Unknown text document "%s"',
            $documentUri
        ));
    }
}
