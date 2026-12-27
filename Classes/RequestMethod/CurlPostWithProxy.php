<?php

namespace Wegmeister\Recaptcha\RequestMethod;

use ReCaptcha\ReCaptcha;
use ReCaptcha\RequestMethod;
use ReCaptcha\RequestParameters;
use Neos\Flow\Annotations as Flow;

/**
 * Copy of \ReCaptcha\RequestMethod\CurlPost()
 * adding functionality for curl to work with a http proxy
 */
class CurlPostWithProxy implements RequestMethod
{
    /**
     * URL for reCAPTCHA siteverify API
     *
     * @var string
     */
    private $siteVerifyUrl;

    /**
     * Recaptcha settings
     *
     * @var array
     */
    protected $settings;

    /**
     * @var string
     */
    protected $proxyHost;

    /**
     * @var int
     */
    protected $proxyPort;

    /**
     * Inject the settings
     *
     * @param array $settings The settings to inject.
     *
     * @return void
     * @throws \Exception
     */
    public function injectSettings(array $settings)
    {
        if (empty($settings['httpProxy'])) {
            throw new \Exception("Missing configuration, please add the following settings: 'Wegmeister.Recaptcha.httpProxy'");
        }

        if(!is_string($settings['httpProxy'])){
            throw new \Exception("Invalid configuration, the Wegmeister.Recaptcha.httpProxy option has to be a string.");
        }

        $httpProxy = $settings['httpProxy'];
        $this->emitHttpProxyRetrieved($httpProxy);

        $formatIsValid = preg_match('@^(.*):(\d{1,5})$@', $httpProxy, $httpProxyParts);
        $this->proxyHost = $httpProxyParts[1];
        $this->proxyPort = (int)$httpProxyParts[2];

        if(!$formatIsValid || !$this->proxyHost || !$this->proxyPort){
            throw new \Exception("Invalid configuration, the Wegmeister.Recaptcha.httpProxy option should have the following format: 'http://yourproxy.com:1234'");
        }

        $this->settings = $settings;
    }


    /**
     * Only needed if you want to override the defaults
     *
     * @param string|null $siteVerifyUrl URL for reCAPTCHA siteverify API
     */
    public function __construct(?string $siteVerifyUrl = null)
    {
        $this->siteVerifyUrl = $siteVerifyUrl ?? ReCaptcha::SITE_VERIFY_URL;
    }

    /**
     * Submit the cURL request with the specified parameters.
     *
     * @param RequestParameters $params Request parameters
     *
     * @return string Body of the reCAPTCHA response
     */
    public function submit(RequestParameters $params): string
    {
        $handle = curl_init($this->siteVerifyUrl);
        if ($handle === false) {
            return '{"success": false, "error-codes": ["' . ReCaptcha::E_CONNECTION_FAILED . '"]}';
        }

        $options = [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params->toQueryString(),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLINFO_HEADER_OUT    => false,
            CURLOPT_HEADER         => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_PROXY          => $this->proxyHost,
            CURLOPT_PROXYPORT      => $this->proxyPort,
        ];

        if (curl_setopt_array($handle, $options) === false) {
            return '{"success": false, "error-codes": ["' . ReCaptcha::E_CONNECTION_FAILED . '"]}';
        }

        $response = curl_exec($handle);

        if (is_string($response)) {
            return $response;
        }

        return '{"success": false, "error-codes": ["' . ReCaptcha::E_CONNECTION_FAILED . '"]}';
    }

    /**
     * @param string $httpProxy
     *
     * @return void
     * @Flow\Signal
     */
    protected function emitHttpProxyRetrieved(string &$httpProxy)
    {
    }
}
