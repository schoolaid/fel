<?php

namespace Schoolaid\Fel\Enums;

/**
 * Valores de TipoEspecial del Receptor (XSD GT_Documento, atributo de dte:Receptor). Sin valor, IDReceptor
 * es un NIT o "CF".
 */
enum ReceiverSpecialTypeEnum: string
{
    /** IDReceptor es un CUI (13 dígitos del DPI). */
    case CUI = 'CUI';

    /** IDReceptor es un pasaporte o identificación de extranjero: 3 a 18 caracteres A–Z y 0–9, sin espacios. */
    case EXT = 'EXT';
}
