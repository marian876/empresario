<?php
declare(strict_types=1);

namespace BusinessTycoon;

use DomainException;
require_once __DIR__.'/OvenDepreciation.php';

/** Motor de una empresa. Los importes son guaraníes enteros y las cantidades unidades enteras. */
final class EconomicEngine
{
    private array $state;

    public function __construct(string $companyId, string $gameId, string $roundId)
    {
        foreach ([$companyId, $gameId, $roundId] as $id) {
            if (trim($id) === '') throw new DomainException('Los identificadores son obligatorios.');
        }
        $this->state = ['company_id' => $companyId, 'game_id' => $gameId, 'round_id' => $roundId,
            'cash' => 0, 'assets' => [], 'materials' => [], 'lots' => [], 'events' => [], 'requests' => []];
    }

    private function positive(int $value): void
    {
        if ($value <= 0) throw new DomainException('El importe o cantidad debe ser positivo.');
    }

    /** Reparte el valor entero conservando el residuo para el stock restante. */
    private function portion(int $value, int $quantity, int $total): int
    {
        if ($quantity === $total) return $value;
        if ($value > intdiv(PHP_INT_MAX, $quantity)) throw new DomainException('Importe fuera de rango.');
        $product = $value * $quantity;
        $base = intdiv($product, $total);
        return $base + (($product % $total) >= intdiv($total, 2) + ($total % 2) ? 1 : 0);
    }

    private function add(int $a, int $b): int
    {
        if ($b < 0 || $a > PHP_INT_MAX - $b) throw new DomainException('Importe fuera de rango.');
        return $a + $b;
    }

    private function multiply(int $a, int $b): int
    {
        if ($a < 0 || $b < 0 || ($b && $a > intdiv(PHP_INT_MAX, $b))) throw new DomainException('Importe fuera de rango.');
        return $a * $b;
    }

    private function execute(string $requestId, string $type, array $inputs, callable $operation, ?string $activityId): array
    {
        if (trim($requestId) === '') throw new DomainException('Se requiere un identificador de operación.');
        $signature = hash('sha256', json_encode([$type, $inputs, $activityId], JSON_THROW_ON_ERROR));
        if (isset($this->state['requests'][$requestId])) {
            $previous = $this->state['requests'][$requestId];
            if ($previous['signature'] !== $signature) throw new DomainException('El identificador ya pertenece a otra operación.');
            return $previous['result'];
        }
        $next = $this->state;
        $result = $operation($next);
        $event = ['request_id' => $requestId, 'type' => $type, 'activity_id' => $activityId,
            'company_id' => $next['company_id'], 'game_id' => $next['game_id'], 'round_id' => $next['round_id'],
            'rules_version' => '1', 'inputs' => $inputs, 'result' => $result];
        $next['events'][] = $event;
        $next['requests'][$requestId] = ['signature' => $signature, 'result' => $result];
        $this->state = $next;
        return $result;
    }

    public function contribute(string $requestId, int $amount, ?string $activityId = null): array
    {
        $this->positive($amount);
        return $this->execute($requestId, 'capital', compact('amount'), function (&$s) use ($amount) {
            $s['cash'] = $this->add($s['cash'], $amount); return ['amount' => $amount, 'cash' => $s['cash']];
        }, $activityId);
    }

    /** Movimientos entre negocios: no son ventas, ganancias ni gastos. */
    public function transferOut(string $requestId, int $amount): array
    {
        $this->positive($amount);
        return $this->execute($requestId, 'transfer_out', compact('amount'), function (&$s) use ($amount) {
            if ($s['cash'] < $amount) throw new DomainException('Saldo insuficiente.');
            $s['cash'] -= $amount; return ['amount'=>$amount, 'cash'=>$s['cash']];
        }, null);
    }
    public function transferIn(string $requestId, int $amount): array
    {
        $this->positive($amount);
        return $this->execute($requestId, 'transfer_in', compact('amount'), function (&$s) use ($amount) {
            $s['cash']=$this->add($s['cash'],$amount); return ['amount'=>$amount, 'cash'=>$s['cash']];
        }, null);
    }

    public function purchaseAsset(string $requestId, string $asset, int $amount, ?string $activityId = null): array
    {
        $this->positive($amount);
        if (trim($asset) === '') throw new DomainException('Falta el activo.');
        return $this->execute($requestId, 'asset_purchase', compact('asset', 'amount'), function (&$s) use ($asset, $amount) {
            if ($s['cash'] < $amount) throw new DomainException('Saldo insuficiente.');
            $s['cash'] -= $amount; $s['assets'][] = compact('asset', 'amount'); return ['cash' => $s['cash']];
        }, $activityId);
    }

    /** Venta de equipo usado al 80 % del precio realmente pagado. */
    public function sellAsset(string $requestId,string $asset): array
    {
        if(trim($asset)==='')throw new DomainException('Falta el equipo.');
        return $this->execute($requestId,'asset_sale',compact('asset'),function (&$s) use($asset){
            $index=null;foreach($s['assets'] as $i=>$item)if($item['asset']===$asset){$index=$i;break;}
            if($index===null)throw new DomainException('No tenés ese equipo.');
            $cost=$s['assets'][$index]['amount'];$proceeds=intdiv($cost,5)*4+intdiv(($cost%5)*4,5);
            $book=max(0,$cost-(int)($s['assets'][$index]['depreciation']['accumulated']??0));
            $s['cash']=$this->add($s['cash'],$proceeds);array_splice($s['assets'],$index,1);
            return ['proceeds'=>$proceeds,'book_value'=>$book,'asset_result'=>$proceeds-$book,'cash'=>$s['cash']];
        },null);
    }

    public function purchaseMaterial(string $requestId, string $material, int $quantity, int $amount, ?string $activityId = null): array
    {
        $this->positive($quantity); $this->positive($amount);
        if (trim($material) === '') throw new DomainException('Falta el insumo.');
        return $this->execute($requestId, 'material_purchase', compact('material', 'quantity', 'amount'), function (&$s) use ($material, $quantity, $amount) {
            if ($s['cash'] < $amount) throw new DomainException('Saldo insuficiente.');
            $stock = $s['materials'][$material] ?? ['quantity' => 0, 'value' => 0];
            $stock['quantity'] = $this->add($stock['quantity'], $quantity);
            $stock['value'] = $this->add($stock['value'], $amount);
            $s['materials'][$material] = $stock; $s['cash'] -= $amount;
            return ['stock' => $stock, 'cash' => $s['cash']];
        }, $activityId);
    }

    /** Registra el uso de un equipo en una o más tandas y devuelve la depreciación total. */
    private function wearAsset(array &$asset,int $life,int $batches): int
    {
        $total=0;
        for($i=0;$i<$batches;$i++){
            $quote=OvenDepreciation::quote($asset,$life);$total=$this->add($total,$quote['amount']);
            $asset['depreciation']=['batches'=>$quote['used']+1,'accumulated'=>$quote['accumulated']+$quote['amount'],'life'=>$quote['life']];
        }
        return $total;
    }

    public function produce(string $requestId, string $product, int $quantity, array $materials, int $indirect, ?string $activityId = null, int $labor = 0, bool $pending = false, array $preparation = [], ?string $depreciatedAsset = null, array $equipmentAssets = [], int $batches = 1): array
    {
        $this->positive($quantity);
        if (trim($product) === '' || !$materials || $indirect < 0 || $labor < 0 || $batches < 1) throw new DomainException('Datos de producción inválidos.');
        foreach ($materials as $name => $amount) if (!is_string($name) || $name === '' || !is_int($amount) || $amount <= 0) throw new DomainException('Consumo inválido.');
        $inputs=compact('product', 'quantity', 'materials', 'indirect');
        if($labor>0)$inputs['labor']=$labor; // Conserva la firma de operaciones anteriores.
        if($pending)$inputs['pending']=true;if($preparation)$inputs['preparation']=$preparation;if($depreciatedAsset!==null)$inputs['depreciated_asset']=$depreciatedAsset;if($equipmentAssets)$inputs['depreciated_equipment']=$equipmentAssets;if($batches>1)$inputs['batches']=$batches;
        return $this->execute($requestId, 'production', $inputs, function (&$s) use ($requestId, $product, $quantity, $materials, $indirect, $labor, $pending, $preparation, $depreciatedAsset, $equipmentAssets, $batches) {
            $direct = 0; $consumed = [];
            foreach ($materials as $name => $amount) {
                $stock = $s['materials'][$name] ?? null;
                if (!$stock || $stock['quantity'] < $amount) throw new DomainException('Insumos insuficientes: ' . $name);
                $cost = $this->portion($stock['value'], $amount, $stock['quantity']);
                $direct = $this->add($direct, $cost); $consumed[$name] = ['quantity' => $amount, 'cost' => $cost];
                $s['materials'][$name] = ['quantity' => $stock['quantity'] - $amount, 'value' => $stock['value'] - $cost];
            }
            $depreciation=0;
            if($depreciatedAsset!==null){
                $assetIndex=null;foreach($s['assets'] as $i=>$asset)if($asset['asset']===$depreciatedAsset){$assetIndex=$i;break;}
                if($assetIndex===null)throw new DomainException('Falta el horno para calcular su depreciación.');
                $depreciation=$this->wearAsset($s['assets'][$assetIndex],OvenDepreciation::LIFE_BATCHES,$batches);
            }
            $equipmentDepreciation=0;$equipmentDetails=[];
            foreach($equipmentAssets as $name=>$life){
                if(!is_string($name)||!is_int($life)||$life<=0||$name===$depreciatedAsset)throw new DomainException('Datos de depreciación inválidos.');
                $assetIndex=null;foreach($s['assets'] as $i=>$asset)if($asset['asset']===$name){$assetIndex=$i;break;}
                if($assetIndex===null)throw new DomainException('Falta el equipo para calcular su depreciación: '.$name);
                $equipmentDetails[$name]=$this->wearAsset($s['assets'][$assetIndex],$life,$batches);$equipmentDepreciation=$this->add($equipmentDepreciation,$equipmentDetails[$name]);
            }
            $cashCost=$this->add($indirect,$labor);
            if ($s['cash'] < $cashCost) throw new DomainException('Saldo insuficiente para los costos adicionales y la mano de obra de elaboración.');
            $s['cash'] -= $cashCost;
            $total = $this->add($this->add($this->add($this->add($direct, $indirect),$labor),$depreciation),$equipmentDepreciation);
            $s['lots'][$requestId] = ['product' => $product, 'quantity' => $quantity, 'value' => $total];
            if($pending)$s['lots'][$requestId]['pending']=true;
            $result=['lot_id' => $requestId, 'quantity' => $quantity, 'direct_cost' => $direct, 'indirect_cost' => $indirect, 'labor_cost' => $labor,
                'depreciation_cost'=>$depreciation, 'equipment_depreciation_cost'=>$equipmentDepreciation, 'equipment_depreciation_items'=>$equipmentDetails, 'total_cost' => $total, 'unit_cost_rounded' => $this->portion($total, 1, $quantity), 'consumed' => $consumed, 'cash' => $s['cash']];
            if($preparation)$result['preparation']=$preparation;return $result;
        }, $activityId);
    }

    /** Una tanda en preparación queda reservada y no se ofrece hasta finalizar. */
    public function finishProduction(string $requestId,string $lotId): array
    {
        return $this->execute($requestId,'production_finished',compact('lotId'),function (&$s) use($lotId){
            if(!isset($s['lots'][$lotId]))throw new DomainException('No se encontró la tanda en preparación.');
            $s['lots'][$lotId]['pending']=false;return ['lot_id'=>$lotId];
        },null);
    }

    public function sell(string $requestId, string $lotId, int $quantity, int $unitPrice, ?string $activityId = null): array
    {
        $this->positive($quantity); $this->positive($unitPrice);
        return $this->execute($requestId, 'sale', compact('lotId', 'quantity', 'unitPrice'), function (&$s) use ($lotId, $quantity, $unitPrice) {
            $lot = $s['lots'][$lotId] ?? null;
            if (!$lot || !empty($lot['pending']) || $lot['quantity'] < $quantity) throw new DomainException('Inventario insuficiente.');
            $income = $this->multiply($quantity, $unitPrice);
            $cost = $this->portion($lot['value'], $quantity, $lot['quantity']);
            $s['lots'][$lotId]['quantity'] -= $quantity; $s['lots'][$lotId]['value'] -= $cost;
            $s['cash'] = $this->add($s['cash'], $income);
            return ['income' => $income, 'cost' => $cost, 'cash' => $s['cash'], 'remaining' => $s['lots'][$lotId]['quantity']];
        }, $activityId);
    }

    /** Abre el puesto y paga la atención incluso si no llegan clientes. */
    public function openShop(string $requestId, string $lotId, int $quantity, int $unitPrice, int $labor, ?string $activityId = null): array
    {
        if($quantity<0 || $labor<0)throw new DomainException('Datos de apertura inválidos.');
        $this->positive($unitPrice);
        return $this->execute($requestId, 'sale', compact('lotId','quantity','unitPrice','labor'), function (&$s) use ($lotId,$quantity,$unitPrice,$labor) {
            $lot=$s['lots'][$lotId]??null;
            if(!$lot || !empty($lot['pending']) || $lot['quantity']<$quantity)throw new DomainException('Inventario insuficiente.');
            if($s['cash']<$labor)throw new DomainException('Saldo insuficiente para pagar la atención del puesto.');
            $income=$this->multiply($quantity,$unitPrice);
            $cost=$quantity?$this->portion($lot['value'],$quantity,$lot['quantity']):0;
            $s['lots'][$lotId]['quantity']-=$quantity;$s['lots'][$lotId]['value']-=$cost;
            $s['cash']=$this->add($s['cash']-$labor,$income);
            return ['income'=>$income,'cost'=>$cost,'labor_cost'=>$labor,'cash'=>$s['cash'],'remaining'=>$s['lots'][$lotId]['quantity']];
        },$activityId);
    }

    public function expense(string $requestId, string $concept, int $amount, ?string $activityId = null): array
    {
        $this->positive($amount);
        if (trim($concept) === '') throw new DomainException('Falta el concepto.');
        return $this->execute($requestId, 'expense', compact('concept', 'amount'), function (&$s) use ($amount) {
            if ($s['cash'] < $amount) throw new DomainException('Saldo insuficiente.');
            $s['cash'] -= $amount; return ['amount' => $amount, 'cash' => $s['cash']];
        }, $activityId);
    }

    public function snapshot(): array
    {
        $income = 0; $cost = 0; $expenses = 0; $assetResult = 0;
        foreach ($this->state['events'] as $event) {
            if ($event['type'] === 'sale') { $income = $this->add($income, $event['result']['income']); $cost = $this->add($cost, $event['result']['cost']); $expenses = $this->add($expenses, $event['result']['labor_cost'] ?? 0); }
            if ($event['type'] === 'asset_sale') $assetResult += $event['result']['asset_result'];
            if ($event['type'] === 'expense') $expenses = $this->add($expenses, $event['result']['amount']);
        }
        return ['company_id' => $this->state['company_id'], 'game_id' => $this->state['game_id'], 'round_id' => $this->state['round_id'],
            'cash' => $this->state['cash'], 'income' => $income, 'cost_of_sales' => $cost, 'expenses' => $expenses,
            'profit' => $income - $cost - $expenses + $assetResult, 'asset_result'=>$assetResult, 'assets' => $this->state['assets'], 'materials' => $this->state['materials'],
            'lots' => array_filter($this->state['lots'],static fn($lot)=>empty($lot['pending'])), 'events' => $this->state['events']];
    }
}
