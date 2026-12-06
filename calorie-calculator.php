<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Check if the function already exists before declaring it
if (!function_exists('calorie_calculator_shortcode')) {
    function calorie_calculator_shortcode() {
        ob_start();
        
        if (!is_user_logged_in()) {
            echo 'Please <a href="' . wp_login_url(get_permalink()) . '">log in</a> to access the calorie calculator.';
            return ob_get_clean();
        }

        $user_id = get_current_user_id();
        if (!function_exists('check_user_subscription')) {
            echo 'Error: check_user_subscription() function not found.';
            return ob_get_clean();
        }

        if (!check_user_subscription($user_id)) {
            echo '<div style="display: flex; justify-content: center; align-items: center; height: 50vh;">';
			echo '<div style="text-align: center; font-size: 24px; font-weight: bold; border: 2px solid black; padding: 20px;">';
			echo 'الرجاء <a href="' . get_permalink(wc_get_page_id('shop')) . '" style="color: blue;">الاشتراك</a> للوصول إلى حاسبة السعرات الحرارية والوصفات الغذائية.';
			echo '</div>';
			echo '</div>';
            return ob_get_clean();
        }

    ?>
    <div class="calorie-calculator">
        <h2>Daily Calorie Intake Calculator</h2>
        <p>Feel free to enter your information below in the Daily Calorie Intake calculator to receive your personal current daily calorie intake, and what your body needs to fuel itself during the day with your routine!</p>
        
        <div class="question">
            <p>What is your sex?</p>
            <div class="options gender-options">
                <button class="option-btn gender-btn" id="male">
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/images/male.PNG" alt="Male">
                    Male
                </button>
                <button class="option-btn gender-btn" id="female">
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/images/female.PNG" alt="Female">
                    Female
                </button>
            </div>
        </div>
        
        <div class="question">
            <p>How old are you?</p>
            <div class="input-container">
                <input type="number" class="input" id="age" placeholder="">
            </div>
            <span class="unit">Years</span>
        </div>
        
        <div class="question">
            <p>How tall are you?</p>
            <div class="input-container">
                <input type="number" class="input" id="height" placeholder="">
            </div>
            <span class="unit" id="height-unit">cm</span>
            <div class="options unit-options">
                <button class="option-btn unit-btn selected" id="cm">cm</button>
                <button class="option-btn unit-btn" id="ft">ft/in</button>
            </div>
        </div>
        
        <div class="question">
            <p>How much do you weigh?</p>
            <div class="input-container">
                <input type="number" class="input" id="weight" placeholder="">
            </div>
            <span class="unit" id="weight-unit">kg</span>
            <div class="options unit-options">
                <button class="option-btn unit-btn selected" id="kg">kg</button>
                <button class="option-btn unit-btn" id="lb">lb</button>
            </div>
        </div>
        
        <div class="question">
            <p>How active are you on daily basis?</p>
            <div class="options activity-options">
                <button class="option-btn activity-btn" id="light">
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/images/lightly active.PNG" alt="Lightly active">
                    Lightly active
                </button>
                <button class="option-btn activity-btn" id="moderate">
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/images/moderately active.PNG" alt="Moderately active">
                    Moderately active
                </button>
                <button class="option-btn activity-btn" id="active">
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/images/active.PNG" alt="Active">
                    Active
                </button>
                <button class="option-btn activity-btn" id="very-active">
                    <img src="<?php echo get_stylesheet_directory_uri(); ?>/images/very active.PNG" alt="Very active">
                    Very Active
                </button>
            </div>
        </div>
        <button class="calculate-btn" id="calculate">Calculate your needed calorie intake</button>
        
        <p class="info-text" id="result"></p>
        <div id="macros" class="macros">
            <p id="carbs"></p>
            <p id="protein"></p>
            <p id="fat"></p>
        </div>
        <p>Check out <a href="<?php echo home_url('/meals'); ?>">Meals</a></p>
    </div>
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: Arial, sans-serif;
        background-color: #f9f9f9;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        margin: 0;
    }

    .calorie-calculator {
        max-width: 700px;
        width: 100%;
        padding: 30px;
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        text-align: center;
    }

    h2 {
        margin-bottom: 15px;
        color: #333;
        font-size: 24px;
    }

    p {
        color: #555;
        font-size: 14px;
        margin: 10px 0;
    }

    .question {
        margin: 20px 0;
    }

    .options {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-top: 10px;
    }

    .gender-options, .activity-options, .unit-options, .input-container {
        width: 100%;
        max-width: 670px;
        margin-left: auto;
        margin-right: auto;
    }

    .option-btn {
        background-color: #6a1b9a;
        color: #fff;
        border: none;
        padding: 12px 25px;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s;
        font-size: 14px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .gender-btn {
        width: calc(50% - 7.5px);
    }

    .option-btn img {
        width: 40px;
        height: 40px;
        margin-bottom: 5px;
    }

    .option-btn:hover, .option-btn.selected {
        background-color: #4a148c;
    }

    .input-container {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 5px;
    }

    .input {
        width: 100%;
        padding: 10px;
        text-align: center;
        border: 1px solid #ccc;
        border-radius: 5px;
        font-size: 14px;
    }

    .unit {
        font-size: 14px;
        color: #555;
        display: block;
        margin-bottom: 5px;
    }

    .unit-btn {
        width: calc(50% - 7.5px);
    }

    .activity-options {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }

    .activity-btn {
        flex: 1;
        min-width: 0;
        height: 90px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 5px;
        word-wrap: break-word;
        white-space: normal;
        font-size: 12px;
        text-align: center;
    }

    .activity-btn img {
        width: 30px;
        height: 30px;
        margin-bottom: 3px;
    }

    .calculate-btn {
        background-color: #6a1b9a;
        color: #fff;
        border: none;
        padding: 12px 25px;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s;
        font-size: 16px;
        margin-top: 20px;
        width: 100%;
        max-width: 670px;
    }

    .calculate-btn:hover {
        background-color: #4a148c;
    }

    .info-text, .macros {
        margin-top: 20px;
        color: #333;
        font-size: 14px;
    }

    @media (max-width: 700px) {
        .activity-options {
            flex-wrap: wrap;
        }
        .activity-btn {
            flex-basis: calc(50% - 5px);
            margin-bottom: 10px;
        }
    }

    @media (max-width: 480px) {
        .gender-btn, .unit-btn, .activity-btn {
            flex-basis: 100%;
        }
    }
    </style>
    <script>
    jQuery(document).ready(function($) {
        let sex = '';
        let activity = '';
        let heightUnit = 'cm';
        let weightUnit = 'kg';

        $('.option-btn').on('click', function() {
            const id = $(this).attr('id');
            if (id === 'male' || id === 'female') {
                sex = id;
                $('.gender-options .option-btn').removeClass('selected');
                $(this).addClass('selected');
            } else if (['light', 'moderate', 'active', 'very-active'].includes(id)) {
                activity = id;
                $('.activity-options .option-btn').removeClass('selected');
                $(this).addClass('selected');
            } else if (id === 'cm' || id === 'ft') {
                heightUnit = id;
                updateHeightUnit();
                $('.unit-options .option-btn').removeClass('selected');
                $(this).addClass('selected');
            } else if (id === 'kg' || id === 'lb') {
                weightUnit = id;
                updateWeightUnit();
                $('.unit-options .option-btn').removeClass('selected');
                $(this).addClass('selected');
            }
        });

        function updateHeightUnit() {
            $('#height-unit').text(heightUnit === 'cm' ? 'cm' : 'ft/in');
            $('#height').attr('placeholder', heightUnit === 'cm' ? 'cm' : 'ft');
        }

        function updateWeightUnit() {
            $('#weight-unit').text(weightUnit);
            $('#weight').attr('placeholder', weightUnit);
        }

        $('#calculate').on('click', function() {
            const age = $('#age').val();
            const height = $('#height').val();
            const weight = $('#weight').val();

            if (sex && age && height && weight && activity) {
                let heightInCm = height;
                let weightInKg = weight;
                if (heightUnit === 'ft') {
                    heightInCm = Math.round(height * 30.48);
                }
                if (weightUnit === 'lb') {
                    weightInKg = weight * 0.453592;
                }
                const calories = calculateCalories(sex, age, heightInCm, weightInKg, activity);
                displayResult(calories);
                displayMacros(calories);
                saveResults(calories);
                disableInputs();
            } else {
                alert('Please fill out all fields.');
            }
        });

        function calculateCalories(sex, age, height, weight, activity) {
            let bmr;

            if (sex === 'male') {
                bmr = 10 * weight + 6.25 * height - 5 * age + 5;
            } else {
                bmr = 10 * weight + 6.25 * height - 5 * age - 161;
            }

            let activityMultiplier;
            switch (activity) {
                case 'light': activityMultiplier = 1.375; break;
                case 'moderate': activityMultiplier = 1.55; break;
                case 'active': activityMultiplier = 1.725; break;
                case 'very-active': activityMultiplier = 1.9; break;
                default: activityMultiplier = 1;
            }

            return bmr * activityMultiplier;
        }

        function displayResult(calories) {
            $('#result').text('Your daily calorie intake should be approximately ' + Math.round(calories) + ' calories.');
            $('#result').css('opacity', 1);
        }

        function displayMacros(calories) {
            const carbs = Math.round(calories * 0.55 / 4);
            const protein = Math.round(calories * 0.2 / 4);
            const fat = Math.round(calories * 0.25 / 9);

            $('#carbs').text('Carbohydrates: ' + carbs + ' grams');
            $('#protein').text('Protein: ' + protein + ' grams');
            $('#fat').text('Fat: ' + fat + ' grams');

            $('#macros').css('opacity', 1);
        }

        function saveResults(calories) {
            const carbs = Math.round(calories * 0.55 / 4);
            const protein = Math.round(calories * 0.2 / 4);
            const fat = Math.round(calories * 0.25 / 9);

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'save_calorie_results',
                    calories: calories,
                    carbs: carbs,
                    protein: protein,
                    fat: fat
                },
                success: function(response) {
                    console.log('Results saved successfully');
                },
                error: function(error) {
                    console.error('Error saving results', error);
                }
            });
        }

        function disableInputs() {
            $('.calorie-calculator input, .calorie-calculator button').prop('disabled', true);
            $('#calculate').text('Results Saved').css('opacity', 0.5);
        }
    });
    </script>
    <?php
    return ob_get_clean();
	}
}
// Only add the shortcode if the function was successfully declared
if (function_exists('calorie_calculator_shortcode')) {
    add_shortcode('calorie_calculator', 'calorie_calculator_shortcode');
}

// AJAX handler for saving results
if (!function_exists('save_calorie_results')) {
    function save_calorie_results() {
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
            return;
        }

        $user_id = get_current_user_id();
        $calories = intval($_POST['calories']);
        $carbs = intval($_POST['carbs']);
        $protein = intval($_POST['protein']);
        $fat = intval($_POST['fat']);

        update_user_meta($user_id, 'calculated_calories', $calories);
        update_user_meta($user_id, 'calculated_carbs', $carbs);
        update_user_meta($user_id, 'calculated_protein', $protein);
        update_user_meta($user_id, 'calculated_fat', $fat);
        update_user_meta($user_id, 'last_calculation_date', current_time('mysql'));

        wp_send_json_success('Results saved successfully');
    }
    add_action('wp_ajax_save_calorie_results', 'save_calorie_results');
}
?>