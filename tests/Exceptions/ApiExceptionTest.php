<?php

namespace Kaydee123\Msg91\Tests\Exceptions;

use Kaydee123\Msg91\Exceptions\ApiException;
use PHPUnit\Framework\TestCase;

class ApiExceptionTest extends TestCase
{
    public function testExceptionCanBeCreated()
    {
        $exception = new ApiException('API Error', 400);
        
        $this->assertInstanceOf(\Kaydee123\Msg91\Exceptions\Msg91Exception::class, $exception);
        $this->assertEquals('API Error', $exception->getMessage());
        $this->assertEquals(400, $exception->getStatusCode());
    }

    public function testExceptionWithResponse()
    {
        $response = ['type' => 'error', 'message' => 'Invalid request'];
        $exception = new ApiException('API Error', 400, $response);
        
        $this->assertEquals(400, $exception->getStatusCode());
        $this->assertEquals($response, $exception->getResponse());
    }

    public function testExceptionWithPreviousException()
    {
        $previous = new \RuntimeException('Previous error');
        $exception = new ApiException('API Error', 500, null, $previous);
        
        $this->assertSame($previous, $exception->getPrevious());
    }
}

