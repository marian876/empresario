<?php
declare(strict_types=1);
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){http_response_code(403);exit;}

/**
 * Botón de compra de un producto: muestra cuántos hay en el carrito y permite cambiarlo ahí mismo.
 * $rows son las líneas de ShoppingCart::rows(); $owned indica que un equipo único ya fue comprado.
 */
function cartControl(array $rows,string $place,string $action,string $type,string $id,bool $owned=false,string $ownedLabel='Ya lo tenés',string $extraField=''): string
{
    $h=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES,'UTF-8');
    $hidden='<input type="hidden" name="place" value="'.$h($place).'">';
    if($owned)return '<p class="cart-owned">✓ '.$h($ownedLabel).'</p>';
    $lines=array_values(array_filter($rows,static fn(array $row):bool=>$row['type']===$type&&$row['id']===$id));
    $html='';
    foreach($lines as $line){
        $qty=(int)$line['qty'];$name=$h($line['name']);
        $step=static fn(int $to,string $sign,string $label):string=>'<button name="quantity" value="'.$to.'" aria-label="'.$label.' '.$name.'">'.$sign.'</button>';
        $html.='<form method="post" class="in-cart">'.$hidden.'<input type="hidden" name="action" value="cart_set"><input type="hidden" name="line" value="'.$h($line['key']).'">'
            .'<strong>🛒 En el carrito'.($extraField!==''?' · '.$name:'').'</strong><span class="in-cart-steps">'
            .($line['single']?$step(0,'Quitar','Quitar'):$step($qty-1,'−','Quitar uno de').'<b>'.$qty.'</b>'.($qty<20?$step($qty+1,'+','Agregar uno de'):''))
            .'</span></form>';
    }
    if($lines&&$extraField==='')return $html;
    return $html.'<form method="post">'.$hidden.'<input type="hidden" name="choice" value="'.$h($id).'">'.$extraField.'<button name="action" value="'.$h($action).'">Agregar al carrito</button></form>';
}

/** Barra fija al pie de las tiendas: total del carrito y pago, sin salir del local. */
function cartBar(array $rows,int $balance,string $place): string
{
    if(!$rows)return '';
    $total=array_sum(array_column($rows,'subtotal'));$money='G. '.number_format($total,0,',','.');$short=$total>$balance;
    return '<form method="post" class="pay-bar"><input type="hidden" name="place" value="'.htmlspecialchars($place,ENT_QUOTES,'UTF-8').'"><input type="hidden" name="nonce" value="'.bin2hex(random_bytes(16)).'">'
        .'<span>Total del carrito <b>'.$money.'</b>'.($short?'<small role="status">No te alcanza: tenés G. '.number_format($balance,0,',','.').'. Quitá algún producto.</small>':'').'</span>'
        .'<button name="action" value="cart_checkout"'.($short?' disabled':'').'>Pagar '.$money.'</button></form>';
}
