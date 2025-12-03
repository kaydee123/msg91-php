<?php

namespace Kaydee123\Msg91;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Kaydee123\Msg91\Exceptions\ApiException;
use Kaydee123\Msg91\Exceptions\Msg91Exception;
use Kaydee123\Msg91\Builders\SMSBuilder;
use Kaydee123\Msg91\Builders\OTPBuilder;

/**
 * Main client class for MSG91 API
 */
class Msg91Client
{
    /**
     * @var string
     */
    protected $authKey;

    /**
     * @var Client
     */
    protected $client;

    /**
     * @var string
     */
    protected $baseUrl = 'https://control.msg91.com/api/';
    
    /**
     * @var bool
     */
    protected $debug = false;

    /**
     * Create a new MSG91 client instance
     *
     * @param string $authKey MSG91 authentication key
     * @param array $options Additional options (base_url, timeout, etc.)
     */
    public function __construct($authKey, array $options = [])
    {
        if (empty($authKey)) {
            throw new \InvalidArgumentException('Auth key is required');
        }

        $this->authKey = $authKey;

        $baseUrl = isset($options['base_url']) ? (string)$options['base_url'] : $this->baseUrl;
        $timeout = isset($options['timeout']) ? (int)$options['timeout'] : 30;
        $this->debug = isset($options['debug']) ? (bool)$options['debug'] : false;
        
        $clientOptions = [
            'base_uri' => $baseUrl,
            'timeout' => $timeout,
            'headers' => [
                'authkey' => (string)$this->authKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ];

        $this->client = new Client($clientOptions);
    }

    /**
     * Make a POST request to the API
     *
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array Response data
     * @throws ApiException
     * @throws Msg91Exception
     */
    public function post($endpoint, array $data = [])
    {
        try {
            // Remove null values from payload to avoid sending empty parameters
            // But preserve empty strings for template_id and mobile as they might be needed
            $data = array_filter($data, function($value, $key) {
                // Don't filter out template_id or mobile even if empty (let API handle validation)
                if (in_array($key, ['template_id', 'mobile'], true)) {
                    return true;
                }
                return $value !== null && $value !== '';
            }, ARRAY_FILTER_USE_BOTH);
            
            // Debug output
            if ($this->debug) {
                error_log("MSG91 API Request - Endpoint: " . $endpoint);
                error_log("MSG91 API Request - Payload: " . json_encode($data, JSON_PRETTY_PRINT));
            }
            
            $response = $this->client->post($endpoint, [
                'json' => $data,
            ]);

            return $this->handleResponse($response);
        } catch (RequestException $e) {
            $this->handleException($e);
        } catch (GuzzleException $e) {
            throw new Msg91Exception('HTTP request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Make a GET request to the API
     *
     * @param string $endpoint API endpoint
     * @param array $query Query parameters
     * @return array Response data
     * @throws ApiException
     * @throws Msg91Exception
     */
    public function get($endpoint, array $query = [])
    {
        try {
            // Add authkey to query if not already present
            if (!isset($query['authkey'])) {
                $query['authkey'] = $this->authKey;
            }

            $response = $this->client->get($endpoint, [
                'query' => $query,
            ]);

            return $this->handleResponse($response);
        } catch (RequestException $e) {
            $this->handleException($e);
        } catch (GuzzleException $e) {
            throw new Msg91Exception('HTTP request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Make a POST request with query parameters (for OTP send API)
     *
     * @param string $endpoint API endpoint
     * @param array $query Query parameters
     * @return array Response data
     * @throws ApiException
     * @throws Msg91Exception
     */
    public function postWithQuery($endpoint, array $query = [])
    {
        try {
            // Add authkey to query if not already present
            if (!isset($query['authkey'])) {
                $query['authkey'] = $this->authKey;
            }

            // Debug output
            if ($this->debug) {
                error_log("MSG91 API Request - Endpoint: " . $endpoint);
                error_log("MSG91 API Request - Query: " . json_encode($query, JSON_PRETTY_PRINT));
            }

            $response = $this->client->post($endpoint, [
                'query' => $query,
            ]);

            return $this->handleResponse($response);
        } catch (RequestException $e) {
            $this->handleException($e);
        } catch (GuzzleException $e) {
            throw new Msg91Exception('HTTP request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Handle API response
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     * @return array
     * @throws ApiException
     */
    protected function handleResponse($response)
    {
        $statusCode = $response->getStatusCode();
        $body = $response->getBody()->getContents();
        
        // Reset stream position for potential re-reading
        $response->getBody()->rewind();
        
        $data = json_decode($body, true);
        
        // Handle JSON decode errors
        if (json_last_error() !== JSON_ERROR_NONE) {
            // If response is not JSON, return as plain text response
            if (!empty($body)) {
                return ['message' => $body, 'raw' => $body];
            }
            return [];
        }

        if ($statusCode >= 400) {
            $message = isset($data['message']) ? (string)$data['message'] : 'API request failed';
            throw new ApiException($message, $statusCode, $data);
        }

        // Handle MSG91 specific error responses (even with 200 status)
        if (isset($data['type']) && $data['type'] === 'error') {
            $message = isset($data['message']) ? (string)$data['message'] : 'API error occurred';
            throw new ApiException($message, $statusCode, $data);
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Handle request exception
     *
     * @param RequestException $e
     * @throws ApiException
     * @throws Msg91Exception
     */
    protected function handleException(RequestException $e)
    {
        $response = $e->getResponse();

        if ($response) {
            $statusCode = $response->getStatusCode();
            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            // Build detailed error message
            $message = isset($data['message']) ? $data['message'] : $e->getMessage();
            
            // Add error code information if available
            if (isset($data['code'])) {
                $message .= ' (Error Code: ' . $data['code'] . ')';
            }
            
            // Add specific guidance for common errors
            if ($statusCode === 400) {
                if (isset($data['message'])) {
                    $errorMsg = strtolower($data['message']);
                    if (stripos($errorMsg, 'template') !== false) {
                        $message .= ' - Please verify that your template_id is correct, approved, and is an OTP template (not a flow template). Check your MSG91 dashboard to ensure the template is active.';
                    } elseif (stripos($errorMsg, 'flow') !== false) {
                        $message .= ' - Please verify that your template_id is correct and is an OTP template (not a flow template).';
                    }
                }
            }
            
            throw new ApiException($message, $statusCode, $data, $e);
        }

        throw new Msg91Exception('Request failed: ' . $e->getMessage(), 0, $e);
    }

    /**
     * Get the HTTP client instance
     *
     * @return Client
     */
    public function getClient()
    {
        return $this->client;
    }

    /**
     * Get the auth key
     *
     * @return string
     */
    public function getAuthKey()
    {
        return $this->authKey;
    }

    /**
     * Get SMS builder for fluent SMS operations
     *
     * @return SMSBuilder
     */
    public function sms()
    {
        return new SMSBuilder($this);
    }

    /**
     * Get OTP builder for fluent OTP operations
     *
     * @param string|null $otp Optional custom OTP value
     * @return OTPBuilder
     */
    public function otp($otp = null)
    {
        return new OTPBuilder($this, $otp);
    }
}

