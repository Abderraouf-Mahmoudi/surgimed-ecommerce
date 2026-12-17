<?php
declare(strict_types=1);

/* Panier et liste de devis stockés en session (fonctionne avec ou sans compte) */

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart_raw());
}

function cart_add(int $id, int $qty = 1): bool
{
    $p = one('SELECT * FROM products WHERE id = ? AND active = 1', [$id]);
    if (!$p || product_is_quote($p) || $p['stock_status'] === 'out_of_stock') {
        return false;
    }
    $qty = max(1, min(999, $qty));
    $_SESSION['cart'][$id] = min(999, ($_SESSION['cart'][$id] ?? 0) + $qty);
    return true;
}

function cart_set(int $id, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$id]);
    } else {
        $_SESSION['cart'][$id] = min(999, $qty);
    }
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

/** Lignes détaillées + totaux (prix toujours relus en base) */
function cart_details(): array
{
    $raw = cart_raw();
    $items = [];
    $subtotal = 0.0;
    if ($raw) {
        $ids = array_map('intval', array_keys($raw));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = all(product_select() . " WHERE p.id IN ($in) AND p.active = 1", $ids);
        foreach ($rows as $p) {
            if (product_is_quote($p)) {
                unset($_SESSION['cart'][$p['id']]);
                continue;
            }
            $qty = (int)$raw[$p['id']];
            $unit = product_price($p);
            $line = $unit * $qty;
            $subtotal += $line;
            $items[] = ['product' => $p, 'qty' => $qty, 'unit' => $unit, 'line' => $line];
        }
        // nettoyer les produits supprimés
        $found = array_column(array_column($items, 'product'), 'id');
        foreach ($ids as $id) {
            if (!in_array($id, array_map('intval', $found), true)) unset($_SESSION['cart'][$id]);
        }
    }
    $shipping = cart_shipping($subtotal);
    return ['items' => $items, 'subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping];
}

function cart_shipping(float $subtotal): float
{
    if ($subtotal <= 0) return 0.0;
    $fee = (float)setting('shipping_fee', '8');
    $free = (float)setting('free_shipping_from', '300');
    return ($free > 0 && $subtotal >= $free) ? 0.0 : $fee;
}

/* ---- Liste de devis ---- */
function quote_raw(): array
{
    return $_SESSION['quote'] ?? [];
}

function quote_count(): int
{
    return count(quote_raw());
}

function quote_add(int $id, int $qty = 1): bool
{
    if (!one('SELECT id FROM products WHERE id = ? AND active = 1', [$id])) return false;
    $_SESSION['quote'][$id] = max(1, min(9999, ($_SESSION['quote'][$id] ?? 0) + max(1, $qty)));
    return true;
}

function quote_set(int $id, int $qty): void
{
    if ($qty <= 0) unset($_SESSION['quote'][$id]);
    else $_SESSION['quote'][$id] = min(9999, $qty);
}

function quote_details(): array
{
    $raw = quote_raw();
    if (!$raw) return [];
    $ids = array_map('intval', array_keys($raw));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (all(product_select() . " WHERE p.id IN ($in) AND p.active = 1", $ids) as $p) {
        $out[] = ['product' => $p, 'qty' => (int)$raw[$p['id']]];
    }
    return $out;
}
