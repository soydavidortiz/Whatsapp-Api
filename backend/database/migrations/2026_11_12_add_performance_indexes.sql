-- Índices para mejorar rendimiento
-- messages
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_messages_wa_id_timestamp (wa_id, timestamp);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_messages_wam_id (wam_id);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_messages_group_id (group_id);

-- contacts
ALTER TABLE contacts ADD INDEX IF NOT EXISTS idx_contacts_wa_id (wa_id);
ALTER TABLE contacts ADD INDEX IF NOT EXISTS idx_contacts_phone (phone);

-- contact_group_members
ALTER TABLE contact_group_members ADD INDEX IF NOT EXISTS idx_cgm_group_contact (group_id, contact_id);
ALTER TABLE contact_group_members ADD INDEX IF NOT EXISTS idx_cgm_contact_id (contact_id);
