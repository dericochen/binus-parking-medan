-- DEVELOPMENT SEED DATA ONLY
-- JANGAN GUNAKAN KREDENSIAL INI DI PRODUCTION
-- Default password untuk semua akun seed: BinusDev2026!

SET NAMES utf8mb4;

INSERT IGNORE INTO users (full_name, nim, phone, email, password, role, verification_status) VALUES
('Admin BINUS Support (Dev)', 'SUPPORT01', '081200000001', 'support.dev@example.test', '$2y$12$t4twX7pFr4urDAFSfUJonOKRxSIospfTbNawD5BfmZx5OPS5kuCM.', 'binus_support', 'verified'),
('Andi Pratama (Dev Seed)', '2702000001', '081200000002', 'andi.dev@example.test', '$2y$12$t4twX7pFr4urDAFSfUJonOKRxSIospfTbNawD5BfmZx5OPS5kuCM.', 'student', 'unverified');

INSERT IGNORE INTO parking_periods (name, start_date, end_date, payment_amount, renewal_amount, application_open) VALUES
('Desember 2026', '2026-12-01', '2026-12-31', 150000.00, 120000.00, 1),
('Januari 2027', '2027-01-01', '2027-01-31', 150000.00, 120000.00, 1);

INSERT IGNORE INTO letter_templates (
    template_type, template_name, letter_subject, recipient_name, recipient_address,
    opening_text, attachments_text, closing_text, signatory_name, signatory_title, number_format, is_active
) VALUES
(
    'new_membership',
    'Permohonan Pembuatan Kartu Parkir Berlangganan BINUS @Medan',
    'Permohonan Pembuatan Kartu Parkir Berlangganan Delipark Mall Bulan {bulan_periode}',
    'Manajemen Delipark Mall',
    'Di Tempat,',
    'Sehubungan dengan adanya layanan parkir berlangganan khusus yang memiliki kepentingan di area Delipark Mall, bersama ini kami dari BINUS @Medan bermaksud mengajukan permohonan pembuatan kartu parkir berlangganan untuk periode {rentang_periode} sebanyak {jumlah_slot} ({jumlah_terbilang}) slot. Adapun data mahasiswa yang telah kami ajukan adalah sebagai berikut :',
    "1. Formulir Permohonan Pembuatan Kartu Parkir Berlangganan\n2. Bukti Pembayaran Permohonan Pembuatan Kartu Parkir Berlangganan\n3. Fotokopi KTP\n4. Fotokopi STNK kendaraan yang digunakan",
    'Demikian surat permohonan ini kami sampaikan. Atas perhatian dan kerjasamanya, kami ucapkan terima kasih.',
    '[NAMA PENANDATANGAN - KONFIGURASI DI PENGATURAN]',
    '[JABATAN PENANDATANGAN - KONFIGURASI DI PENGATURAN]',
    '{seq}/{roman_month}/BM-MDN/{year}',
    1
),
(
    'renewal',
    'Permohonan Perpanjangan Parkir Berlangganan BINUS @Medan',
    'Permohonan Perpanjangan Parkir Berlangganan Delipark Mall Bulan {bulan_periode}',
    'Manajemen Delipark Mall',
    'Di Tempat',
    'Sehubungan dengan adanya layanan parkir berlangganan bagi mahasiswa dan/atau free parkir bagi karyawan khusus yang memiliki kepentingan di area Delipark Mall, bersama ini kami dari BINUS @Medan bermaksud mengajukan permohonan perpanjangan parkir berlangganan untuk periode {rentang_periode} sebanyak {jumlah_slot} ({jumlah_terbilang}) slot. Adapun data mahasiswa yang telah kami ajukan adalah sebagai berikut :',
    "1. Formulir Permohonan Perpanjangan Parkir Berlangganan\n2. Bukti Transfer Pembayaran Perpanjangan Parkir Berlangganan",
    'Demikian surat permohonan ini kami sampaikan. Besar harapan kami agar permohonan ini dapat diproses dan disetujui. Atas perhatian dan kerjasamanya, kami ucapkan terima kasih.',
    '[NAMA PENANDATANGAN - KONFIGURASI DI PENGATURAN]',
    '[JABATAN PENANDATANGAN - KONFIGURASI DI PENGATURAN]',
    '{seq}/{roman_month}/BM-MDN/{year}',
    1
);

INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('payment_instructions', 'Transfer ke Rekening Operasional Parkir BINUS @Medan (konfigurasi detail rekening pada halaman Pengaturan oleh BINUS Support).'),
('payment_methods', 'Transfer Bank,QRIS,Virtual Account'),
('new_required_docs', 'ktp,stnk'),
('renewal_required_docs', 'none');
