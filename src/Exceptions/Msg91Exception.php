<?php

namespace Kaydee123\Msg91\Exceptions;

/**
 * Base exception class for MSG91 package
 */
class Msg91Exception extends \Exception
{
    /**
     * @var array|null
     */
    protected $response;

    /**
     * Create a new exception instance
     *
     * @param string $message
     * @param int $code
     * @param \Throwable|null $previous
     * @param array|null $response
     */
    public function __construct($message = '', $code = 0, $previous = null, $response = null)
    {
        parent::__construct($message, $code, $previous);
        $this->response = $response;
    }

    /**
     * Get the API response if available
     *
     * @return array|null
     */
    public function getResponse()
    {
        return $this->response;
    }
}

