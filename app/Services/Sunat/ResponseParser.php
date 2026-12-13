<?php

namespace App\Services\Sunat;

use App\Enums\DocumentStatus;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\StatusResult;
use Greenter\Model\Response\SummaryResult;

/**
 * Traduce las respuestas de Greenter a un SunatResponse con el estado correcto:
 *
 *  - Excepción SOAP 0100-1999: el comprobante NO fue recibido -> ERROR (reintentable)
 *  - Código 2000-3999: rechazado -> REJECTED (corregir y emitir otro número)
 *  - CDR código 0: aceptado
 *  - CDR código >= 4000: aceptado con observaciones
 */
class ResponseParser
{
    public function bill(?BaseResult $result): SunatResponse
    {
        if (! $result) {
            return new SunatResponse(DocumentStatus::ERROR, 'HTTP', 'Sin respuesta de SUNAT.');
        }

        if (! $result->isSuccess()) {
            return $this->fromError($result);
        }

        /** @var BillResult $result */
        return $this->fromCdr($result->getCdrResponse(), $result->getCdrZip());
    }

    public function ticket(?BaseResult $result): SunatResponse
    {
        if (! $result) {
            return new SunatResponse(DocumentStatus::ERROR, 'HTTP', 'Sin respuesta de SUNAT.');
        }

        if (! $result->isSuccess()) {
            return $this->fromError($result);
        }

        /** @var SummaryResult $result */
        return new SunatResponse(DocumentStatus::PENDING, null, 'Ticket recibido. Consulta el estado en unos segundos.', [], null, $result->getTicket());
    }

    public function status(?StatusResult $result, string $ticket): SunatResponse
    {
        if (! $result) {
            return new SunatResponse(DocumentStatus::ERROR, 'HTTP', 'Sin respuesta de SUNAT.', [], null, $ticket);
        }

        // 98 = ticket aún en proceso
        if ((string) $result->getCode() === '98') {
            return new SunatResponse(DocumentStatus::PENDING, '98', 'SUNAT aún está procesando el ticket.', [], null, $ticket);
        }

        if (! $result->isSuccess()) {
            return $this->fromError($result, $ticket);
        }

        return $this->fromCdr($result->getCdrResponse(), $result->getCdrZip(), $ticket);
    }

    private function fromCdr($cdr, ?string $zip, ?string $ticket = null): SunatResponse
    {
        if (! $cdr) {
            return new SunatResponse(DocumentStatus::ERROR, null, 'SUNAT no devolvió CDR.', [], $zip, $ticket);
        }

        $code = (int) $cdr->getCode();

        return new SunatResponse(
            DocumentStatus::fromSunatCode($code),
            (string) $cdr->getCode(),
            $cdr->getDescription(),
            array_values($cdr->getNotes() ?? []),
            $zip,
            $ticket,
        );
    }

    private function fromError(BaseResult $result, ?string $ticket = null): SunatResponse
    {
        $error = $result->getError();
        $rawCode = (string) ($error?->getCode() ?? '');
        $numeric = (int) preg_replace('/\D/', '', $rawCode);

        $status = ($numeric >= 2000 && $numeric < 4000) ? DocumentStatus::REJECTED : DocumentStatus::ERROR;

        $message = $error?->getMessage() ?? 'Error desconocido al comunicarse con SUNAT.';

        if ($numeric === 1033) {
            $message .= ' (El comprobante ya fue informado antes: consulta su CDR en lugar de reenviarlo.)';
        }

        return new SunatResponse($status, $rawCode ?: null, $message, [], null, $ticket);
    }
}
