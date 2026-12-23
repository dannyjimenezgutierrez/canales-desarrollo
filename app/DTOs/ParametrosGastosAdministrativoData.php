<?php

namespace App\DTOs;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

class ParametrosGastosAdministrativoData implements Arrayable, JsonSerializable{
     public PerPersonas $per_personas;
    /** @var AdmCartera[] */
    public array $adm_carteras;
    /** @var CPersonaCliente[] */
    public array $CPERSONA_CLIENTE;

    public function __construct(array $data = [])
    {
        $this->per_personas = new PerPersonas($data['per_personas'] ?? []);
        
        $this->adm_carteras = array_map(
            fn($item) => new AdmCartera($item),
            $data['adm_carteras'] ?? []
        );

        $this->CPERSONA_CLIENTE = array_map(
            fn($item) => new CPersonaCliente($item),
            $data['CPERSONA_CLIENTE'] ?? []
        );
    }

    public function toArray(): array
    {
        return [
            'per_personas' => $this->per_personas->toArray(),
            'adm_carteras' => array_map(fn($item) => $item->toArray(), $this->adm_carteras),
            'CPERSONA_CLIENTE' => array_map(fn($item) => $item->toArray(), $this->CPERSONA_CLIENTE),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

// --- Clases Internas ---

class PerPersonas implements Arrayable
{
    public ?string $per_icodigo;
    public ?string $per_spais;
    public ?string $per_sncorto;
    public ?string $per_ctipo;

    public function __construct(array $data = [])
    {
        $this->per_icodigo = $data['per_icodigo'] ?? null;
        $this->per_spais = $data['per_spais'] ?? null;
        $this->per_sncorto = $data['per_sncorto'] ?? null;
        $this->per_ctipo = $data['per_ctipo'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'per_icodigo' => $this->per_icodigo,
            'per_spais' => $this->per_spais,
            'per_sncorto' => $this->per_sncorto,
            'per_ctipo' => $this->per_ctipo,
        ];
    }
}

class AdmCartera implements Arrayable
{
    public ?string $car_inumero;
    public ?string $car_cb_cuenta;
    public ?string $car_stp_cartera;
    public ?string $car_icliente;
    public ?string $car_sdiv_base;
    public ?string $car_igerente;

    public function __construct(array $data = [])
    {
        $this->car_inumero = $data['car_inumero'] ?? null;
        $this->car_cb_cuenta = $data['car_cb_cuenta'] ?? null;
        $this->car_stp_cartera = $data['car_stp_cartera'] ?? null;
        $this->car_icliente = $data['car_icliente'] ?? null;
        $this->car_sdiv_base = $data['car_sdiv_base'] ?? null;
        $this->car_igerente = $data['car_igerente'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'car_inumero' => $this->car_inumero,
            'car_cb_cuenta' => $this->car_cb_cuenta,
            'car_stp_cartera' => $this->car_stp_cartera,
            'car_icliente' => $this->car_icliente,
            'car_sdiv_base' => $this->car_sdiv_base,
            'car_igerente' => $this->car_igerente,
        ];
    }
}

class CPersonaCliente implements Arrayable
{
    public ?string $ccuenta;
    public ?string $moneda;

    public function __construct(array $data = [])
    {
        $this->ccuenta = $data['ccuenta'] ?? null;
        $this->moneda = $data['moneda'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'ccuenta' => $this->ccuenta,
            'moneda' => $this->moneda,
        ];
    }
}
