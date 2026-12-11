<?php

declare(strict_types=1);

namespace App\Tests\Functional\UI\Http;

use App\Tests\Support\AuthenticatedApiClientTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HandDealControllerTest extends WebTestCase
{
    use AuthenticatedApiClientTrait;

    public function testDealRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/hands/deal', ['count' => 5]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testDealRejectsAuthenticatedUserWithoutApiRole(): void
    {
        $client = $this->createAuthenticatedClient('limited_user');
        $client->jsonRequest('POST', '/api/hands/deal', ['count' => 5]);

        self::assertResponseStatusCodeSame(403);

        $data = $this->responseJson($client);
        self::assertSame(403, $data['status']);
        self::assertSame('Access Denied.', $data['detail']);
    }

    public function testDealWithMalformedJsonReturnsBadRequest(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->request(
            'POST',
            '/api/hands/deal',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: '{"count":'
        );

        self::assertResponseStatusCodeSame(400);

        $data = $this->responseJson($client);
        self::assertSame(400, $data['status']);
        self::assertSame('Request payload contains invalid "json" data.', $data['detail']);
    }

    public function testDealWithInvalidCountReturnsValidationError(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->jsonRequest('POST', '/api/hands/deal', ['count' => 0]);

        self::assertResponseStatusCodeSame(422);

        $data = $this->responseJson($client);
        self::assertSame(422, $data['status']);
        self::assertSame('count: The count must be between 1 and 52.', $data['detail']);
        self::assertIsArray($data['violations']);
        self::assertIsArray($data['violations'][0]);
        self::assertSame('count', $data['violations'][0]['propertyPath']);
    }

    public function testDealWithCountAboveDeckSizeReturnsValidationError(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->jsonRequest('POST', '/api/hands/deal', ['count' => 53]);

        self::assertResponseStatusCodeSame(422);

        $data = $this->responseJson($client);
        self::assertSame(422, $data['status']);
        self::assertSame('count: The count must be between 1 and 52.', $data['detail']);
        self::assertIsArray($data['violations']);
        self::assertIsArray($data['violations'][0]);
        self::assertSame('count', $data['violations'][0]['propertyPath']);
    }

    public function testDealWithValidCountReturnsHand(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->jsonRequest('POST', '/api/hands/deal', ['count' => 5]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $content = $client->getResponse()->getContent();
        self::assertIsString($content);

        /** @var array{count: int, unsorted: list<string>, sorted: list<string>, suitsOrder: list<string>, ranksOrder: list<string>} $data */
        $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(5, $data['count']);
        self::assertCount(5, $data['unsorted']);
        self::assertCount(5, $data['sorted']);
        self::assertCount(4, $data['suitsOrder']);
        self::assertCount(13, $data['ranksOrder']);
    }

    /**
     * @return array<string, mixed>
     */
    private function responseJson(KernelBrowser $client): array
    {
        $content = $client->getResponse()->getContent();
        self::assertIsString($content);

        $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
