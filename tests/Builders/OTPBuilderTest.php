<?php

namespace Kaydee123\Msg91\Tests\Builders;

use Kaydee123\Msg91\Builders\OTPBuilder;
use Kaydee123\Msg91\Msg91Client;
use Kaydee123\Msg91\Exceptions\Msg91Exception;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class OTPBuilderTest extends TestCase
{
    /**
     * @var MockObject|Msg91Client
     */
    private $mockClient;

    protected function setUp(): void
    {
        $this->mockClient = $this->createMock(Msg91Client::class);
    }

    public function testToMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210');
        
        $this->assertSame($builder, $result);
    }

    public function testTemplateMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->template('TEMPLATE123');
        
        $this->assertSame($builder, $result);
    }

    public function testFromMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->from('MSGIND');
        
        $this->assertSame($builder, $result);
    }

    public function testDigitsMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->digits(6);
        
        $this->assertSame($builder, $result);
    }

    public function testExpiresInMinutesMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->expiresInMinutes(10);
        
        $this->assertSame($builder, $result);
    }

    public function testVariableMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->variable('var1', 'value1');
        
        $this->assertSame($builder, $result);
    }

    public function testVariablesMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->variables(['var1' => 'value1']);
        
        $this->assertSame($builder, $result);
    }

    public function testViaTextMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->viaText();
        
        $this->assertSame($builder, $result);
    }

    public function testViaVoiceMethod()
    {
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->viaVoice();
        
        $this->assertSame($builder, $result);
    }

    public function testSendOTP()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('postWithQuery')
            ->with('v5/otp', $this->callback(function ($queryParams) {
                return isset($queryParams['template_id']) && isset($queryParams['mobile']);
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210')
            ->template('TEMPLATE123')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendOTPWithCustomOptions()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('postWithQuery')
            ->with('v5/otp', $this->callback(function ($queryParams) {
                return isset($queryParams['otp_length']) && $queryParams['otp_length'] == 6 &&
                       isset($queryParams['otp_expiry']) && $queryParams['otp_expiry'] == 10;
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210')
            ->template('TEMPLATE123')
            ->digits(6)
            ->expiresInMinutes(10)
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendOTPWithCustomOTP()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('postWithQuery')
            ->with('v5/otp', $this->callback(function ($queryParams) {
                return isset($queryParams['otp']) && $queryParams['otp'] === '123456';
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient, '123456');
        $result = $builder->to('919876543210')
            ->template('TEMPLATE123')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testVerifyOTP()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('v5/otp/verify', $this->callback(function ($queryParams) {
                return isset($queryParams['mobile']) && isset($queryParams['otp']);
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient, '123456');
        $result = $builder->to('919876543210')
            ->verify();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testVerifyOTPWithParameter()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('v5/otp/verify', $this->callback(function ($queryParams) {
                return $queryParams['otp'] === '654321';
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210')
            ->verify('654321');
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testRetryOTP()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('v5/otp/retry', $this->callback(function ($queryParams) {
                return isset($queryParams['mobile']) && isset($queryParams['retrytype']);
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210')
            ->viaText()
            ->retry();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testRetryOTPViaVoice()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('v5/otp/retry', $this->callback(function ($queryParams) {
                return $queryParams['retrytype'] === 'voice';
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210')
            ->viaVoice()
            ->retry();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testResendOTP()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('v5/otp/retry', $this->callback(function ($queryParams) {
                return $queryParams['retrytype'] === 'text';
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('919876543210')
            ->resend();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testSendThrowsExceptionWhenMobileNotSet()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Mobile number is required');
        
        $builder = new OTPBuilder($this->mockClient);
        $builder->template('TEMPLATE123')->send();
    }

    public function testSendThrowsExceptionWhenTemplateNotSet()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Template ID is required');
        
        $builder = new OTPBuilder($this->mockClient);
        $builder->to('919876543210')->send();
    }

    public function testSendThrowsExceptionForIndianNumberWithoutTemplate()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Template ID is required for Indian mobile numbers due to DLT compliance');
        
        $builder = new OTPBuilder($this->mockClient);
        $builder->to('919876543210')->send(); // Indian number without template
    }

    public function testSendThrowsExceptionForIndianNumberWithEmptyTemplate()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Template ID is required for Indian mobile numbers due to DLT compliance');
        
        $builder = new OTPBuilder($this->mockClient);
        $builder->to('919876543210')->template('')->send(); // Empty template
    }

    public function testSendWorksForNonIndianNumberWithTemplate()
    {
        $expectedResponse = ['type' => 'success'];
        
        $this->mockClient->expects($this->once())
            ->method('postWithQuery')
            ->with('v5/otp', $this->callback(function ($queryParams) {
                return isset($queryParams['template_id']) && 
                       isset($queryParams['mobile']) &&
                       $queryParams['mobile'] === '12025551234'; // US number
            }))
            ->willReturn($expectedResponse);
        
        $builder = new OTPBuilder($this->mockClient);
        $result = $builder->to('12025551234') // US number
            ->template('TEMPLATE123')
            ->send();
        
        $this->assertEquals($expectedResponse, $result);
    }

    public function testVerifyThrowsExceptionWhenMobileNotSet()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Mobile number is required');
        
        $builder = new OTPBuilder($this->mockClient, '123456');
        $builder->verify();
    }

    public function testVerifyThrowsExceptionWhenOTPNotSet()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('OTP code is required');
        
        $builder = new OTPBuilder($this->mockClient);
        $builder->to('919876543210')->verify();
    }
}

