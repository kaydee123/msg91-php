<?php

namespace Kaydee123\Msg91\Exceptions;

/**
 * Exception thrown when MSG91 API returns an error response
 */
class ApiException extends Msg91Exception
{
    /**
     * @var int|null
     */
    protected $statusCode;

    /**
     * Create a new API exception instance
     *
     * @param string $message
     * @param int|null $statusCode
     * @param array|null $response
     * @param \Throwable|null $previous
     */
    public function __construct($message = '', $statusCode = null, $response = null, $previous = null)
    {
        parent::__construct($message, 0, $previous, $response);
        $this->statusCode = $statusCode;
    }

    /**
     * Get the HTTP status code
     *
     * @return int|null
     */
    public function getStatusCode()
    {
        return $this->statusCode;
    }
}

