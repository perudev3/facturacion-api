<?php

namespace App\Services\Sunat;

use DOMDocument;

class XmlHelper
{
    /** Valor resumen (DigestValue) de la firma: se imprime en la representación impresa. */
    public static function digestValue(string $xml): ?string
    {
        $dom = new DOMDocument();

        if (! @$dom->loadXML($xml)) {
            return null;
        }

        $nodes = $dom->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#', 'DigestValue');

        return $nodes->length ? trim($nodes->item(0)->nodeValue) : null;
    }
}
