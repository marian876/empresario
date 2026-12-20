<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;
require_once __DIR__.'/PrintLevel.php';

/** Carritos por negocio. El pago se prepara sobre copias antes de confirmar. */
final class ShoppingCart
{
    private static function item(string $business,string $type,string $id,string $color=''):array {
        if($business==='bakery'){
            if($type==='oven'){$items=GameConfig::ovens();if(isset($items[$id]))return ['name'=>$items[$id]['name'],'price'=>$items[$id]['price'],'single'=>true];}
            if($type==='equipment'){$items=GameConfig::equipment();if(isset($items[$id]))return ['name'=>$items[$id]['name'],'price'=>$items[$id]['price'],'single'=>true];}
            if($type==='material')foreach(MarketRules::catalog() as $group)if(isset($group['options'][$id])){$v=$group['options'][$id];return ['name'=>$v['name'],'price'=>$v['price'],'single'=>false];}
        }elseif($business==='printing'){
            if($type==='printer'){$items=PrintLevel::printers();if(isset($items[$id]))return ['name'=>$items[$id]['name'],'price'=>$items[$id]['price'],'single'=>true];}
            if($type==='filament'){$items=PrintLevel::filaments();$colors=PrintLevel::colors();if(isset($items[$id],$colors[$color])&&(!isset($items[$id]['colors'])||in_array($color,$items[$id]['colors'],true)))return ['name'=>$items[$id]['name'].' · '.$colors[$color].' (1 kg)','price'=>$items[$id]['price'],'single'=>false];}
            if($type==='accessory'){$items=PrintLevel::accessories();if(isset($items[$id]))return ['name'=>$items[$id]['name'],'price'=>$items[$id]['price'],'single'=>$id==='ams'];}
        }
        throw new DomainException('El producto seleccionado ya no está disponible.');
    }
    private static function key(string $type,string $id,string $color):string{return hash('sha256',json_encode([$type,$id,$color],JSON_THROW_ON_ERROR));}
    private static function assertNotOwned(array $session,string $business,string $type,string $id):void {
        if($business==='bakery' && $type==='oven' && !empty($session['oven']))throw new DomainException('Ya tenés un horno.');
        if($business==='bakery' && $type==='equipment' && !empty($session['equipment'][$id]))throw new DomainException('Ya tenés ese equipo.');
        if($business==='printing' && $type==='printer' && !empty($session['printing']['printer']))throw new DomainException('Ya tenés una impresora.');
        if($business==='printing' && $type==='accessory' && $id==='ams' && !empty($session['printing']['accessories']['ams']['qty']))throw new DomainException('Ya tenés AMS lite.');
    }
    public static function add(array &$session,string $business,string $type,string $id,string $color=''):string {
        $item=self::item($business,$type,$id,$color);self::assertNotOwned($session,$business,$type,$id);
        $key=self::key($type,$id,$color);$old=$session['shopping_cart'][$business][$key]??null;
        if($item['single'])foreach($session['shopping_cart'][$business]??[] as $line){
            if(($type==='oven'||$type==='printer')&&$line['type']===$type)throw new DomainException('Ya hay una opción de ese equipo en el carrito. Quitala para elegir otra.');
            if($old)throw new DomainException('Ese equipo ya está en el carrito.');
        }
        $qty=(int)($old['qty']??0)+1;if($qty>20)throw new DomainException('Podés agregar hasta 20 unidades de cada producto.');
        $session['shopping_cart'][$business][$key]=compact('type','id','color','qty');return $item['name'];
    }
    public static function set(array &$session,string $business,string $key,int $quantity):void {
        $line=$session['shopping_cart'][$business][$key]??null;if(!$line)throw new DomainException('El producto ya no está en el carrito.');
        if($quantity===0){unset($session['shopping_cart'][$business][$key]);return;}
        $item=self::item($business,$line['type'],$line['id'],$line['color']);
        if($quantity<1||$quantity>20||($item['single']&&$quantity!==1))throw new DomainException('Revisá la cantidad del producto.');
        $session['shopping_cart'][$business][$key]['qty']=$quantity;
    }
    public static function rows(array $session,string $business):array {
        $rows=[];foreach($session['shopping_cart'][$business]??[] as $key=>$line){$item=self::item($business,$line['type'],$line['id'],$line['color']);$rows[]=$line+$item+['key'=>$key,'subtotal'=>$line['qty']*$item['price']];}return $rows;
    }
    public static function count(array $session,string $business):int {return array_sum(array_column($session['shopping_cart'][$business]??[],'qty'));}
    public static function checkout(array &$session,EconomicEngine $game,string $business,string $nonce):array {
        if(!preg_match('/^[a-f0-9]{32}$/D',$nonce))throw new DomainException('Recargá el carrito e intentá nuevamente.');
        if(isset($session['cart_receipts'][$business][$nonce]))return $session['cart_receipts'][$business][$nonce];
        $rows=self::rows($session,$business);if(!$rows)throw new DomainException('El carrito está vacío.');
        $trial=clone $game;$print=$session['printing']??null;$oven=$session['oven']??null;$equipment=$session['equipment']??[];$total=0;
        foreach($rows as $line){
            $qty=$line['qty'];if($qty<1||$qty>20||($line['single']&&$qty!==1))throw new DomainException('Revisá las cantidades.');
            $type=$line['type'];$id=$line['id'];$total+=$line['subtotal'];
            if($business==='bakery'){
                if($type==='oven'){if($oven!==null)throw new DomainException('Ya tenés un horno; quitá el duplicado del carrito.');$trial->purchaseAsset('cart-'.$nonce.'-'.$line['key'],$line['name'],$line['price']);$oven=$id;}
                elseif($type==='equipment'){if(!empty($equipment[$id]))throw new DomainException('Ya tenés '.$line['name'].'. Quitalo del carrito.');$trial->purchaseAsset('cart-'.$nonce.'-'.$line['key'],$line['name'],$line['price']);$equipment[$id]=true;}
                elseif($type==='material')$trial->purchaseMaterial('cart-'.$nonce.'-'.$line['key'],$id,$qty,$line['subtotal']);
                else throw new DomainException('Producto de panadería inválido.');
            }elseif($business==='printing' && is_array($print)){
                for($i=0;$i<$qty;$i++){
                    if($type==='printer')PrintLevel::purchasePrinter($print,$id);
                    elseif($type==='filament')PrintLevel::purchaseFilament($print,$id,$line['color']);
                    elseif($type==='accessory')PrintLevel::purchaseAccessory($print,$id);
                    else throw new DomainException('Producto del taller inválido.');
                }
            }else throw new DomainException('No encontramos el negocio.');
        }
        if($business==='bakery'){$session['game']=$trial;if($oven!==null)$session['oven']=$oven;$session['equipment']=$equipment;}
        else $session['printing']=$print;
        $receipt=['total'=>$total,'count'=>array_sum(array_column($rows,'qty'))];$session['cart_receipts'][$business][$nonce]=$receipt;unset($session['shopping_cart'][$business]);return $receipt;
    }
}
