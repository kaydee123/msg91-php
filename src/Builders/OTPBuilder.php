<?php

namespace Kaydee123\Msg91\Builders;

use Kaydee123\Msg91\Msg91Client;
use Kaydee123\Msg91\Exceptions\Msg91Exception;

/**
 * Fluent OTP Builder for chainable OTP operations
 */
class OTPBuilder
{
    /**
     * @var Msg91Client
     */
    protected $client;

    /**
     * @var string
     */
    protected $mobile = '';

    /**
     * @var string
     */
    protected $templateId = '';

    /**
     * Check if mobile number is Indian (country code 91)
     *
     * @param string $mobile Mobile number with country code
     * @return bool
     */
    protected function isIndianNumber($mobile)
    {
        $mobile = (string)$mobile;
        // Check if mobile starts with 91 (India country code)
        return strlen($mobile) >= 2 && substr($mobile, 0, 2) === '91';
    }

    /**
     * @var string
     */
    protected $senderId = '';

    /**
     * @var int
     */
    protected $digits = 4;

    /**
     * @var int
     */
    protected $expiresInMinutes = 1;

    /**
     * @var string|null
     */
    protected $otp = null;

    /**
     * @var array
     */
    protected $variables = [];

    /**
     * @var string
     */
    protected $retryType = 'text';

    /**
     * Create a new OTP builder instance
     *
     * @param Msg91Client $client
     * @param string|null $otp Optional custom OTP value
     */
    public function __construct(Msg91Client $client, $otp = null)
    {
        $this->client = $client;
        $this->otp = $otp !== null ? (string)$otp : null;
    }

    /**
     * Set mobile number
     *
     * @param string $mobile Mobile number with country code
     * @return $this
     */
    public function to($mobile)
    {
        $this->mobile = (string)$mobile;
        return $this;
    }

    /**
     * Set mobile number (alias for to())
     *
     * @param string $mobile Mobile number with country code
     * @return $this
     */
    public function number($mobile)
    {
        return $this->to($mobile);
    }

    /**
     * Set template ID
     *
     * @param string $templateId
     * @return $this
     */
    public function template($templateId)
    {
        $this->templateId = (string)$templateId;
        return $this;
    }

    /**
     * Set OTP expiry in minutes (alias for expiresInMinutes)
     *
     * @param int $minutes
     * @return $this
     */
    public function expiry($minutes)
    {
        return $this->expiresInMinutes($minutes);
    }

    /**
     * Set OTP length/digits (alias for digits)
     *
     * @param int $digits
     * @return $this
     */
    public function length($digits)
    {
        return $this->digits($digits);
    }

    /**
     * Set sender ID
     *
     * @param string $senderId
     * @return $this
     */
    public function from($senderId)
    {
        $this->senderId = (string)$senderId;
        return $this;
    }

    /**
     * Set number of digits in OTP
     *
     * @param int $digits Number of digits (default: 4)
     * @return $this
     */
    public function digits($digits)
    {
        $this->digits = (int)$digits;
        return $this;
    }

    /**
     * Set OTP expiry time in minutes
     *
     * @param int $minutes Expiry time in minutes (default: 1)
     * @return $this
     */
    public function expiresInMinutes($minutes)
    {
        $this->expiresInMinutes = (int)$minutes;
        return $this;
    }

    /**
     * Set a template variable
     *
     * @param string $key Variable name
     * @param mixed $value Variable value
     * @return $this
     */
    public function variable($key, $value)
    {
        $this->variables[$key] = $value;
        return $this;
    }

    /**
     * Set multiple template variables
     *
     * @param array $variables
     * @return $this
     */
    public function variables(array $variables)
    {
        $this->variables = array_merge($this->variables, $variables);
        return $this;
    }

    /**
     * Set retry type for resend
     *
     * @param string $type Retry type ('text' or 'voice')
     * @return $this
     */
    public function viaText()
    {
        $this->retryType = 'text';
        return $this;
    }

    /**
     * Set retry type to voice
     *
     * @return $this
     */
    public function viaVoice()
    {
        $this->retryType = 'voice';
        return $this;
    }

    /**
     * Send OTP
     *
     * @return array API response
     * @throws Msg91Exception
     */
    public function send()
    {
        if (empty($this->mobile)) {
            throw new \InvalidArgumentException('Mobile number is required. Use number() or to() method.');
        }

        // For India, template ID is mandatory due to DLT compliance
        if ($this->isIndianNumber($this->mobile)) {
            if (empty($this->templateId)) {
                throw new \InvalidArgumentException(
                    'Template ID is required for Indian mobile numbers due to DLT compliance. ' .
                    'Use template() method to set a DLT-registered template ID.'
                );
            }
        }

        // Template ID is required for MSG91 v5 OTP API
        if (empty($this->templateId)) {
            throw new \InvalidArgumentException('Template ID is required. Use template() method.');
        }

        // Ensure template_id is properly formatted (trim whitespace)
        $templateId = trim($this->templateId);
        
        if (empty($templateId)) {
            throw new \InvalidArgumentException('Template ID cannot be empty. Use template() method to set a valid template ID.');
        }
        
        // Build query parameters (POST with query params)
        $queryParams = [
            'mobile' => $this->mobile,
            'template_id' => $templateId,
        ];

        if ($this->otp !== null) {
            $queryParams['otp'] = $this->otp;
        }

        // Add digits and expiry if custom values are set (optional)
        if ($this->digits !== 4) {
            $queryParams['otp_length'] = $this->digits;
        }

        if ($this->expiresInMinutes !== 1) {
            $queryParams['otp_expiry'] = $this->expiresInMinutes;
        }

        // Add template variables (exclude reserved keys to prevent overwriting)
        $reservedKeys = ['template_id', 'mobile', 'otp', 'otp_length', 'otp_expiry', 'authkey'];
        foreach ($this->variables as $key => $value) {
            // Skip reserved keys to prevent accidental overwriting
            if (!in_array(strtolower($key), $reservedKeys, true)) {
                $queryParams[$key] = is_scalar($value) ? (string)$value : json_encode($value);
            }
        }

        try {
            return $this->client->postWithQuery('v5/otp', $queryParams);
        } catch (\Exception $e) {
            throw new Msg91Exception('Failed to send OTP: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Verify OTP
     *
     * @param string|null $otp OTP code to verify (if not provided, uses the OTP set in constructor)
     * @return array API response
     * @throws Msg91Exception
     */
    public function verify($otp = null)
    {
        if (empty($this->mobile)) {
            throw new \InvalidArgumentException('Mobile number is required. Use number() or to() method.');
        }

        $otpToVerify = $otp !== null ? (string)$otp : ($this->otp !== null ? $this->otp : null);
        if ($otpToVerify === null) {
            throw new \InvalidArgumentException('OTP code is required for verification.');
        }

        // Use GET with query parameters, authkey in header
        $queryParams = [
            'mobile' => $this->mobile,
            'otp' => $otpToVerify,
        ];

        try {
            return $this->client->get('v5/otp/verify', $queryParams);
        } catch (\Exception $e) {
            throw new Msg91Exception('Failed to verify OTP: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Retry/resend OTP
     *
     * @return array API response
     * @throws Msg91Exception
     */
    public function retry()
    {
        if (empty($this->mobile)) {
            throw new \InvalidArgumentException('Mobile number is required. Use number() or to() method.');
        }

        // Use GET with query parameters
        $queryParams = [
            'mobile' => $this->mobile,
            'retrytype' => $this->retryType,
        ];

        try {
            return $this->client->get('v5/otp/retry', $queryParams);
        } catch (\Exception $e) {
            throw new Msg91Exception('Failed to retry OTP: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Resend OTP (alias for retry with text)
     *
     * @return array API response
     * @throws Msg91Exception
     */
    public function resend()
    {
        return $this->viaText()->retry();
    }
}

