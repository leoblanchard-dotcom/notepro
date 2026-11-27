<?php

namespace App\Entity;

use App\Repository\StudentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudentRepository::class)]
class Student extends User
{
    #[ORM\OneToMany(mappedBy: 'student', targetEntity: Grade::class, orphanRemoval: true)]
    private Collection $grades;

    #[ORM\ManyToOne(fetch: 'EAGER', inversedBy: 'students')]
    #[ORM\JoinColumn(nullable: true)]
    private ?ClassLevel $classLevel = null;

    public function __construct()
    {
        parent::__construct();
        $this->grades = new ArrayCollection();
    }

    /**
     * @return Collection<int, Grade>
     */
    public function getGrades(): Collection
    {
        return $this->grades;
    }

    public function addGrade(Grade $grade): static
    {
        if (!$this->grades->contains($grade)) {
            $this->grades->add($grade);
            $grade->setStudent($this);
        }

        return $this;
    }

    public function removeGrade(Grade $grade): static
    {
        if ($this->grades->removeElement($grade)) {
            // set the owning side to null (unless already changed)
            if ($grade->getStudent() === $this) {
                $grade->setStudent(null);
            }
        }

        return $this;
    }

    public function getClassLevel(): ?ClassLevel
    {
        return $this->classLevel;
    }

    public function setClassLevel(?ClassLevel $classLevel): static
    {
        $this->classLevel = $classLevel;

        return $this;
    }

    public function getGradeByEval (Evaluation $evaluation): ?Grade
    {
        foreach ($this->getGrades() as $grade){
            if ($grade->getEvaluation() === $evaluation){
                return $grade;
            }
        }
        return null;
    }

    /**
     * Moyenne générale de l'étudiant : chaque note est ramenée sur 20
     * selon le barème de son évaluation, puis on en fait la moyenne.
     */
    public function getAverageGrade(): ?float
    {
        $sum = 0;
        $count = 0;
        foreach ($this->getGrades() as $grade) {
            $evaluation = $grade->getEvaluation();
            if ($grade->getGrade() === null || $evaluation === null || !$evaluation->getBareme()) {
                continue;
            }
            $sum += ((float) $grade->getGrade()) / $evaluation->getBareme() * 20;
            $count++;
        }

        return $count > 0 ? round($sum / $count, 2) : null;
    }

    /**
     * Moyenne de l'étudiant pour une matière : chaque note est ramenée sur 20
     * selon le barème de son évaluation, puis on en fait la moyenne.
     */
    public function getAverageBySubject(Subject $subject): ?float
    {
        $sum = 0;
        $count = 0;
        foreach ($this->getGrades() as $grade) {
            $evaluation = $grade->getEvaluation();
            if ($grade->getGrade() === null || $evaluation === null || !$evaluation->getBareme()) {
                continue;
            }
            if ($evaluation->getSubject() !== $subject) {
                continue;
            }
            $sum += ((float) $grade->getGrade()) / $evaluation->getBareme() * 20;
            $count++;
        }

        return $count > 0 ? round($sum / $count, 2) : null;
    }
}
