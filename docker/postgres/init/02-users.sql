-- Demo users — password ทุกบัญชี: 1234 (bcrypt)
-- Hash: password_hash('1234', PASSWORD_BCRYPT)

INSERT INTO users (username, password, full_name, role, branch_id, email, status) VALUES
('test_cs',   '$2y$10$tqaDHdvT5JrswSnONQwPqOlum.VIVNAAeYWyMvjclygwZZP7d2sDW', 'ทดสอบ CS',    'CS'::user_role,    1, 'cs@svc.com',    'active'::record_status),
('test_cs02', '$2y$10$tqaDHdvT5JrswSnONQwPqOlum.VIVNAAeYWyMvjclygwZZP7d2sDW', 'ทดสอบ CS 02', 'CS02'::user_role,  1, 'cs02@svc.com',  'active'::record_status),
('test_gr',   '$2y$10$tqaDHdvT5JrswSnONQwPqOlum.VIVNAAeYWyMvjclygwZZP7d2sDW', 'ทดสอบ GR',    'GR'::user_role,    1, 'gr@svc.com',    'active'::record_status),
('test_gr02', '$2y$10$tqaDHdvT5JrswSnONQwPqOlum.VIVNAAeYWyMvjclygwZZP7d2sDW', 'ทดสอบ GR 02', 'GR02'::user_role,  1, 'gr02@svc.com',  'active'::record_status),
('test_dc',   '$2y$10$tqaDHdvT5JrswSnONQwPqOlum.VIVNAAeYWyMvjclygwZZP7d2sDW', 'ทดสอบ DC',    'DC'::user_role,    1, 'dc@svc.com',    'active'::record_status),
('test_am',   '$2y$10$tqaDHdvT5JrswSnONQwPqOlum.VIVNAAeYWyMvjclygwZZP7d2sDW', 'ทดสอบ Admin', 'ADMIN'::user_role, 1, 'admin@svc.com', 'active'::record_status)
ON CONFLICT (username) DO NOTHING;
