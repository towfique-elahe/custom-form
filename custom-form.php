<?php
/*
Plugin Name: Custom Form
Description: Custom form plugin with database storage, CSV export, uniqueness validation, and admin management.
Version: 1.4
Author: Orbit570
Author URI: https://towfiqueelahe.com
Text Domain: custom-form
*/

if (!defined('ABSPATH')) exit;

define('AEGF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AEGF_PLUGIN_PATH', plugin_dir_path(__FILE__));

global $wpdb;
define('AEGF_TABLE', $wpdb->prefix . 'aerzte_gewinnspiel');

/**
 * -------------------------------------------------
 * ACTIVATION: CREATE DATABASE TABLE
 * -------------------------------------------------
 */
register_activation_hook(__FILE__, 'aegf_create_table');
function aegf_create_table() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();

    // Drop table if exists to ensure clean installation
    $wpdb->query("DROP TABLE IF EXISTS " . AEGF_TABLE);

    $sql = "CREATE TABLE " . AEGF_TABLE . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        
        anrede VARCHAR(10),
        titel VARCHAR(50),
        vorname VARCHAR(100) NOT NULL,
        nachname VARCHAR(100) NOT NULL,
        fachrichtung VARCHAR(150),
        adresse TEXT NOT NULL,
        plz VARCHAR(10) NOT NULL,
        ort VARCHAR(100) NOT NULL,
        telefon VARCHAR(50),
        email VARCHAR(150) NOT NULL,
        arztnummer VARCHAR(50),
        
        bank_austria TINYINT(1) DEFAULT 0,
        marihart_kretzschmar VARCHAR(255) DEFAULT NULL,
        miele_expertline TINYINT(1) DEFAULT 0,
        neuroth_hoerloesungen TINYINT(1) DEFAULT 0,
        aerztekammer_gewinnfreibetrag TINYINT(1) DEFAULT 0,
        raiffeisen_finanzloesungen TINYINT(1) DEFAULT 0,
        sfa_steuerberatung TINYINT(1) DEFAULT 0,
        
        altamira_gesundheitspraxis TINYINT(1) DEFAULT 0,
        pia_eduard_ordination TINYINT(1) DEFAULT 0,
        seeste_praxisflaechen TINYINT(1) DEFAULT 0,
        
        audi_q3_neu TINYINT(1) DEFAULT 0,
        bauwerk_immobilien VARCHAR(255) DEFAULT NULL,
        bk_immo_vorsorge TINYINT(1) DEFAULT 0,
        bmw_x5 TINYINT(1) DEFAULT 0,
        buwog VARCHAR(255) DEFAULT NULL,
        die_sonne_hotel TINYINT(1) DEFAULT 0,
        dolomitengolf_suites TINYINT(1) DEFAULT 0,
        kibb_immobilien TINYINT(1) DEFAULT 0,
        pericon TINYINT(1) DEFAULT 0,
        pia_eduard_wohnung TINYINT(1) DEFAULT 0,
        remax_balance VARCHAR(255) DEFAULT NULL,
        ruefa_marokko TINYINT(1) DEFAULT 0,
        sailing_classics VARCHAR(255) DEFAULT NULL,
        seeste_steinmullergasse TINYINT(1) DEFAULT 0,
        speising_70 TINYINT(1) DEFAULT 0,
        sr_real_estate TINYINT(1) DEFAULT 0,
        strobl_bau TINYINT(1) DEFAULT 0,
        tpa_steuerberatung TINYINT(1) DEFAULT 0,
        valuita TINYINT(1) DEFAULT 0,
        wesiak_group TINYINT(1) DEFAULT 0,
        wiebe TINYINT(1) DEFAULT 0,
        wiener_privatbank TINYINT(1) DEFAULT 0,
        winegg_makler TINYINT(1) DEFAULT 0,
        wohninvest TINYINT(1) DEFAULT 0,
        
        yachtreise TINYINT(1) DEFAULT 0,
        traumurlaub TINYINT(1) DEFAULT 0,
        kinogutscheine TINYINT(1) DEFAULT 0,
        
        teilnahmebedingungen TINYINT(1) DEFAULT 0,
        
        PRIMARY KEY (id),
        UNIQUE KEY email_unique (email)
    ) $charset;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $result = dbDelta($sql);
    
    // Log table creation result
    if (WP_DEBUG_LOG) {
        error_log('Custom Form Plugin: Table creation result: ' . print_r($result, true));
    }
}

/**
 * -------------------------------------------------
 * CSV EXPORT HANDLER
 * -------------------------------------------------
 */
add_action('admin_init', 'aegf_handle_csv_export');
function aegf_handle_csv_export() {

    if (
        !is_admin() ||
        !isset($_GET['page'], $_GET['export_csv']) ||
        $_GET['page'] !== 'aegf-admin' ||
        $_GET['export_csv'] !== '1'
    ) {
        return;
    }

    if (!current_user_can('manage_options')) {
        wp_die('Keine Berechtigung.');
    }

    global $wpdb;

    $from = sanitize_text_field($_GET['from'] ?? date('Y-m-d', strtotime('-30 days')));
    $to   = sanitize_text_field($_GET['to'] ?? date('Y-m-d'));

    $query = "SELECT * FROM " . AEGF_TABLE . " 
              WHERE DATE(created_at) BETWEEN %s AND %s
              ORDER BY created_at DESC";

    $rows = $wpdb->get_results($wpdb->prepare($query, $from, $to), ARRAY_A);

    if (empty($rows)) {
        wp_die('Keine Daten für den gewählten Zeitraum.');
    }

    // CLEAN OUTPUT BUFFER (CRITICAL)
    if (ob_get_length()) {
        ob_end_clean();
    }

    // CSV HEADERS
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=gewinnspiel_' . $from . '_to_' . $to . '.csv');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Excel
    fwrite($output, "\xEF\xBB\xBF");

    // Header row
    fputcsv($output, array_keys($rows[0]), ';');

    // Data rows
    foreach ($rows as $row) {
        foreach ($row as $key => $value) {
            if ($value === '1') {
                $row[$key] = 'Ja';
            } elseif ($value === '0') {
                $row[$key] = 'Nein';
            }
        }
        fputcsv($output, $row, ';');
    }

    fclose($output);
    exit;
}

/**
 * -------------------------------------------------
 * ENQUEUE STYLES AND SCRIPTS
 * -------------------------------------------------
 */
add_action('wp_enqueue_scripts', 'aegf_enqueue_scripts');
function aegf_enqueue_scripts() {
    wp_enqueue_style('custom-form-styles', AEGF_PLUGIN_URL . 'css/style.css');
    wp_enqueue_script('custom-form-scripts', AEGF_PLUGIN_URL . 'js/scripts.js', array('jquery'), '1.0', true);
    
    // Localize script for AJAX
    wp_localize_script('custom-form-scripts', 'aegf_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('aegf_ajax_nonce')
    ));
}

/**
 * -------------------------------------------------
 * AJAX HANDLER FOR REAL-TIME VALIDATION
 * -------------------------------------------------
 */
add_action('wp_ajax_aegf_check_email', 'aegf_check_email_ajax');
add_action('wp_ajax_nopriv_aegf_check_email', 'aegf_check_email_ajax');
function aegf_check_email_ajax() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'aegf_ajax_nonce')) {
        wp_die(json_encode(array('success' => false, 'message' => 'Security check failed')));
    }

    global $wpdb;
    $email = sanitize_email($_POST['email']);
    
    if (empty($email)) {
        wp_die(json_encode(array('success' => false, 'message' => 'Email is required')));
    }
    
    // Check if email already exists
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM " . AEGF_TABLE . " WHERE email = %s",
        $email
    ));
    
    if ($exists > 0) {
        wp_die(json_encode(array('success' => false, 'message' => 'Diese E-Mail-Adresse wurde bereits verwendet.')));
    }
    
    wp_die(json_encode(array('success' => true, 'message' => '')));
}

/**
 * -------------------------------------------------
 * SHORTCODE: FORM OUTPUT
 * -------------------------------------------------
 */
add_shortcode('custom_form', 'aegf_form_shortcode');
function aegf_form_shortcode() {
    // Get preserved form data from session if exists
    $preserved_data = aegf_get_preserved_data();
    
    ob_start();
    
    // Show success message
    if (isset($_GET['success']) && $_GET['success'] == '1') {
        echo '<div class="aegf-success">Vielen Dank! Ihre Daten wurden erfolgreich übermittelt.</div>';
    }
    
    // Show general error message if exists
    if (isset($_GET['error'])) {
        $error_msg = '';
        switch ($_GET['error']) {
            case 'email_exists':
                $error_msg = 'Diese E-Mail-Adresse wurde bereits verwendet.';
                break;
            case 'required_fields':
                $error_msg = 'Bitte füllen Sie alle erforderlichen Felder aus.';
                break;
            case 'terms':
                $error_msg = 'Bitte akzeptieren Sie die Teilnahmebedingungen.';
                break;
            case 'db_error':
                $error_msg = 'Ein Datenbankfehler ist aufgetreten. Bitte versuchen Sie es später erneut oder kontaktieren Sie den Administrator.';
                break;
            default:
                $error_msg = 'Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.';
        }
        echo '<div class="aegf-error">' . esc_html($error_msg) . '</div>';
    }
    ?>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="aegf-form" id="aegf-main-form">

    <input type="hidden" name="action" value="aegf_form_submit">
    <?php wp_nonce_field('aegf_submit', 'aegf_nonce'); ?>

    <div class="form-section">
        <h2 class="form-heading">Bitte übermitteln Sie mir kostenloses Infomaterial zu folgenden Themen</h2>

        <div class="form-group">
            <label class="form-label">Bank Austria / Payment-Lösungen</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="bank_austria" id="bank_austria" value="1"
                    <?php echo isset($preserved_data['bank_austria']) ? 'checked' : ''; ?>>
                <label for="bank_austria" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Marihart-Kretzschmar StB Mag. / Steuer- & Praxisberatung für Ärzte</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="marihart_kretzschmar[]" id="marihart_kretzschmar_1" value="Steuerberatung"
                    <?php echo (isset($preserved_data['marihart_kretzschmar']) && in_array('Steuerberatung', (array)$preserved_data['marihart_kretzschmar'])) ? 'checked' : ''; ?>>
                <label for="marihart_kretzschmar_1" class="checkbox-label">Steuerberatung</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="marihart_kretzschmar[]" id="marihart_kretzschmar_2" value="Praxisberatung"
                    <?php echo (isset($preserved_data['marihart_kretzschmar']) && in_array('Praxisberatung', (array)$preserved_data['marihart_kretzschmar'])) ? 'checked' : ''; ?>>
                <label for="marihart_kretzschmar_2" class="checkbox-label">Praxisberatung</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Miele Professional / ExpertLine (Aktionsvorteil)</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="miele_expertline" id="miele_expertline" value="1"
                    <?php echo isset($preserved_data['miele_expertline']) ? 'checked' : ''; ?>>
                <label for="miele_expertline" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Neuroth / Individuelle Hörlösungen und Gehörschutz</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="neuroth_hoerloesungen" id="neuroth_hoerloesungen" value="1"
                    <?php echo isset($preserved_data['neuroth_hoerloesungen']) ? 'checked' : ''; ?>>
                <label for="neuroth_hoerloesungen" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Österreichische Ärzte- und Apothekerbank / Gewinnfreibetrag 2025</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="aerztekammer_gewinnfreibetrag" id="aerztekammer_gewinnfreibetrag" value="1"
                    <?php echo isset($preserved_data['aerztekammer_gewinnfreibetrag']) ? 'checked' : ''; ?>>
                <label for="aerztekammer_gewinnfreibetrag" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Raiffeisen Wien / Finanzlösungen für Ärzt:innen</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="raiffeisen_finanzloesungen" id="raiffeisen_finanzloesungen" value="1"
                    <?php echo isset($preserved_data['raiffeisen_finanzloesungen']) ? 'checked' : ''; ?>>
                <label for="raiffeisen_finanzloesungen" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">SFÄ Steuerberatung für Ärzte</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="sfa_steuerberatung" id="sfa_steuerberatung" value="1"
                    <?php echo isset($preserved_data['sfa_steuerberatung']) ? 'checked' : ''; ?>>
                <label for="sfa_steuerberatung" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-heading">ORDINATIONEN</h2>

        <div class="form-group">
            <label class="form-label">ALTAMIRA Immobilien / Gesundheitspraxis – Wellness – Ordination Donauauen Nähe
                Flughafen/NÖ</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="altamira_gesundheitspraxis" id="altamira_gesundheitspraxis" value="1"
                    <?php echo isset($preserved_data['altamira_gesundheitspraxis']) ? 'checked' : ''; ?>>
                <label for="altamira_gesundheitspraxis" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Pia Estate / Eduard-Klein-Gasse – Ordination Nähe Hanusch & St. Josef Krankenhaus
                1130 Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="pia_eduard_ordination" id="pia_eduard_ordination" value="1"
                    <?php echo isset($preserved_data['pia_eduard_ordination']) ? 'checked' : ''; ?>>
                <label for="pia_eduard_ordination" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Seeste / Praxisflächen Gießhübl bei Wien/NÖ</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="seeste_praxisflaechen" id="seeste_praxisflaechen" value="1"
                    <?php echo isset($preserved_data['seeste_praxisflaechen']) ? 'checked' : ''; ?>>
                <label for="seeste_praxisflaechen" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-heading">AUTOS / IMMOBILIEN / REISE</h2>

        <div class="form-group">
            <label class="form-label">Audi Q3 NEU</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="audi_q3_neu" id="audi_q3_neu" value="1"
                    <?php echo isset($preserved_data['audi_q3_neu']) ? 'checked' : ''; ?>>
                <label for="audi_q3_neu" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Bauwerk Immobilien</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="bauwerk_immobilien[]" id="bauwerk_immobilien_1"
                    value="Ferchergasse – Wohnungen Nähe Klinik Ottakring 1170 Wien"
                    <?php echo (isset($preserved_data['bauwerk_immobilien']) && in_array('Ferchergasse – Wohnungen Nähe Klinik Ottakring 1170 Wien', (array)$preserved_data['bauwerk_immobilien'])) ? 'checked' : ''; ?>>
                <label for="bauwerk_immobilien_1" class="checkbox-label">Ferchergasse – Wohnungen Nähe Klinik Ottakring
                    1170 Wien</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="bauwerk_immobilien[]" id="bauwerk_immobilien_2"
                    value="Dittersdorfgasse – Wohnungen Nähe Krankenhaus Göttlicher Heiland 1170 Wien"
                    <?php echo (isset($preserved_data['bauwerk_immobilien']) && in_array('Dittersdorfgasse – Wohnungen Nähe Krankenhaus Göttlicher Heiland 1170 Wien', (array)$preserved_data['bauwerk_immobilien'])) ? 'checked' : ''; ?>>
                <label for="bauwerk_immobilien_2" class="checkbox-label">Dittersdorfgasse – Wohnungen Nähe Krankenhaus
                    Göttlicher Heiland 1170 Wien</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">BK Immo Vorsorge / Peter-Rosegger-Straße – Bauherrenmodell Nähe LKH Graz</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="bk_immo_vorsorge" id="bk_immo_vorsorge" value="1"
                    <?php echo isset($preserved_data['bk_immo_vorsorge']) ? 'checked' : ''; ?>>
                <label for="bk_immo_vorsorge" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">BMW X5</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="bmw_x5" id="bmw_x5" value="1"
                    <?php echo isset($preserved_data['bmw_x5']) ? 'checked' : ''; ?>>
                <label for="bmw_x5" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">BUWOG</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="buwog[]" id="buwog_1"
                    value="1MyTurn – Wohnungen Nähe Krankenhaus Barmherzige Schwestern 1150 Wien"
                    <?php echo (isset($preserved_data['buwog']) && in_array('MyTurn – Wohnungen Nähe Krankenhaus Barmherzige Schwestern 1150 Wien', (array)$preserved_data['buwog'])) ? 'checked' : ''; ?>>
                <label for="buwog_1" class="checkbox-label">MyTurn – Wohnungen Nähe Krankenhaus Barmherzige Schwestern
                    1150 Wien</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="buwog[]" id="buwog_2"
                    value="drygalski – Eigentumswohnungen Obere Alte Donau 1210 Wien"
                    <?php echo (isset($preserved_data['buwog']) && in_array('drygalski – Eigentumswohnungen Obere Alte Donau 1210 Wien', (array)$preserved_data['buwog'])) ? 'checked' : ''; ?>>
                <label for="buwog_2" class="checkbox-label">drygalski – Eigentumswohnungen Obere Alte Donau 1210
                    Wien</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="buwog[]" id="buwog_3"
                    value="Rundum-Service-Paket (Verwalterei, Maklerei & Handwerkerei)"
                    <?php echo (isset($preserved_data['buwog']) && in_array('Rundum-Service-Paket (Verwalterei, Maklerei & Handwerkerei)', (array)$preserved_data['buwog'])) ? 'checked' : ''; ?>>
                <label for="buwog_3" class="checkbox-label">Rundum-Service-Paket (Verwalterei, Maklerei &
                    Handwerkerei)</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">DIE SONNE 5* Hotel in Saalbach/Sbg.</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="die_sonne_hotel" id="die_sonne_hotel" value="1"
                    <?php echo isset($preserved_data['die_sonne_hotel']) ? 'checked' : ''; ?>>
                <label for="die_sonne_hotel" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Dolomitengolf Suites 5* in Lavant/Tirol</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="dolomitengolf_suites" id="dolomitengolf_suites" value="1"
                    <?php echo isset($preserved_data['dolomitengolf_suites']) ? 'checked' : ''; ?>>
                <label for="dolomitengolf_suites" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">KIBB Immobilien / Leywand – Eigentumswohnungen Nordbahnviertel 1020 Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="kibb_immobilien" id="kibb_immobilien" value="1"
                    <?php echo isset($preserved_data['kibb_immobilien']) ? 'checked' : ''; ?>>
                <label for="kibb_immobilien" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">PERICON / Bauherrenmodell Kärntner Straße Nähe LKH Graz</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="pericon" id="pericon" value="1"
                    <?php echo isset($preserved_data['pericon']) ? 'checked' : ''; ?>>
                <label for="pericon" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Pia Estate / Eduard-Klein-Gasse – Eigentumswohnung Nähe Hanusch & St. Josef
                Krankenhaus 1130 Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="pia_eduard_wohnung" id="pia_eduard_wohnung" value="1"
                    <?php echo isset($preserved_data['pia_eduard_wohnung']) ? 'checked' : ''; ?>>
                <label for="pia_eduard_wohnung" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">RE/MAX Balance / Immobilien Nähe Universitätsklinikum Krems</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="remax_balance[]" id="remax_balance_1"
                    value="Einfamilienhaus Stratzing Nähe Krems/NÖ"
                    <?php echo (isset($preserved_data['remax_balance']) && in_array('Einfamilienhaus Stratzing Nähe Krems/NÖ', (array)$preserved_data['remax_balance'])) ? 'checked' : ''; ?>>
                <label for="remax_balance_1" class="checkbox-label">Einfamilienhaus Stratzing Nähe Krems/NÖ</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="remax_balance[]" id="remax_balance_2" value="Penthouse Krems-Stein/NÖ"
                    <?php echo (isset($preserved_data['remax_balance']) && in_array('Penthouse Krems-Stein/NÖ', (array)$preserved_data['remax_balance'])) ? 'checked' : ''; ?>>
                <label for="remax_balance_2" class="checkbox-label">Penthouse Krems-Stein/NÖ</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Ruefa / Zug- und Busrundreise Marokko</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="ruefa_marokko" id="ruefa_marokko" value="1"
                    <?php echo isset($preserved_data['ruefa_marokko']) ? 'checked' : ''; ?>>
                <label for="ruefa_marokko" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Sailing-Classics / Yachtreisen auf Großseglern</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="sailing_classics[]" id="sailing_classics_1" value="Mittelmeer"
                    <?php echo (isset($preserved_data['sailing_classics']) && in_array('Mittelmeer', (array)$preserved_data['sailing_classics'])) ? 'checked' : ''; ?>>
                <label for="sailing_classics_1" class="checkbox-label">Mittelmeer</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="sailing_classics[]" id="sailing_classics_2" value="Karibik"
                    <?php echo (isset($preserved_data['sailing_classics']) && in_array('Karibik', (array)$preserved_data['sailing_classics'])) ? 'checked' : ''; ?>>
                <label for="sailing_classics_2" class="checkbox-label">Karibik</label>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="sailing_classics[]" id="sailing_classics_3" value="Atlantik"
                    <?php echo (isset($preserved_data['sailing_classics']) && in_array('Atlantik', (array)$preserved_data['sailing_classics'])) ? 'checked' : ''; ?>>
                <label for="sailing_classics_3" class="checkbox-label">Atlantik</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Seeste / Steinnmüllergasse – Eigentumswohnungen Nähe Klinik Ottakring 1160
                Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="seeste_steinmullergasse" id="seeste_steinmullergasse" value="1"
                    <?php echo isset($preserved_data['seeste_steinmullergasse']) ? 'checked' : ''; ?>>
                <label for="seeste_steinmullergasse" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">SPEISING 70 – Eigentums- & Anlegerwohnungen Nähe Krankenhaus Hietzing 1130
                Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="speising_70" id="speising_70" value="1"
                    <?php echo isset($preserved_data['speising_70']) ? 'checked' : ''; ?>>
                <label for="speising_70" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">SR Real Estate / Seesuiten & Seevillen mit privatem Seezugang Nähe
                Universitätsklinikum Wr. Neustadt in Lanzenkirchen/NÖ</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="sr_real_estate" id="sr_real_estate" value="1"
                    <?php echo isset($preserved_data['sr_real_estate']) ? 'checked' : ''; ?>>
                <label for="sr_real_estate" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Strobl Bau - Holzbau / OASIS – Wohnungen St. Leonhard Nähe LKH Graz/Stmk.</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="strobl_bau" id="strobl_bau" value="1"
                    <?php echo isset($preserved_data['strobl_bau']) ? 'checked' : ''; ?>>
                <label for="strobl_bau" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">TPA Steuerberatung / Broschüre „Das 1x1 der Immobilienbesteuerung"
                KOSTENLOS</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="tpa_steuerberatung" id="tpa_steuerberatung" value="1"
                    <?php echo isset($preserved_data['tpa_steuerberatung']) ? 'checked' : ''; ?>>
                <label for="tpa_steuerberatung" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">VALUITA / Bauherrenmodelle in Graz & Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="valuita" id="valuita" value="1"
                    <?php echo isset($preserved_data['valuita']) ? 'checked' : ''; ?>>
                <label for="valuita" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Wesiak Group / Bauherrenmodell Nähe LKH Graz</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="wesiak_group" id="wesiak_group" value="1"
                    <?php echo isset($preserved_data['wesiak_group']) ? 'checked' : ''; ?>>
                <label for="wesiak_group" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">WIEBE / Beverly Hietzing – Wohnungen Nähe Klinik Hietzing 1130 Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="wiebe" id="wiebe" value="1"
                    <?php echo isset($preserved_data['wiebe']) ? 'checked' : ''; ?>>
                <label for="wiebe" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Wiener Privatbank / Private Banking</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="wiener_privatbank" id="wiener_privatbank" value="1"
                    <?php echo isset($preserved_data['wiener_privatbank']) ? 'checked' : ''; ?>>
                <label for="wiener_privatbank" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">WINEGG Makler / THE TEMPTATION – Eigentumswohnungen Nähe AKH 1180 Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS</a>
            <div class="checkbox-group">
                <input type="checkbox" name="winegg_makler" id="winegg_makler" value="1"
                    <?php echo isset($preserved_data['winegg_makler']) ? 'checked' : ''; ?>>
                <label for="winegg_makler" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">wohninvest / 16.Artha – Bauherrenmodell Nähe Klinik Ottakring 1160 Wien</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="wohninvest" id="wohninvest" value="1"
                    <?php echo isset($preserved_data['wohninvest']) ? 'checked' : ''; ?>>
                <label for="wohninvest" class="checkbox-label">Infomaterial anfordern</label>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-heading">Meine Wunschgewinne (mehrfaches Ankreuzen möglich)</h2>

        <div class="form-group">
            <label class="form-label">1-wöchige Yachtreise auf einem Großsegler durch das Mittelmeer</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ► / Anreise/Flug muss eigenständig organisiert werden</a>
            <div class="checkbox-group">
                <input type="checkbox" name="yachtreise" id="yachtreise" value="1"
                    <?php echo isset($preserved_data['yachtreise']) ? 'checked' : ''; ?>>
                <label for="yachtreise" class="checkbox-label">für 2 Personen in einer Deluxe Kabine inkl.
                    Vollpension</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">1 Traumurlaub im 5* Hotel DIE SONNE in Saalbach/Sbg.</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ►</a>
            <div class="checkbox-group">
                <input type="checkbox" name="traumurlaub" id="traumurlaub" value="1"
                    <?php echo isset($preserved_data['traumurlaub']) ? 'checked' : ''; ?>>
                <label for="traumurlaub" class="checkbox-label">3 Nächte für 2 Personen inkl. SUPER SONNE
                    ALL-INCLUSIVE-Kulinarik</label>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">2 Kinogutscheine für den Film „Du & Ich und alle reden mit"</label>
            <a href="#" class="form-info">➔MEHR INFOS + VIDEO ▶︎ / Verlosung an die ersten Einsender</a>
            <div class="checkbox-group">
                <input type="checkbox" name="kinogutscheine" id="kinogutscheine" value="1"
                    <?php echo isset($preserved_data['kinogutscheine']) ? 'checked' : ''; ?>>
                <label for="kinogutscheine" class="checkbox-label">ab 20.11.2025 österreichweit einlösbar</label>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-heading">Bitte füllen Sie nachstehende Felder aus und übermitteln uns die entsprechenden Daten.
        </h2>

        <div class="form-group personal-info-group">
            <label for="anrede" class="form-label">Anrede <span class="required">*</span></label>
            <div class="select-group">
                <select name="anrede" id="anrede" class="personal-info-field" required>
                    <option value="">Bitte wählen Sie</option>
                    <option value="Frau" <?php echo ($preserved_data['anrede'] ?? '') == 'Frau' ? 'selected' : ''; ?>>
                        Frau</option>
                    <option value="Herr" <?php echo ($preserved_data['anrede'] ?? '') == 'Herr' ? 'selected' : ''; ?>>
                        Herr</option>
                </select>
            </div>
            <div class="inline-error" id="anrede-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="titel" class="form-label">Titel</label>
            <input type="text" name="titel" id="titel" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['titel'] ?? ''); ?>">
            <div class="inline-error" id="titel-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="vorname" class="form-label">Vorname <span class="required">*</span></label>
            <input type="text" name="vorname" id="vorname" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['vorname'] ?? ''); ?>" required>
            <div class="inline-error" id="vorname-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="nachname" class="form-label">Nachname <span class="required">*</span></label>
            <input type="text" name="nachname" id="nachname" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['nachname'] ?? ''); ?>" required>
            <div class="inline-error" id="nachname-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="fachrichtung" class="form-label">Fachrichtung</label>
            <input type="text" name="fachrichtung" id="fachrichtung" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['fachrichtung'] ?? ''); ?>">
            <div class="inline-error" id="fachrichtung-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="adresse" class="form-label">Adresse <span class="required">*</span></label>
            <p class="form-para-info">Straße und Hausnummer</p>
            <input type="text" name="adresse" id="adresse" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['adresse'] ?? ''); ?>" required>
            <div class="inline-error" id="adresse-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="plz" class="form-label">PLZ <span class="required">*</span></label>
            <input type="number" name=" plz" id="plz" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['plz'] ?? ''); ?>" required pattern="[0-9]{4,5}"
                title="Bitte geben Sie eine gültige PLZ ein (4-5 Ziffern)">
            <div class="inline-error" id="plz-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="ort" class="form-label">Ort <span class="required">*</span></label>
            <input type="text" name="ort" id="ort" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['ort'] ?? ''); ?>" required>
            <div class="inline-error" id="ort-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="telefon" class="form-label">Telefon</label>
            <input type="tel" name="telefon" id="telefon" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['telefon'] ?? ''); ?>" pattern="[0-9+\-\s\(\)]{6,20}"
                title="Bitte geben Sie eine gültige Telefonnummer ein">
            <div class="inline-error" id="telefon-error"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="email" class="form-label">E-Mail <span class="required">*</span></label>
            <input type="email" name="email" id="email" class="personal-info-field email-field"
                value="<?php echo esc_attr($preserved_data['email'] ?? ''); ?>" required>
            <div class="inline-error" id="email-error"></div>
            <div class="email-check-status" id="email-check-status"></div>
        </div>

        <div class="form-group personal-info-group">
            <label for="arztnummer" class="form-label">Arztnummer**</label>
            <p class="form-para-info">Ihre Arztnummer ist nur notwendig, wenn Sie Informationen zu
                verschreibungspflichtigen Medikamenten erhalten wollen.</p>
            <input type="text" name="arztnummer" id="arztnummer" class="personal-info-field"
                value="<?php echo esc_attr($preserved_data['arztnummer'] ?? ''); ?>">
            <div class="inline-error" id="arztnummer-error"></div>
        </div>

        <div class="form-group">
            <label for="teilnahmebedingungen" class="form-label">Teilnahmebedingungen</label>
            <div class="checkbox-group consent-checkbox-group">
                <input type="checkbox" name="teilnahmebedingungen" id="teilnahmebedingungen" value="1" required
                    <?php echo isset($preserved_data['teilnahmebedingungen']) ? 'checked' : ''; ?>>
                <label for="teilnahmebedingungen" class="checkbox-label">Der Rechtsweg und eine Ablöse in bar sind
                    ausgeschlossen. Der/die Gewinner/in wird persönlich verständigt und in einer der nächsten Ausgaben
                    von ÄRZTE EXKLUSIV veröffentlicht. Es gelten die AGBs und Datenschutzbedingungen des ÄrzteVerlags,
                    abrufbar unter www.aerzteverlag.at/datenschutz und die Gewinnspielbedingungen des ÄrzteVerlags,
                    abrufbar unter www.aerzteverlag.at/gewinnspielbedingungen. Entsprechend der EU-DSGVO erkläre ich
                    gegenüber dem ÄrzteVerlag meine ausdrückliche Zustimmung, dass meine persönlichen Daten (Name,
                    Adresse, Telefonnummer, E-Mailadresse) zum Zweck der Zusendung von Informationsmaterial und der
                    Statistik verarbeitet werden. Zu diesen Zwecken ist der ÄrzteVerlag ermächtigt, diese Daten auch an
                    einen Auftragsdatenverarbeiter zu übermitteln. Mir ist bekannt, dass ich diese Einwilligung
                    jederzeit durch Übersendung eines Schreibens an die ÄrzteVerlag GmbH, 1090 Wien, Schlagergasse 11,
                    +43 (1) 9611000, office@aerzteverlag.at, widerrufen kann.</label>
            </div>
            <div class="inline-error" id="teilnahmebedingungen-error"></div>
        </div>
    </div>

    <button type="submit" name="aegf_submit" value="1" class="submit-button" id="aegf-submit-button">
        Absenden
    </button>

</form>
<?php
    return ob_get_clean();
}

/**
 * -------------------------------------------------
 * HELPER FUNCTION: GET PRESERVED FORM DATA
 * -------------------------------------------------
 */
function aegf_get_preserved_data() {
    $preserved_data = array();
    
    // Check if we have preserved data in transient
    if (isset($_GET['form_error']) && $_GET['form_error'] == '1') {
        $preserved_data = get_transient('aegf_preserved_data');
        if ($preserved_data) {
            delete_transient('aegf_preserved_data');
        }
    }
    
    return $preserved_data;
}

/**
 * -------------------------------------------------
 * FORM SUBMISSION HANDLER - SIMPLIFIED VERSION
 * -------------------------------------------------
 */
add_action('admin_post_aegf_form_submit', 'aegf_handle_submission');
add_action('admin_post_nopriv_aegf_form_submit', 'aegf_handle_submission');
function aegf_handle_submission() {
    
    // Debug log - check if we're reaching this point
    if (WP_DEBUG_LOG) {
        error_log('Custom Form: Form submission handler called');
        error_log('Custom Form: POST keys: ' . print_r(array_keys($_POST), true));
    }
    
    // Verify nonce
    if (!isset($_POST['aegf_nonce']) || !wp_verify_nonce($_POST['aegf_nonce'], 'aegf_submit')) {
        if (WP_DEBUG_LOG) {
            error_log('Custom Form: Nonce verification failed');
        }
        wp_die('Security check failed');
    }

    global $wpdb;

    // Validate required fields
    $errors = array();
    
    // Check required fields
    $required_fields = array(
        'anrede' => 'Anrede',
        'vorname' => 'Vorname',
        'nachname' => 'Nachname',
        'adresse' => 'Adresse',
        'plz' => 'PLZ',
        'ort' => 'Ort',
        'email' => 'E-Mail'
    );
    
    foreach ($required_fields as $field => $label) {
        if (empty($_POST[$field])) {
            $errors[$field] = $label . ' ist erforderlich.';
        }
    }
    
    // Validate email format
    if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';
    }
    
    // Check terms acceptance
    if (!isset($_POST['teilnahmebedingungen']) || $_POST['teilnahmebedingungen'] != '1') {
        $errors['teilnahmebedingungen'] = 'Bitte akzeptieren Sie die Teilnahmebedingungen.';
    }
    
    // If there are validation errors
    if (!empty($errors)) {
        if (WP_DEBUG_LOG) {
            error_log('Custom Form: Validation errors: ' . print_r($errors, true));
        }
        
        // Store errors and form data in session
        set_transient('aegf_validation_errors', $errors, 300);
        set_transient('aegf_preserved_data', $_POST, 300);
        
        wp_redirect(add_query_arg('form_error', '1', wp_get_referer()));
        exit;
    }
    
    $email = sanitize_email($_POST['email']);
    
    // Check if email already exists
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM " . AEGF_TABLE . " WHERE email = %s",
        $email
    ));
    
    if ($exists > 0) {
        $errors['email'] = 'Diese E-Mail-Adresse wurde bereits verwendet.';
        set_transient('aegf_validation_errors', $errors, 300);
        set_transient('aegf_preserved_data', $_POST, 300);
        wp_redirect(add_query_arg('form_error', '1', wp_get_referer()));
        exit;
    }

    $marihart_kretzschmar = '';
    $bauwerk_immobilien = '';
    $buwog = '';
    $remax_balance = '';
    $sailing_classics = '';

    if (!empty($_POST['marihart_kretzschmar']) && is_array($_POST['marihart_kretzschmar'])) {
        $clean_values = array_map('sanitize_text_field', $_POST['marihart_kretzschmar']);
        $marihart_kretzschmar = implode(',', $clean_values);
    }
    if (!empty($_POST['bauwerk_immobilien']) && is_array($_POST['bauwerk_immobilien'])) {
        $clean_values = array_map('sanitize_text_field', $_POST['bauwerk_immobilien']);
        $bauwerk_immobilien = implode(',', $clean_values);
    }
    if (!empty($_POST['buwog']) && is_array($_POST['buwog'])) {
        $clean_values = array_map('sanitize_text_field', $_POST['buwog']);
        $buwog = implode(',', $clean_values);
    }
    if (!empty($_POST['remax_balance']) && is_array($_POST['remax_balance'])) {
        $clean_values = array_map('sanitize_text_field', $_POST['remax_balance']);
        $remax_balance = implode(',', $clean_values);
    }
    if (!empty($_POST['sailing_classics']) && is_array($_POST['sailing_classics'])) {
        $clean_values = array_map('sanitize_text_field', $_POST['sailing_classics']);
        $sailing_classics = implode(',', $clean_values);
    }
    
    // Prepare data for insertion
    $form_data = array(
        'anrede' => sanitize_text_field($_POST['anrede'] ?? ''),
        'titel' => sanitize_text_field($_POST['titel'] ?? ''),
        'vorname' => sanitize_text_field($_POST['vorname'] ?? ''),
        'nachname' => sanitize_text_field($_POST['nachname'] ?? ''),
        'fachrichtung' => sanitize_text_field($_POST['fachrichtung'] ?? ''),
        'adresse' => sanitize_text_field($_POST['adresse'] ?? ''),
        'plz' => sanitize_text_field($_POST['plz'] ?? ''),
        'ort' => sanitize_text_field($_POST['ort'] ?? ''),
        'telefon' => sanitize_text_field($_POST['telefon'] ?? ''),
        'email' => $email,
        'arztnummer' => sanitize_text_field($_POST['arztnummer'] ?? ''),
        'teilnahmebedingungen' => 1,
        'marihart_kretzschmar' => $marihart_kretzschmar,
        'bauwerk_immobilien' => $bauwerk_immobilien,
        'buwog' => $buwog,
        'remax_balance' => $remax_balance,
        'sailing_classics' => $sailing_classics,
    );
    
    // Add all checkbox fields (set to 0 if not checked, 1 if checked)
    $checkbox_fields = array(
        'bank_austria', 'miele_expertline',
        'neuroth_hoerloesungen', 'aerztekammer_gewinnfreibetrag', 'raiffeisen_finanzloesungen',
        'sfa_steuerberatung', 'altamira_gesundheitspraxis', 'pia_eduard_ordination', 'seeste_praxisflaechen',
        'audi_q3_neu', 'bk_immo_vorsorge',
        'bmw_x5','die_sonne_hotel',
        'dolomitengolf_suites', 'kibb_immobilien', 'pericon', 'pia_eduard_wohnung',
        'ruefa_marokko', 'seeste_steinmullergasse', 'speising_70',
        'sr_real_estate', 'strobl_bau', 'tpa_steuerberatung', 'valuita', 'wesiak_group',
        'wiebe', 'wiener_privatbank', 'winegg_makler', 'wohninvest', 'yachtreise',
        'traumurlaub', 'kinogutscheine'
    );
    
    foreach ($checkbox_fields as $field) {
        $form_data[$field] = isset($_POST[$field]) && $_POST[$field] == '1' ? 1 : 0;
    }
    
    if (WP_DEBUG_LOG) {
        error_log('Custom Form: Data prepared for insertion: ' . print_r($form_data, true));
    }
    
    // Insert into database
    $result = $wpdb->insert(AEGF_TABLE, $form_data);
    
    if (WP_DEBUG_LOG) {
        error_log('Custom Form: Database insert result: ' . ($result ? 'Success' : 'Failed'));
        if (!$result) {
            error_log('Custom Form: Database error: ' . $wpdb->last_error);
        }
    }
    
    if ($result) {
        // Clear any stored errors/data
        delete_transient('aegf_validation_errors');
        delete_transient('aegf_preserved_data');
        
        wp_redirect(add_query_arg('success', '1', wp_get_referer()));
    } else {
        // Database error
        set_transient('aegf_preserved_data', $_POST, 300);
        wp_redirect(add_query_arg(array('form_error' => '1', 'db_error' => '1'), wp_get_referer()));
    }
    exit;
}

/**
 * -------------------------------------------------
 * DISPLAY INLINE ERRORS IN FORM
 * -------------------------------------------------
 */
add_action('wp_footer', 'aegf_display_inline_errors');
function aegf_display_inline_errors() {
    $errors = get_transient('aegf_validation_errors');
    if (!$errors || !is_array($errors)) {
        return;
    }
    
    // Clear errors after displaying
    delete_transient('aegf_validation_errors');
    ?>
<script type="text/javascript">
jQuery(document).ready(function($) {
    <?php foreach ($errors as $field => $message): ?>
    var field = $('#<?php echo esc_js($field); ?>');
    if (field.length) {
        field.addClass('error-field');
        var errorDiv = $('#<?php echo esc_js($field); ?>-error');
        if (errorDiv.length) {
            errorDiv.html('<?php echo esc_js($message); ?>').show();
        }
    }
    <?php endforeach; ?>

    // Scroll to first error
    var firstError = $('.error-field').first();
    if (firstError.length) {
        $('html, body').animate({
            scrollTop: firstError.offset().top - 100
        }, 500);
    }
});
</script>
<?php
}

/**
 * -------------------------------------------------
 * ADMIN MENU
 * -------------------------------------------------
 */
add_action('admin_menu', 'aegf_add_admin_menu');
function aegf_add_admin_menu() {
    add_menu_page(
        'Gewinnspiel Daten',
        'Gewinnspiel',
        'manage_options',
        'aegf-admin',
        'aegf_admin_page',
        'dashicons-forms',
        30
    );
}

/**
 * -------------------------------------------------
 * ADMIN PAGE CONTENT
 * -------------------------------------------------
 */
function aegf_admin_page() {
    global $wpdb;

    // Handle data reset
    if (isset($_POST['reset_table']) && check_admin_referer('aegf_reset', 'aegf_reset_nonce')) {
        $wpdb->query("TRUNCATE TABLE " . AEGF_TABLE);
        echo '<div class="updated"><p>Alle Daten wurden erfolgreich gelöscht.</p></div>';
    }

    // Get all data
    $data = $wpdb->get_results("SELECT * FROM " . AEGF_TABLE . " ORDER BY created_at DESC", ARRAY_A);
    
    // Define column display names
    $column_names = [
        'created_at' => 'Eingereicht am',
        'anrede' => 'Anrede',
        'titel' => 'Titel',
        'vorname' => 'Vorname',
        'nachname' => 'Nachname',
        'fachrichtung' => 'Fachrichtung',
        'adresse' => 'Adresse',
        'plz' => 'PLZ',
        'ort' => 'Ort',
        'telefon' => 'Telefon',
        'email' => 'E-Mail',
        'arztnummer' => 'Arztnummer',

        // Single checkboxes
        'bank_austria' => 'Bank Austria',
        'miele_expertline' => 'Miele ExpertLine',
        'neuroth_hoerloesungen' => 'Neuroth Hörlösungen',
        'aerztekammer_gewinnfreibetrag' => 'Ärztekammer Gewinnfreibetrag',
        'raiffeisen_finanzloesungen' => 'Raiffeisen Finanzlösungen',
        'sfa_steuerberatung' => 'SFÄ Steuerberatung',

        // Grouped selections
        'marihart_kretzschmar' => 'Marihart-Kretzschmar',
        'bauwerk_immobilien' => 'Bauwerk Immobilien',
        'buwog' => 'BUWOG',
        'remax_balance' => 'RE/MAX Balance',
        'sailing_classics' => 'Sailing Classics',

        // Others
        'altamira_gesundheitspraxis' => 'Altamira Gesundheitspraxis',
        'pia_eduard_ordination' => 'Pia Estate Ordination',
        'seeste_praxisflaechen' => 'Seeste Praxisflächen',
        'audi_q3_neu' => 'Audi Q3',
        'bk_immo_vorsorge' => 'BK Immo Vorsorge',
        'bmw_x5' => 'BMW X5',
        'die_sonne_hotel' => 'Die Sonne Hotel',
        'dolomitengolf_suites' => 'Dolomitengolf Suites',
        'kibb_immobilien' => 'KIBB Immobilien',
        'pericon' => 'Pericon',
        'pia_eduard_wohnung' => 'Pia Estate Wohnung',
        'ruefa_marokko' => 'Ruefa Marokko',
        'seeste_steinmullergasse' => 'Seeste Steinnmüllergasse',
        'speising_70' => 'Speising 70',
        'sr_real_estate' => 'SR Real Estate',
        'strobl_bau' => 'Strobl Bau',
        'tpa_steuerberatung' => 'TPA Steuerberatung',
        'valuita' => 'Valuita',
        'wesiak_group' => 'Wesiak Group',
        'wiebe' => 'Wiebe',
        'wiener_privatbank' => 'Wiener Privatbank',
        'winegg_makler' => 'WINEGG Makler',
        'wohninvest' => 'Wohninvest',

        // Gewinnspiel
        'yachtreise' => 'Yachtreise',
        'traumurlaub' => 'Traumurlaub',
        'kinogutscheine' => 'Kinogutscheine',

        'teilnahmebedingungen' => 'Teilnahmebedingungen'
    ];
    ?>
<div class="wrap">
    <h1>Gewinnspiel Einsendungen</h1>

    <div class="aegf-admin-container">
        <!-- Export Form -->
        <div class="aegf-admin-box">
            <h3>CSV Export</h3>
            <form method="get" action="">
                <input type="hidden" name="page" value="aegf-admin">
                <input type="hidden" name="export_csv" value="1">

                <div class="aegf-form-row">
                    <label for="from">Von:</label>
                    <input type="date" name="from" id="from" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>"
                        required>
                </div>

                <div class="aegf-form-row">
                    <label for="to">Bis:</label>
                    <input type="date" name="to" id="to" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <button type="submit" class="button button-primary">CSV Exportieren</button>
            </form>
        </div>

        <!-- Reset Form -->
        <div class="aegf-admin-box">
            <h3>Datenverwaltung</h3>
            <form method="post"
                onsubmit="return confirm('Wirklich ALLE Daten löschen? Diese Aktion kann nicht rückgängig gemacht werden.');">
                <?php wp_nonce_field('aegf_reset', 'aegf_reset_nonce'); ?>
                <p>Gespeicherte Einträge: <strong><?php echo count($data); ?></strong></p>
                <button type="submit" name="reset_table" class="button button-secondary">Alle Daten löschen</button>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="aegf-data-table-container">
        <?php if (empty($data)): ?>
        <p>Keine Einträge gefunden.</p>
        <?php else: ?>
        <div class="aegf-table-wrapper">
            <table class="wp-list-table widefat striped aegf-admin-table">
                <thead>
                    <tr>
                        <?php foreach ($column_names as $key => $label): ?>
                        <th><?php echo esc_html($label); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $row): ?>
                    <tr>
                        <?php foreach ($column_names as $key => $label): ?>

                        <?php
                $value = $row[$key] ?? '';

                // Boolean (TINYINT) columns
                $boolean_columns = [
                    'bank_austria','miele_expertline','neuroth_hoerloesungen',
                    'aerztekammer_gewinnfreibetrag','raiffeisen_finanzloesungen',
                    'sfa_steuerberatung','altamira_gesundheitspraxis',
                    'pia_eduard_ordination','seeste_praxisflaechen','audi_q3_neu',
                    'bk_immo_vorsorge','bmw_x5','die_sonne_hotel','dolomitengolf_suites',
                    'kibb_immobilien','pericon','pia_eduard_wohnung','ruefa_marokko',
                    'seeste_steinmullergasse','speising_70','sr_real_estate','strobl_bau',
                    'tpa_steuerberatung','valuita','wesiak_group','wiebe',
                    'wiener_privatbank','winegg_makler','wohninvest',
                    'yachtreise','traumurlaub','kinogutscheine','teilnahmebedingungen'
                ];

                // Grouped (comma-separated) columns
                $grouped_columns = [
                    'marihart_kretzschmar',
                    'bauwerk_immobilien',
                    'buwog',
                    'remax_balance',
                    'sailing_classics'
                ];
                ?>

                        <?php
                // 1) Boolean
                if (in_array($key, $boolean_columns, true)) {
                    echo '<td>' . ($value === '1' ? 'Ja' : 'Nein') . '</td>';

                // 2) Date
                } elseif ($key === 'created_at') {
                    echo '<td>' . esc_html(date('d.m.Y H:i', strtotime($value))) . '</td>';

                // 3) Grouped multi-select values
                } elseif (in_array($key, $grouped_columns, true)) {

                    if (!empty($value)) {
                        $items = array_map('trim', explode(',', $value));
                        echo '<td>' . esc_html(implode(', ', $items)) . '</td>';
                    } else {
                        echo '<td><em>k. A.</em></td>';
                    }

                // 4) Normal text
                } else {
                    echo '<td>' . esc_html($value) . '</td>';
                }
                ?>

                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.aegf-admin-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.aegf-admin-box {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
}

.aegf-admin-box h3 {
    margin-top: 0;
}

.aegf-form-row {
    margin-bottom: 15px;
}

.aegf-form-row label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
}

.aegf-data-table-container {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
}

.aegf-data-table-container table {
    margin-top: 10px;
}

.aegf-table-wrapper {
    overflow-x: auto;
    max-width: 100%;
}

/* IMPORTANT: allow natural column sizing */
.aegf-admin-table {
    table-layout: auto !important;
    width: max-content;
    min-width: 100%;
    border-collapse: collapse;
}

/* Header */
.aegf-admin-table th {
    background: #f6f7f7;
    font-weight: 600;
    white-space: nowrap;
    padding: 8px 10px;
    border-bottom: 1px solid #ccd0d4;
}

/* Cells */
.aegf-admin-table td {
    padding: 8px 10px;
    vertical-align: top;

    /* THIS IS THE KEY FIX */
    white-space: normal;
    word-break: break-word;
    overflow-wrap: anywhere;

    max-width: 320px;
}

/* Compact boolean columns */
.aegf-admin-table td:has(:contains("Ja")),
.aegf-admin-table td:has(:contains("Nein")) {
    white-space: nowrap;
    text-align: center;
    max-width: 80px;
}

/* Improve readability */
.aegf-admin-table tr:nth-child(even) {
    background-color: #fafafa;
}

.aegf-list {
    margin: 0;
    padding-left: 18px;
}

.aegf-list li {
    list-style: disc;
    margin: 0 0 4px 0;
}
</style>
<?php
}