/**
 * Render the plugin's own settings page to HTML with php-wasm, so the landing
 * page can embed the real dashboard instead of a drawing of it.
 *
 *   node scripts/panel-render/render.js      (needs @php-wasm/node + @php-wasm/universal)
 *   python3 scripts/panel-render/make-panel.py
 *   python3 scripts/panel-render/inject-panel.py
 *
 * The plugin's core is guarded by an ionCube license file that dies outside
 * WordPress. For this *offline render only* a stand-in license class is written
 * into the throw-away copy of the plugin in /tmp (never into the repo), and the
 * sha1 the guard expects is pointed at it. Nothing here is used at runtime.
 */
const crypto = require('crypto');
const { loadNodeRuntime } = require('@php-wasm/node');
const { PHP } = require('@php-wasm/universal');
const fs = require('fs');
const path = require('path');

const REPO = require('path').resolve(__dirname, '../..');
const SOURCE = path.join(REPO, 'products/ashna');
const PLUGIN = '/tmp/ashna-src';
const OUT = path.join(REPO, '.arena_tmp/render');

/** Copy the plugin to /tmp and swap its license file for a stand-in class. */
function stagePlugin() {
  fs.rmSync(PLUGIN, { recursive: true, force: true });
  fs.cpSync(SOURCE, PLUGIN, {
    recursive: true,
    filter: (src) => !/\/(ashna-landing|archive-v3\.1\.4-src|deliverables|product-images|rightchin|tests|tools|ui-demo)(\/|$)/.test(src),
  });

  const license = '<?php\n// Render harness stand-in, never shipped.\n' +
    "class RTL_License_c1595a7238d64f3a { public function isActive() { return true; } }\n";
  fs.writeFileSync(path.join(PLUGIN, 'RTL_License_c1595a7238d64f3a.php'), license);
  const hash = crypto.createHash('sha1').update(license).digest('hex');

  for (const rel of ['ashna.php', 'includes/class-ashna-protected-core.php']) {
    const file = path.join(PLUGIN, rel);
    const before = fs.readFileSync(file, 'utf8');
    const after = before.replace(/9552b673b2377c68fa3025e19b17993b38b66d1e/g, hash);
    fs.writeFileSync(file, after);
  }
  return hash;
}


function walk(dir, base = dir, acc = []) {
  for (const name of fs.readdirSync(dir)) {
    const full = path.join(dir, name);
    if (fs.statSync(full).isDirectory()) walk(full, base, acc);
    else acc.push(full);
  }
  return acc;
}

(async () => {
  const licenseHash = stagePlugin();
  console.log('staged plugin with stand-in license', licenseHash);

  const rt = await loadNodeRuntime('8.2', { emscriptenOptions: { processId: 11 } });
  const php = new PHP(rt);

  // import the plugin tree into the wasm fs
  for (const file of walk(PLUGIN)) {
    const relToPlugin = path.relative(path.dirname(PLUGIN), file);
    const dest = '/tmp/' + relToPlugin;
    php.mkdirTree(path.dirname(dest));
    php.writeFile(dest, fs.readFileSync(file));
  }
  fs.mkdirSync(OUT, { recursive: true });

  const harness = `<?php
define('ABSPATH', '/tmp/');
foreach (array('OBJECT'=>'OBJECT','ARRAY_A'=>'ARRAY_A','ARRAY_N'=>'ARRAY_N') as $k=>$v) { if(!defined($k)) define($k,$v); }
foreach (array('MINUTE_IN_SECONDS'=>60,'HOUR_IN_SECONDS'=>3600,'DAY_IN_SECONDS'=>86400,'WEEK_IN_SECONDS'=>604800,'MONTH_IN_SECONDS'=>2592000,'YEAR_IN_SECONDS'=>31536000) as $k=>$v) { if (!defined($k)) define($k,$v); }
if (!defined('ASHNA_OTP_DIR')) define('ASHNA_OTP_DIR', 'ashna');
if (!defined('ASHNA_OTP_SLUG')) define('ASHNA_OTP_SLUG', 'ashna');
if (!defined('ASHNA_OTP_BASENAME')) define('ASHNA_OTP_BASENAME', 'ashna/ashna.php');
if (!defined('ASHNA_OTP_DB_VERSION')) define('ASHNA_OTP_DB_VERSION', '1.0');
if (!defined('ASHNA_OTP_TABLE')) define('ASHNA_OTP_TABLE', 'ashna_otp');
if (!defined('ASHNA_OTP_SETTINGS')) define('ASHNA_OTP_SETTINGS', 'ashna_settings');
if (!defined('ASHNA_OTP_LOG_TABLE')) define('ASHNA_OTP_LOG_TABLE', 'ashna_logs');
if (!defined('ASHNA_LICENSE_CLASS_SLUG')) define('ASHNA_LICENSE_CLASS_SLUG', 'rtl_asna');
define('ASHNA_OTP_PATH', '/tmp/ashna-src/');
define('ASHNA_OTP_URL', 'https://example.com/wp-content/plugins/ashna/');
define('ASHNA_OTP_FILE', '/tmp/ashna-src/ashna.php');
define('ASHNA_OTP_VERSION', '3.2.0');
define('ASHNA_LANDING_RENDER', true);
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);

if (!function_exists('is_ssl')) { function is_ssl(){ return true; } }
if (!function_exists('current_user_can')) { function current_user_can($c=''){ return true; } }
if (!function_exists('wp_parse_args')) { function wp_parse_args($a,$d=array()){ return array_merge($d, is_array($a)?$a:array()); } }
if (!function_exists('is_admin')) { function is_admin(){ return true; } }
if (!function_exists('admin_url')) { function admin_url($p=''){ return 'https://example.com/wp-admin/'.$p; } }
if (!function_exists('home_url')) { function home_url($p=''){ return 'https://example.com/'.$p; } }
if (!function_exists('site_url')) { function site_url($p=''){ return 'https://example.com/'.$p; } }
if (!function_exists('wp_json_encode')) { function wp_json_encode($d,$o=0){ return json_encode($d,$o); } }
if (!function_exists('number_format_i18n')) { function number_format_i18n($n,$d=0){ return number_format((float)$n,$d); } }
if (!function_exists('wp_date')) { function wp_date($f,$t=null){ return date($f,$t?:(time()+date('Z'))); } }
if (!function_exists('get_option')) { function get_option($k,$d=false){ return $d; } }
if (!function_exists('get_bloginfo')) { function get_bloginfo($k=''){ return 'example.com'; } }
if (!function_exists('is_multisite')) { function is_multisite(){ return false; } }
if (!function_exists('is_network_admin')) { function is_network_admin(){ return false; } }
if (!function_exists('wp_kses_post')) { function wp_kses_post($t){ return $t; } }
if (!function_exists('wpautop')) { function wpautop($t){ return $t; } }
if (!function_exists('nocache_headers')) { function nocache_headers(){} }
if (!function_exists('wp_create_nonce')) { function wp_create_nonce($a=''){ return 'nonce'; } }
if (!function_exists('check_admin_referer')) { function check_admin_referer($a=''){ return true; } }
if (!function_exists('submit_button')) { function submit_button($t='',$c='',$n='submit',$w=true,$a=array()){ echo '<button class="button '.esc_attr($c).'">'.esc_html($t).'</button>'; } }
if (!function_exists('wp_nonce_field')) { function wp_nonce_field($a='',$n='_wpnonce',$r=true,$e=true){ $f='<input type="hidden" name="'.esc_attr($n).'" value="nonce">'; if($e) echo $f; return $f; } }
if (!function_exists('wp_enqueue_style')) { function wp_enqueue_style(){} }
if (!function_exists('wp_enqueue_script')) { function wp_enqueue_script(){} }
if (!function_exists('wp_localize_script')) { function wp_localize_script(){} }
if (!function_exists('add_action')) { function add_action(){} }
if (!function_exists('add_filter')) { function add_filter(){} }
if (!function_exists('apply_filters')) { function apply_filters($h,$v){ return $v; } }
if (!function_exists('do_action')) { function do_action(){} }
if (!function_exists('wp_die')) { function wp_die($m=''){ throw new Exception($m); } }


if (!function_exists('translate_user_role')) { function translate_user_role($n){ return $n; } }
if (!function_exists('get_permalink')) { function get_permalink($id=0){ return 'https://example.com/?p=1'; } }
if (!function_exists('get_post_status')) { function get_post_status($id=0){ return 'publish'; } }
if (!function_exists('get_the_title')) { function get_the_title($id=0){ return 'صفحه'; } }
if (!function_exists('get_pages')) { function get_pages($a=array()){ return array(); } }
if (!function_exists('paginate_links')) { function paginate_links($a=array()){ return ''; } }
if (!function_exists('wp_print_styles')) { function wp_print_styles(){} }
if (!function_exists('wp_print_scripts')) { function wp_print_scripts(){} }
if (!function_exists('get_current_screen')) { function get_current_screen(){ return null; } }
if (!function_exists('__')) { function __($t,$d=null){ return $t; } }

function esc_attr($t){ return htmlspecialchars((string)$t, ENT_QUOTES); }
function esc_html($t){ return htmlspecialchars((string)$t, ENT_QUOTES); }
function esc_url($u){ return htmlspecialchars((string)$u, ENT_QUOTES); }
function esc_textarea($t){ return esc_html($t); }
function esc_js($t){ return addcslashes((string)$t, "'\\n"); }
function checked($a,$b=true,$e=true){ $r=((string)$a===(string)$b||($b===true&&$a)); if($r&&$e) echo ' checked="checked"'; return $r; }
function selected($a,$b=true,$e=true){ $r=((string)$a===(string)$b||($b===true&&$a)); if($r&&$e) echo ' selected="selected"'; return $r; }
function disabled($a,$b=true,$e=true){ $r=((string)$a===(string)$b); if($r&&$e) echo ' disabled="disabled"'; return $r; }
function absint($v){ return abs((int)$v); }
function sanitize_text_field($v){ return trim(strip_tags((string)$v)); }
function sanitize_key($v){ return preg_replace('/[^a-z0-9_\\-]/','', strtolower((string)$v)); }
function sanitize_email($v){ return (string)$v; }
function sanitize_textarea_field($v){ return (string)$v; }
function wp_kses_post($v){ return (string)$v; }
function wp_strip_all_tags($v){ return strip_tags((string)$v); }
function wp_parse_args($a,$d){ return array_merge($d,(array)$a); }
function wp_json_encode($v,$f=0){ return json_encode($v,$f); }
function wp_unslash($v){ return $v; }
function wp_kses($v,$a){ return (string)$v; }
function current_user_can($c){ return true; }
function is_rtl(){ return true; }
function wp_is_mobile(){ return false; }
function get_option($n,$d=''){ return $d; }
function update_option($n,$v,$a=null){ return true; }
function delete_option($n){ return true; }
function get_site_option($n,$d=''){ return $d; }
function get_transient($n){ return false; }
function set_transient($n,$v,$e=0){ return true; }
function delete_transient($n){ return true; }
function add_option($n,$v='',$d='',$a=null){ return true; }
function get_bloginfo($k='name'){ return 'سایت نمونه'; }
function get_locale(){ return 'fa_IR'; }
function home_url($p=''){ return 'https://example.com' . $p; }
function site_url($p=''){ return 'https://example.com' . $p; }
function admin_url($p=''){ return 'https://example.com/wp-admin/' . $p; }
function network_admin_url($p=''){ return 'https://example.com/wp-admin/network/' . $p; }
function plugin_dir_url($f){ return 'https://example.com/wp-content/plugins/ashna/'; }
function plugin_dir_path($f){ return '/tmp/ashna-src/'; }
function plugin_basename($f){ return 'ashna/ashna.php'; }
function plugins_url($p='',$f=''){ return 'https://example.com/wp-content/plugins/ashna/' . ltrim($p,'/'); }
function includes_url($p=''){ return 'https://example.com/wp-includes/' . ltrim($p,'/'); }
function content_url($p=''){ return 'https://example.com/wp-content/' . ltrim($p,'/'); }
function wp_upload_dir($t=null,$c=false){ return array('path'=>'/tmp/uploads','url'=>'https://example.com/wp-content/uploads','subdir'=>'','basedir'=>'/tmp/uploads','baseurl'=>'https://example.com/wp-content/uploads','error'=>false); }
function wp_mkdir_p($p){ return true; }
function wp_get_upload_dir(){ return wp_upload_dir(); }
function get_current_user_id(){ return 1; }
function is_user_logged_in(){ return true; }
function wp_get_current_user(){ return null; }
function current_time($t,$g=0){ return date('Y-m-d H:i:s'); }
function number_format_i18n($n,$d=0){ return number_format((float)$n,$d); }
function size_format($b,$d=0){ return ($b/1024).' KB'; }
function date_i18n($f,$t=null){ return date($f, $t ?: time()); }
function human_time_diff($a,$b=0){ return '۱ ساعت'; }
function wp_date($f,$t=null,$tz=null){ return date($f,$t?:time()); }
function get_date_from_gmt($d,$f='Y-m-d'){ return date($f,strtotime($d)); }
function mysql2date($f,$d,$t=true){ return date($f,strtotime($d)); }
function wp_timezone_string(){ return 'Asia/Tehran'; }
function get_option_timezone(){ return 'Asia/Tehran'; }
function wp_timezone(){ return new DateTimeZone('Asia/Tehran'); }
function __($t,$d=null){ return $t; }
function _e($t,$d=null){ echo $t; }
function _x($t,$c,$d=null){ return $t; }
function esc_html__($t,$d=null){ return $t; }
function esc_html_e($t,$d=null){ echo $t; }
function esc_attr__($t,$d=null){ return $t; }
function esc_html_x($t,$c,$d=null){ return $t; }
function _n($s,$p,$n,$d=null){ return $n==1?$s:$p; }
function esc_html_x2($t,$c=null,$d=null){ return $t; }
function add_action(...$a){ return true; }
function add_filter(...$a){ return true; }
function remove_action(...$a){ return true; }
function remove_filter(...$a){ return true; }
function has_action(...$a){ return false; }
function did_action(...$a){ return 0; }
function do_action(...$a){ return null; }
function apply_filters($h,$v,...$a){ return $v; }
function current_action(){ return ''; }
function is_admin(){ return true; }
function wp_doing_ajax(){ return false; }
function wp_enqueue_style(...$a){ return true; }
function wp_enqueue_script(...$a){ return true; }
function wp_localize_script(...$a){ return true; }
function wp_add_inline_style(...$a){ return true; }
function wp_register_style(...$a){ return true; }
function wp_register_script(...$a){ return true; }
function wp_style_is(...$a){ return false; }
function wp_script_is(...$a){ return false; }
function wp_create_nonce($a=''){ return 'demo-nonce'; }
function wp_verify_nonce($n,$a=''){ return true; }
function wp_nonce_field($a='',$n='_wpnonce',$r=true,$e=true){ if($e) echo '<input type="hidden" name="'.esc_attr($n).'" value="demo-nonce">'; return ''; }
function admin_url_x(){ return ''; }
function submit_button(...$a){ return ''; }
function settings_fields(...$a){ return ''; }
function do_settings_sections(...$a){ return ''; }
function wp_die($m=''){ throw new Exception('wp_die: '.$m); }
function add_query_arg(...$a){ return '#'; }
function remove_query_arg(...$a){ return '#'; }
function wp_safe_redirect($u){ return true; }
function wp_redirect($u){ return true; }
function wp_send_json($d,$c=200){ echo json_encode($d); return true; }
function wp_send_json_success($d=null){ echo json_encode(array('success'=>true,'data'=>$d)); return true; }
function wp_send_json_error($d=null){ echo json_encode(array('success'=>false,'data'=>$d)); return true; }
function wp_enqueue_media(){ return true; }
function wp_get_theme(){ return null; }
function get_stylesheet(){ return 'twentytwentyfour'; }
function get_template(){ return 'twentytwentyfour'; }
function is_plugin_active($p){ return false; }
function is_multisite(){ return false; }
function get_users($a=array()){ return array(); }
function get_userdata($id){ return null; }
function get_user_by($f,$v){ return null; }
function count_users(){ return array('total_users'=>0); }
function wp_count_posts($t='post'){ return (object) array('publish'=>0); }
function get_posts($a=array()){ return array(); }
function get_post($id=null){ return null; }
function wp_get_attachment_url($id){ return ''; }
function get_attached_file($id){ return ''; }
function wp_get_attachment_image_url($id,$s='full'){ return ''; }
function wp_get_attachment_metadata($id){ return array(); }
function wp_attachment_is_image($id){ return false; }
function get_theme_mod($n,$d=''){ return $d; }
function set_theme_mod($n,$v){ return true; }
function wp_get_global_settings(){ return array(); }
function wp_read_audio_metadata($f){ return array(); }
function wp_max_upload_size(){ return 20971520; }
function wp_is_writable($p){ return true; }
function wp_tempnam($f=''){ return '/tmp/tmpfile'; }
function wp_delete_file($f){ return true; }
function trailingslashit($s){ return rtrim($s,'/\\\\').'/'; }
function untrailingslashit($s){ return rtrim($s,'/\\\\'); }
function wp_normalize_path($p){ return $p; }
function is_wp_error($t){ return $t instanceof WP_Error; }
function wp_remote_get($u,$a=array()){ return new WP_Error('demo','در سندباکس درخواست شبکه ارسال نمی‌شود.'); }
function wp_remote_post($u,$a=array()){ return new WP_Error('demo','در سندباکس درخواست شبکه ارسال نمی‌شود.'); }
function wp_remote_request($u,$a=array()){ return new WP_Error('demo','در سندباکس درخواست شبکه ارسال نمی‌شود.'); }
function wp_remote_retrieve_body($r){ return ''; }
function wp_remote_retrieve_response_code($r){ return 0; }
function wp_remote_retrieve_headers($r){ return array(); }
function wp_remote_retrieve_response_message($r){ return ''; }
function wp_cache_get($k,$g='',$f=false){ return false; }
function wp_cache_set($k,$v,$g='',$e=0){ return true; }
function wp_cache_delete($k,$g=''){ return true; }
function wp_cache_flush(){ return true; }
function wp_mail(...$a){ return true; }
function wp_generate_password($l=12,$s=true,$e=false){ return 'demoPassword123'; }
function wp_hash_password($p){ return '$P$Bdemo'.md5($p); }
function wp_check_password($p,$h,$u=''){ return true; }
function wp_hash($d,$s='auth'){ return md5($d); }
function wp_salt($s='auth'){ return 'demo-salt'; }
function wp_generate_uuid4(){ return '00000000-0000-4000-8000-000000000000'; }
function wp_rand($a=0,$b=100){ return random_int(max(0,(int)$a), max(1,(int)$b)); }
function wp_schedule_event(...$a){ return true; }
function wp_next_scheduled($h){ return false; }
function wp_clear_scheduled_hook($h){ return true; }
function wp_unschedule_event(...$a){ return true; }
function wp_schedule_single_event(...$a){ return true; }
function wp_unschedule_hook($h){ return true; }
function wp_timezone_x(){ return null; }
function wp_kses_data($v){ return (string)$v; }
function wp_staticize_emoji($v){ return $v; }
function wp_check_invalid_utf8($v,$s=false){ return $v; }
function wp_specialchars_decode($v,$q=ENT_NOQUOTES){ return htmlspecialchars_decode((string)$v, $q); }
function dbDelta($q){ return array(); }
function maybe_serialize($v){ return serialize($v); }
function maybe_unserialize($v){ return @unserialize($v); }
function is_serialized($v){ return false; }
function get_user_meta($id,$k='',$s=false){ return ''; }
function update_user_meta($id,$k,$v,$p=''){ return true; }
function add_user_meta($id,$k,$v,$u=false){ return true; }
function delete_user_meta($id,$k,$v=''){ return true; }
function get_user_meta_x(){ return ''; }
function get_userdata_x(){ return null; }
function get_users_x(){ return array(); }
function get_editable_roles(){ return array(); }
function get_role($r){ return null; }
function wp_roles(){ return new Ashna_Render_Roles(); }
class Ashna_Render_Roles { public function get_names(){ return array('administrator'=>'مدیر','customer'=>'مشتری','subscriber'=>'مشترک','wcfm_vendor'=>'فروشنده'); } }
function wp_dropdown_roles($s=''){ return ''; }
function get_avatar_url($id,$a=array()){ return 'data:image/gif;base64,R0lGODlhAQABAAAAACw='; }
function get_avatar($id,$s=32,$d='',$a=''){ return ''; }
function sanitize_file_name($n){ return preg_replace('/[^A-Za-z0-9._-]/','-',(string)$n); }
function wp_unique_filename($dir,$name,$cb=''){ return $name; }
function wp_handle_upload(...$a){ return array('error'=>'sandbox'); }
function wp_check_filetype($f,$m=null){ return array('ext'=>'','type'=>''); }
function current_theme_supports($f){ return false; }
function add_theme_support(...$a){ return true; }
function get_page_by_path($p){ return null; }
function get_pages($a=array()){ return array(); }
function wp_list_pluck($l,$f,$i=null){ return array(); }
function wp_parse_url($u,$c=-1){ return parse_url($u,$c); }
function wp_http_validate_url($u){ return $u; }
function wp_get_environment_type(){ return 'production'; }
function wp_is_https(){ return true; }
function wp_get_sites($a=array()){ return array(); }
function get_network_option($n,$d=''){ return $d; }
function register_activation_hook(...$a){ return true; }
function register_deactivation_hook(...$a){ return true; }
function register_uninstall_hook(...$a){ return true; }
function wp_enqueue_script_x(){ return true; }
function wp_cache_add($k,$v,$g='',$e=0){ return true; }
function wp_cache_incr($k,$n=1,$g=''){ return 1; }
function wp_using_ext_object_cache(){ return false; }
function wp_start_object_cache(){ return true; }
function wp_suspend_cache_addition($s=false){ return false; }
function wp_installing(){ return false; }
function is_main_site(){ return true; }
function get_main_site_id(){ return 1; }
function switch_to_blog($id){ return true; }
function restore_current_blog(){ return true; }
function wp_upload_bits($n,$d,$b,$t=null){ return array('error'=>'sandbox'); }
function get_allowed_mime_types(){ return array(); }
function is_email($e){ return (bool) filter_var($e, FILTER_VALIDATE_EMAIL); }
function antispambot($e){ return $e; }
function send_confirmation_on_profile_email(){ return true; }
function wp_new_user_notification(...$a){ return true; }
function wp_send_new_user_notifications(...$a){ return true; }
function update_user_option($id,$k,$v,$g=false){ return true; }
function get_user_option($k,$id=0){ return ''; }
function get_metadata($t,$id,$k='',$s=false){ return ''; }
function update_metadata($t,$id,$k,$v,$p=''){ return true; }
function add_metadata($t,$id,$k,$v,$u=false){ return true; }
function delete_metadata($t,$id,$k,$v='',$d=false){ return true; }
function bloginfo($k=''){ echo get_bloginfo($k); }
function get_blog_id_from_url($d){ return 1; }
function get_home_url($id=null,$p=''){ return home_url($p); }
function get_admin_url($id=null,$p=''){ return admin_url($p); }
function get_site_url($id=null,$p=''){ return site_url($p); }
function network_site_url($p=''){ return site_url($p); }
function wp_lostpassword_url($r=''){ return '#'; }
function wp_logout_url($r=''){ return '#'; }
function wp_registration_url(){ return '#'; }
function wp_login_url($r=''){ return '#'; }
function wp_lostpassword_url_x(){ return '#'; }
function wp_nonce_url($u,$a='',$n='_wpnonce'){ return $u; }
function wp_referer_field($e=true){ return ''; }
function submit_button_x(){ return ''; }
function wp_admin_notice(...$a){ return ''; }
function wp_get_admin_notice(...$a){ return null; }
function wp_kses_x(){ return ''; }
class WP_Error { private $code; private $msg; private $data;
  public function __construct($c='',$m='',$d=''){ $this->code=$c;$this->msg=$m;$this->data=$d; }
  public function get_error_code(){ return $this->code; }
  public function get_error_message(){ return $this->msg; }
  public function get_error_data(){ return $this->data; }
}
class WP_User { public $ID=0; public $user_login='admin'; public $display_name='مدیر'; public $user_email='admin@example.com'; public $roles=array('administrator');
  public function __construct($id=0){ $this->ID=$id; }
  public function has_cap($c){ return true; }
  public function exists(){ return true; }
}
global $wpdb, $wp_version, $current_user, $pagenow, $wp_roles, $hook_suffix;
$wp_version='6.7';
$pagenow='admin.php';
$hook_suffix='toplevel_page_ashna-otp';
$current_user=new WP_User(1);
$wp_roles=wp_roles();
class Ashna_Render_DB {
  public $prefix='wp_'; public $last_error=''; public $tables=array();
  public function get_charset_collate(){ return 'utf8mb4_unicode_ci'; }
  public function esc_like($s){ return addcslashes((string)$s,'_%\\\\'); }
  public function prepare($q,...$a){ return $q; }
  public function query($q){ return 0; }
  public function get_var($q=null,$x=0,$y=0){ return 0; }
  public function get_row($q=null,$o=OBJECT,$y=0){ return null; }
  public function get_results($q=null,$o=OBJECT){ return array(); }
  public function get_col($q=null,$x=0){ return array(); }
  public function insert($t,$d,$f=null){ return 1; }
  public function update($t,$d,$w,$f=null,$fw=null){ return 1; }
  public function delete($t,$w,$f=null){ return 1; }
  public function suppress_errors($s=true){ return false; }
  public function show_errors($s=true){ }
  public function hide_errors(){ }
}
$wpdb=new Ashna_Render_DB();
require '/tmp/ashna-src/includes/class-ashna-autoloader.php';
Ashna_Autoloader::register();
try { require_once '/tmp/ashna-src/includes/class-ashna-protected-core.php'; } catch (Throwable $e) { echo 'CORE-ERR: '.get_class($e).': '.$e->getMessage().' @'.basename($e->getFile()).':'.$e->getLine(); exit(1); }
if (!class_exists('Ashna_Helper')) { echo 'helper missing; declared: '.implode(',', array_slice(get_declared_classes(), -5)); exit(1); }
$settings = Ashna_Helper::default_settings();
$sms_gateways = Ashna_Gateway_Manager::get_sms_gateways();
$stats = array('total'=>12846,'today'=>342,'verified'=>9731,'failed'=>312,'conversion'=>75.7);
$chart_data = array();
$recent_logs = array();
$active_lockouts = array();
ob_start();
include '/tmp/ashna-src/includes/admin/views/settings-page.php';
$html = ob_get_clean();
echo "\n@@@HTML_START@@@\n" . $html;
`;
  const out = await php.run({ code: harness });
  console.log('exit', out.exitCode, 'errors:', String(out.errors).slice(0, 1500));
  console.log('bytes:', Buffer.from(out.bytes).toString('utf8').slice(0, 200));
  const all = Buffer.from(out.bytes).toString('utf8');
  const marker = '@@@HTML_START@@@';
  const idx = all.indexOf(marker);
  if (idx === -1) { console.log('NO MARKER'); process.exit(1); }
  const html = all.slice(idx + marker.length).replace(/^\n/, '');
  fs.mkdirSync('.arena_tmp/render', { recursive: true });
  fs.writeFileSync('.arena_tmp/render/settings-page.html', html);
  console.log('wrote html chars:', html.length);
  process.exit(0);
})().catch(e => { console.log('ERR', e.message); process.exit(1); });
