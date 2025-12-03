<?php

namespace Kaydee123\Msg91\Builders;

use Kaydee123\Msg91\Msg91Client;
use Kaydee123\Msg91\Exceptions\Msg91Exception;

/**
 * Fluent SMS Builder for chainable SMS operations
 */
class SMSBuilder
{
    /**
     * @var Msg91Client
     */
    protected $client;

    /**
     * @var array
     */
    protected $mobiles = [];

    /**
     * @var string
     */
    protected $message = '';

    /**
     * @var string
     */
    protected $senderId = '';

    /**
     * @var string
     */
    protected $templateId = '';

    /**
     * @var string
     */
    protected $route = '4';

    /**
     * @var string
     */
    protected $country = '91';

    /**
     * @var array
     */
    protected $variables = [];

    /**
     * @var string
     */
    protected $dltTemplateId = '';

    /**
     * @var array
     */
    protected $recipients = [];

    /**
     * @var string
     */
    protected $shortUrl = '0';

    /**
     * @var string
     */
    protected $shortUrlExpiry = '0';

    /**
     * Create a new SMS builder instance
     *
     * @param Msg91Client $client
     */
    public function __construct(Msg91Client $client)
    {
        $this->client = $client;
    }

    /**
     * Set recipient mobile number(s)
     *
     * @param string|array $mobile Mobile number(s)
     * @return $this
     */
    public function to($mobile)
    {
        if (is_array($mobile)) {
            $this->mobiles = $mobile;
        } else {
            $this->mobiles = [(string)$mobile];
        }
        return $this;
    }

    /**
     * Set SMS message content
     *
     * @param string $message
     * @return $this
     */
    public function message($message)
    {
        $this->message = (string)$message;
        return $this;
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
     * Set template ID for template-based SMS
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
     * Set recipient numbers (alias for to())
     *
     * @param string|array $numbers Mobile number(s) - comma-separated string or array
     * @return $this
     */
    public function numbers($numbers)
    {
        return $this->to($numbers);
    }

    /**
     * Set promotional route (route 1)
     *
     * @return $this
     */
    public function promotional()
    {
        $this->route = '1';
        return $this;
    }

    /**
     * Set transactional route (route 4)
     *
     * @return $this
     */
    public function transactional()
    {
        $this->route = '4';
        return $this;
    }

    /**
     * Set sender ID (alias for from())
     *
     * @param string $senderId
     * @return $this
     */
    public function sender_id($senderId)
    {
        return $this->from($senderId);
    }

    /**
     * Set mobiles for DLT SMS (accepts comma-separated string or array)
     *
     * @param string|array $mobiles
     * @return $this
     */
    public function mobiles($mobiles)
    {
        if (is_string($mobiles)) {
            // Handle comma-separated string
            $this->mobiles = array_map('trim', explode(',', $mobiles));
        } elseif (is_array($mobiles)) {
            $this->mobiles = $mobiles;
        } else {
            $this->mobiles = [(string)$mobiles];
        }
        return $this;
    }

    /**
     * Set DLT Template ID (alias for dltTemplateId)
     *
     * @param string $dltTemplateId
     * @return $this
     */
    public function dlt_template_id($dltTemplateId)
    {
        return $this->dltTemplateId($dltTemplateId);
    }

    /**
     * Set short URL (optional)
     *
     * @param string $shortUrl
     * @return $this
     */
    public function short_url($shortUrl)
    {
        $this->shortUrl = (string)$shortUrl;
        return $this;
    }

    /**
     * Set short URL expiry (optional)
     *
     * @param string $expiry
     * @return $this
     */
    public function short_url_expiry($expiry)
    {
        $this->shortUrlExpiry = (string)$expiry;
        return $this;
    }

    /**
     * Set route type
     *
     * @param string $route Route type ('4' = transactional, '1' = promotional)
     * @return $this
     */
    public function route($route)
    {
        $this->route = (string)$route;
        return $this;
    }

    /**
     * Set country code
     *
     * @param string $country
     * @return $this
     */
    public function country($country)
    {
        $this->country = (string)$country;
        return $this;
    }

    /**
     * Set a template/flow variable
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
     * Set multiple template/flow variables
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
     * Set DLT Template ID (for direct DLT SMS - India only)
     *
     * @param string $dltTemplateId
     * @return $this
     */
    public function dltTemplateId($dltTemplateId)
    {
        $this->dltTemplateId = (string)$dltTemplateId;
        return $this;
    }

    /**
     * Set recipients with individual variables
     *
     * @param array $recipients Array of recipient objects with mobiles and variables
     * @return $this
     */
    public function recipients(array $recipients)
    {
        $this->recipients = $recipients;
        return $this;
    }

    /**
     * Send the SMS
     *
     * @return array API response
     * @throws Msg91Exception
     */
    public function send()
    {
        // Validate required fields
        if (empty($this->mobiles) && empty($this->recipients)) {
            throw new \InvalidArgumentException('Mobile number(s) or recipients are required. Use numbers() or to() method.');
        }

        // If DLT template ID is set, use DLT method (India only)
        if (!empty($this->dltTemplateId)) {
            if (empty($this->message)) {
                throw new \InvalidArgumentException('Message is required when using DLT template ID.');
            }
            if (empty($this->senderId)) {
                throw new \InvalidArgumentException('Sender ID is required when using DLT template ID.');
            }

            $mobile = !empty($this->mobiles) ? $this->mobiles : null;
            if (is_array($mobile) && count($mobile) === 1) {
                $mobile = $mobile[0];
            } elseif (is_array($mobile)) {
                $mobile = implode(',', $mobile);
            }

            return $this->sendWithDLT($mobile, $this->message, $this->senderId, $this->dltTemplateId, $this->route);
        }

        // If template ID is set, use template-based flow API
        if (!empty($this->templateId)) {
            $mobile = !empty($this->recipients) ? $this->recipients : (!empty($this->mobiles) ? $this->mobiles : null);
            return $this->sendTemplateFlow($mobile, $this->templateId, $this->variables);
        }

        // Default: send simple SMS
        if (empty($this->message)) {
            throw new \InvalidArgumentException('Message is required for simple SMS.');
        }
        if (empty($this->senderId)) {
            throw new \InvalidArgumentException('Sender ID is required for simple SMS.');
        }

        $mobile = !empty($this->mobiles) ? $this->mobiles : null;
        return $this->sendSimple($mobile, $this->message, $this->senderId, $this->route, $this->country);
    }

    /**
     * Send simple SMS (v2 API)
     *
     * @param string|array $mobile
     * @param string $message
     * @param string $senderId
     * @param string $route
     * @param string $country
     * @return array
     * @throws Msg91Exception
     */
    protected function sendSimple($mobile, $message, $senderId, $route, $country)
    {
        $mobiles = is_array($mobile) ? $mobile : [$mobile];

        $payload = [
            'sender' => $senderId,
            'route' => $route,
            'country' => $country,
            'sms' => [
                [
                    'message' => $message,
                    'to' => $mobiles,
                ],
            ],
        ];

        try {
            return $this->client->post('v2/sendsms', $payload);
        } catch (\Exception $e) {
            throw new Msg91Exception('Failed to send SMS: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Send template-based SMS using flow API (v5 API)
     *
     * @param string|array|array[] $mobile
     * @param string $templateId
     * @param array $variables
     * @return array
     * @throws Msg91Exception
     */
    protected function sendTemplateFlow($mobile, $templateId, array $variables)
    {
        $payload = [
            'template_id' => $templateId,
        ];

        // Add short_url and short_url_expiry only if explicitly set (optional)
        if ($this->shortUrl !== '0') {
            $payload['short_url'] = $this->shortUrl;
        }
        if ($this->shortUrlExpiry !== '0') {
            $payload['short_url_expiry'] = $this->shortUrlExpiry;
        }

        // Handle recipients format (array of objects with mobiles and variables)
        if (is_array($mobile) && !empty($mobile) && is_array($mobile[0])) {
            // Format: [['mobiles' => '918009471080', 'number' => '3', 'date' => '22-12-2025'], ...]
            $payload['recipients'] = $mobile;
        } else {
            // Simple format: single mobile or array of mobiles
            if (is_array($mobile)) {
                // Build recipients array from mobiles array and variables
                $recipients = [];
                foreach ($mobile as $mob) {
                    $recipient = ['mobiles' => (string)$mob];
                    // Add variables to each recipient
                    foreach ($variables as $key => $value) {
                        $recipient[$key] = is_scalar($value) ? (string)$value : json_encode($value);
                    }
                    $recipients[] = $recipient;
                }
                $payload['recipients'] = $recipients;
            } else {
                // Single mobile - create single recipient
                $recipient = ['mobiles' => (string)$mobile];
                // Add variables to recipient
                foreach ($variables as $key => $value) {
                    $recipient[$key] = is_scalar($value) ? (string)$value : json_encode($value);
                }
                $payload['recipients'] = [$recipient];
            }
        }

        try {
            return $this->client->post('v5/flow', $payload);
        } catch (\Exception $e) {
            throw new Msg91Exception('Failed to send template SMS: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Send SMS with DLT Template ID (Old API - India only)
     * Automatically adds country code 91
     *
     * @param string $mobile
     * @param string $message
     * @param string $senderId
     * @param string $dltTemplateId
     * @param string $route
     * @return array|string
     * @throws Msg91Exception
     */
    protected function sendWithDLT($mobile, $message, $senderId, $dltTemplateId, $route)
    {
        if (is_array($mobile)) {
            $mobile = implode(',', $mobile);
        }

        $queryParams = [
            'mobiles' => (string)$mobile,
            'authkey' => $this->client->getAuthKey(),
            'route' => $route,
            'sender' => $senderId,
            'message' => $message,
            'country' => '91', // Automatically set to 91 for DLT SMS
            'dlt_template_id' => (string)$dltTemplateId,
        ];

        try {
            return $this->client->get('sendhttp.php', $queryParams);
        } catch (\Exception $e) {
            throw new Msg91Exception('Failed to send DLT-compliant SMS: ' . $e->getMessage(), 0, $e);
        }
    }
}


