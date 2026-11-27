<?php

namespace App\Repository;

use App\Entity\EvaluationCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EvaluationCategory>
 *
 * @method EvaluationCategory|null find($id, $lockMode = null, $lockVersion = null)
 * @method EvaluationCategory|null findOneBy(array $criteria, array $orderBy = null)
 * @method EvaluationCategory[]    findAll()
 * @method EvaluationCategory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class EvaluationCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EvaluationCategory::class);
    }
}
