<?php
// Incluido desde el local activo: cada negocio paga con su propio saldo.
if(!isset($cartBusiness,$cartRows,$cartBalance)) { http_response_code(403);exit; }
$cartH=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES,'UTF-8');
$cartM=static fn(int $v):string=>'G. '.number_format($v,0,',','.');
$cartTotal=array_sum(array_column($cartRows,'subtotal'));
?>
<section class="panel shopping-cart"><span class="eyebrow">REVISÁ ANTES DE PAGAR</span><h2>Tu carrito · <?= $cartBusiness==='bakery'?'Panadería':'Taller 3D' ?></h2><p>Agregar productos no gasta dinero. Este carrito se paga con el dinero <?= $cartBusiness==='bakery'?'de la panadería':'del taller 3D' ?>; los precios se revisan al pagar.</p>
<?php if(!$cartRows): ?><p>Tu carrito está vacío. Visitá una tienda y agregá productos.</p><?php else: ?>
<div class="history-table"><table><thead><tr><th>Producto</th><th>Precio unitario</th><th>Cantidad</th><th>Subtotal</th><th>Acciones</th></tr></thead><tbody>
<?php foreach($cartRows as $line): ?><tr><td><?= $cartH($line['name']) ?></td><td><?= $cartM((int)$line['price']) ?></td><td><form method="post" class="cart-quantity"><input type="hidden" name="place" value="cart"><input type="hidden" name="line" value="<?= $cartH($line['key']) ?>"><input type="number" name="quantity" min="1" max="<?= $line['single']?1:20 ?>" step="1" value="<?= (int)$line['qty'] ?>" aria-label="Cantidad de <?= $cartH($line['name']) ?>" required><button name="action" value="cart_set">Actualizar</button></form></td><td><?= $cartM((int)$line['subtotal']) ?></td><td><form method="post"><input type="hidden" name="place" value="cart"><input type="hidden" name="line" value="<?= $cartH($line['key']) ?>"><button class="secondary" name="action" value="cart_remove">Quitar</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><p><strong>Total: <?= $cartM($cartTotal) ?></strong> · Dinero disponible: <?= $cartM((int)$cartBalance) ?>.</p>
<?php if($cartTotal>$cartBalance): ?><p role="status">El total supera el dinero disponible. Quitá productos o cambiá las cantidades antes de pagar.</p><?php endif; ?>
<form method="post"><input type="hidden" name="place" value="cart"><input type="hidden" name="nonce" value="<?= bin2hex(random_bytes(16)) ?>"><button name="action" value="cart_checkout" <?= $cartTotal>$cartBalance?'disabled':'' ?>>Pagar carrito · <?= $cartM($cartTotal) ?></button></form>
<?php endif; ?></section>
