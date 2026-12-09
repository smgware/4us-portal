<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds tower-crane type specifications for the quote maker.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS quote_maker_machine_type (
    code VARCHAR(32) NOT NULL,
    specifications JSON NOT NULL,
    PRIMARY KEY (code)
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB
SQL);

        $installationLabels = [
            'chassis_3_8' => 'Alváz (3,8 × 3,8 m)',
            'chassis_4_5' => 'Alváz (4,5 × 4,5 m)',
            'chassis_6_0' => 'Alváz (6,0 × 6,0 m)',
            'anchored' => 'Ankeres',
        ];
        $types = $this->types();
        $parameters = [];
        foreach ($types as $code => [$maxCapacity, $heightsByMode, $tipCapacitiesByLength]) {
            $installationModes = [];
            foreach ($heightsByMode as $mode => $heights) {
                $installationModes[$mode] = ['label' => $installationLabels[$mode], 'heights_m' => $heights];
            }

            $jibOptions = [];
            foreach ($tipCapacitiesByLength as $length => $tipCapacity) {
                $jibOptions[] = ['length_m' => $length, 'tip_capacity_t' => $tipCapacity];
            }

            $parameters[] = $code;
            $parameters[] = json_encode([
                'max_capacity_t' => $maxCapacity,
                'installation_modes' => $installationModes,
                'jib_options' => $jibOptions,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }

        $rows = implode(', ', array_fill(0, count($types), '(?, ?)'));
        $this->addSql('INSERT INTO quote_maker_machine_type (code, specifications) VALUES ' . $rows . ' ON DUPLICATE KEY UPDATE code = code', $parameters);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS quote_maker_machine_type');
    }

    private function types(): array
    {
        // Toronydaru adatok.xlsx, Munka1. Each type has its maximum capacity,
        // independent height lists by installation mode, and tip capacity by jib length.
        return [
            'CTT 91-5' => [5, [
                'chassis_3_8' => [5.45, 11.35, 17.25, 23.15, 29.05, 34.95, 40.85],
                'anchored' => [11.15, 16.25, 22.15, 28.05, 33.95, 39.85, 45.75],
            ], [50 => 1.4, 45 => 1.8, 40 => 2.3, 35 => 2.75, 30 => 3.3, 25 => 4.1]],
            'CTT 121-5' => [5, [
                'chassis_4_5' => [12.15, 18.05, 23.95, 29.85, 35.75, 41.65],
                'anchored' => [11.05, 16.95, 22.85, 28.75, 34.65, 40.55, 46.45],
            ], [55 => 1.75, 50 => 2.25, 45 => 2.65, 40 => 3.15, 35 => 3.7, 30 => 4.45]],
            'CTT 132-6' => [6, [
                'chassis_3_8' => [12.05, 17.95, 23.85, 29.75, 35.65, 41.55, 44.5, 47.45],
                'anchored' => [11.05, 16.95, 22.85, 28.75, 34.65, 40.55, 46.45, 52.35],
            ], [60 => 1.4, 55 => 2.05, 50 => 2.3, 45 => 2.85, 40 => 3.75, 35 => 4.5, 30 => 5.5]],
            'CTT 161-8' => [8, [
                'chassis_4_5' => [15.2, 21.1, 27, 32.9, 38.8, 44.7, 47.65],
                'anchored' => [20, 25.9, 31.8, 37.7, 43.6, 49.5, 55.4, 61.3],
            ], [65 => 1.4, 60 => 2.1, 55 => 2.6, 50 => 3.1, 45 => 3.6, 40 => 4.15, 35 => 4.9, 30 => 5.9]],
            'CTT 162-8' => [8, [
                'chassis_4_5' => [15.2, 21.1, 27, 32.9, 38.8, 44.7, 47.65],
                'anchored' => [20, 25.9, 31.8, 37.7, 43.6, 49.5, 55.4, 61.3],
            ], [65 => 1.5, 60 => 2.2, 55 => 2.7, 50 => 3.2, 45 => 3.7, 40 => 4.3, 35 => 5, 30 => 6]],
            'CTT 172-8' => [8, [
                'chassis_4_5' => [10.1, 16, 21.9, 27.8, 33.7, 39.6, 45.5, 51.4, 54.35],
                'anchored' => [8.85, 14.75, 20.65, 26.55, 32.45, 38.35, 44.25, 50.15, 56.05, 59],
            ], [65 => 1.5, 60 => 2.2, 55 => 2.7, 50 => 3.2, 45 => 3.7, 40 => 4.3, 35 => 5, 30 => 6, 25 => 8]],
            'CTT 181-8' => [8, [
                'chassis_4_5' => [15.2, 21.1, 27, 32.9, 38.8, 44.7],
                'anchored' => [20, 25.9, 31.8, 37.7, 43.6, 49.5, 55.4],
            ], [65 => 1.9, 60 => 2.6, 55 => 3.1, 50 => 3.6, 45 => 4, 40 => 4.7, 35 => 5.6]],
            'CTT 182-8' => [8, [
                'chassis_4_5' => [15.2, 21.1, 27, 32.9, 38.8, 44.7, 47.65],
                'anchored' => [20, 25.9, 31.8, 37.7, 43.6, 49.5, 55.4],
            ], [65 => 2, 60 => 2.7, 55 => 3.2, 50 => 3.7, 45 => 4.1, 40 => 4.8, 35 => 5.7]],
            'CTT 231-12' => [12, [
                'chassis_6_0' => [26.8, 32.7, 38.6, 44.5, 50.4, 56.3],
                'anchored' => [31.4, 37.3, 43.2, 49.1, 55, 60.9],
            ], [70 => 2.1, 65 => 2.8, 60 => 3.4, 55 => 4.1, 50 => 4.95, 45 => 5.9, 40 => 6.9, 35 => 8.6, 30 => 10.5]],
        ];
    }
}
