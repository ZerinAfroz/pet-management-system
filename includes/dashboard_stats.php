<?php
function getDashboardStats($DbConnect) {
    $stats = [];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM pet_information");
    $stats['total_pets'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM pet_information WHERE Status='available'");
    $stats['available_pets'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM pet_information WHERE Status='adopted'");
    $stats['adopted_pets'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM adoption");
    $stats['total_adoptions'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM appointment_information WHERE Date >= CURDATE()");
    $stats['upcoming_appointments'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM doctor_information");
    $stats['total_doctors'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT COUNT(*) as total FROM medicine_information");
    $stats['total_medicines'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($DbConnect, "SELECT a.*, p.PetName FROM adoption a JOIN pet_information p ON a.PetID = p.PetID ORDER BY a.AdoptionDate DESC LIMIT 5");
    $stats['recent_adoptions'] = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $result = mysqli_query($DbConnect, "SELECT ap.*, p.PetName, d.Name as DoctorName FROM appointment_information ap JOIN pet_information p ON ap.PetID = p.PetID JOIN doctor_information d ON ap.DoctorID = d.DoctorID WHERE ap.Date >= CURDATE() ORDER BY ap.Date ASC LIMIT 5");
    $stats['upcoming_appointments_list'] = mysqli_fetch_all($result, MYSQLI_ASSOC);

    return $stats;
}
?>
