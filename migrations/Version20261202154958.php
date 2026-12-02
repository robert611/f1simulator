<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202154958 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create reset_password_token table for the forgotten password flow';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE reset_password_token (
            id INT AUTO_INCREMENT NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            is_valid TINYINT NOT NULL,
            expiry_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            user_id INT NOT NULL,
            UNIQUE INDEX UNIQ_452C9EC5B3BC57DA (token_hash),
            INDEX IDX_452C9EC5A76ED395 (user_id),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE reset_password_token ADD CONSTRAINT FK_452C9EC5A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reset_password_token DROP FOREIGN KEY FK_452C9EC5A76ED395');
        $this->addSql('DROP TABLE reset_password_token');
    }
}
