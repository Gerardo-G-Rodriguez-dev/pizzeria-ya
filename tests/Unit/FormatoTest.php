<?php

namespace Tests\Unit;

use App\Support\Formato;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FormatoTest extends TestCase
{
    #[Test]
    public function extrae_solo_los_digitos_de_un_telefono(): void
    {
        $this->assertSame('4442345605', Formato::digitosTelefono('444 234 5605'));
        $this->assertSame('4442345605', Formato::digitosTelefono('(444) 234-5605'));
        $this->assertSame('4442345605', Formato::digitosTelefono('4442345605'));
    }

    #[Test]
    public function quita_el_prefijo_de_mexico(): void
    {
        $this->assertSame('4442345605', Formato::digitosTelefono('+52 444 234 5605'));
    }

    #[Test]
    public function devuelve_nulo_si_el_telefono_no_es_valido(): void
    {
        $this->assertNull(Formato::digitosTelefono('abc'));
        $this->assertNull(Formato::digitosTelefono('123'));
        $this->assertNull(Formato::digitosTelefono(null));
        $this->assertNull(Formato::digitosTelefono(''));
    }
}
