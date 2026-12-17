-- One visibility flag per card, including both jokers in a full 54-card draw.
ALTER TABLE `deckDraws` MODIFY COLUMN `reveals` VARCHAR(54) NOT NULL;
