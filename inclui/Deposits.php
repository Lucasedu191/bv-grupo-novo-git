<?php
if (!defined('ABSPATH')) exit;

class BVGN_Deposits {
  const META_KEY = '_bvgn_caucao_diaria';

  public static function daily($product_id, $product_name, $group) {
    $is_hilux = preg_match('/\bHilux\b/i', $product_name) === 1;
    $without_protection_by_group = [
      'A' => 2000.0, 'B' => 4000.0, 'C' => 4000.0, 'D' => 4000.0,
      'E' => 4000.0, 'F' => 4000.0, 'G' => 4000.0, 'H' => 4000.0, 'I' => 4000.0,
    ];
    $saved = get_post_meta($product_id, self::META_KEY, true);
    $default_without = $is_hilux ? 4000.0 : ($without_protection_by_group[$group] ?? 0.0);
    $default_with = $is_hilux ? 2000.0 : ($group === 'H' ? 4000.0 : 500.0);

    return [
      'sem_protecao' => (float) ($saved['sem_protecao'] ?? $default_without),
      'com_protecao' => (float) ($saved['com_protecao'] ?? $default_with),
      'sem_protecao_disponivel' => $group !== 'H' || $is_hilux,
    ];
  }
}
