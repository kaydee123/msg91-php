<?php

namespace Kaydee123\Msg91\Tests\Builders;

use Kaydee123\Msg91\Builders\SMSBuilder;
use Kaydee123\Msg91\Msg91Client;
use Kaydee123\Msg91\Exceptions\Msg91Exception;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class SMSBuilderTest extends TestCase
{
    /**
     * @var MockObject|Msg91Client
     */
    private $mockClient;

    /**
     * @var SMSBuilder
     */
    private $builder;

    protected function setUp(): void
    {
        $this->mockClient = $this->createMock(Msg91Client::class);
        $this->builder = new SMSBuilder($this->mockClient);
    }

    public function testToMethodAcceptsString()
    {
        $result = $this->builder->to('919876543210');
        
        $this->assertSame($this->builder, $result);
    }

    public function testToMethodAcceptsArray()
    {
        $result = $this->builder->to(['919876543210', '919876543211']);
        
        $this->assertSame($this->builder, $result);
    }

    public function testMessageMethod()
    {
        $result = $this->builder->message('Test message');
        
        $this->assertSame($this->builder, $result);
    }

    public function testFromMethod()
    {
        $result = $this->builder->from('MSGIND');
        
        $this->assertSame($this->builder, $result);
    }

    public function testPromotionalMethod()
    {
        $result = $this->builder->promotional();
        
        $this->assertSame($this->builder, $result);
    }

    public function testTransactionalMethod()
    {
        $result = $this->builder->transactional();
        
        $this->assertSame($this->builder, $result);
    }

    public function testTemplateMethod()
    {
        $result = $this->builder->template('TEMPLATE123');
        
        $this->assertSame($this->builder, $result);
    }

    public function testRouteMethod()
    {
        $result = $this->builder->route('4');
        
        $this->assertSame($this->builder, $result);
    }

    public function testCountryMethod()
    {
        $result = $this->builder->country('91');
        
        $this->assertSame($this->builder, $result);
    }

    public function testVariableMethod()
    {
        $result = $this->builder->variable('var1', 'value1');
        
        $this->assertSame($this->builder, $result);
    }

    public function testVariablesMethod()
    {
        $result = $this->builder->variables(['var1' => 'value1', 'var2' => 'value2']);
        
        $this->assertSame($this->builder, $result);
    }

    public function testDltTemplateIdMethod()
    {
        $result = $this->builder->dltTemplateId('DLT123');
        
        $this->assertSame($this->builder, $result);
    }

    public function testRecipientsMethod()
    {
        $recipients = [
            ['mobiles' => '919876543210', 'var1' => 'value1'],
        ];
        $result = $this->builder->recipients($recipients);
        
        $this->assertSame($this->builder, $result);
    }

    public function testSendFlowSMS()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('v5/flow', $this->callback(function ($payload) {
                return isset($payload['template_id']) && isset($payload['recipients']);
            }))
            ->willReturn($expectedResponse);
        
        $result = $this->builder->to('919876543210')
            ->template('TEMPLATE123')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendTemplateSMS()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('v5/flow', $this->callback(function ($payload) {
                return isset($payload['template_id']) && isset($payload['recipients']);
            }))
            ->willReturn($expectedResponse);
        
        $result = $this->builder->to('919876543210')
            ->template('TEMPLATE123')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendSimpleSMS()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('v2/sendsms', $this->callback(function ($payload) {
                return isset($payload['sender']) && isset($payload['sms']);
            }))
            ->willReturn($expectedResponse);
        
        $result = $this->builder->to('919876543210')
            ->message('Test message')
            ->from('MSGIND')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendDLTSMS()
    {
        $expectedResponse = ['message' => 'SMS sent'];
        
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('sendhttp.php', $this->callback(function ($query) {
                return isset($query['dlt_template_id']) && isset($query['mobiles']);
            }))
            ->willReturn($expectedResponse);
        
        $this->mockClient->method('getAuthKey')
            ->willReturn('test_auth_key');
        
        $result = $this->builder->to('919876543210')
            ->message('Test message')
            ->from('MSGIND')
            ->dltTemplateId('DLT123')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendThrowsExceptionWhenMobileNotSet()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Mobile number(s) or recipients are required');
        
        $this->builder->message('Test')->from('MSGIND')->send();
    }

    public function testSendThrowsExceptionWhenMessageNotSetForSimpleSMS()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Message is required for simple SMS');
        
        $this->builder->to('919876543210')->from('MSGIND')->send();
    }

    public function testSendThrowsExceptionWhenSenderNotSetForSimpleSMS()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Sender ID is required for simple SMS');
        
        $this->builder->to('919876543210')->message('Test')->send();
    }
}


