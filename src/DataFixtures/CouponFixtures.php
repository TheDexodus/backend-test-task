<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Coupon;
use App\Enum\Entity\CouponType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class CouponFixtures extends Fixture
{
    /** @return iterable<array{string, CouponType, numeric-string}> */
    private function data(): iterable
    {
        yield ['P10', CouponType::PERCENT, '10'];
        yield ['P100', CouponType::PERCENT, '100'];
        yield ['D15', CouponType::FIXED, '15.00'];
        yield ['D5', CouponType::FIXED, '5.00'];
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->data() as [$code, $type, $value]) {
            $coupon = (new Coupon())
                ->setCode($code)
                ->setType($type)
                ->setValue($value);

            $manager->persist($coupon);
        }

        $manager->flush();
    }
}
