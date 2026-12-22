<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
/** A cart stores only IDs and quantities. Current prices are always recalculated by the server. */
function cartItems(): array { return $_SESSION['cart'] ?? []; }
function cartCount(): int { return array_sum(array_map('intval',cartItems())); }
function storeProduct(int $id): ?array {
    $query=db()->prepare("SELECT p.id,p.sku,p.name,p.description,p.current_price,p.current_cost,p.image_path,p.is_active,c.name category,
         d.discount_percent, ROUND(p.current_price*(1-COALESCE(d.discount_percent,0)/100),2) selling_price
       FROM products p JOIN categories c ON c.id=p.category_id
       LEFT JOIN product_discounts d ON d.id=(SELECT x.id FROM product_discounts x WHERE x.product_id=p.id AND x.starts_at<=NOW() AND x.ends_at>NOW() ORDER BY x.starts_at DESC LIMIT 1)
       WHERE p.id=?");
    $query->execute([$id]);return $query->fetch() ?: null;
}
function cartDetailed(): array {
    $rows=[];$total=0;$before=0;
    foreach (cartItems() as $id=>$q) {
        $p=storeProduct((int)$id);
        if (!$p || !(int)$p['is_active']) continue;
        $qty=max(1,min(99,(int)$q));
        $p['quantity']=$qty;
        $p['line_total']=round((float)$p['selling_price']*$qty,2);
        $p['line_base']=round((float)$p['current_price']*$qty,2);
        $total+=$p['line_total'];$before+=$p['line_base'];$rows[]=$p;
    }
    return ['items'=>$rows,'total'=>round($total,2),'base_total'=>round($before,2),'discount'=>round($before-$total,2)];
}
function productMedia(int $id, ?string $legacy=null): array {
    $st=db()->prepare('SELECT image_path FROM product_images WHERE product_id=? ORDER BY sort_order,id');$st->execute([$id]);
    $paths=array_column($st->fetchAll(),'image_path');
    if ($legacy && !in_array($legacy,$paths,true)) array_unshift($paths,$legacy);
    return $paths;
}function cover($id,$path){
 return $path && is_file(dirname(__DIR__).'/'.$path)?$path:'illustration.php?id='.(int)$id;
}
