<?php

namespace App\DataFixtures;

use App\Entity\Materiel;
use App\Entity\Tva;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class MaterielFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $materiel1 = new Materiel();
        $materiel1->setNom('Ordinateur portable');
        $materiel1->setPrixHT(1200.00);
        $materiel1->setTva($this->getReference(TvaFixtures::TVA_20_REFERENCE, Tva::class));
        $materiel1->setPrixTTC(1200.00 * 1.20);
        $materiel1->setQuantite(5);
        $materiel1->setDateCreation(new \DateTime('-30 days'));
        $manager->persist($materiel1);

        $materiel2 = new Materiel();
        $materiel2->setNom('Souris sans fil');
        $materiel2->setPrixHT(89.99);
        $materiel2->setTva($this->getReference(TvaFixtures::TVA_20_REFERENCE, Tva::class));
        $materiel2->setPrixTTC(89.99 * 1.20);
        $materiel2->setQuantite(15);
        $materiel2->setDateCreation(new \DateTime('-15 days'));
        $manager->persist($materiel2);

        $materiel3 = new Materiel();
        $materiel3->setNom('Clavier');
        $materiel3->setPrixHT(150.00);
        $materiel3->setTva($this->getReference(TvaFixtures::TVA_20_REFERENCE, Tva::class));
        $materiel3->setPrixTTC(150.00 * 1.20);
        $materiel3->setQuantite(10);
        $materiel3->setDateCreation(new \DateTime('-20 days'));
        $manager->persist($materiel3);

        $materiel4 = new Materiel();
        $materiel4->setNom('Écran');
        $materiel4->setPrixHT(450.00);
        $materiel4->setTva($this->getReference(TvaFixtures::TVA_20_REFERENCE, Tva::class));
        $materiel4->setPrixTTC(450.00 * 1.20);
        $materiel4->setQuantite(8);
        $materiel4->setDateCreation(new \DateTime('-10 days'));
        $manager->persist($materiel4);

        $materiel5 = new Materiel();
        $materiel5->setNom('Webcam');
        $materiel5->setPrixHT(65.00);
        $materiel5->setTva($this->getReference(TvaFixtures::TVA_10_REFERENCE, Tva::class));
        $materiel5->setPrixTTC(65.00 * 1.10);
        $materiel5->setQuantite(20);
        $materiel5->setDateCreation(new \DateTime('-5 days'));
        $manager->persist($materiel5);

        $materiel6 = new Materiel();
        $materiel6->setNom('Casque audio');
        $materiel6->setPrixHT(299.99);
        $materiel6->setTva($this->getReference(TvaFixtures::TVA_20_REFERENCE, Tva::class));
        $materiel6->setPrixTTC(299.99 * 1.20);
        $materiel6->setQuantite(12);
        $materiel6->setDateCreation(new \DateTime('-2 days'));
        $manager->persist($materiel6);

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            TvaFixtures::class,
        ];
    }
}
