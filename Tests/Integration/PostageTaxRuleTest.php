<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace DpdPickup\Tests\Integration;

use DpdPickup\DpdPickup;
use Thelia\Model\ConfigQuery;
use Thelia\Model\Country;
use Thelia\Model\TaxRuleCountry;
use Thelia\Test\FixtureFactory;
use Thelia\Test\IntegrationTestCase;

/**
 * Order edition and quotes ask the module for the tax of a postage without naming a rule:
 * the answer has to follow the same setting as the checkout.
 */
final class PostageTaxRuleTest extends IntegrationTestCase
{
    private FixtureFactory $factory;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = $this->createFixtureFactory();
        $this->country = $this->factory->country();

        ConfigQuery::write('taxrule_id_delivery_module', (string) $this->taxRuleAt('20'));
    }

    public function testTheRuleChosenForTheModuleApplies(): void
    {
        DpdPickup::setConfigValue(DpdPickup::DPD_PICKUP_POINT_TAX_RULE_ID, (string) $this->taxRuleAt('5.5'));

        $this->assertPostage(10.55);
    }

    public function testWithoutARuleOfItsOwnTheDeliveryTaxRuleApplies(): void
    {
        DpdPickup::setConfigValue(DpdPickup::DPD_PICKUP_POINT_TAX_RULE_ID, '');

        $this->assertPostage(12.0);
    }

    private function assertPostage(float $amount): void
    {
        $postage = (new DpdPickup())->buildOrderPostage(10.0, $this->country, 'en_US');

        self::assertEqualsWithDelta($amount, (float) $postage->getAmount(), 0.001);
    }

    private function taxRuleAt(string $percent): int
    {
        $tax = $this->factory->tax(['requirements' => ['percent' => $percent]]);
        $taxRule = $this->factory->taxRule(['isDefault' => false]);
        (new TaxRuleCountry())
            ->setTaxRuleId($taxRule->getId())
            ->setTaxId($tax->getId())
            ->setCountryId($this->country->getId())
            ->setPosition(1)
            ->save();

        return $taxRule->getId();
    }
}
