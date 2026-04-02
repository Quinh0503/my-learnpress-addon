<?php
/**
 * Plugin Name: My LearnPress Custom Addon
 * Description: Hiển thị thông báo, thống kê khóa học và tùy biến style cho LearnPress.
 * Version: 2.0
 * Author: quinh quinh
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// --- YÊU CẦU 1: THÔNG BÁO ---
// Dùng wp_footer để chắc chắn nó luôn được in ra trang web
add_action( 'wp_footer', 'lp_custom_notification_bar' );
function lp_custom_notification_bar() {
    if ( is_user_logged_in() ) {
        $current_user = wp_get_current_user();
        $message = "Chào " . $current_user->display_name . ", bạn đã sẵn sàng bắt đầu bài học hôm nay chưa?";
    } else {
        $message = "Đăng nhập để lưu tiến độ học tập!";
    }

    echo '<div id="lp-custom-notify">' . $message . '</div>';
}

// 1. Khai báo Shortcode
add_shortcode( 'lp_course_info', 'lp_course_info_shortcode' );

function lp_course_info_shortcode( $atts ) {
    // Lấy ID từ tham số truyền vào [lp_course_info id="123"]
    $atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts );
    $course_id = $atts['id'];

    // Kiểm tra xem LearnPress có đang hoạt động không
    if ( ! function_exists( 'learn_press_get_course' ) ) return "LearnPress chưa được kích hoạt.";

    $course = learn_press_get_course( $course_id );
    if ( ! $course ) return "Không tìm thấy dữ liệu cho ID khóa học: " . $course_id;

    // A. Lấy số lượng bài học (Lessons)
    $lessons = $course->get_items( LP_LESSON_CPT );
    $count_lessons = count( $lessons );

    // B. Lấy tổng thời gian (Duration)
    $duration = $course->get_duration();

    // C. Kiểm tra trạng thái người dùng hiện tại
    $user = learn_press_get_current_user();
    $status_text = "Chưa đăng ký";
    $status_color = "#777"; // Màu xám mặc định

    if ( $user->has_finished_course( $course_id ) ) {
        $status_text = "Đã hoàn thành ✅";
        $status_color = "#28a745"; // Màu xanh lá
    } elseif ( $user->has_enrolled_course( $course_id ) ) {
        $status_text = "Đã đăng ký (Đang học)";
        $status_color = "#007bff"; // Màu xanh dương
    }

    // D. Xuất HTML ra màn hình (Giao diện bảng thống kê)
    $html = '<div class="lp-custom-stats-card" style="border: 2px solid #ff6600; padding: 20px; border-radius: 12px; background: #fff; max-width: 400px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">';
    $html .= '<h4 style="margin: 0 0 15px 0; color: #ff6600; text-transform: uppercase;">📊 Thống kê khóa học</h4>';
    $html .= '<div style="margin-bottom: 8px;"><strong>📚 Bài học:</strong> ' . $count_lessons . ' bài</div>';
    $html .= '<div style="margin-bottom: 8px;"><strong>⏱️ Thời lượng:</strong> ' . $duration . '</div>';
    $html .= '<div><strong>👤 Trạng thái:</strong> <span style="font-weight: bold; color: '. $status_color .';">' . $status_text . '</span></div>';
    $html .= '</div>';

    return $html;
}

// --- YÊU CẦU 3: LOAD CSS ---
add_action( 'wp_enqueue_scripts', 'lp_custom_styles', 999 ); // Ưu tiên cao nhất để đè CSS theme
function lp_custom_styles() {
    wp_enqueue_style( 'lp-custom-css', plugins_url( '/assets/style.css', __FILE__ ) );
}