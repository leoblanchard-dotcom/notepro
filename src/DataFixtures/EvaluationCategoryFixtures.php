<?php

namespace App\DataFixtures;

use App\Entity\EvaluationCategory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class EvaluationCategoryFixtures extends Fixture
{
    public const CATEGORIES = ['DS', 'TP', 'BTS Blanc', 'Oral', 'Projet'];

    public function load(ObjectManager $manager): void
    {
        $counter = 1;
        foreach (self::CATEGORIES as $label) {
            $category = new EvaluationCategory();
            $category->setLabel($label);
            $manager->persist($category);

            $this->addReference('evaluation_category_' . $counter++, $category);
        }

        $manager->flush();
    }
}
