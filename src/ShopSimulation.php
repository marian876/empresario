<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;

/** Clientes y recorridos calculados por el servidor con tiempo real del juego. */
final class ShopSimulation
{
    public const TRAVEL_SECONDS=22;
    public const CUSTOMER_INTERVAL=4;

    public static function location(?array $worker, float $at): string
    {
        if(!$worker)return 'bakery';
        if(isset($worker['to'],$worker['start'],$worker['end'])){
            if($at < $worker['start'])return $worker['from'];
            if($at < $worker['end'])return 'moving';
            return $worker['to'];
        }
        return $worker['place']??'bakery';
    }

    public static function move(array &$session,string $destination,float $now): void
    {
        if(($session['staff']??null)!=='shared')throw new DomainException('Este traslado corresponde al equipo de una persona.');
        if(!in_array($destination,['bakery','shop'],true))throw new DomainException('Elegí un local válido.');
        $where=self::location($session['worker']??null,$now);
        if($where==='moving')throw new DomainException('La persona ya está caminando; esperá a que llegue.');
        if($where===$destination)throw new DomainException('La persona ya está en ese local.');
        $session['worker']=['from'=>$where,'to'=>$destination,'start'=>$now,'end'=>$now+self::TRAVEL_SECONDS];
    }

    /** Procesar antes de cualquier cambio de personal, evitando ventas retroactivas. */
    public static function advance(array &$session,EconomicEngine $game,float $now): void
    {
        if(!isset($session['shop_cycle']) || empty($session['shop_cycle']['open']))return;
        $cycle=&$session['shop_cycle'];
        while($cycle['processed']<$cycle['potential'] && $cycle['next']<=$now){
            $at=$cycle['next'];$number=$cycle['processed']+1;
            $staffed=($session['staff']??null)==='separate' || (($session['staff']??null)==='shared' && self::location($session['worker']??null,$at)==='shop');
            $lot=$game->snapshot()['lots'][$cycle['lot_id']]??null;
            $reason='sold';
            if(!$staffed)$reason='unattended';
            elseif($cycle['sold'] >= $cycle['capacity'])$reason='capacity';
            elseif(!$lot || $lot['quantity']<=0)$reason='no_stock';
            else{
                $sale=$game->sell($cycle['id'].'-'.$number,$cycle['lot_id'],1,$cycle['price']);
                $cycle['sold']++;$cycle['income']+=$sale['income'];$cycle['cost']+=$sale['cost'];
            }
            $cycle['processed']++;if($reason==='unattended')$cycle['unattended']++;
            if($reason==='no_stock')$cycle['no_stock']++;
            $priceVote=['bueno'=>'happy','aceptable'=>'neutral','caro'=>'sad'][$cycle['demand']['price_perception']]??'neutral';
            $rating=['attention'=>$reason==='unattended'?'sad':($reason==='capacity'?'neutral':'happy'),'product'=>null,'price'=>$priceVote];
            if($reason==='sold'){
                $sample=($number*37)%100;
                $rating['product']=$sample<$cycle['demand']['likes_percent']?'happy':($sample<min(100,$cycle['demand']['likes_percent']+20)?'neutral':'sad');
            }
            foreach($rating as $topic=>$vote)if($vote!==null){$session['feedback'][$topic][$vote]=($session['feedback'][$topic][$vote]??0)+1;}
            $cycle['events'][]=['id'=>$cycle['id'].'-'.$number,'reason'=>$reason,'at'=>$at,'rating'=>$rating];
            $cycle['next']+=self::CUSTOMER_INTERVAL;
        }
        if($cycle['processed'] >= $cycle['potential'])$cycle['open']=false;
        $i=$cycle['history_index'];
        if(isset($session['market_history'][$i])){
            $session['market_history'][$i]['sold']=$cycle['sold'];
            $session['market_history'][$i]['income']=$cycle['income'];
            $session['market_history'][$i]['cost']=$cycle['cost'];
            $session['market_history'][$i]['unattended']=$cycle['unattended'];
            $session['market_history'][$i]['no_stock']=$cycle['no_stock'];
            $session['market_history'][$i]['processed']=$cycle['processed'];
            // Los eventos guardan el detalle real de esta apertura, sin mezclar tandas.
            if(count($cycle['events']??[])===$cycle['processed']){
                $votes=[];$capacity=0;
                foreach($cycle['events'] as $event){
                    if(($event['reason']??'')==='capacity')$capacity++;
                    foreach(($event['rating']??[]) as $topic=>$vote)if($vote!==null && in_array($topic,['attention','product','price'],true) && in_array($vote,['happy','neutral','sad'],true))$votes[$topic][$vote]=($votes[$topic][$vote]??0)+1;
                }
                $session['market_history'][$i]['feedback']=$votes;
                $session['market_history'][$i]['capacity_lost']=$capacity;
            }
        }
    }
}
