<?php

namespace App\DataFixtures;

use App\Entity\Tva;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class TvaFixtures extends Fixture
{
    public const TVA_5_5_REFERENCE = 'tva-5.5';
    public const TVA_10_REFERENCE = 'tva-10';
    public const TVA_20_REFERENCE = 'tva-20';

    public function load(ObjectManager $manager): void
    {
        $tva1 = new Tva();
        $tva1->setLibelle('TVA 5.5%');
        $tva1->setValeur(0.055);
        $manager->persist($tva1);
        $this->addReference(self::TVA_5_5_REFERENCE, $tva1);

        $tva2 = new Tva();
        $tva2->setLibelle('TVA 10%');
        $tva2->setValeur(0.10);
        $manager->persist($tva2);
        $this->addReference(self::TVA_10_REFERENCE, $tva2);

        $tva3 = new Tva();
        $tva3->setLibelle('TVA 20%');
        $tva3->setValeur(0.20);
        $manager->persist($tva3);
        $this->addReference(self::TVA_20_REFERENCE, $tva3);

        $manager->flush();
    }
}
