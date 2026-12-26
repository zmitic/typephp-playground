<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223190145 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Add fuzzy search on post titles';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        // edited by hand: Doctrine can't generate the extension or a trigram index
        $this->addSql('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        $this->addSql('CREATE INDEX IDX_5A8A6C8D2B36786B ON post USING GIN (title gin_trgm_ops)');
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_5A8A6C8D2B36786B');
    }
}
