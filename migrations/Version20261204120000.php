<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow only one race per track in a season, so a race cannot be simulated twice';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX UNIQ_RACE_SEASON_TRACK ON race (season_id, track_id)');
        $this->addSql(
            'CREATE UNIQUE INDEX UNIQ_USER_SEASON_RACE_SEASON_TRACK ON user_season_race (season_id, track_id)',
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_RACE_SEASON_TRACK ON race');
        $this->addSql('DROP INDEX UNIQ_USER_SEASON_RACE_SEASON_TRACK ON user_season_race');
    }
}
