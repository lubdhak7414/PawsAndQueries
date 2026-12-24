-- Optional, for a database created from an earlier database.sql:
-- the Owned_pets column is no longer used (ownership is read from ownedpets).
ALTER TABLE user DROP COLUMN Owned_pets;
