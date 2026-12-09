<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'quote_maker_machine_type')]
class QuoteMakerMachineType
{
    #[ORM\Id]
    #[ORM\Column(length: 32)]
    private string $code;

    #[ORM\Column(type: Types::JSON)]
    private array $specifications;

    public function getSpecifications(): array
    {
        return $this->specifications;
    }
}
