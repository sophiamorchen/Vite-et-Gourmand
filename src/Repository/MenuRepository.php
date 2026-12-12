<?php

namespace App\Repository;

use App\Entity\Menu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }

    /**
     * Menus qui correspondent aux filtres de /menus (filtre vide ou absent = ignoré)
     * @return Menu[]
     */
    public function findAvecFiltres(?string $themeId, ?string $regimeId, ?string $nbPersonnes, ?string $prixMin, ?string $prixMax): array
    {
        // m = Menu ; $qb = requête en construction
        $qb = $this->createQueryBuilder('m');
        // ctype_digit n'accepte que des chiffres (faux pour "", abc', -3, 1.54) -> sinon filtre ignoré
        if ($themeId !== null && ctype_digit($themeId)) {
            // :theme = case remplie par setParameter (jamais la valeur du client dans la requête : injection sql)
            $qb->andWhere('m.theme = :theme')
                ->setParameter('theme', $themeId);
        }
        if ($regimeId !== null && ctype_digit($regimeId)) {
            $qb->andWhere('m.regime = :regime')
                ->setParameter('regime', $regimeId);
        }
        if ($nbPersonnes !== null && ctype_digit($nbPersonnes)) {
            // choix B : menus commandables pour ce nombre = minimum du menu <= nombre tapé
            $qb->andWhere('m.nbPersonneMinimum <= :nbPersonnes')
                ->setParameter('nbPersonnes', $nbPersonnes);
        }
        if ($prixMin !== null && ctype_digit($prixMin)) {
            // prix = prix affiché sur la carte (total pour le minimum)
            $qb->andWhere('m.prix >= :prixMin')
                ->setParameter('prixMin', $prixMin);
        }
        if ($prixMax !== null && ctype_digit($prixMax)) {
            $qb->andWhere('m.prix <= :prixMax')
                ->setParameter('prixMax', $prixMax);
        }

        return $qb->orderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return Menu[] Returns an array of Menu objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('m.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Menu
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
