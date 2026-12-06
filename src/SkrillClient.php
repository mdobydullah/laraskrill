<?php

namespace Obydul\LaraSkrill;

use Illuminate\Support\Facades\Http;
use LogicException;

class SkrillClient
{
    /** Skrill payment and refund URL */
    public const PAY_URL = 'https://pay.skrill.com';
    public const REFUND_URL = 'https://www.skrill.com/app/refund.pl';

    /** @var SkrillRequest|null $request */
    private $request;

    /** @var string|null $sid */
    private $sid;

    /** @var \Illuminate\Http\Client\Response|null $lastResponse */
    private $lastResponse;

    /**
     * SkrillClient constructor.
     * @param SkrillRequest|null $request
     */
    public function __construct(?SkrillRequest $request = null)
    {
        $this->request = $request;
    }

    /**
     * Generate SID
     * @return string
     */
    public function generateSID()
    {
        return $this->send(self::PAY_URL);
    }

    /**
     * Generate payment URL
     * @param string|null $sid
     * @return string
     */
    public function paymentRedirectUrl($sid = null)
    {
        $this->sid = $sid;
        if (!$this->sid) {
            $this->sid = $this->generateSID();
        }
        return self::PAY_URL . '?sid=' . rawurlencode(trim($this->sid));
    }

    /**
     * Prepare for full and partial refund
     * @return string
     */
    public function prepareRefund()
    {
        $this->requireRequest()->action = 'prepare';

        return $this->send(self::REFUND_URL);
    }

    /**
     * Do full and partial refund
     * @return string
     */
    public function doRefund()
    {
        $this->requireRequest()->action = 'refund';

        return $this->send(self::REFUND_URL);
    }

    /**
     * Response of the last call to Skrill, to check status() / successful()
     * @return \Illuminate\Http\Client\Response|null
     */
    public function getLastResponse()
    {
        return $this->lastResponse;
    }

    /**
     * @return SkrillRequest|null
     */
    public function getRequest()
    {
        return $this->request;
    }

    /**
     * @param SkrillRequest $request
     */
    public function setRequest($request)
    {
        $this->request = $request;
    }

    /**
     * Send the request as form data (Skrill rejects JSON bodies)
     * @param string $url
     * @return string
     */
    private function send($url)
    {
        $this->lastResponse = Http::asForm()
            ->post($url, $this->requireRequest()->toArray());

        return trim($this->lastResponse->body());
    }

    /**
     * @return SkrillRequest
     */
    private function requireRequest()
    {
        if ($this->request === null) {
            throw new LogicException('SkrillRequest is not set. Pass it to the constructor or call setRequest().');
        }

        return $this->request;
    }
}
