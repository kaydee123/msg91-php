<?php

namespace Kaydee123\Msg91\Tests\Exceptions;

use Kaydee123\Msg91\Exceptions\Msg91Exception;
use PHPUnit\Framework\TestCase;

class Msg91ExceptionTest extends TestCase
{
    public function testExceptionCanBeCreated()
    {
        $exception = new Msg91Exception('Test message', 500);
        
        $this->assertInstanceOf(\Exception::class, $exception);
        $this->assertEquals('Test message', $exception->getMessage());
        $this->assertEquals(500, $exception->getCode());
    }

    public function testExceptionWithResponse()
    {
        $response = ['error' => 'Something went wrong'];
        $exception = new Msg91Exception('Test message', 500, null, $response);
        
        $this->assertEquals($response, $exception->getResponse());
    }

    public function testExceptionWithPreviousException()
    {
        $previous = new \RuntimeException('Previous error');
        $exception = new Msg91Exception('Test message', 500, $previous);
        
        $this->assertSame($previous, $exception->getPrevious());
    }
}

