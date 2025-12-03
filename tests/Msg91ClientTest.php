<?php

namespace Kaydee123\Msg91\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Request;
use Kaydee123\Msg91\Msg91Client;
use Kaydee123\Msg91\Exceptions\ApiException;
use Kaydee123\Msg91\Exceptions\Msg91Exception;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class Msg91ClientTest extends TestCase
{
    /**
     * @var string
     */
    private $authKey = 'test_auth_key_12345';

    public function testClientCanBeInstantiated()
    {
        $client = new Msg91Client($this->authKey);
        
        $this->assertInstanceOf(Msg91Client::class, $client);
        $this->assertEquals($this->authKey, $client->getAuthKey());
    }

    public function testClientThrowsExceptionWhenAuthKeyIsEmpty()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Auth key is required');
        
        new Msg91Client('');
    }

    public function testClientCanBeInstantiatedWithCustomOptions()
    {
        $client = new Msg91Client($this->authKey, [
            'base_url' => 'https://custom.api.com/',
            'timeout' => 60,
        ]);
        
        $this->assertInstanceOf(Msg91Client::class, $client);
    }

    public function testPostRequestSuccess()
    {
        $mockResponse = new Response(200, [], json_encode(['type' => 'success', 'message' => 'OK']));
        
        $client = $this->createMockClientWithResponse($mockResponse);
        $msg91Client = new Msg91Client($this->authKey);
        
        // Use reflection to inject mock client
        $reflection = new \ReflectionClass($msg91Client);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($msg91Client, $client);
        
        $result = $msg91Client->post('test/endpoint', ['key' => 'value']);
        
        $this->assertIsArray($result);
        $this->assertEquals('success', $result['type']);
    }

    public function testPostRequestWithErrorResponse()
    {
        $mockResponse = new Response(400, [], json_encode(['type' => 'error', 'message' => 'Bad Request']));
        
        $client = $this->createMockClientWithResponse($mockResponse);
        $msg91Client = new Msg91Client($this->authKey);
        
        $reflection = new \ReflectionClass($msg91Client);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($msg91Client, $client);
        
        $this->expectException(ApiException::class);
        $msg91Client->post('test/endpoint', ['key' => 'value']);
    }

    public function testGetRequestSuccess()
    {
        $mockResponse = new Response(200, [], json_encode(['data' => 'test']));
        
        $client = $this->createMockClientWithResponse($mockResponse);
        $msg91Client = new Msg91Client($this->authKey);
        
        $reflection = new \ReflectionClass($msg91Client);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($msg91Client, $client);
        
        $result = $msg91Client->get('test/endpoint', ['param' => 'value']);
        
        $this->assertIsArray($result);
        $this->assertEquals('test', $result['data']);
    }

    public function testGetRequestWithErrorResponse()
    {
        $mockResponse = new Response(404, [], json_encode(['type' => 'error', 'message' => 'Not Found']));
        
        $client = $this->createMockClientWithResponse($mockResponse);
        $msg91Client = new Msg91Client($this->authKey);
        
        $reflection = new \ReflectionClass($msg91Client);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($msg91Client, $client);
        
        $this->expectException(ApiException::class);
        $msg91Client->get('test/endpoint');
    }

    public function testPostRequestWithRequestException()
    {
        $request = new Request('POST', 'test');
        $response = new Response(500, [], json_encode(['error' => 'Server Error']));
        $exception = new RequestException('Server Error', $request, $response);
        
        $client = $this->createMock(Client::class);
        $client->method('post')
            ->willThrowException($exception);
        
        $msg91Client = new Msg91Client($this->authKey);
        
        $reflection = new \ReflectionClass($msg91Client);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($msg91Client, $client);
        
        $this->expectException(ApiException::class);
        $msg91Client->post('test/endpoint');
    }

    public function testGetClientMethod()
    {
        $client = new Msg91Client($this->authKey);
        $httpClient = $client->getClient();
        
        $this->assertInstanceOf(Client::class, $httpClient);
    }

    public function testSmsMethodReturnsSMSBuilder()
    {
        $client = new Msg91Client($this->authKey);
        $smsBuilder = $client->sms();
        
        $this->assertInstanceOf(\Kaydee123\Msg91\Builders\SMSBuilder::class, $smsBuilder);
    }

    public function testOtpMethodReturnsOTPBuilder()
    {
        $client = new Msg91Client($this->authKey);
        $otpBuilder = $client->otp();
        
        $this->assertInstanceOf(\Kaydee123\Msg91\Builders\OTPBuilder::class, $otpBuilder);
    }

    public function testOtpMethodWithCustomOTP()
    {
        $client = new Msg91Client($this->authKey);
        $otpBuilder = $client->otp('123456');
        
        $this->assertInstanceOf(\Kaydee123\Msg91\Builders\OTPBuilder::class, $otpBuilder);
    }

    /**
     * Create a mock Guzzle client that returns the specified response
     *
     * @param Response $response
     * @return MockObject
     */
    private function createMockClientWithResponse(Response $response)
    {
        $client = $this->createMock(Client::class);
        $client->method('post')
            ->willReturn($response);
        $client->method('get')
            ->willReturn($response);
        
        return $client;
    }
}

