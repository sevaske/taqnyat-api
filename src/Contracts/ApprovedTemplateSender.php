<?php

declare(strict_types=1);

namespace Sevaske\Taqnyat\Contracts;

use Sevaske\Taqnyat\Exception\TaqnyatException;
use Sevaske\Taqnyat\Message\ApprovedTemplateMessage;
use Sevaske\Taqnyat\Response\SendSmsResponse;

/**
 * Sending by templates approved in the Taqnyat account. Separate from {@see SmsSender},
 * so existing implementations of it keep working.
 */
interface ApprovedTemplateSender
{
    /**
     * @throws TaqnyatException
     */
    public function sendApproved(ApprovedTemplateMessage $message): SendSmsResponse;
}
