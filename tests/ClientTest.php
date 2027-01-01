<?php

/*
 * This file is part of the Pushok package.
 *
 * (c) Arthur Edamov <edamov@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Pushok\Tests;

use Pushok\InvalidPayloadException;
use PHPUnit\Framework\TestCase;
use Pushok\AuthProvider\Token;
use Pushok\Client;
use Pushok\Notification;
use Pushok\Payload;
use Pushok\Response;
use ReflectionClass;

class ClientTest extends TestCase
{
    public function testAmountOfAddedMessages()
    {
        $notification = $this->createMock(Notification::class);
        $notification2 = $this->createMock(Notification::class);
        $notification3 = $this->createMock(Notification::class);
        $notification4 = $this->createMock(Notification::class);

        $client = $this->getClient();

        $client->addNotification($notification);
        $client->addNotifications([$notification, $notification2, $notification3]);
        $client->addNotification($notification4);

        $this->assertEquals(4, count($client->getNotifications()));
    }

    public function testConnectionErrorsAreReturnedAsResponses()
    {
        // Nothing listens on port 1, so every request fails without a response
        $client = new Client($this->createMock(Token::class), false, [CURLOPT_PROXY => 'http://127.0.0.1:1']);
        $client->setNbConcurrentRequests(2);

        $tokens = ['token1', 'token2', 'token3', 'token4', 'token5'];
        foreach ($tokens as $token) {
            $client->addNotification(new Notification(Payload::create(), $token));
        }

        $responses = $client->push();

        $received = [];
        foreach ($responses as $response) {
            $received[] = $response->getDeviceToken();
            $this->assertSame(Response::APNS_NO_RESPONSE, $response->getStatusCode());
            $this->assertSame('No response from APNs.', $response->getReasonPhrase());
            $this->assertNotEmpty($response->getErrorReason());
        }

        $this->assertEqualsCanonicalizing($tokens, $received);
        $this->assertEmpty($client->getNotifications());
    }

    private function getClient(): Client
    {
        $authProvider = $this->createMock(Token::class);

        $client = new Client($authProvider, $production = false);

        return $client;
    }

    public function testPrepareHandle()
    {
        $client = $this->getClient();

        $method = (new ReflectionClass($client))->getMethod('prepareHandle');
        $notification = $this->createMock(Notification::class);

        $ch = $method->invoke($client, $notification);

        $this->assertIsObject($ch);
        $this->assertTrue(curl_errno($ch) === 0);
    }

    public function testInvalidPayloadThrowsBeforeAnythingIsSent()
    {
        $authProvider = $this->createMock(Token::class);
        $authProvider->expects($this->never())->method('authenticateClient');

        $client = new Client($authProvider);
        $client->addNotification(new Notification(Payload::create()->setAlert(str_repeat('a', 5000)), 'big'));
        $client->addNotification(new Notification(Payload::create(), 'ok'));

        try {
            $client->push();
            $this->fail('Expected InvalidPayloadException');
        } catch (InvalidPayloadException $e) {
            $this->assertCount(2, $client->getNotifications());
        }
    }
}
