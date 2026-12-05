USE university;

INSERT INTO users (name,email,mobile,password_hash,role,status) VALUES
('System Administrator','admin@university.edu','9000000001','$2y$10$5N92YDzXWFXd9K1TuErTT.1DWBRij2Cu1rhUVGFDnUVGAoBs9i19S','admin','active'),
('Capital Center Admin','center@university.edu','9000000002','$2y$10$5N92YDzXWFXd9K1TuErTT.1DWBRij2Cu1rhUVGFDnUVGAoBs9i19S','center','active'),
('Ananya Sharma','student@university.edu','9000000003','$2y$10$5N92YDzXWFXd9K1TuErTT.1DWBRij2Cu1rhUVGFDnUVGAoBs9i19S','student','active');

INSERT INTO centers (user_id,center_code,name,owner,address,district,state,status,commission_percent,wallet_balance) VALUES
(2,'UNI-DL-001','Capital Study Center','Rahul Verma','Central Avenue, Delhi','New Delhi','Delhi','active',12.50,48500.00);

INSERT INTO departments (name,code,status) VALUES
('Computer Science','CS','active'),('Management','MGMT','active'),('Commerce','COM','active');

INSERT INTO courses (department_id,name,code,duration,total_semesters,total_fee,status) VALUES
(1,'Bachelor of Computer Applications','BCA','3 Years',6,25000.00,'active'),
(2,'Bachelor of Business Administration','BBA','3 Years',6,22000.00,'active'),
(3,'Bachelor of Commerce','B.Com','3 Years',6,18000.00,'active');

INSERT INTO sessions_batches (session_name,start_date,end_date,is_active) VALUES
('2026-27','2026-07-01','2027-06-30',TRUE);

INSERT INTO students (user_id,reg_no,center_id,course_id,session_id,name,father,mother,dob,gender,mobile,email,address,status) VALUES
(3,'UNI-2026-DL-0018',1,1,1,'Ananya Sharma','Rajesh Sharma','Puja Sharma','2004-05-12','Female','9000000003','student@university.edu','New Delhi, India','active');

INSERT INTO admissions (student_id,center_id,admission_date,fee_paid,approval_status,approved_by) VALUES
(1,1,'2026-07-08',18500.00,'approved',1);

INSERT INTO fee_structures (course_id,fee_type,amount,due_days,fine_rule) VALUES
(1,'Admission Fee',5000.00,30,'10% after due date'),(1,'Semester Fee',20000.00,30,'10 per day');

INSERT INTO fee_payments (student_id,center_id,receipt_no,amount,discount,fine,mode,txn_id,status) VALUES
(1,1,'RCPT-2026-001',18500.00,0.00,0.00,'UPI','TXN-DEMO-001','paid');

INSERT INTO exams (name,session_id,course_id,semester_no,start_date,end_date,form_deadline,exam_fee) VALUES
('Semester 5 Examination',1,1,5,'2026-09-18','2026-09-28','2026-09-12',1200.00);

INSERT INTO notices (title,body,target,publish_at,created_by) VALUES
('Semester examination routine','The semester 5 routine has been published.','all','2026-12-03 09:00:00',1),
('Admission deadline','UG admissions for the 2026-27 session are now open.','all','2026-12-01 09:00:00',1);

INSERT INTO subjects (course_id,semester_no,name,code,credit,theory_marks,practical_marks,pass_marks) VALUES
(1,1,'Programming Fundamentals','BCA101',4,70,30,40),
(1,1,'Computer Organization','BCA102',4,70,30,40),
(1,2,'Data Structures','BCA201',4,70,30,40),
(1,2,'Database Management Systems','BCA202',4,70,30,40);
