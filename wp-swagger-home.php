<?php
/**
 * Plugin Name: WP Swagger Home (Admin Only)
 * Description: Swagger UI sur la home pour les admins (OpenAPI WordPress).
 * Version: 1.4.0
 * Author: CorbiDev
 */

defined('ABSPATH') || exit;

/**
 * 🔧 CONFIG
 * OpenAPI locale WordPress
 */
define(
    'WP_SWAGGER_SPEC_URL',
    home_url('/wp-json/cv/v1/openapi')
);

/* ---------------------------------------------------------
 * 🏠 HOME : RENDU SWAGGER (ADMIN ONLY, SANS THÈME)
 * --------------------------------------------------------- */

add_action('template_redirect', function () {

    if (
        !is_front_page() ||
        !is_user_logged_in() ||
        !current_user_can('administrator')
    ) {
        return;
    }

    status_header(200);
    nocache_headers();

    ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <?php
    wp_enqueue_style(
        'swagger-ui',
        plugins_url('assets/swagger-ui.css', __FILE__)
    );

    wp_enqueue_script(
        'swagger-ui-bundle',
        plugins_url('assets/swagger-ui-bundle.js', __FILE__),
        [],
        null,
        true
    );

    wp_enqueue_script(
        'swagger-ui-standalone',
        plugins_url('assets/swagger-ui-standalone-preset.js', __FILE__),
        ['swagger-ui-bundle'],
        null,
        true
    );

    wp_head();
    ?>
</head>

<body style="margin:0;background:#0f172a;color:#e5e7eb">

<div id="swagger-root" style="padding:1.5rem"></div>
<div id="swagger-history" style="padding:1.5rem"></div>

<?php wp_footer(); ?>

<script>
(() => {

    const history = [];

    function renderHistory() {
        const el = document.getElementById('swagger-history');
        if (!el) return;

        el.innerHTML = `
            <h2 style="margin-bottom:1rem">📊 Historique des appels API</h2>
            <table style="width:100%;border-collapse:collapse">
                <thead>
                    <tr>
                        <th align="left">Endpoint</th>
                        <th>Status</th>
                        <th>Durée (ms)</th>
                        <th>Heure</th>
                    </tr>
                </thead>
                <tbody>
                    ${history.map(h => `
                        <tr>
                            <td>${h.url}</td>
                            <td>${h.status}</td>
                            <td>${h.duration}</td>
                            <td>${h.time}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    // ⏱ Interception fetch globale
    const originalFetch = window.fetch;
    window.fetch = async (...args) => {
        const start = performance.now();
        const response = await originalFetch(...args);
        const duration = (performance.now() - start).toFixed(2);

        history.unshift({
            url: args[0],
            status: response.status,
            duration,
            time: new Date().toLocaleTimeString()
        });

        renderHistory();
        return response;
    };

    // 🚀 Swagger UI — CONFIG VERROUILLÉE
    window.ui = SwaggerUIBundle({
        url: "<?php echo esc_url(WP_SWAGGER_SPEC_URL); ?>",
        dom_id: "#swagger-root",

        // 🔒 IMPORTANT : empêche Swagger de charger autre chose
        configUrl: null,

        layout: "StandaloneLayout",
        deepLinking: true,

        presets: [
            SwaggerUIBundle.presets.apis,
            SwaggerUIStandalonePreset
        ],

        supportedSubmitMethods: ['get','post','put','delete','patch']
    });

})();
</script>

</body>
</html>
<?php
    exit;
});