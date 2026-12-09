<?php
if (!defined('ABSPATH')) exit;

// Auxiliares (poderemos expandir depois).
class BVGN_RenderPT {
  public static function tipo_por_categoria($produto_id){
    if (!$produto_id) return 'diario';
    if (taxonomy_exists('product_cat')){
      if (has_term('aluguel-de-carros-mensal', 'product_cat', $produto_id)) return 'mensal';
      if (has_term('aluguel-de-carros-diaria', 'product_cat', $produto_id)) return 'diario';
    }
    return 'diario';
  }

  public static function grupo_produto($produto_id, $product_name) {
    $group = get_post_meta($produto_id, '_bvgn_grupo', true);
    if (empty($group) && preg_match('/Grupo\s+([A-Z])/i', $product_name, $matches)) {
      $group = $matches[1];
    }
    $group = strtoupper(sanitize_text_field($group));
    return preg_match('/^[A-Z]$/', $group) ? $group : 'A';
  }
}
