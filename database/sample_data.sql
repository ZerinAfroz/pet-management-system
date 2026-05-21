USE `pet_management`;

INSERT INTO `users` (`username`, `password`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('user', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

INSERT INTO `pet_information` (`PetID`, `PetName`, `Age`, `Breed`, `Status`) VALUES
('P101', 'Buddy', 3, 'Golden Retriever', 'available'),
('P102', 'Max', 5, 'German Shepherd', 'adopted'),
('P103', 'Luna', 2, 'Siamese Cat', 'available'),
('P104', 'Charlie', 4, 'Bulldog', 'adopted'),
('P105', 'Bella', 1, 'Labrador', 'available');

INSERT INTO `adoption` (`AdoptionID`, `PetID`, `AdopterName`, `Contact`, `AdoptionDate`) VALUES
('AD001', 'P102', 'John Doe', '+1 (555) 123-4567', '2023-09-01'),
('AD002', 'P104', 'Jane Smith', '+1 (555) 987-6543', '2023-09-05');

INSERT INTO `doctor_information` (`DoctorID`, `Name`, `Specialization`, `Contact`) VALUES
('D201', 'Dr. Sarah Wilson', 'General Veterinary', '+1 (555) 111-2222'),
('D202', 'Dr. Michael Chen', 'Surgery', '+1 (555) 333-4444'),
('D203', 'Dr. Emily Brown', 'Dermatology', '+1 (555) 555-6666'),
('D204', 'Dr. James Taylor', 'Orthopedics', '+1 (555) 777-8888');

INSERT INTO `medicine_information` (`MedicineID`, `Name`, `Description`, `Price`) VALUES
('M001', 'Paracetamol', 'Used to treat pain and fever in pets.', 5.99),
('M002', 'Ibuprofen Vet', 'Anti-inflammatory medication for pain relief.', 8.50),
('M003', 'Amoxicillin', 'Antibiotic used to treat bacterial infections.', 12.75),
('M004', 'Loratadine', 'Antihistamine for allergy relief.', 7.25),
('M005', 'Flea Shield', 'Topical treatment for flea prevention.', 15.00);

INSERT INTO `appointment_information` (`AppointmentID`, `PetID`, `DoctorID`, `Date`, `Reason`) VALUES
('A001', 'P101', 'D201', '2023-10-15', 'Routine Checkup'),
('A002', 'P103', 'D202', '2023-10-16', 'Vaccination'),
('A003', 'P105', 'D203', '2023-10-17', 'Skin Allergy Treatment');
