<?php

namespace Schoolaid\Fel\Models;

use Schoolaid\Fel\Enums\ReceiverSpecialTypeEnum;

class FelReceiver
{
    public string $id;
    public string $email;
    public string $name;
    public FelAddress $address;

    /**
     * TipoEspecial del Receptor (XSD GT_Documento): null = IDReceptor es un NIT o "CF";
     * "CUI" = IDReceptor es un CUI (DPI); "EXT" = IDReceptor es un pasaporte o identificación
     * del extranjero.
     */
    public ?ReceiverSpecialTypeEnum $specialType;
    
    public function __construct(
        string $id = 'CF',
        string $email = '',
        string $name = '',
        ?FelAddress $address = null,
        ?ReceiverSpecialTypeEnum $specialType = null
    ) {
        $this->id = $id;
        $this->email = $email;
        $this->name = $name;
        $this->address = $address ?? new FelAddress();
        $this->specialType = $specialType;
    }
    
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'address' => $this->address->toArray(),
            'special_type' => $this->specialType?->value,
        ];
    }
} 