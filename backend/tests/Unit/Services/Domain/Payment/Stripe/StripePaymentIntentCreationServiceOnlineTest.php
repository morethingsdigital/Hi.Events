<?php

namespace Tests\Unit\Services\Domain\Payment\Stripe;

use HiEvents\DomainObjects\AccountDomainObject;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\StripeCustomerDomainObject;
use HiEvents\Repository\Interfaces\StripeCustomerRepositoryInterface;
use HiEvents\Services\Domain\Order\OrderApplicationFeeCalculationService;
use HiEvents\Services\Domain\Payment\Stripe\DTOs\CreatePaymentIntentRequestDTO;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentIntentCreationService;
use HiEvents\Values\MoneyValue;
use Illuminate\Config\Repository;
use Illuminate\Database\DatabaseManager;
use Mockery;
use Psr\Log\NullLogger;
use Stripe\PaymentIntent;
use Stripe\Service\PaymentIntentService;
use Stripe\StripeClient;
use Tests\TestCase;

/**
 * EMAH: online checkout offers a fixed list of payment methods unless the list is configured empty.
 */
class StripePaymentIntentCreationServiceOnlineTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_online_intent_uses_the_configured_payment_method_types(): void
    {
        $params = $this->createOnlineIntentAndCaptureParams(['card', 'paypal', 'klarna']);

        $this->assertSame(['card', 'paypal', 'klarna'], $params['payment_method_types']);
        $this->assertArrayNotHasKey('automatic_payment_methods', $params);
        $this->assertArrayNotHasKey('setup_future_usage', $params);
        $this->assertSame('eur', $params['currency']);
        $this->assertSame('cus_1', $params['customer']);
    }

    public function test_online_intent_falls_back_to_automatic_payment_methods_when_none_are_configured(): void
    {
        $params = $this->createOnlineIntentAndCaptureParams([]);

        $this->assertSame(['enabled' => true], $params['automatic_payment_methods']);
        $this->assertArrayNotHasKey('payment_method_types', $params);
    }

    public function test_default_config_offers_card_paypal_and_klarna(): void
    {
        $this->assertSame(['card', 'paypal', 'klarna'], config('services.stripe.payment_method_types'));
    }

    private function createOnlineIntentAndCaptureParams(array $paymentMethodTypes): array
    {
        $databaseManager = Mockery::mock(DatabaseManager::class);
        $databaseManager->shouldReceive('beginTransaction');
        $databaseManager->shouldReceive('commit');

        $customerRepository = Mockery::mock(StripeCustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('findFirstWhere')->andReturn(
            (new StripeCustomerDomainObject)->setId(3)->setStripeCustomerId('cus_1')->setName('Online Buyer'),
        );

        $captured = null;
        $paymentIntents = Mockery::mock(PaymentIntentService::class);
        $paymentIntents
            ->shouldReceive('create')
            ->once()
            ->withArgs(function (array $params) use (&$captured) {
                $captured = $params;

                return true;
            })
            ->andReturn(PaymentIntent::constructFrom(['id' => 'pi_online', 'client_secret' => 'secret']));

        $client = Mockery::mock(StripeClient::class);
        $client->paymentIntents = $paymentIntents;

        $service = new StripePaymentIntentCreationService(
            logger: new NullLogger,
            config: new Repository([
                'app' => ['saas_mode_enabled' => false],
                'services' => ['stripe' => ['payment_method_types' => $paymentMethodTypes]],
            ]),
            stripeCustomerRepository: $customerRepository,
            databaseManager: $databaseManager,
            orderApplicationFeeCalculationService: Mockery::mock(OrderApplicationFeeCalculationService::class),
        );

        $response = $service->createPaymentIntentWithClient($client, new CreatePaymentIntentRequestDTO(
            amount: MoneyValue::fromFloat(25.0, 'EUR'),
            currencyCode: 'eur',
            account: (new AccountDomainObject)->setId(9),
            order: (new OrderDomainObject)->setId(1)->setEventId(2)->setShortId('o_1')
                ->setEmail('buyer@example.com')->setFirstName('Online')->setLastName('Buyer'),
        ));

        $this->assertSame('pi_online', $response->paymentIntentId);

        return $captured;
    }
}
