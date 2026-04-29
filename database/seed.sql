USE payroll_standard;

INSERT INTO buildings (name,address,created_at) VALUES
('Main Building','Sample address',NOW());

INSERT INTO agencies (building_id,name,contact_person,contact_number,created_at) VALUES
(1,'Sample Agency','John Doe','0917xxxxxxx',NOW());

-- admin / operation / agency / finance demo users
INSERT INTO users (name,username,password_hash,role,agency_id,is_active,created_at) VALUES
('Admin','admin','$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2','admin',NULL,1,NOW()),
('Operation','operation','$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2','operation',NULL,1,NOW()),
('Agency User','agency1','$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2','agency',1,1,NOW()),
('Finance','finance','$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2','finance',NULL,1,NOW());

-- password for all demo users is: admin123
