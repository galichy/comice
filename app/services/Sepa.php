<?php

namespace App\Services;

/** Utilidades SEPA: validación de IBAN y generación del fichero de adeudos directos pain.008.001.02 (esquema CORE). */
class Sepa
{
    public static function limpiarIban(string $iban): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $iban));
    }

    public static function formatearIban(string $iban): string
    {
        return trim(chunk_split(self::limpiarIban($iban), 4, ' '));
    }

    /** IBAN español de 24 caracteres con dígitos de control correctos (módulo 97). */
    public static function ibanValido(string $iban): bool
    {
        $i = self::limpiarIban($iban);
        if (!preg_match('/^ES\d{22}$/', $i)) {
            return false;
        }
        $r = substr($i, 4) . substr($i, 0, 4);
        $num = '';
        foreach (str_split($r) as $c) {
            $num .= ctype_alpha($c) ? (string) (ord($c) - 55) : $c;
        }
        $resto = 0;
        foreach (str_split($num, 7) as $trozo) {
            $resto = (int) ($resto . $trozo) % 97;
        }
        return $resto === 1;
    }

    /** Solo caracteres admitidos por SEPA (letras sin tildes, dígitos y / - ? : ( ) . , ' + espacio). */
    public static function texto(string $t, int $max): string
    {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
        $t = preg_replace("/[^A-Za-z0-9\/\-?:().,'+ ]/", ' ', $t);
        $t = trim(preg_replace('/\s+/', ' ', $t));
        return substr($t, 0, $max);
    }

    private static function x(string $t): string
    {
        return htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param array $cab  ['msg_id','acreedor_nombre','acreedor_id','acreedor_iban','fecha_cobro'(Y-m-d)]
     * @param array $ops  cada una: ['recibo','importe','mandato','fecha_firma','deudor','iban','concepto','secuencia'(FRST|RCUR)]
     */
    public static function xmlAdeudos(array $cab, array $ops): string
    {
        $porSec = ['FRST' => [], 'RCUR' => []];
        foreach ($ops as $o) {
            $porSec[$o['secuencia']][] = $o;
        }
        $n = count($ops);
        $total = array_sum(array_map(fn($o) => round((float) $o['importe'], 2), $ops));
        $imp = fn($v) => number_format((float) $v, 2, '.', '');
        $acNom = self::texto($cab['acreedor_nombre'], 70);

        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $x .= '<Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.008.001.02" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">' . "\n";
        $x .= "<CstmrDrctDbtInitn>\n<GrpHdr>\n";
        $x .= '<MsgId>' . self::x(self::texto($cab['msg_id'], 35)) . "</MsgId>\n";
        $x .= '<CreDtTm>' . date('Y-m-d\TH:i:s') . "</CreDtTm>\n";
        $x .= "<NbOfTxs>$n</NbOfTxs>\n<CtrlSum>" . $imp($total) . "</CtrlSum>\n";
        $x .= '<InitgPty><Nm>' . self::x($acNom) . '</Nm><Id><OrgId><Othr><Id>' . self::x($cab['acreedor_id']) . "</Id></Othr></OrgId></Id></InitgPty>\n";
        $x .= "</GrpHdr>\n";

        foreach ($porSec as $sec => $lista) {
            if (!$lista) {
                continue;
            }
            $sub = array_sum(array_map(fn($o) => round((float) $o['importe'], 2), $lista));
            $x .= "<PmtInf>\n";
            $x .= '<PmtInfId>' . self::x(self::texto($cab['msg_id'] . '-' . $sec, 35)) . "</PmtInfId>\n";
            $x .= '<PmtMtd>DD</PmtMtd><BtchBookg>true</BtchBookg><NbOfTxs>' . count($lista) . '</NbOfTxs><CtrlSum>' . $imp($sub) . "</CtrlSum>\n";
            $x .= "<PmtTpInf><SvcLvl><Cd>SEPA</Cd></SvcLvl><LclInstrm><Cd>CORE</Cd></LclInstrm><SeqTp>$sec</SeqTp></PmtTpInf>\n";
            $x .= '<ReqdColltnDt>' . $cab['fecha_cobro'] . "</ReqdColltnDt>\n";
            $x .= '<Cdtr><Nm>' . self::x($acNom) . "</Nm></Cdtr>\n";
            $x .= '<CdtrAcct><Id><IBAN>' . self::limpiarIban($cab['acreedor_iban']) . "</IBAN></Id></CdtrAcct>\n";
            $x .= "<CdtrAgt><FinInstnId><Othr><Id>NOTPROVIDED</Id></Othr></FinInstnId></CdtrAgt>\n";
            $x .= "<ChrgBr>SLEV</ChrgBr>\n";
            $x .= '<CdtrSchmeId><Id><PrvtId><Othr><Id>' . self::x($cab['acreedor_id']) . '</Id><SchmeNm><Prtry>SEPA</Prtry></SchmeNm></Othr></PrvtId></Id></CdtrSchmeId>' . "\n";
            foreach ($lista as $o) {
                $x .= "<DrctDbtTxInf>\n";
                $x .= '<PmtId><EndToEndId>' . self::x(self::texto($o['recibo'], 35)) . "</EndToEndId></PmtId>\n";
                $x .= '<InstdAmt Ccy="EUR">' . $imp($o['importe']) . "</InstdAmt>\n";
                $x .= '<DrctDbtTx><MndtRltdInf><MndtId>' . self::x(self::texto($o['mandato'], 35)) . '</MndtId><DtOfSgntr>' . $o['fecha_firma'] . "</DtOfSgntr></MndtRltdInf></DrctDbtTx>\n";
                $x .= "<DbtrAgt><FinInstnId><Othr><Id>NOTPROVIDED</Id></Othr></FinInstnId></DbtrAgt>\n";
                $x .= '<Dbtr><Nm>' . self::x(self::texto($o['deudor'], 70)) . "</Nm></Dbtr>\n";
                $x .= '<DbtrAcct><Id><IBAN>' . self::limpiarIban($o['iban']) . "</IBAN></Id></DbtrAcct>\n";
                $x .= '<RmtInf><Ustrd>' . self::x(self::texto($o['concepto'], 140)) . "</Ustrd></RmtInf>\n";
                $x .= "</DrctDbtTxInf>\n";
            }
            $x .= "</PmtInf>\n";
        }
        return $x . "</CstmrDrctDbtInitn>\n</Document>\n";
    }
}
