<?php
include_once(get_stylesheet_directory() . '/calorie-calculator.php');
function enqueue_calorie_calculator_scripts() {
    wp_enqueue_script('jquery');
}
add_action('wp_enqueue_scripts', 'enqueue_calorie_calculator_scripts');

function restrict_meals_page_access() {
    // Check if it's the meals page
    if (is_page('وجبات')) {  // Replace 'meals' with your actual page slug
        // Check if user is logged in
        if (!is_user_logged_in()) {
            // Redirect to login page
            wp_redirect(wp_login_url(get_permalink()));
            exit;
        }
        

    }
}
add_action('template_redirect', 'restrict_meals_page_access');

function save_meal_statuses() {
    check_ajax_referer('save_meal_statuses_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $user_id = get_current_user_id();
    $meal_changes = json_decode(stripslashes($_POST['meal_changes']), true);

    if (!is_array($meal_changes)) {
        wp_send_json_error('Invalid data format');
        return;
    }

    $meal_statuses = get_user_meta($user_id, 'meal_statuses', true);
    if (!is_array($meal_statuses)) {
        $meal_statuses = array();
    }

    foreach ($meal_changes as $date => $day_changes) {
        if (!isset($meal_statuses[$date])) {
            $meal_statuses[$date] = array();
        }
        foreach ($day_changes as $meal_type => $is_completed) {
            $meal_statuses[$date][$meal_type] = $is_completed;
        }
    }

    $update_result = update_user_meta($user_id, 'meal_statuses', $meal_statuses);

    if ($update_result !== false) {
        wp_send_json_success('Meal statuses saved successfully');
    } else {
        wp_send_json_error('Failed to save meal statuses');
    }
}
add_action('wp_ajax_save_meal_statuses', 'save_meal_statuses');

function update_daily_intake() {
    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $user_id = get_current_user_id();
    $meal_data = $_POST['meal_data'];

    $today_calories = intval(get_user_meta($user_id, 'today_calories', true)) + intval($meal_data['calories']);
    $today_protein = intval(get_user_meta($user_id, 'today_protein', true)) + intval($meal_data['protein']);
    $today_carbs = intval(get_user_meta($user_id, 'today_carbs', true)) + intval($meal_data['carbs']);
    $today_fat = intval(get_user_meta($user_id, 'today_fat', true)) + intval($meal_data['fat']);

    update_user_meta($user_id, 'today_calories', $today_calories);
    update_user_meta($user_id, 'today_protein', $today_protein);
    update_user_meta($user_id, 'today_carbs', $today_carbs);
    update_user_meta($user_id, 'today_fat', $today_fat);

    $calorie_target = intval(get_user_meta($user_id, 'calculated_calories', true));
    $protein_target = intval(get_user_meta($user_id, 'calculated_protein', true));
    $carbs_target = intval(get_user_meta($user_id, 'calculated_carbs', true));
    $fat_target = intval(get_user_meta($user_id, 'calculated_fat', true));

    $response = array(
        'calories' => $today_calories,
        'protein' => $today_protein,
        'carbs' => $today_carbs,
        'fat' => $today_fat,
        'calorie_target' => $calorie_target,
        'protein_target' => $protein_target,
        'carbs_target' => $carbs_target,
        'fat_target' => $fat_target,
        'calorie_percentage' => ($today_calories / $calorie_target) * 100,
        'protein_percentage' => ($today_protein / $protein_target) * 100,
        'carbs_percentage' => ($today_carbs / $carbs_target) * 100,
        'fat_percentage' => ($today_fat / $fat_target) * 100,
        'goals_met' => ($today_calories >= $calorie_target && 
                        $today_protein >= $protein_target && 
                        $today_carbs >= $carbs_target && 
                        $today_fat >= $fat_target)
    );

    wp_send_json_success($response);
}
add_action('wp_ajax_update_daily_intake', 'update_daily_intake');

// Search meals
function search_meals() {
    global $wpdb;
    $term = '%' . $wpdb->esc_like($_REQUEST['term']) . '%';
    $query = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}meals WHERE name LIKE %s LIMIT 10", $term);
    $results = $wpdb->get_results($query);
    
    $response = array();
    foreach ($results as $result) {
        $response[] = array(
            'label' => $result->name,
            'value' => $result->name,
            'calories' => $result->calories,
            'protein' => $result->protein,
            'carbs' => $result->carbs,
            'fat' => $result->fat
        );
    }
    
    wp_send_json($response);
}
add_action('wp_ajax_search_meals', 'search_meals');

// Get suggested meals (continued)
function get_suggested_meals() {
    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $user_id = get_current_user_id();
    $calorie_target = intval(get_user_meta($user_id, 'calculated_calories', true));
    $protein_target = intval(get_user_meta($user_id, 'calculated_protein', true));
    $carbs_target = intval(get_user_meta($user_id, 'calculated_carbs', true));
    $fat_target = intval(get_user_meta($user_id, 'calculated_fat', true));

    $today_calories = intval(get_user_meta($user_id, 'today_calories', true));
    $today_protein = intval(get_user_meta($user_id, 'today_protein', true));
    $today_carbs = intval(get_user_meta($user_id, 'today_carbs', true));
    $today_fat = intval(get_user_meta($user_id, 'today_fat', true));

    $remaining_calories = $calorie_target - $today_calories;
    $remaining_protein = $protein_target - $today_protein;
    $remaining_carbs = $carbs_target - $today_carbs;
    $remaining_fat = $fat_target - $today_fat;

    global $wpdb;
    $query = $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}meals 
        WHERE calories <= %d 
        AND protein <= %d 
        AND carbs <= %d 
        AND fat <= %d 
        ORDER BY RAND() 
        LIMIT 5",
        $remaining_calories,
        $remaining_protein,
        $remaining_carbs,
        $remaining_fat
    );
    $suggested_meals = $wpdb->get_results($query);

    wp_send_json_success($suggested_meals);
}
add_action('wp_ajax_get_suggested_meals', 'get_suggested_meals');

// Create meals table if it doesn't exist
function create_meals_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'meals';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        calories int(11) NOT NULL,
        protein int(11) NOT NULL,
        carbs int(11) NOT NULL,
        fat int(11) NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'create_meals_table');

// Add some sample meals to the database
function add_sample_meals() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'meals';

    $sample_meals = array(
        array('name' => 'Grilled Chicken Breast', 'calories' => 165, 'protein' => 31, 'carbs' => 0, 'fat' => 3),
        array('name' => 'Salmon Fillet', 'calories' => 206, 'protein' => 22, 'carbs' => 0, 'fat' => 13),
        array('name' => 'Brown Rice (1 cup cooked)', 'calories' => 216, 'protein' => 5, 'carbs' => 45, 'fat' => 2),
        array('name' => 'Broccoli (1 cup)', 'calories' => 31, 'protein' => 2, 'carbs' => 6, 'fat' => 0),
        array('name' => 'Greek Yogurt (1 cup)', 'calories' => 130, 'protein' => 22, 'carbs' => 8, 'fat' => 0),
    );

    foreach ($sample_meals as $meal) {
        $wpdb->insert($table_name, $meal);
    }
}
register_activation_hook(__FILE__, 'add_sample_meals');

// Schedule reset daily intake
function schedule_reset_daily_intake() {
    if (!wp_next_scheduled('reset_daily_intake_event')) {
        wp_schedule_event(strtotime('today midnight'), 'daily', 'reset_daily_intake_event');
    }
}
add_action('wp', 'schedule_reset_daily_intake');

// Reset daily intake function
function reset_daily_intake() {
    $users = get_users(array('fields' => 'ID'));
    foreach ($users as $user_id) {
        update_user_meta($user_id, 'today_calories', 0);
        update_user_meta($user_id, 'today_protein', 0);
        update_user_meta($user_id, 'today_carbs', 0);
        update_user_meta($user_id, 'today_fat', 0);
    }
}
add_action('reset_daily_intake_event', 'reset_daily_intake');

// Optionally, add this function to clear the scheduled event when the theme is deactivated
function clear_scheduled_reset() {
    wp_clear_scheduled_hook('reset_daily_intake_event');
}
add_action('switch_theme', 'clear_scheduled_reset');

// Add custom user meta when a subscription product is purchased
function add_subscription_meta($order_id) {
    // Log the function call
    error_log('add_subscription_meta called with order_id: ' . $order_id);

    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
        error_log('WooCommerce is not active');
        return;
    }

    // Check if wc_get_order function exists
    if (!function_exists('wc_get_order')) {
        error_log('wc_get_order function does not exist');
        return;
    }

    // Get the order
    $order = wc_get_order($order_id);

    // Check if order is valid
    if (!$order || !is_a($order, 'WC_Order')) {
        error_log('Invalid order object for order_id: ' . $order_id);
        return;
    }

    // Get user ID
    $user_id = $order->get_user_id();

    // Check if user ID is valid
    if (!$user_id) {
        error_log('Invalid user ID for order: ' . $order_id);
        return;
    }

    // Check if the order contains our subscription product
    // Your subscription product ID is 1777
    if ($order->has_product(1777)) {
        // Set subscription expiry to 30 days from now
        $expiry_date = date('Y-m-d H:i:s', strtotime('+30 days'));
        update_user_meta($user_id, 'subscription_status', 'active');
        update_user_meta($user_id, 'subscription_expiry', $expiry_date);
        error_log('Subscription added for user: ' . $user_id);
    } else {
        error_log('Order does not contain subscription product. Order ID: ' . $order_id);
    }
}

// Only add the action if WooCommerce is active
if (class_exists('WooCommerce')) {
    add_action('woocommerce_payment_complete', 'add_subscription_meta');
}

// Function to check if a user has an active subscription
function check_user_subscription($user_id) {
    $status = get_user_meta($user_id, 'subscription_status', true);
    $expiry = get_user_meta($user_id, 'subscription_expiry', true);

    if ($status === 'active' && strtotime($expiry) > current_time('timestamp')) {
        return true;
    }

    // If subscription has expired, update status
    if ($status === 'active' && strtotime($expiry) <= current_time('timestamp')) {
        update_user_meta($user_id, 'subscription_status', 'expired');
    }

    return false;
}

// Schedule daily check for expired subscriptions
function schedule_subscription_check() {
    if (!wp_next_scheduled('check_expired_subscriptions')) {
        wp_schedule_event(time(), 'daily', 'check_expired_subscriptions');
    }
}
add_action('wp', 'schedule_subscription_check');

// Update expired subscriptions
function update_expired_subscriptions() {
    $users = get_users(array('meta_key' => 'subscription_status', 'meta_value' => 'active'));
    foreach ($users as $user) {
        check_user_subscription($user->ID);
    }
}
add_action('check_expired_subscriptions', 'update_expired_subscriptions');

// Display subscription info in WooCommerce account dashboard
function display_subscription_info() {
    $user_id = get_current_user_id();
    $status = get_user_meta($user_id, 'subscription_status', true);
    $expiry = get_user_meta($user_id, 'subscription_expiry', true);

    if ($status === 'active') {
        echo '<h3>Your Subscription</h3>';
        echo '<p>Status: Active</p>';
        echo '<p>Expires: ' . date('F j, Y', strtotime($expiry)) . '</p>';
    } else {
        echo '<h3>Your Subscription</h3>';
        echo '<p>You don\'t have an active subscription.</p>';
        echo '<p><a href="' . get_permalink(wc_get_page_id('shop')) . '">Subscribe now</a></p>';
    }
}
add_action('woocommerce_account_dashboard', 'display_subscription_info');

// Add meal to database
function add_meal_to_database() {
    if (!is_user_logged_in() || !current_user_can('edit_posts')) {
        wp_send_json_error('Unauthorized');
        return;
    }

    $meal_data = $_POST['meal_data'];
    global $wpdb;
    $table_name = $wpdb->prefix . 'meals';

    $result = $wpdb->insert(
        $table_name,
        array(
            'name' => sanitize_text_field($meal_data['name']),
            'calories' => intval($meal_data['calories']),
            'protein' => intval($meal_data['protein']),
            'carbs' => intval($meal_data['carbs']),
            'fat' => intval($meal_data['fat']),
        )
    );

    if ($result) {
        wp_send_json_success('Meal added successfully');
    } else {
        wp_send_json_error('Failed to add meal');
    }
}
add_action('wp_ajax_add_meal_to_database', 'add_meal_to_database');

function create_progress_tracking_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'progress_tracking';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        date date NOT NULL,
        type varchar(20) NOT NULL,
        description varchar(255) NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'create_progress_tracking_table');

// Function to add progress
function add_progress($user_id, $date, $type, $description) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'progress_tracking';
    
    return $wpdb->insert(
        $table_name,
        array(
            'user_id' => $user_id,
            'date' => $date,
            'type' => $type,
            'description' => $description
        )
    );
}

// Function to get user progress
function get_user_progress($user_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'progress_tracking';
    
    $query = $wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d ORDER BY date DESC",
        $user_id
    );
    
    return $wpdb->get_results($query);
}

function create_recipe_post_type() {
    register_post_type('recipe',
        array(
            'labels' => array(
                'name' => __('Recipes'),
                'singular_name' => __('Recipe')
            ),
            'public' => true,
            'has_archive' => true,
            'supports' => array('title', 'editor', 'thumbnail'),
            'menu_icon' => 'dashicons-food'
        )
    );
}
add_action('init', 'create_recipe_post_type');

function add_recipe_meta_boxes() {
    add_meta_box('recipe_details', 'Recipe Details', 'recipe_details_callback', 'recipe', 'normal', 'default');
}
add_action('add_meta_boxes', 'add_recipe_meta_boxes');

function recipe_details_callback($post) {
    wp_nonce_field(basename(__FILE__), 'recipe_details_nonce');
    $calories = get_post_meta($post->ID, 'calories', true);
    $protein = get_post_meta($post->ID, 'protein', true);
    $carbs = get_post_meta($post->ID, 'carbs', true);
    $fat = get_post_meta($post->ID, 'fat', true);
    ?>
    <p>
        <label for="calories">Calories:</label>
        <input type="number" name="calories" value="<?php echo esc_attr($calories); ?>">
    </p>
    <p>
        <label for="protein">Protein (g):</label>
        <input type="number" name="protein" value="<?php echo esc_attr($protein); ?>">
    </p>
    <p>
        <label for="carbs">Carbs (g):</label>
        <input type="number" name="carbs" value="<?php echo esc_attr($carbs); ?>">
    </p>
    <p>
        <label for="fat">Fat (g):</label>
        <input type="number" name="fat" value="<?php echo esc_attr($fat); ?>">
    </p>
    <?php
}

function save_recipe_details($post_id) {
    if (!isset($_POST['recipe_details_nonce']) || !wp_verify_nonce($_POST['recipe_details_nonce'], basename(__FILE__))) {
        return $post_id;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return $post_id;
    }
    if ('recipe' != $_POST['post_type']) {
        return $post_id;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return $post_id;
    }

    $fields = array('calories', 'protein', 'carbs', 'fat');
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
        }
    }
}
add_action('save_post', 'save_recipe_details');

function load_recipes() {
    $args = array(
        'post_type' => 'recipe',
        'posts_per_page' => -1
    );
    $recipes = get_posts($args);
    
    $output = '';
    foreach ($recipes as $recipe) {
        $calories = get_post_meta($recipe->ID, 'calories', true);
        $output .= '<div class="recipe-item" data-recipe-id="' . $recipe->ID . '">';
        $output .= $recipe->post_title . ' - ' . $calories . ' cal';
        $output .= '</div>';
    }
    
    wp_send_json_success($output);
}
add_action('wp_ajax_load_recipes', 'load_recipes');

function add_recipe_to_meal() {
    $recipe_id = intval($_POST['recipe_id']);
    $meal_type = sanitize_text_field($_POST['meal_type']);
    
    $recipe = get_post($recipe_id);
    $calories = get_post_meta($recipe_id, 'calories', true);
    $protein = get_post_meta($recipe_id, 'protein', true);
    $carbs = get_post_meta($recipe_id, 'carbs', true);
    $fat = get_post_meta($recipe_id, 'fat', true);
    
    $response_data = array(
        'name' => $recipe->post_title,
        'calories' => $calories,
        'protein' => $protein,
        'carbs' => $carbs,
        'fat' => $fat
    );
    
    wp_send_json_success($response_data);
}
add_action('wp_ajax_add_recipe_to_meal', 'add_recipe_to_meal');

function search_recipes() {
    $term = sanitize_text_field($_POST['term']);
    $args = array(
        'post_type' => 'recipe',
        'posts_per_page' => -1,
        's' => $term
    );
    $recipes = get_posts($args);
    
    $output = '';
    foreach ($recipes as $recipe) {
        $calories = get_post_meta($recipe->ID, 'calories', true);
        $output .= '<div class="recipe-item" data-recipe-id="' . $recipe->ID . '">';
        $output .= $recipe->post_title . ' - ' . $calories . ' cal';
        $output .= '</div>';
    }
    
    wp_send_json_success($output);
}
add_action('wp_ajax_search_recipes', 'search_recipes');

function save_meal_plan() {
    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $user_id = get_current_user_id();
    $meal_plan = $_POST['meal_plan'];
    $date = sanitize_text_field($_POST['date']);

    $user_meal_plans = get_user_meta($user_id, 'user_meal_plans', true);
    if (!is_array($user_meal_plans)) {
        $user_meal_plans = array();
    }

    $user_meal_plans[$date] = $meal_plan;

    $update_result = update_user_meta($user_id, 'user_meal_plans', $user_meal_plans);

    if ($update_result !== false) {
        wp_send_json_success('Meal plan saved successfully');
    } else {
        wp_send_json_error('Failed to save meal plan');
    }
}
add_action('wp_ajax_save_meal_plan', 'save_meal_plan');

function add_recipe_to_plan() {
    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $user_id = get_current_user_id();
    $recipe_id = intval($_POST['recipe_id']);
    $category = sanitize_text_field($_POST['category']);

    $meal_plan = get_user_meta($user_id, 'meal_plan', true);
    if (!is_array($meal_plan)) {
        $meal_plan = array();
    }

    if (!isset($meal_plan[$category])) {
        $meal_plan[$category] = array();
    }

    $meal_plan[$category][] = $recipe_id;

    $calories = intval(get_post_meta($recipe_id, 'calories', true));
    $protein = intval(get_post_meta($recipe_id, 'protein', true));
    $carbs = intval(get_post_meta($recipe_id, 'carbs', true));
    $fat = intval(get_post_meta($recipe_id, 'fat', true));

    // Update today's intake
    update_user_meta($user_id, 'today_calories', intval(get_user_meta($user_id, 'today_calories', true)) + $calories);
    update_user_meta($user_id, 'today_protein', intval(get_user_meta($user_id, 'today_protein', true)) + $protein);
    update_user_meta($user_id, 'today_carbs', intval(get_user_meta($user_id, 'today_carbs', true)) + $carbs);
    update_user_meta($user_id, 'today_fat', intval(get_user_meta($user_id, 'today_fat', true)) + $fat);

    update_user_meta($user_id, 'meal_plan', $meal_plan);

    wp_send_json_success('Recipe added to meal plan');
}
add_action('wp_ajax_add_recipe_to_plan', 'add_recipe_to_plan');

function create_meal_category_taxonomy() {
    $labels = array(
        'name' => 'Meal Categories',
        'singular_name' => 'Meal Category',
        'menu_name' => 'Meal Categories',
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'meal-category'),
    );

    register_taxonomy('meal_category', array('recipe'), $args);
}
add_action('init', 'create_meal_category_taxonomy', 0);

function display_nutrition_goals_bar() {
    $user_id = get_current_user_id();
    $calorie_target = intval(get_user_meta($user_id, 'calculated_calories', true));
    $protein_target = intval(get_user_meta($user_id, 'calculated_protein', true));
    $carbs_target = intval(get_user_meta($user_id, 'calculated_carbs', true));
    $fat_target = intval(get_user_meta($user_id, 'calculated_fat', true));

    $today_calories = intval(get_user_meta($user_id, 'today_calories', true));
    $today_protein = intval(get_user_meta($user_id, 'today_protein', true));
    $today_carbs = intval(get_user_meta($user_id, 'today_carbs', true));
    $today_fat = intval(get_user_meta($user_id, 'today_fat', true));

    ?>
    <div class="nutrition-summary">
        <h2>Today's Nutrition Goals</h2>
        <div class="nutrition-goals">
            <div class="goal">
                <span>Calories: <?php echo $today_calories; ?> / <?php echo $calorie_target; ?></span>
                <div class="progress-bar">
                    <div class="progress" style="width: <?php echo min(($today_calories / $calorie_target) * 100, 100); ?>%"></div>
                </div>
            </div>
            <div class="goal">
                <span>Protein: <?php echo $today_protein; ?> / <?php echo $protein_target; ?>g</span>
                <div class="progress-bar">
                    <div class="progress" style="width: <?php echo min(($today_protein / $protein_target) * 100, 100); ?>%"></div>
                </div>
            </div>
            <div class="goal">
                <span>Carbs: <?php echo $today_carbs; ?> / <?php echo $carbs_target; ?>g</span>
                <div class="progress-bar">
                    <div class="progress" style="width: <?php echo min(($today_carbs / $carbs_target) * 100, 100); ?>%"></div>
                </div>
            </div>
            <div class="goal">
                <span>Fat: <?php echo $today_fat; ?> / <?php echo $fat_target; ?>g</span>
                <div class="progress-bar">
                    <div class="progress" style="width: <?php echo min(($today_fat / $fat_target) * 100, 100); ?>%"></div>
                </div>
            </div>
        </div>
    </div>
    <?php
}



?>