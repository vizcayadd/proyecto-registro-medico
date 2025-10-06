<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isDoctor() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'medico';
}

function isAdmin() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin';
}

function isPaciente() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'paciente';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: Clínica Médica <noreply@clinica.com>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

function generateTimeSlots($start, $end, $duration = 30) {
    $slots = [];
    $current = strtotime($start);
    $end = strtotime($end);
    
    while ($current < $end) {
        $slots[] = date('H:i', $current);
        $current += $duration * 60;
    }
    
    return $slots;
}
?>