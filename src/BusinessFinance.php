<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;

/** Transferencias internas y crédito educativo expresados en guaraníes enteros. */
final class BusinessFinance
{
    public const RENT = 120000;
    public const MONTH = 43200; // 30 días simulados.
    private static function nonce(string $id): void {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id)) throw new DomainException('Recargá el formulario e intentá nuevamente.');
    }
    public static function transfer(EconomicEngine $game, array &$s, string $id, string $direction, int $amount): void {
        self::nonce($id);
        if (!in_array($direction,['to_workshop','to_bakery'],true) || $amount <= 0) throw new DomainException('Ingresá un importe entero positivo para la transferencia.');
        $old=$s['transfers'][$id]??null;
        if ($old) { if ($old['direction']!==$direction || $old['amount']!==$amount) throw new DomainException('Esta operación ya fue utilizada.'); return; }
        $bakery=$game->snapshot()['cash'];
        if ($direction==='to_workshop') {
            if ($bakery<$amount) throw new DomainException('La panadería no tiene dinero suficiente para transferir.');
            if ($s['cash']>PHP_INT_MAX-$amount) throw new DomainException('Importe fuera de rango.');
            $game->transferOut('transfer-'.$id,$amount); $s['cash']+=$amount;
        } else {
            if ($s['cash']<$amount) throw new DomainException('El taller no tiene dinero suficiente para transferir.');
            if ($bakery>PHP_INT_MAX-$amount) throw new DomainException('Importe fuera de rango.');
            $game->transferIn('transfer-'.$id,$amount); $s['cash']-=$amount;
        }
        $s['transfers'][$id]=['direction'=>$direction,'amount'=>$amount,'clock'=>$s['clock']];
        if ($direction==='to_workshop') self::settle($s);
    }
    public static function borrow(array &$s,string $id,int $amount): void {
        self::nonce($id);
        if ($amount<100000 || $amount>10000000) throw new DomainException('El préstamo debe ser de G. 100.000 a G. 10.000.000.');
        if (isset($s['loans'][$id])) { if ($s['loans'][$id]['principal']!==$amount) throw new DomainException('Esta solicitud ya fue utilizada.'); return; }
        foreach ($s['loans']??[] as $loan) foreach ($loan['installments'] as $part)
            if ($part['paid_principal']<$part['principal'] || $part['paid_interest']<$part['interest']) throw new DomainException('Primero terminá de pagar el préstamo anterior.');
        if ($s['cash']>PHP_INT_MAX-$amount) throw new DomainException('Importe fuera de rango.');
        $interest=(int)round($amount*0.12); $parts=[];
        for($i=0;$i<12;$i++) $parts[]=['due_at'=>$s['clock']+($i+1)*self::MONTH,'principal'=>intdiv($amount,12)+($i<$amount%12?1:0),'interest'=>intdiv($interest,12)+($i<$interest%12?1:0),'paid_principal'=>0,'paid_interest'=>0,'interest_recorded'=>false];
        $s['loans'][$id]=['principal'=>$amount,'interest'=>$interest,'start'=>$s['clock'],'installments'=>$parts];
        $s['cash']+=$amount;self::settle($s);
    }
    public static function initRent(array &$s): void {
        if (!isset($s['rent'])) $s['rent']=['monthly'=>self::RENT,'next_due'=>$s['clock']+self::MONTH,'arrears'=>0,'accrued'=>0,'paid'=>0];
    }
    /** Alquiler e intereses son gastos al vencer. Se paga primero el alquiler y luego las cuotas. */
    public static function settle(array &$s): void {
        self::initRent($s);
        $rent=&$s['rent'];
        if ($s['clock'] >= $rent['next_due']) {
            $months=(int)floor(($s['clock']-$rent['next_due'])/self::MONTH)+1;
            $charge=$months*$rent['monthly'];$rent['next_due']+=$months*self::MONTH;
            $rent['arrears']+=$charge;$rent['accrued']+=$charge;$s['profit']-=$charge;
        }
        $payment=min($s['cash'],$rent['arrears']);$s['cash']-=$payment;$rent['arrears']-=$payment;$rent['paid']+=$payment;unset($rent);
        foreach ($s['loans']??[] as $id=>$unused) {
            foreach ($s['loans'][$id]['installments'] as &$p) {
                if ($s['clock']<$p['due_at']) continue;
                if (!$p['interest_recorded']) { $s['profit']-=$p['interest']; $p['interest_recorded']=true; }
                $interest=min($s['cash'],$p['interest']-$p['paid_interest']);$s['cash']-=$interest;$p['paid_interest']+=$interest;
                $principal=min($s['cash'],$p['principal']-$p['paid_principal']);$s['cash']-=$principal;$p['paid_principal']+=$principal;
            }
            unset($p);
        }
    }
    public static function report(array $s): array {
        $debt=0;$overdue=0;$next=null;
        foreach ($s['loans']??[] as $loan) foreach ($loan['installments'] as $p) {
            $remaining=$p['principal']+$p['interest']-$p['paid_principal']-$p['paid_interest'];$debt+=$remaining;
            if ($p['due_at']<=$s['clock']) $overdue+=$remaining;
            elseif ($remaining>0 && ($next===null || $p['due_at']<$next)) $next=$p['due_at'];
        }
        $rentArrears=$s['rent']['arrears']??0;return compact('debt','overdue','next','rentArrears');
    }
}
