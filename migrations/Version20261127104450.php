<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127104450 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute la table evaluation_category et la colonne evaluation.category_id';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE evaluation_category (id INT AUTO_INCREMENT NOT NULL, label VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_B0260E7EA750E8 (label), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE evaluation ADD category_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A57512469DE2 FOREIGN KEY (category_id) REFERENCES evaluation_category (id)');
        $this->addSql('CREATE INDEX IDX_1323A57512469DE2 ON evaluation (category_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A57512469DE2');
        $this->addSql('DROP INDEX IDX_1323A57512469DE2 ON evaluation');
        $this->addSql('ALTER TABLE evaluation DROP category_id');
        $this->addSql('DROP TABLE evaluation_category');
    }
}
