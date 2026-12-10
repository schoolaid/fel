<?php

namespace Tests\Unit;

use DOMDocument;
use DOMXPath;
use Schoolaid\Fel\Actions\FelGenerate;
use Schoolaid\Fel\Enums\DocumentTypeEnum;
use Schoolaid\Fel\Enums\IVAAffiliationTypeEnum;
use Schoolaid\Fel\Enums\ReceiverSpecialTypeEnum;
use Schoolaid\Fel\Models\FelAddress;
use Schoolaid\Fel\Models\FelIssuer;
use Schoolaid\Fel\Models\FelItem;
use Schoolaid\Fel\Models\FelItems;
use Schoolaid\Fel\Models\FelPhrase;
use Schoolaid\Fel\Models\FelPhrases;
use Schoolaid\Fel\Models\FelReceiver;
use Schoolaid\Fel\Models\FelTotals;
use Schoolaid\Fel\Models\Invoice;

function receiverSpecialTypeXml(string $id, ?ReceiverSpecialTypeEnum $type): string
{
    $address = new FelAddress('Ciudad', '01010', 'Guatemala', 'Guatemala', 'GT');
    $invoice = new Invoice(
        DocumentTypeEnum::LOCAL_INVOICE,
        '2026-12-10T08:09:21-06:00',
        'GTQ',
        new FelIssuer('facturacion@empresa.com', '1', '120035502', 'Empresa', IVAAffiliationTypeEnum::General, 'Empresa, S.A.', $address),
        new FelReceiver($id, 'huesped@correo.com', 'John Smith', $address, $type),
        new FelPhrases([new FelPhrase('1', '1')]),
        new FelItems([new FelItem(1, 'B', 112, 'UNI', 'Cena', 112, 1, 0, [], 112)]),
        new FelTotals(),
    );

    return (new FelGenerate($invoice))->generateXml();
}

function receiverAttribute(string $xml, string $attribute): ?string
{
    $dom = new DOMDocument();
    $dom->loadXML($xml);
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('dte', 'http://www.sat.gob.gt/dte/fel/0.2.0');
    $receiver = $xpath->query('//dte:Receptor')->item(0);

    return $receiver->hasAttribute($attribute) ? $receiver->getAttribute($attribute) : null;
}

/**
 * Valida contra el XSD GT_Documento-0.2.0 publicado por SAT (github.com/fel-sat-gob-gt/cat). Se ignoran dos
 * errores que no dependen de este paquete: los patrones de SAT terminan en `$`, que en un XSD es un carácter
 * literal (libxml rechaza por eso todo NIT y "CF"), y el XML aún no lleva la firma que pone el certificador.
 */
/** @return list<string> */
function satSchemaErrors(string $xml): array
{
    $dom = new DOMDocument();
    $dom->loadXML($xml);
    libxml_use_internal_errors(true);
    $dom->schemaValidate(__DIR__.'/../Fixtures/sat/GT_Documento-0.2.0.xsd');
    $errors = array_map(fn ($e) => trim($e->message), libxml_get_errors());
    libxml_clear_errors();

    return array_values(array_filter($errors, fn (string $e) => ! (
        (str_contains($e, "[facet 'pattern']") && str_contains($e, "$'."))
        || str_contains($e, 'xmldsig#}Signature')
    )));
}

it('emits TipoEspecial="EXT" for a passport receiver', function () {
    $xml = receiverSpecialTypeXml('P1234567', ReceiverSpecialTypeEnum::EXT);

    expect(receiverAttribute($xml, 'TipoEspecial'))->toBe('EXT')
        ->and(receiverAttribute($xml, 'IDReceptor'))->toBe('P1234567');
    expect(satSchemaErrors($xml))->toBe([]);
});

it('emits TipoEspecial="CUI" for a CUI receiver', function () {
    $xml = receiverSpecialTypeXml('2345678901234', ReceiverSpecialTypeEnum::CUI);

    expect(receiverAttribute($xml, 'TipoEspecial'))->toBe('CUI');
    expect(satSchemaErrors($xml))->toBe([]);
});

it('omits TipoEspecial for a NIT or CF receiver, as before', function () {
    $xml = receiverSpecialTypeXml('CF', null);

    expect(receiverAttribute($xml, 'TipoEspecial'))->toBeNull()
        ->and(receiverAttribute($xml, 'IDReceptor'))->toBe('CF');
    expect(satSchemaErrors($xml))->toBe([]);
});

it('keeps the special type in toArray', function () {
    $receiver = new FelReceiver('2345678901234', '', 'Ana', null, ReceiverSpecialTypeEnum::CUI);

    expect($receiver->toArray()['special_type'])->toBe('CUI')
        ->and((new FelReceiver())->toArray()['special_type'])->toBeNull();
});

it('the SAT schema check catches a TipoEspecial outside CUI/EXT', function () {
    $xml = str_replace('TipoEspecial="EXT"', 'TipoEspecial="PAS"', receiverSpecialTypeXml('P1234567', ReceiverSpecialTypeEnum::EXT));

    $errors = satSchemaErrors($xml);

    expect($errors)->toHaveCount(1)->and($errors[0])->toContain("attribute 'TipoEspecial'");
});
