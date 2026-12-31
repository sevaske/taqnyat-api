<?php

declare(strict_types=1);

namespace Sevaske\Taqnyat\Message\Concerns;

use Sevaske\Taqnyat\Exception\InvalidArgumentException;
use Sevaske\Taqnyat\Message\PhoneNumber;

/**
 * Sender and recipients validation shared by the message classes.
 *
 * @internal
 */
trait ValidatesAddressing
{
    private static function validateSender(string $sender): string
    {
        $sender = trim($sender);

        if ($sender === '') {
            throw new InvalidArgumentException('Sender name must not be empty.');
        }

        return $sender;
    }

    /**
     * @param mixed $recipients
     *
     * @return list<PhoneNumber>
     */
    private static function parseRecipients($recipients): array
    {
        $phoneNumbers = [];

        foreach (self::wrapSingleRecipient($recipients) as $recipient) {
            $phoneNumbers[] = PhoneNumber::from($recipient);
        }

        $phoneNumbers = self::removeDuplicates($phoneNumbers);

        if ($phoneNumbers === []) {
            throw new InvalidArgumentException('At least one recipient is required.');
        }

        return $phoneNumbers;
    }

    /**
     * Turns a single recipient into a one-element list; lists are returned as is.
     *
     * @param mixed $recipients
     *
     * @return iterable<mixed>
     */
    private static function wrapSingleRecipient($recipients): iterable
    {
        $isSingleRecipient = is_string($recipients)
            || is_int($recipients)
            || $recipients instanceof PhoneNumber;

        if ($isSingleRecipient) {
            return [$recipients];
        }

        if (is_iterable($recipients)) {
            return $recipients;
        }

        throw new InvalidArgumentException('Recipients must be a phone number or a list of phone numbers.');
    }

    /**
     * @param list<PhoneNumber> $phoneNumbers
     *
     * @return list<PhoneNumber>
     */
    private static function removeDuplicates(array $phoneNumbers): array
    {
        $uniqueByNumber = [];

        foreach ($phoneNumbers as $phoneNumber) {
            $uniqueByNumber[$phoneNumber->toString()] = $phoneNumber;
        }

        return array_values($uniqueByNumber);
    }
}
