<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Service\QuoteMakerMachineData;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209110000 extends AbstractMigration
{
    private const FIELDS_BY_UNIT = [
        'év' => ['evjarat'],
        'm' => [
            'horogmagassag', 'gemkinyulas', 'max_teherbiras_kinyulas', 'haz_magassaga', 'telepitesi_szint_mag',
            'haz_absz_mag', 'vedotav', 'tenyleges_mag', 'absz_mag_daru',
        ],
        't' => ['max_teherbiras', 'gemvegi_teherbiras', 'telepitheto_autodaru_max_10m'],
        'Ft' => [
            'havi_dij_200_uo_ig', '200_uo_felett_ora', 'kezelo_7_17', 'kezelo_17_7', 'kezelo_vasarnap_unnep',
            'kapcsoloszekreny_ho', 'telepites_egyszeri_dij', 'bontas_egyszeri_dij', 'veszelymentes_tervirat_egyszeri_dij',
            'uzembe_helyezes_ev', 'anker_elhelyezes_dija_huf', 'ar_huf',
        ],
        'db' => ['anker_elhelyezeshez_csavarok_szama'],
        'EUR' => ['anker_elhelyezes_dija_eur', 'beszerzesi_ar', 'ar_eur'],
        'kg' => ['legnagyobb_suly'],
    ];

    public function getDescription(): string
    {
        return 'Stores quote-maker machine measurements as JSON numbers without units.';
    }

    public function up(Schema $schema): void
    {
        $machines = $this->connection->fetchAllKeyValue('SELECT id, data FROM quote_maker_machine WHERE data IS NOT NULL FOR UPDATE');
        foreach ($machines as $id => $json) {
            $original = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            if (!is_array($original)) {
                continue;
            }

            $data = $original;
            foreach (self::FIELDS_BY_UNIT as $unit => $fields) {
                foreach ($fields as $field) {
                    $value = $data[$field] ?? null;
                    if (is_string($value)) {
                        $data[$field] = trim($value) === '' ? null : (QuoteMakerMachineData::parseNumber($value, $unit) ?? $value);
                    }
                }
            }

            $this->splitPair($data, 'gemkinyulas', 'gemvegi_teherbiras', '~^\s*(?<extra>.+?)\s*t\s*/\s*(?<number>.+?)\s*m\.?\s*$~iuD');
            $this->splitPair($data, 'max_teherbiras', 'max_teherbiras_kinyulas', '~^\s*(?<number>.+?)\s*t\s*/\s*(?<extra>.+?)\s*m(?:-ig|\.?)\s*$~iuD');

            if ($data !== $original) {
                $this->addSql('UPDATE quote_maker_machine SET data = ? WHERE id = ?', [
                    json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
                    $id,
                ]);
            }
        }
    }

    private function splitPair(array &$data, string $field, string $extraField, string $pattern): void
    {
        $value = $data[$field] ?? null;
        if (!is_string($value) || !preg_match($pattern, $value, $match)) {
            return;
        }

        $number = QuoteMakerMachineData::parseNumber($match['number']);
        $extra = QuoteMakerMachineData::parseNumber($match['extra']);
        $previousExtra = $data[$extraField] ?? null;
        if ($number === null || $extra === null || ($previousExtra !== null && $previousExtra != $extra)) {
            return;
        }

        $data[$field] = $number;
        $data[$extraField] = $extra;
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The original measurement formatting cannot be reconstructed.');
    }
}
