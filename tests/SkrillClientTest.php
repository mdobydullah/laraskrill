<?php

namespace Obydul\LaraSkrill\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LogicException;
use Obydul\LaraSkrill\LaraSkrillServiceProvider;
use Obydul\LaraSkrill\SkrillClient;
use Obydul\LaraSkrill\SkrillRequest;
use Orchestra\Testbench\TestCase;

class SkrillClientTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [LaraSkrillServiceProvider::class];
    }

    private function paymentRequest(): SkrillRequest
    {
        $request = new SkrillRequest();
        $request->pay_to_email = 'demoqco@sun-fish.com';
        $request->amount = '10.26';
        $request->currency = 'USD';
        $request->prepare_only = '1';

        return $request;
    }

    public function test_generate_sid_posts_form_data_to_pay_url(): void
    {
        Http::fake(['pay.skrill.com' => Http::response('abc123sid')]);

        $sid = (new SkrillClient($this->paymentRequest()))->generateSID();

        $this->assertSame('abc123sid', $sid);
        Http::assertSent(function (Request $request) {
            return $request->url() === SkrillClient::PAY_URL
                && $request->method() === 'POST'
                && $request->isForm()
                && $request['pay_to_email'] === 'demoqco@sun-fish.com'
                && $request['amount'] === '10.26';
        });
    }

    public function test_payment_redirect_url_uses_given_sid_without_http_call(): void
    {
        Http::fake();

        $url = (new SkrillClient($this->paymentRequest()))->paymentRedirectUrl('given-sid');

        $this->assertSame('https://pay.skrill.com?sid=given-sid', $url);
        Http::assertNothingSent();
    }

    public function test_payment_redirect_url_generates_sid_when_missing(): void
    {
        Http::fake(['pay.skrill.com' => Http::response('fresh-sid')]);

        $url = (new SkrillClient($this->paymentRequest()))->paymentRedirectUrl();

        $this->assertSame('https://pay.skrill.com?sid=fresh-sid', $url);
    }

    public function test_prepare_refund_posts_form_data_with_prepare_action(): void
    {
        Http::fake(['www.skrill.com/*' => Http::response('<response><sid>refund-sid</sid></response>')]);

        $request = new SkrillRequest();
        $request->email = 'merchant@example.com';
        $request->password = md5('secret');
        $request->transaction_id = 'TX1';

        $body = (new SkrillClient($request))->prepareRefund();

        $this->assertStringContainsString('refund-sid', $body);
        Http::assertSent(function (Request $request) {
            return $request->url() === SkrillClient::REFUND_URL
                && $request->isForm()
                && $request['action'] === 'prepare'
                && $request['transaction_id'] === 'TX1';
        });
    }

    public function test_do_refund_posts_form_data_with_refund_action(): void
    {
        Http::fake(['www.skrill.com/*' => Http::response('<response><status>2</status></response>')]);

        $request = new SkrillRequest();
        $request->sid = 'refund-sid';

        (new SkrillClient($request))->doRefund();

        Http::assertSent(function (Request $request) {
            return $request->url() === SkrillClient::REFUND_URL
                && $request->isForm()
                && $request['action'] === 'refund'
                && $request['sid'] === 'refund-sid';
        });
    }

    public function test_sid_is_trimmed_and_last_response_is_exposed(): void
    {
        Http::fake(['pay.skrill.com' => Http::response("trimmed-sid\n")]);

        $client = new SkrillClient($this->paymentRequest());

        $this->assertNull($client->getLastResponse());
        $this->assertSame('trimmed-sid', $client->generateSID());
        $this->assertTrue($client->getLastResponse()->successful());
    }

    public function test_failed_response_is_detectable(): void
    {
        Http::fake(['pay.skrill.com' => Http::response('<html>Request blocked</html>', 403)]);

        $client = new SkrillClient($this->paymentRequest());
        $client->generateSID();

        $this->assertSame(403, $client->getLastResponse()->status());
    }

    public function test_payment_redirect_url_encodes_sid(): void
    {
        $url = (new SkrillClient($this->paymentRequest()))->paymentRedirectUrl("bad sid\r\nX-Injected: 1");

        $this->assertStringNotContainsString("\n", $url);
        $this->assertSame('https://pay.skrill.com?sid=bad%20sid%0D%0AX-Injected%3A%201', $url);
    }

    public function test_request_can_be_set_after_construction(): void
    {
        Http::fake(['pay.skrill.com' => Http::response('late-sid')]);

        $client = new SkrillClient();
        $client->setRequest($this->paymentRequest());

        $this->assertSame('late-sid', $client->generateSID());
    }

    public function test_sending_without_request_throws(): void
    {
        $this->expectException(LogicException::class);

        (new SkrillClient())->generateSID();
    }
}
