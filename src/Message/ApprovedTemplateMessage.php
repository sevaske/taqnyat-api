<?php

declare(strict_types=1);

namespace Sevaske\Taqnyat\Message;

use Sevaske\Taqnyat\Exception\InvalidArgumentException;
use Sevaske\Taqnyat\Message\Concerns\ValidatesAddressing;

/**
 * A message sent by a template approved in the Taqnyat account: only its name and the values
 * of its variables are sent, the text is filled in by Taqnyat.
 *
 *     $message = ApprovedTemplateMessage::create('MySender', '966500000000', 'OTP en', ['code' => '4821']);
 *
 * Unlike {@see SmsMessage::fromTemplate()}, which renders a local template into a plain text body.
 */
final class ApprovedTemplateMessage
{
    use ValidatesAddressing;

    private string $sender;

    /**
     * @var list<PhoneNumber>
     */
    private array $recipients;

    private string $templateName;

    /**
     * @var array<string, string>
     */
    private array $variables;

    private ?string $campaignName = null;

    /**
     * @param iterable<string|int|PhoneNumber>|string|int|PhoneNumber $recipients
     * @param string                                                 $templateName the name of the template in the Taqnyat account
     * @param array<array-key, mixed>                                $variables    values by variable name, without braces
     *
     * @throws InvalidArgumentException
     */
    public function __construct(string $sender, $recipients, string $templateName, array $variables = [])
    {
        $this->sender = self::validateSender($sender);
        $this->recipients = self::parseRecipients($recipients);
        $this->templateName = self::validateTemplateName($templateName);
        $this->variables = self::parseVariables($variables);
    }

    /**
     * @param iterable<string|int|PhoneNumber>|string|int|PhoneNumber $recipients
     * @param array<array-key, mixed>                                $variables
     *
     * @throws InvalidArgumentException
     */
    public static function create(string $sender, $recipients, string $templateName, array $variables = []): self
    {
        return new self($sender, $recipients, $templateName, $variables);
    }

    public function getSender(): string
    {
        return $this->sender;
    }

    /**
     * @return list<PhoneNumber>
     */
    public function getRecipients(): array
    {
        return $this->recipients;
    }

    /**
     * @return list<string>
     */
    public function getRecipientNumbers(): array
    {
        $numbers = [];

        foreach ($this->recipients as $recipient) {
            $numbers[] = $recipient->toString();
        }

        return $numbers;
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }

    /**
     * @return array<string, string>
     */
    public function getVariables(): array
    {
        return $this->variables;
    }

    public function getCampaignName(): ?string
    {
        return $this->campaignName;
    }

    /**
     * Returns a new instance with the campaign name shown in the Taqnyat account.
     */
    public function withCampaignName(string $campaignName): self
    {
        $clone = clone $this;
        $clone->campaignName = $campaignName;

        return $clone;
    }

    /**
     * Returns the request payload for POST /v1/messages.
     *
     * @return array{recipients: list<string>, sender: string, templateName: string, variables?: array<string, string>, campaignName?: string}
     */
    public function toArray(): array
    {
        $payload = [
            'recipients' => $this->getRecipientNumbers(),
            'sender' => $this->sender,
            'templateName' => $this->templateName,
        ];

        if ($this->variables !== []) {
            $payload['variables'] = $this->variables;
        }

        if ($this->campaignName !== null) {
            $payload['campaignName'] = $this->campaignName;
        }

        return $payload;
    }

    private static function validateTemplateName(string $templateName): string
    {
        if (trim($templateName) === '') {
            throw new InvalidArgumentException('Template name must not be empty.');
        }

        return $templateName;
    }

    /**
     * @param array<array-key, mixed> $variables
     *
     * @return array<string, string>
     */
    private static function parseVariables(array $variables): array
    {
        $values = [];

        foreach ($variables as $name => $value) {
            if (!is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException('Template variables must be given by name, e.g. ["code" => "1234"].');
            }

            $isStringable = is_string($value) || is_int($value) || is_float($value)
                || (is_object($value) && method_exists($value, '__toString'));

            if (!$isStringable) {
                throw new InvalidArgumentException(sprintf('Value of template variable "%s" must be a string or a number.', $name));
            }

            $values[$name] = (string) $value;
        }

        return $values;
    }
}
