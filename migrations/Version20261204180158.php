<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204180158 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add created_at and updated_at to driver, race, team, track, user_season_player and user_season_race';
    }

    public function up(Schema $schema): void
    {
        // Existing rows get the migration time; default is dropped below (strict mode rejects zero dates)
        $this->addSql('ALTER TABLE driver ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE race ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE team ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE track ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE user_season_player ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE user_season_race ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');

        $this->addSql('ALTER TABLE driver ALTER created_at DROP DEFAULT, ALTER updated_at DROP DEFAULT');
        $this->addSql('ALTER TABLE race ALTER created_at DROP DEFAULT, ALTER updated_at DROP DEFAULT');
        $this->addSql('ALTER TABLE team ALTER created_at DROP DEFAULT, ALTER updated_at DROP DEFAULT');
        $this->addSql('ALTER TABLE track ALTER created_at DROP DEFAULT, ALTER updated_at DROP DEFAULT');
        $this->addSql('ALTER TABLE user_season_player ALTER created_at DROP DEFAULT, ALTER updated_at DROP DEFAULT');
        $this->addSql('ALTER TABLE user_season_race ALTER created_at DROP DEFAULT, ALTER updated_at DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE driver DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE race DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE team DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE track DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE user_season_player DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE user_season_race DROP created_at, DROP updated_at');
    }
}
