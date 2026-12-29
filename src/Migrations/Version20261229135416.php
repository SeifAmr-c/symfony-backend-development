<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261229135416 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart_items RENAME INDEX idx_921fb66b1ad5cdbf TO IDX_BEF484451AD5CDBF');
        $this->addSql('ALTER TABLE cart_items RENAME INDEX idx_921fb66b4584665a TO IDX_BEF484454584665A');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart_items RENAME INDEX idx_bef484451ad5cdbf TO IDX_921FB66B1AD5CDBF');
        $this->addSql('ALTER TABLE cart_items RENAME INDEX idx_bef484454584665a TO IDX_921FB66B4584665A');
    }
}
