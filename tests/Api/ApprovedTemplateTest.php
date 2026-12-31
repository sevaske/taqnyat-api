<?php

declare(strict_types=1);

namespace Sevaske\Taqnyat\Tests\Api;

use Sevaske\Taqnyat\Exception\ApiException;
use Sevaske\Taqnyat\Exception\InvalidArgumentException;
use Sevaske\Taqnyat\Message\ApprovedTemplateMessage;

final class ApprovedTemplateTest extends ApiTestCase
{
    private const SUCCESS_BODY = [
        'statusCode' => 201,
        'messageId' => '5829452722',
        'accepted' => '[966500000000,]',
        'rejected' => '[]',
    ];

    public function testSendsTemplateNameAndVariables(): void
    {
        $this->http->addResponse(self::json(201, self::SUCCESS_BODY));

        $response = $this->client->messages()->sendApprovedTemplate('S', '+966500000000', 'OTP en', ['code' => 4821]);

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.taqnyat.sa/v1/messages', (string) $request->getUri());
        self::assertSame([
            'recipients' => ['966500000000'],
            'sender' => 'S',
            'templateName' => 'OTP en',
            'variables' => ['code' => '4821'],
        ], json_decode((string) $request->getBody(), true));
        self::assertSame(['966500000000'], $response->getAccepted());
    }

    public function testOmitsEmptyVariablesAndAddsCampaignName(): void
    {
        $this->http->addResponse(self::json(201, self::SUCCESS_BODY));

        $this->client->sendApproved(ApprovedTemplateMessage::create('S', '966500000000', 'Hello')->withCampaignName('C'));

        self::assertSame([
            'recipients' => ['966500000000'],
            'sender' => 'S',
            'templateName' => 'Hello',
            'campaignName' => 'C',
        ], json_decode((string) $this->lastRequest()->getBody(), true));
    }

    public function testApiErrorIsThrown(): void
    {
        $this->http->addResponse(self::json(400, ['statusCode' => 400, 'message' => 'Unknown template']));

        $this->expectException(ApiException::class);

        $this->client->messages()->sendApprovedTemplate('S', '966500000000', 'Missing');
    }

    /**
     * @dataProvider invalidArguments
     *
     * @param array<array-key, mixed> $variables
     */
    public function testRejectsInvalidArguments(string $templateName, array $variables): void
    {
        $this->expectException(InvalidArgumentException::class);

        ApprovedTemplateMessage::create('S', '966500000000', $templateName, $variables);
    }

    /**
     * @return array<string, array{string, array<array-key, mixed>}>
     */
    public static function invalidArguments(): array
    {
        return [
            'empty name' => [' ', []],
            'variable without a name' => ['OTP en', ['4821']],
            'variable that is not a string' => ['OTP en', ['code' => null]],
        ];
    }
}
