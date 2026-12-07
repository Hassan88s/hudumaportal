-- Unread message badges for the buyer and seller chat inboxes.
--
-- read_at is NULL while a message is still waiting to be read, and is
-- stamped the moment the recipient opens that conversation. Everything
-- already in the table is treated as read, so nobody logs in to a badge
-- counting months of old messages.

ALTER TABLE `live_chat_messages`
    ADD COLUMN `read_at` TIMESTAMP NULL DEFAULT NULL AFTER `image`,
    ADD INDEX `live_chat_messages_to_user_read_at_index` (`to_user`, `read_at`);

UPDATE `live_chat_messages` SET `read_at` = `created_at` WHERE `read_at` IS NULL;
