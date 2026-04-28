<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Product;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class ProductFixtures extends Fixture
{
    /** @return iterable<array{string, numeric-string}> */
    private function data(): iterable
    {
        yield ['Iphone', '100.00'];
        yield ['Наушники', '20.00'];
        yield ['Чехол', '10.00'];
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->data() as [$name, $price]) {
            $product = (new Product())
                ->setName($name)
                ->setPrice($price);

            $manager->persist($product);
        }

        $manager->flush();
    }
}
