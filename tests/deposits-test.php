<?php
// php tests/deposits-test.php
define('ABSPATH', __DIR__ . '/');
define('BVGN_DIR', dirname(__DIR__) . '/');
define('BVGN_URL', '/plugin/');
set_error_handler(function ($severity, $message) { throw new RuntimeException($message); });

class WooCommerce {}
class WP_REST_Request extends ArrayObject {}
class DepositRedirect extends RuntimeException {}
class DepositRequestError extends RuntimeException {}

class DepositProduct {
  private $id;

  public function __construct($id) { $this->id = $id; }
  public function get_id() { return $this->id; }
  public function get_name() { return [1 => 'Grupo H – Toyota Hilux', 2 => 'Grupo H – Outra picape', 3 => 'Grupo H – Hilux mensal'][$this->id]; }
  public function get_status() { return 'publish'; }
  public function is_type($type) { return false; }
}

function add_action() {}
function absint($value) { return abs((int) $value); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function is_wp_error($value) { return false; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function wp_unslash($value) { return stripslashes($value); }
function rest_ensure_response($value) { return $value; }
function admin_url($path) { return '/wp-admin/' . $path; }
function add_query_arg($args, $path) { return $path . '?' . http_build_query($args); }
function wp_nonce_field($action, $name, $referer) { echo '<input name="' . esc_attr($name) . '" value="' . esc_attr($action) . '">'; }
function wp_safe_redirect($url) { throw new DepositRedirect($url); }
function wp_die($message, $title, $args) { throw new DepositRequestError($message, $args['response']); }
function check_admin_referer($action) {
  if (($_POST['_wpnonce'] ?? '') !== $action) throw new DepositRequestError('Invalid nonce', 403);
}
function current_user_can($cap) { return $cap === 'manage_options' && $GLOBALS['can_manage']; }
function get_post_type($id) { return in_array($id, [1, 2, 3], true) ? 'product' : false; }
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = $value; }
function taxonomy_exists($taxonomy) { return $taxonomy === 'product_cat'; }
function has_term($term, $taxonomy, $id) {
  return $term === ($id === 3 ? 'aluguel-de-carros-mensal' : 'aluguel-de-carros-diaria');
}
function wc_get_product($id) { return get_post_type($id) ? new DepositProduct($id) : false; }
function wc_get_products($args) {
  check($args['category'] === ['aluguel-de-carros-diaria'], 'Admin queries daily rental products.');
  return [wc_get_product(1), wc_get_product(2)];
}
function wc_price($amount) { return 'R$ ' . number_format($amount, 2, ',', '.'); }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return esc_attr($value); }
function esc_url($value) { return esc_attr($value); }

require BVGN_DIR . 'inclui/RenderPT.php';
require BVGN_DIR . 'inclui/Deposits.php';
require BVGN_DIR . 'inclui/DepositsAdmin.php';
require BVGN_DIR . 'inclui/ApiRest.php';

function check($condition, $message) {
  if (!$condition) throw new RuntimeException($message);
}

function daily_markup($id) {
  $a = ['produto_id' => $id];
  ob_start();
  include BVGN_DIR . 'modelos/partes/taxa-variavel-diaria.php';
  return ob_get_clean();
}

function vehicle_rules($id) {
  return BVGN_ApiRest::get_regras_veiculo(new WP_REST_Request(['id' => $id]));
}

function quote_markup($taxes, $deposit, $total) {
  $dados = [
    'produtoId' => 1,
    'taxas' => $taxes,
    'totais' => ['tipo' => 'diario', 'qtd' => 3, 'base' => 100, 'caucao' => $deposit, 'total' => $total],
  ];
  ob_start();
  include BVGN_DIR . 'modelos/partes/cotacao.php';
  return ob_get_clean();
}

$GLOBALS['can_manage'] = true;
$GLOBALS['meta'] = [];
$hilux = vehicle_rules(1);
check($hilux['caucao_diaria']['caucao_sem_protecao'] === 4000.0, 'Hilux starts at R$ 4,000 without protection.');
check(array_column($hilux['protecao'], 'caucao') === [2000.0, 2000.0], 'Both protection plans use R$ 2,000.');
check($hilux['caucao_diaria']['sem_protecao_disponivel'], 'Hilux can be quoted without protection.');
$html = daily_markup(1);
check(strpos($html, 'value="sem"') !== false && strpos($html, 'data-caucao="4000"') !== false, 'Daily quote includes the option without protection.');
check(substr_count($html, 'data-caucao="2000"') === 2, 'Both protection options show the same deposit.');
check(!vehicle_rules(2)['caucao_diaria']['sem_protecao_disponivel'], 'Other Group H products keep their existing availability.');
check(vehicle_rules(3)['caucao_mensal']['caucao'] === 5000.0, 'Monthly deposit uses its existing rules.');
ob_start();
BVGN_DepositsAdmin::render();
$admin = ob_get_clean();
check(strpos($admin, 'Grupo H – Toyota Hilux') !== false && strpos($admin, 'value="2000,00"') !== false, 'Admin shows the Hilux daily default.');
check(strpos($admin, 'name="_wpnonce" value="bvgn_salvar_caucao_1"') !== false, 'Admin renders a nonce for the product form.');

$_POST = ['produto_id' => '1', '_wpnonce' => 'bvgn_salvar_caucao_1', 'com_protecao' => '0', 'sem_protecao' => '4.100,25'];
try {
  BVGN_DepositsAdmin::save();
} catch (DepositRedirect $redirect) {
  check(strpos($redirect->getMessage(), 'status=saved') !== false, 'Admin save reports success.');
}
check(vehicle_rules(1)['caucao_diaria']['caucao_sem_protecao'] === 4100.25, 'REST uses the saved Brazilian-formatted value.');
$html = daily_markup(1);
check(strpos($html, 'data-caucao="4100.25"') !== false && substr_count($html, 'data-caucao="0"') === 2, 'Daily quote uses the saved amounts, including zero.');
check(vehicle_rules(2)['caucao_diaria']['caucao_com_protecao'] === 4000.0, 'The saved amounts belong to one product.');

$_POST['com_protecao'] = '-1';
try {
  BVGN_DepositsAdmin::save();
} catch (DepositRedirect $redirect) {
  check(strpos($redirect->getMessage(), 'status=invalid') !== false, 'Negative amounts are rejected.');
}
check(vehicle_rules(1)['caucao_diaria']['caucao_com_protecao'] === 0.0, 'Invalid save preserves existing amounts.');

$pdf = quote_markup([
  ['rotulo' => 'Proteção Básica', 'tipo' => 'protecao_diaria', 'preco' => 206.70],
  ['rotulo' => 'Caução com proteção', 'tipo' => 'caucao_aviso', 'preco' => 2000],
], 2000, 506.70);
check(strpos($pdf, 'Caução com proteção') !== false && substr_count($pdf, 'R$ 2.000,00') === 1, 'PDF reports a single deposit with protection.');
check(substr_count($pdf, 'R$ 206,70') === 1 && strpos($pdf, 'R$ 506,70') !== false, 'PDF keeps the protection price and excludes the deposit from the estimated total.');
$pdf = quote_markup([['rotulo' => 'Caução sem proteção', 'tipo' => 'caucao_aviso', 'preco' => 4000]], 4000, 300);
check(strpos($pdf, 'Caução sem proteção') !== false && substr_count($pdf, 'R$ 4.000,00') === 1, 'PDF reports a single deposit without protection.');

echo "Deposit checks passed.\n";
