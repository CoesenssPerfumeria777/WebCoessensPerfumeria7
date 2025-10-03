<?php
header('Content-Type: application/json');
require 'db_config.php';

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

function generateReferralCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function getUserData($conn, $userId) {
    $stmt = $conn->prepare("SELECT id, name, email, referral_code, (SELECT COUNT(*) FROM referrals WHERE referrer_id = ?) as referrals_count FROM users WHERE id = ?");
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}

if ($action == 'register') {
    $name = $data['name'];
    $email = $data['email'];
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $referral_code_used = $data['referral_code'] ?? null;
    $new_referral_code = generateReferralCode();

    // Verificar si el correo ya existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'El correo electrónico ya está registrado.']);
        $stmt->close();
        $conn->close();
        exit();
    }
    $stmt->close();
    
    $referrer_id = null;
    if ($referral_code_used) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = ?");
        $stmt->bind_param("s", $referral_code_used);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $referrer = $result->fetch_assoc();
            $referrer_id = $referrer['id'];
        } else {
             echo json_encode(['success' => false, 'message' => 'El código de referido no es válido.']);
             $stmt->close();
             $conn->close();
             exit();
        }
        $stmt->close();
    }

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, referral_code) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $new_referral_code);

    if ($stmt->execute()) {
        $new_user_id = $stmt->insert_id;
        if ($referrer_id) {
            $stmt_ref = $conn->prepare("INSERT INTO referrals (referrer_id, referred_id) VALUES (?, ?)");
            $stmt_ref->bind_param("ii", $referrer_id, $new_user_id);
            $stmt_ref->execute();
            $stmt_ref->close();
        }
        $user = getUserData($conn, $new_user_id);
        echo json_encode(['success' => true, 'message' => '¡Registro exitoso!', 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error en el registro.']);
    }
    $stmt->close();
}

if ($action == 'login') {
    $email = $data['email'];
    $password = $data['password'];

    $stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user_row = $result->fetch_assoc();
        if (password_verify($password, $user_row['password'])) {
            $user = getUserData($conn, $user_row['id']);
            echo json_encode(['success' => true, 'message' => '¡Inicio de sesión correcto!', 'user' => $user]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
    }
    $stmt->close();
}

$conn->close();
?>

