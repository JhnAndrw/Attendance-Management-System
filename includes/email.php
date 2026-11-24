<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// PHPMailer is located in the project root
require_once dirname(__DIR__) . "/PHPMailer/src/PHPMailer.php";
require_once dirname(__DIR__) . "/PHPMailer/src/SMTP.php";
require_once dirname(__DIR__) . "/PHPMailer/src/Exception.php";

// Load email configuration from config folder
$emailConfig = require dirname(__DIR__) . "/config/email_config.php";


function sendAttendanceMail($name, $status, $date, $time, $to, $teacher = "Teacher")
{
    global $emailConfig;

    $default_to = "andrewjanabon@gmail.com";

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $to = $default_to;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $emailConfig['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $emailConfig['username'];
        $mail->Password = $emailConfig['password'];
        $mail->SMTPSecure = $emailConfig['encryption'];
        $mail->Port = $emailConfig['port'];

        $mail->setFrom($emailConfig['username'], "Attendance System");
        $mail->addAddress($to);

        if ($status == "present") {
            $mail->Subject = "PRESENT: $name";
            $mail->Body = "Present ang imong anak!\n\nStudent: $name\nStatus: Present\nDate: $date\nTime: $time\nTeacher: $teacher";
        } else {
            $mail->Subject = "ABSENT: $name";
            $mail->Body = "Absent ang imong anak!\n\nStudent: $name\nStatus: Absent\nDate: $date\nTime: $time\nTeacher: $teacher";
        }

        $mail->send();
        return true;

    } catch (Throwable $e) {
        $GLOBALS['mail_error'] = $mail->ErrorInfo ?: $e->getMessage();
        return false;
    }
}

?>