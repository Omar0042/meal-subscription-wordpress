<?php
/*
Template Name: Personal Dashboard
*/

get_header();

if (is_user_logged_in()) :
    $user_id = get_current_user_id();
    $calorie_target = intval(get_user_meta($user_id, 'calculated_calories', true));
    $protein_target = intval(get_user_meta($user_id, 'calculated_protein', true));
    $carbs_target = intval(get_user_meta($user_id, 'calculated_carbs', true));
    $fat_target = intval(get_user_meta($user_id, 'calculated_fat', true));

    $today_calories = intval(get_user_meta($user_id, 'today_calories', true));
    $today_protein = intval(get_user_meta($user_id, 'today_protein', true));
    $today_carbs = intval(get_user_meta($user_id, 'today_carbs', true));
    $today_fat = intval(get_user_meta($user_id, 'today_fat', true));

    function safe_percentage($current, $target) {
        return ($target > 0) ? round(($current / $target) * 100) : 0;
    }

    function safe_progress_bar($current, $target) {
        $percentage = safe_percentage($current, $target);
        return "<div class='progress-bar'><div class='progress' style='width: {$percentage}%'></div></div>";
    }

    // Get current week dates
    $today = new DateTime();
    $week_start = (clone $today)->modify('Monday this week');
    $week_dates = array();
    for ($i = 0; $i < 7; $i++) {
        $date = (clone $week_start)->modify("+$i days");
        $week_dates[] = $date;
    }

    // Simulate progress tracking (replace with actual data from your database later)
    $progress = array(
        'Month - January',
        'Month - February',
        'Month - March',
        'Week 1 - April',
        'Week 2 - April',
        'Week 3 - April'
    );
	// SVG icons
    $svg_icons = [
        'cheese' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="24" height="24"><path fill="currentColor" d="M0 288v160h512V288L256 64 0 288zm464 120c0 4.4-3.6 8-8 8H56c-4.4 0-8-3.6-8-8v-80c0-4.4 3.6-8 8-8h400c4.4 0 8 3.6 8 8v80z"/></svg>',
        'bread' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="24" height="24"><path fill="currentColor" d="M288 0C108 0 0 93.4 0 169.7c0 29.5 17.6 56.9 44.8 78.3C28.8 264.9 0 296.2 0 341.3c0 70.7 57.3 128 128 128h256c70.7 0 128-57.3 128-128 0-45.1-28.8-76.4-44.8-93.3 27.2-21.4 44.8-48.8 44.8-78.3C512 93.4 404 0 288 0z"/></svg>',
        'drumstick' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="24" height="24"><path fill="currentColor" d="M512 168v240c0 8.8-7.2 16-16 16h-48c-8.8 0-16-7.2-16-16V168c0-8.8 7.2-16 16-16h48c8.8 0 16 7.2 16 16zM369 0C203 0 64 64 64 128v256c0 64 139 128 305 128 166 0 143-64 143-128V128c0-64-23-128-143-128zm-13 448c-106 0-191-28.7-191-64V128c0-35.3 85-64 191-64 106 0 87 28.7 87 64v256c0 35.3 19 64-87 64z"/></svg>',
        'fire' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" width="24" height="24"><path fill="currentColor" d="M216 23.86c0-23.8-30.65-32.77-44.15-13.04C48 191.85 224 200 224 288c0 35.63-29.11 64.46-64.85 63.99-35.17-.45-63.15-29.77-63.15-64.94v-85.51c0-21.7-26.47-32.23-41.43-16.5C27.8 213.16 0 261.33 0 320c0 105.87 86.13 192 192 192s192-86.13 192-192c0-170.29-168-193-168-296.14z"/></svg>',
        'coffee' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512" width="24" height="24"><path fill="currentColor" d="M192 384h192c53 0 96-43 96-96h32c70.6 0 128-57.4 128-128S582.6 32 512 32H120c-13.3 0-24 10.7-24 24v232c0 53 43 96 96 96zM512 96c35.3 0 64 28.7 64 64s-28.7 64-64 64h-32V96h32zm47.7 384H48.3c-47.6 0-61-64-36-64h583.3c25 0 11.8 64-35.9 64z"/></svg>',
        'utensils' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 416 512" width="24" height="24"><path fill="currentColor" d="M207.9 15.2c.8 4.7 16.1 94.5 16.1 128.8 0 52.3-27.8 89.6-68.9 104.6L168 486.7c.7 13.7-10.2 25.3-24 25.3H80c-13.7 0-24.7-11.5-24-25.3l12.9-238.1C27.7 233.6 0 196.2 0 144 0 109.6 15.3 19.9 16.1 15.2 19.3-5.1 61.4-5.4 64 16.3v141.2c1.3 3.4 15.1 3.2 16 0 1.4-25.3 7.9-139.2 8-141.8 3.3-20.8 44.7-20.8 47.9 0 .2 2.7 6.6 116.5 8 141.8.9 3.2 14.8 3.4 16 0V16.3c2.6-21.6 44.8-21.4 48-1.1zm119.2 285.7l-15 185.1c-1.2 14 9.9 26 23.9 26h56c13.3 0 24-10.7 24-24V24c0-13.2-10.7-24-24-24-82.5 0-221.4 178.5-64.9 300.9z"/></svg>',
        'moon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="24" height="24"><path fill="currentColor" d="M283.211 512c78.962 0 151.079-35.925 198.857-94.792 7.068-8.708-.639-21.43-11.562-19.35-124.203 23.654-238.262-71.576-238.262-196.954 0-72.222 38.662-138.635 101.498-174.394 9.686-5.512 7.25-20.197-3.756-22.23A258.156 258.156 0 0 0 283.211 0c-141.309 0-256 114.511-256 256 0 141.309 114.511 256 256 256z"/></svg>',
        'apple' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" width="24" height="24"><path fill="currentColor" d="M318.7 268.7c-.2-36.7 16.4-64.4 50-84.8-18.8-26.9-47.2-41.7-84.7-44.6-35.5-2.8-74.3 20.7-88.5 20.7-15 0-49.4-19.7-76.4-19.7C63.3 141.2 4 184.8 4 273.5q0 39.3 14.4 81.2c12.8 36.7 59 126.7 107.2 125.2 25.2-.6 43-17.9 75.8-17.9 31.8 0 48.3 17.9 76.4 17.9 48.6-.7 90.4-82.5 102.6-119.3-65.2-30.7-61.7-90-61.7-91.9zm-56.6-164.2c27.3-32.4 24.8-61.9 24-72.5-24.1 1.4-52 16.4-67.9 34.9-17.5 19.8-27.8 44.3-25.6 71.9 26.1 2 49.9-11.4 69.5-34.3z"/></svg>',
        'trophy' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512" width="24" height="24"><path fill="currentColor" d="M552 64H448V24c0-13.3-10.7-24-24-24H152c-13.3 0-24 10.7-24 24v40H24C10.7 64 0 74.7 0 88v56c0 35.7 22.5 72.4 61.9 100.7 31.5 22.7 69.8 37.1 110 41.7C203.3 338.5 240 360 240 360v72h-48c-35.3 0-64 20.7-64 56v12c0 6.6 5.4 12 12 12h296c6.6 0 12-5.4 12-12v-12c0-35.3-28.7-56-64-56h-48v-72s36.7-21.5 68.1-73.6c40.3-4.6 78.6-19 110-41.7 39.3-28.3 61.9-65 61.9-100.7V88c0-13.3-10.7-24-24-24zM99.3 192.8C74.9 175.2 64 155.6 64 144v-16h64.2c1 32.6 5.8 61.2 12.8 86.2-15.1-5.2-29.2-12.4-41.7-21.4zM512 144c0 16.1-17.7 36.1-35.3 48.8-12.5 9-26.7 16.2-41.8 21.4 7-25 11.8-53.6 12.8-86.2H512v16z"/></svg>',
        'check-circle' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="24" height="24"><path fill="currentColor" d="M504 256c0 136.967-111.033 248-248 248S8 392.967 8 256 119.033 8 256 8s248 111.033 248 248zM227.314 387.314l184-184c6.248-6.248 6.248-16.379 0-22.627l-22.627-22.627c-6.248-6.249-16.379-6.249-22.628 0L216 308.118l-70.059-70.059c-6.248-6.248-16.379-6.248-22.628 0l-22.627 22.627c-6.248 6.248-6.248 16.379 0 22.627l104 104c6.249 6.249 16.379 6.249 22.628.001z"/></svg>'
    ];
	$svg_icons['carbs'] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"><path fill="currentColor" d="M12,2C6.5,2,2,6.5,2,12s4.5,10,10,10s10-4.5,10-10S17.5,2,12,2z M12,20c-4.4,0-8-3.6-8-8s3.6-8,8-8s8,3.6,8,8 S16.4,20,12,20z M15,6H9v12h6V6z M13,16h-2v-2h2V16z M13,12h-2v-2h2V12z M13,8h-2V6h2V8z"/></svg>';

	$svg_icons['fat'] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"><path fill="currentColor" d="M20.5,10.94c-0.16-0.41-0.39-0.81-0.67-1.18l-4.36-6.11C14.96,2.64,13.91,2,12.8,2H7C5.9,2,5,2.9,5,4v14 c0,1.1,0.9,2,2,2h9c0.94,0,1.79-0.46,2.33-1.23l3.67-6.11C22.66,11.69,21.96,10.57,20.5,10.94z M17.5,16.5h-11V4h5.8l4.36,6.11 c0.27,0.38,0.63,0.72,1.05,0.99L17.5,16.5z"/></svg>';

	$svg_icons['protein'] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"><path fill="currentColor" d="M20.5,4H16V2h-2v2h-4V2H8v2H3.5C2.67,4,2,4.67,2,5.5v15C2,21.33,2.67,22,3.5,22h17c0.83,0,1.5-0.67,1.5-1.5v-15 C22,4.67,21.33,4,20.5,4z M9,13v7H5v-7H9z M13,20h-2v-7h2V20z M19,20h-4v-7h4V20z M20,11H4V6h4v2h2V6h4v2h2V6h4V11z"/></svg>';
?>
    <div class="dashboard-container" style="margin-top: 100px;">
        <h1>Your Nutrition Dashboard</h1>
        
        <div class="dashboard-grid">
            <div class="nutrition-summary">
				<div class="nutrition-card">
					<h2><?php echo $svg_icons['fat']; ?> Fat</h2>
					<p class="big-number"><?php echo $fat_target; ?>g</p>
					<p>achieved <?php echo safe_percentage($today_fat, $fat_target); ?>%</p>
					<?php echo safe_progress_bar($today_fat, $fat_target); ?>
				</div>
				
				<div class="nutrition-card">
					<h2><?php echo $svg_icons['carbs']; ?> Carbs</h2>
					<p class="big-number"><?php echo $carbs_target; ?>g</p>
					<p>achieved <?php echo safe_percentage($today_carbs, $carbs_target); ?>%</p>
					<?php echo safe_progress_bar($today_carbs, $carbs_target); ?>
				</div>
				
				<div class="nutrition-card">
					<h2><?php echo $svg_icons['protein']; ?> Protein</h2>
					<p class="big-number"><?php echo $protein_target; ?>g</p>
					<p>achieved <?php echo safe_percentage($today_protein, $protein_target); ?>%</p>
					<?php echo safe_progress_bar($today_protein, $protein_target); ?>
				</div>
				
				<div class="nutrition-card calorie-target">
					<h2><?php echo $svg_icons['fire']; ?> Daily Calorie Target</h2>
					<p class="big-number"><?php echo $calorie_target; ?></p>
					<p>calories</p>
				</div>
			</div>
            
            <div class="calendar-view">
                <h2>This Week's Plan</h2>
                <div class="week-calendar">
					<?php foreach ($week_dates as $date): 
						$formatted_date = $date->format('Y-m-d');
						$meal_statuses = get_user_meta($user_id, 'meal_statuses', true);
						$day_meals = isset($meal_statuses[$formatted_date]) ? $meal_statuses[$formatted_date] : array();
					?>
						<div class="day-card <?php echo $formatted_date === $today->format('Y-m-d') ? 'today' : ''; ?>">
							<h3><?php echo $date->format('D'); ?></h3>
							<p><?php echo $date->format('j'); ?></p>
							<div class="meal-options">
							<?php
							$meal_types = array('breakfast', 'lunch', 'dinner', 'snack');
							$meal_icons = array('coffee', 'utensils', 'moon', 'apple');
							foreach ($meal_types as $index => $meal_type):
								$is_completed = isset($day_meals[$meal_type]) && $day_meals[$meal_type];
							?>
								<span class="meal-icon <?php echo $meal_type; ?>" 
									  title="<?php echo ucfirst($meal_type); ?>"
									  data-date="<?php echo $formatted_date; ?>"
									  data-meal-type="<?php echo $meal_type; ?>">
									<?php echo $svg_icons[$meal_icons[$index]]; ?>
								</span>
							<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="progress-tracking">
            <h2>Progress Tracking</h2>
            <div class="progress-items">
                <?php foreach ($progress as $item): ?>
                    <div class="progress-item">
                        <?php echo strpos($item, 'Month') !== false ? $svg_icons['trophy'] : $svg_icons['check-circle']; ?>
                        <span><?php echo $item; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="today-intake">
            <h2>Today's Intake</h2>
            <?php echo safe_progress_bar($today_calories, $calorie_target); ?>
            <p><?php echo $today_calories; ?> / <?php echo $calorie_target; ?> calories consumed</p>
        </div>
        
        <a href="<?php echo home_url('/meal-planner'); ?>" class="button">
            PLAN YOUR MEALS
        </a>
    </div>

    <style>
    .dashboard-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        font-family: Arial, sans-serif;
        background-color: #f8f9fa;
    }
    h1, h2 {
        color: #333;
        text-align: center;
    }
    h1 { font-size: 28px; margin-bottom: 30px; }
    h2 { font-size: 18px; margin-bottom: 15px; display: flex; align-items: center; justify-content: center; }
    h2 svg { margin-right: 10px; }
    .dashboard-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 30px;
    }
    .nutrition-summary, .calendar-view {
        flex: 1 1 calc(50% - 10px);
        min-width: 300px;
        background-color: #fff;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .nutrition-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }
    .nutrition-card {
    background-color: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
	}

	.nutrition-card h2 {
		display: flex;
		align-items: center;
		justify-content: center;
		margin-bottom: 15px;
		font-size: 18px;
	}

	.nutrition-card h2 svg {
		margin-right: 10px;
		width: 24px;
		height: 24px;
	}

	.nutrition-card.calorie-target {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
	text-align: center;
    height: 100%;
	}

	.nutrition-card.calorie-target h2,
	.nutrition-card.calorie-target p {
		text-align: center;
		width: 100%;
	}
	.big-number {
		font-size: 32px;
		font-weight: bold;
		color: #6a1b9a;
		margin: 10px 0;
	}

	.nutrition-card p {
		margin: 5px 0;
	}

	.progress-bar {
		width: 100%;
		background-color: #e0e0e0;
		border-radius: 10px;
		height: 10px;
		margin: 10px 0;
		overflow: hidden;
	}

	.progress {
		background-color: #6a1b9a;
		height: 100%;
		transition: width 0.5s ease-in-out;
	}
    .week-calendar {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
        gap: 15px;
    }
    .day-card {
        text-align: center;
        padding: 10px;
        border-radius: 5px;
        background-color: #f0f0f0;
    }
    .day-card.today {
        background-color: #e8eaf6;
        border: 2px solid #3f51b5;
    }
    .meal-options {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        margin-top: 10px;
    }
    .meal-icon {
        margin: 3px;
        color: #6a1b9a;
        cursor: pointer;
        transition: color 0.3s ease;
    }
    .meal-icon.completed svg {
        color: #4CAF50;
    }
    .meal-icon svg {
        width: 20px;
        height: 20px;
    }
    .progress-tracking {
        flex: 1 1 100%;
        background-color: #fff;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 30px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .progress-items {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-start;
        gap: 10px;
    }
    .progress-item {
        background-color: #e8eaf6;
        padding: 8px 12px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        font-size: 14px;
        white-space: nowrap;
    }
    .progress-item svg {
        margin-right: 6px;
        color: #4CAF50;
        width: 16px;
        height: 16px;
    }
    .today-intake {
        flex: 1 1 100%;
        background-color: #fff;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 30px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .progress-bar {
        background-color: #e0e0e0;
        border-radius: 10px;
        height: 20px;
        margin: 15px 0;
        overflow: hidden;
    }
    .progress {
        background-color: #6a1b9a;
        border-radius: 10px;
        height: 100%;
        transition: width 0.5s ease-in-out;
    }
    .button {
        display: block;
        background-color: #6a1b9a;
        color: white;
        padding: 15px 30px;
        text-decoration: none;
        border-radius: 5px;
        transition: background-color 0.3s;
        text-align: center;
        font-size: 18px;
        font-weight: bold;
    }
    .button:hover {
        background-color: #4a148c;
    }
    @media (max-width: 768px) {
        .nutrition-summary, .calendar-view {
            flex: 1 1 100%;
        }
    }
    </style>
<?php
else :
    echo '<p>Please log in to view your dashboard.</p>';
endif;

get_footer();
?>