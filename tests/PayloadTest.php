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

use PHPUnit\Framework\TestCase;
use Pushok\InvalidPayloadException;
use Pushok\Payload;
use Pushok\Payload\Alert;
use Pushok\Payload\Sound;

class PayloadTest extends TestCase
{
    public function testSetAlert()
    {
        $alert = Alert::create();
        $payload = Payload::create()->setAlert($alert);

        $this->assertSame($alert, $payload->getAlert());
    }

    public function testSetBadge()
    {
        $payload = Payload::create()->setBadge(3);

        $this->assertEquals(3, $payload->getBadge());
    }

    public function testSetSound()
    {
        $sound = Sound::create();
        $payload = Payload::create()->setSound($sound);

        $this->assertSame($sound, $payload->getSound());
    }

    public function testSetInterruptionLevel()
    {
        $interruptionLevel = 'active';
        $payload = Payload::create()->setInterruptionLevel($interruptionLevel);

        $this->assertSame($interruptionLevel, $payload->getInterruptionLevel());
    }

    public function testSetCategory()
    {
        $payload = Payload::create()->setCategory('categoryString');

        $this->assertEquals('categoryString', $payload->getCategory());
    }

    public function testSetThreadId()
    {
        $payload = Payload::create()->setThreadId('thread-id');

        $this->assertEquals('thread-id', $payload->getThreadId());
    }

    public function testSetContentAvailability()
    {
        $payload = Payload::create()->setContentAvailability(true);

        $this->assertTrue($payload->isContentAvailable());
    }

    public function testSetMutableContent()
    {
        $payload = Payload::create()->setMutableContent(true);

        $this->assertEquals(true, $payload->hasMutableContent());
    }

    public function testSetCustomValue()
    {
        $payload = Payload::create()->setCustomValue('key', 'value');

        $this->assertEquals('value', $payload->getCustomValue('key'));
    }

    public function testSetCustomValueToRootKey()
    {
        $this->expectException(InvalidPayloadException::class);
        $this->expectExceptionMessage("Key aps is reserved and can't be used for custom property.");

        Payload::create()->setCustomValue('aps', 'value');
    }

    public function testGetCustomValueOfNotExistingKey()
    {
        $this->expectException(InvalidPayloadException::class);
        $this->expectExceptionMessage("Custom value with key 'notExistingKey' doesn't exist.");

        Payload::create()
            ->setCustomValue('something', 'value')
            ->getCustomValue('notExistingKey', 'value');
    }

    public function testSetDismissalDate()
    {
        $payload = Payload::create()->setDismissalDate(123456789);

        $this->assertEquals(123456789, $payload->getDismissalDate());
    }

    public function testDismissalDateJson()
    {
        $payload = Payload::create()
            ->setDismissalDate(123456789);
        $this->assertJsonStringEqualsJsonString(
            '{"aps":{"dismissal-date":123456789}}',
            $payload->toJson()
        );
    }

    public function testSetAttributesType()
    {
        $payload = Payload::create()->setAttributesType('attributesType');

        $this->assertEquals('attributesType', $payload->getAttributesType());
    }

    public function testAddAttribute()
    {
        $payload = Payload::create()
            ->addAttribute('key', 'value')
            ->addAttribute('key2', 'value2');

        $this->assertEquals(['key' => 'value', 'key2' => 'value2'], $payload->getAttributes());
    }

    public function testAddAttributesMergesWithExisting()
    {
        $payload = Payload::create()
            ->addAttributes(['key3' => 'value3', 'key' => 'replaced'])
            ->addAttributes(['key' => 'value', 'key2' => 'value2']);

        $this->assertEquals(['key' => 'value', 'key2' => 'value2', 'key3' => 'value3'], $payload->getAttributes());
    }

    public function testAttributesJsonSerializeCorrectly()
    {
        $payload = Payload::create()
            ->setAttributesType('attributesType')
            ->addAttributes(['key' => 'value', 'key2' => 'value2']);
        $this->assertJsonStringEqualsJsonString(
            '{"aps":{"attributes-type":"attributesType","attributes":{"key":"value","key2":"value2"}}}',
            $payload->toJson()
        );
    }

    public function testAttributesIgnoredIfNoAttributesType()
    {
        $payload = Payload::create()
            ->addAttributes(['key' => 'value', 'key2' => 'value2']);
        $this->assertJsonStringEqualsJsonString(
            '{"aps":{}}',
            $payload->toJson()
        );
    }

    public function testSetPushType()
    {
        $payload = Payload::create()->setPushType('pushType');

        $this->assertEquals('pushType', $payload->getPushType());
    }

    public function testConvertToJSon()
    {

        $alert = Alert::create()->setTitle('title');
        $sound = Sound::create()->setName('soundName')->setCritical(1)->setVolume(1.0);
        $payload = Payload::create()
            ->setAlert($alert)
            ->setBadge(1)
            ->setSound($sound)
            ->setInterruptionLevel('time-sensitive')
            ->setCategory('category')
            ->setThreadId('tread-id')
            ->setContentAvailability(true)
            ->setMutableContent(true)
            ->setCustomValue('key', 'value');

        $this->assertJsonStringEqualsJsonString(
            '{"aps": {"alert": {"title": "title"}, "badge": 1, "sound": {"critical": 1, "name": "soundName", "volume": 1.0}, "interruption-level": "time-sensitive", "category": "category", ' .
            ' "thread-id": "tread-id", "mutable-content": 1, "content-available": 1}, "key": "value"}',
            $payload->toJson()
        );
    }

    public function testSetCustomArrayType()
    {
        $alert = Alert::create()->setTitle('title');
        $payload = Payload::create()
            ->setAlert($alert)
            ->setCustomValue('array', array(1,2,3));

        $this->assertEquals(gettype(json_decode($payload->toJson())->array), 'array');
    }

    public function testJsonSizeException()
    {
        $this->expectException(InvalidPayloadException::class);

        $alert = Alert::create()->setTitle(
            str_repeat('title that is going to be waaaaaaay to big and is going to throw an error to avoid having a request failing', 40)
        );
        $sound = Sound::create()->setName('soundName')->setCritical(1)->setVolume(1.0);
        $payload = Payload::create()
            ->setAlert($alert)
            ->setBadge(1)
            ->setSound($sound)
            ->setCategory('category')
            ->setThreadId('tread-id')
            ->setContentAvailability(true)
            ->setMutableContent(true)
            ->setCustomValue('key', 'value');

         $payload->toJson();
    }

    public function testScalarLookingAlertStaysString()
    {
        foreach (['2024', 'true', 'null', '{}'] as $alert) {
            $json = Payload::create()->setAlert($alert)->toJson();

            $this->assertSame($alert, json_decode($json, true)['aps']['alert']);
        }
    }

    public function testInvalidUtf8Throws()
    {
        $this->expectException(InvalidPayloadException::class);

        Payload::create()->setAlert("\xB1")->toJson();
    }

    public function testNumericTimestampAndStaleDateAreSentAsIntegers()
    {
        $json = Payload::create()->setTimestamp(1700000000.5)->setStaleDate('1700000100')->toJson();
        $aps = json_decode($json, true)['aps'];

        $this->assertSame(1700000000, $aps['timestamp']);
        $this->assertSame(1700000100, $aps['stale-date']);
    }

    public function testAddCustomValueRejectsReservedKey()
    {
        $this->expectException(InvalidPayloadException::class);

        Payload::create()->addCustomValue('aps', 'value');
    }

    public function testGetMissingCustomValueWhenNoneAreSet()
    {
        $this->expectException(InvalidPayloadException::class);

        Payload::create()->getCustomValue('key');
    }
}
